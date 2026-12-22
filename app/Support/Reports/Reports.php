<?php

namespace App\Support\Reports;

use App\Enums\BlockReason;
use App\Enums\DeviceType;
use App\Enums\ReportDimension;
use App\Enums\ReportMetric;
use App\Enums\SubmissionStatus;
use App\Enums\TrafficSource;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Support\Value;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Motor dos relatórios: responde "medida × divisão × filtros × período" direto no
 * banco. As abas prontas do dashboard e os quadros do cliente usam este motor, então
 * os números batem entre si. Resultados ficam alguns minutos em cache.
 *
 * Filtros: lista de valores por chave (source, campaign, city, device, category,
 * form, status) ou "answer:<pergunta>". Um filtro que a tabela da medida não tem é ignorado (ex.: status
 * não filtra visitas). Categoria "Outro" (sem categoria) é OTHER.
 *
 * @phpstan-type Filters array<string, list<string>>
 * @phpstan-type Row array{key: string, label: string, value: float|int|null}
 */
final class Reports
{
    public const OTHER = '__other';

    public const CACHE_SECONDS = 300;

    private const FILTER_COLUMNS = [
        ReportMetric::VIEWS => ['source' => 'source', 'campaign' => 'utm_campaign', 'city' => 'city', 'device' => 'device'],
        ReportMetric::SUBMISSIONS => ['source' => 'source', 'campaign' => 'utm_campaign', 'city' => 'city', 'device' => 'device', 'category' => 'category_name', 'form' => 'form_id', 'status' => 'status'],
        ReportMetric::BLOCKED => ['category' => 'category', 'device' => 'device'],
    ];

    /**
     * Valor da medida no período inteiro.
     *
     * @param  Filters  $filters
     */
    public static function total(ReportMetric $metric, Period $period, array $filters = []): float|int|null
    {
        return self::remember(['total', $metric->value, $period->key(), $filters], function () use ($metric, $period, $filters): float|int|null {
            if ($metric === ReportMetric::Conversion) {
                return self::ratio(self::total(ReportMetric::Submissions, $period, $filters), self::total(ReportMetric::Visitors, $period, $filters));
            }

            if ($metric === ReportMetric::FirstResponse) {
                return self::median(self::responseMinutes($period, $filters)->pluck('minutes')->all());
            }

            $row = self::base($metric->table(), $period, $filters)->select(new Expression(self::aggregate($metric).' as v'))->first();

            return self::number(is_object($row) ? ($row->v ?? null) : null);
        });
    }

    /**
     * Medida separada por uma divisão. Divisões de tempo vêm em ordem e com zeros nos
     * intervalos sem dados; as demais vêm do maior para o menor, com o que passar do
     * limite somado em "Outros" (só para medidas que se somam).
     *
     * @param  Filters  $filters
     * @return list<Row>
     */
    public static function breakdown(ReportMetric $metric, ReportDimension $dimension, Period $period, array $filters = [], int $limit = 0, ?string $answerKey = null): array
    {
        if (! $dimension->supports($metric)) {
            return [];
        }

        return self::remember(['breakdown', $metric->value, $dimension->value, $period->key(), $filters, $limit, $answerKey], function () use ($metric, $dimension, $period, $filters, $limit, $answerKey): array {
            $values = $dimension === ReportDimension::Answer
                ? self::answerValues($metric, $period, $filters, (string) $answerKey)
                : self::groupedValues($metric, $dimension, $period, $filters);

            if ($dimension->isTime()) {
                return array_map(
                    fn (string $key): array => ['key' => $key, 'label' => self::label($dimension, $key), 'value' => $values[$key] ?? (self::isAdditive($metric) ? 0 : null)],
                    self::timeKeys($dimension, $period),
                );
            }

            uasort($values, fn (float|int|null $a, float|int|null $b): int => ($b ?? 0) <=> ($a ?? 0));

            // Perguntas de escolha seguem a ordem das opções no formulário (faixas de
            // valor, por exemplo, só fazem sentido em ordem).
            if ($dimension === ReportDimension::Answer) {
                $order = array_flip(self::questionOptions((string) $answerKey));
                uksort($values, fn (int|string $a, int|string $b): int => ($order[$a] ?? PHP_INT_MAX) <=> ($order[$b] ?? PHP_INT_MAX));
            }

            $rows = [];

            foreach ($values as $key => $value) {
                $rows[] = ['key' => (string) $key, 'label' => self::label($dimension, (string) $key), 'value' => $value];
            }

            // Quem viu várias páginas contaria várias vezes em "Demais".
            $canSum = self::isAdditive($metric) && ! ($metric === ReportMetric::Visitors && $dimension === ReportDimension::Page);

            if ($limit > 0 && count($rows) > $limit && $canSum) {
                $rest = array_sum(array_map(fn (array $row): float|int => $row['value'] ?? 0, array_slice($rows, $limit)));
                $rows = [...array_slice($rows, 0, $limit), ['key' => self::OTHER.'_rest', 'label' => Value::string(__('reports.others')), 'value' => $rest]];
            } elseif ($limit > 0) {
                $rows = array_slice($rows, 0, $limit);
            }

            return $rows;
        });
    }

    /**
     * Medida cruzada por duas divisões (ex.: dia da semana × hora). Só medidas de
     * contagem ou soma.
     *
     * @param  Filters  $filters
     * @return array<string, array<string, float|int>>
     */
    public static function matrix(ReportMetric $metric, ReportDimension $rows, ReportDimension $columns, Period $period, array $filters = []): array
    {
        $table = $metric->table();
        $rowExpression = $rows->expression($table);
        $columnExpression = $columns->expression($table);

        if ($rowExpression === null || $columnExpression === null || ! self::isAdditive($metric)) {
            return [];
        }

        return self::remember(['matrix', $metric->value, $rows->value, $columns->value, $period->key(), $filters], function () use ($metric, $table, $rowExpression, $columnExpression, $period, $filters): array {
            $matrix = [];

            foreach (self::base($table, $period, $filters)->select(new Expression("{$rowExpression} as r, {$columnExpression} as c, ".self::aggregate($metric).' as v'))->groupByRaw('r, c')->get() as $row) {
                $matrix[Value::string($row->r ?? '')][Value::string($row->c ?? '')] = self::number($row->v ?? null) ?? 0;
            }

            return $matrix;
        });
    }

    /**
     * Consulta base de uma tabela no período, com os filtros que ela aceita.
     *
     * @param  Filters  $filters
     */
    public static function base(string $table, Period $period, array $filters = []): Builder
    {
        return self::applyFilters(DB::table($table)->whereBetween('created_at', [$period->from, $period->until]), $table, $filters, $period);
    }

    /**
     * Se uma tabela tem a coluna de um filtro. Só pedidos têm respostas.
     */
    public static function accepts(string $table, string $filter): bool
    {
        return isset(self::FILTER_COLUMNS[$table][$filter]) || ($table === ReportMetric::SUBMISSIONS && str_starts_with($filter, ReportFilters::ANSWER));
    }

    /**
     * @param  Filters  $filters
     */
    public static function applyFilters(Builder $query, string $table, array $filters, Period $period): Builder
    {
        foreach (self::FILTER_COLUMNS[$table] ?? [] as $key => $column) {
            $values = $filters[$key] ?? [];

            if ($values === []) {
                continue;
            }

            // A origem e a campanha ficam só na entrada da visita (as páginas seguintes são
            // "navegação interna"): o filtro vale para tudo que o visitante viu.
            if ($table === ReportMetric::VIEWS && in_array($key, ['source', 'campaign'], true)) {
                $query->whereIn('visitor', DB::table($table)->select('visitor')->whereBetween('created_at', [$period->from, $period->until])->whereIn($column, $values));

                continue;
            }

            $query->where(function (Builder $query) use ($column, $values): void {
                $named = array_values(array_filter($values, fn (string $value): bool => $value !== self::OTHER));
                $query->whereIn($column, $named);

                if (in_array(self::OTHER, $values, true)) {
                    $query->orWhereNull($column);
                }
            });
        }

        foreach ($table === ReportMetric::SUBMISSIONS ? $filters : [] as $key => $values) {
            if (! str_starts_with($key, ReportFilters::ANSWER) || $values === []) {
                continue;
            }

            // Mesma codificação do cast do Eloquent: o MariaDB compara os acentos
            // escapados (\u00e9) literalmente.
            $query->where(function (Builder $query) use ($key, $values): void {
                foreach ($values as $value) {
                    $query->orWhereRaw('JSON_CONTAINS(data, ?)', [(string) json_encode(['key' => substr($key, strlen(ReportFilters::ANSWER)), 'value' => $value])]);
                }
            });
        }

        return $query;
    }

    /**
     * Variação entre dois valores (0,25 = +25%), ou null sem base de comparação.
     */
    public static function change(float|int|null $current, float|int|null $previous): ?float
    {
        if ($current === null || $previous === null || (float) $previous === 0.0) {
            return null;
        }

        return ($current - $previous) / $previous;
    }

    public static function ratio(float|int|null $part, float|int|null $whole): ?float
    {
        return $part === null || $whole === null || (float) $whole === 0.0 ? null : $part / $whole;
    }

    /**
     * Mediana de uma lista de números (minutos de resposta viram horas).
     *
     * @param  array<mixed>  $minutes
     */
    public static function median(array $minutes): ?float
    {
        $values = array_map(fn (mixed $value): float => (float) Value::string($value), $minutes);
        sort($values);
        $count = count($values);

        if ($count === 0) {
            return null;
        }

        $middle = intdiv($count, 2);
        $median = $count % 2 === 1 ? $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;

        return round($median / 60, 1);
    }

    /**
     * Minutos entre a chegada e a primeira resposta das respostas do período.
     *
     * @param  Filters  $filters
     * @param  literal-string|null  $groupExpression
     * @return Collection<int, \stdClass>
     */
    public static function responseMinutes(Period $period, array $filters = [], ?string $groupExpression = null): Collection
    {
        return self::base(ReportMetric::SUBMISSIONS, $period, $filters)
            ->whereNotNull('contacted_at')
            ->select(new Expression('TIMESTAMPDIFF(MINUTE, created_at, contacted_at) as minutes'.($groupExpression === null ? '' : ", {$groupExpression} as k")))
            ->get();
    }

    /**
     * Rótulo legível de uma chave da divisão.
     */
    public static function label(ReportDimension $dimension, string $key): string
    {
        if ($key === '' || $key === self::OTHER) {
            return Value::string(__($dimension === ReportDimension::Category ? 'submissions.fields.other_category' : 'reports.none'));
        }

        return match ($dimension) {
            ReportDimension::Day, ReportDimension::Week => Carbon::parse($key)->format('d/m'),
            ReportDimension::Month => Carbon::parse($key.'-01')->translatedFormat('M/y'),
            ReportDimension::Weekday => Value::string(__("reports.weekdays.{$key}")),
            ReportDimension::Hour => sprintf('%02dh', (int) $key),
            ReportDimension::Source => TrafficSource::tryFrom($key)?->getLabel() ?? $key,
            ReportDimension::Device => DeviceType::tryFrom($key)?->getLabel() ?? $key,
            ReportDimension::Status => SubmissionStatus::tryFrom($key)?->getLabel() ?? $key,
            ReportDimension::Reason => BlockReason::tryFrom($key)?->getLabel() ?? $key,
            ReportDimension::Form => Value::string(Form::withTrashed()->whereKey((int) $key)->value('name') ?? $key),
            default => $key,
        };
    }

    /**
     * Medidas que podem ser somadas entre grupos (contagens e somas).
     */
    public static function isAdditive(ReportMetric $metric): bool
    {
        return in_array($metric, [ReportMetric::Visitors, ReportMetric::PageViews, ReportMetric::Submissions, ReportMetric::Qualified, ReportMetric::Closed, ReportMetric::ClosedValue, ReportMetric::Blocked], true);
    }

    /**
     * @param  Filters  $filters
     * @return array<string, float|int|null>
     */
    private static function groupedValues(ReportMetric $metric, ReportDimension $dimension, Period $period, array $filters): array
    {
        if ($metric === ReportMetric::Conversion) {
            $submissions = self::groupedValues(ReportMetric::Submissions, $dimension, $period, $filters);
            $visitors = self::groupedValues(ReportMetric::Visitors, $dimension, $period, $filters);
            $values = [];

            foreach ($visitors as $key => $count) {
                $values[$key] = self::ratio($submissions[$key] ?? 0, $count);
            }

            return $values;
        }

        $expression = $dimension->expression($metric->table()) ?? 'NULL';

        if ($metric === ReportMetric::FirstResponse) {
            /** @var array<string, ?float> $medians */
            $medians = self::responseMinutes($period, $filters, $expression)
                ->groupBy(fn (\stdClass $row): string => Value::string($row->k ?? ''))
                ->map(fn ($rows): ?float => self::median($rows->pluck('minutes')->all()))
                ->all();

            return $medians;
        }

        $values = [];

        $query = self::base($metric->table(), $period, $filters);

        // "Navegação interna" não é uma origem: a visita já estava no site.
        if ($dimension === ReportDimension::Source && $metric->table() === ReportMetric::VIEWS) {
            $query->where('source', '<>', TrafficSource::Internal->value)
                ->when($filters['source'] ?? [], fn (Builder $query, array $sources): Builder => $query->whereIn('source', $sources));
        }

        foreach ($query->select(new Expression("{$expression} as k, ".self::aggregate($metric).' as v'))->groupByRaw('k')->get() as $row) {
            $values[Value::string($row->k ?? '')] = self::number($row->v ?? null);
        }

        return $values;
    }

    /**
     * Agrupa pela resposta de uma pergunta (respostas com várias escolhas contam em
     * cada uma). Calculado em PHP sobre as respostas do período. Fora a cidade, só as
     * opções dos formulários aparecem: o resto (texto digitado, opções que mudaram) vira
     * "Outras respostas", para um nome ou telefone nunca ser listado.
     *
     * @param  Filters  $filters
     * @return array<string, float|int|null>
     */
    private static function answerValues(ReportMetric $metric, Period $period, array $filters, string $answerKey): array
    {
        $isCity = in_array($answerKey, FormSubmission::CITY_KEYS, true);
        $options = [];

        foreach ($isCity ? [] : self::questionOptions($answerKey) as $option) {
            $options[mb_strtolower($option)] = $option;
        }

        if (! $isCity && $options === []) {
            return [];
        }

        $groups = [];
        $spellings = [];

        foreach (self::base(ReportMetric::SUBMISSIONS, $period, $filters)->select(['data', 'status', 'project_value', 'created_at', 'contacted_at'])->get() as $row) {
            $data = json_decode(Value::string($row->data ?? '[]'), true);

            foreach (is_array($data) ? $data : [] as $answer) {
                if (! is_array($answer) || ($answer['key'] ?? null) !== $answerKey) {
                    continue;
                }

                // Respostas digitadas: "campinas " e "Campinas" são a mesma.
                foreach ((array) ($answer['value'] ?? []) as $value) {
                    $text = trim(Value::string($value));

                    if ($text !== '') {
                        $text = $isCity ? $text : ($options[mb_strtolower($text)] ?? Value::string(__('reports.other_answers')));
                        $group = mb_strtolower($text);
                        $groups[$group][spl_object_id($row)] = $row;
                        $spellings[$group][$text] = ($spellings[$group][$text] ?? 0) + 1;
                    }
                }
            }
        }

        $values = [];

        foreach ($groups as $group => $rows) {
            arsort($spellings[$group]);
            $values[(string) array_key_first($spellings[$group])] = self::valueOf($metric, array_values($rows));
        }

        return $values;
    }

    /**
     * Opções de uma pergunta de escolha, na ordem dos formulários (inclusive os
     * excluídos, que ainda têm respostas). Vazio para perguntas de texto.
     *
     * @return list<string>
     */
    public static function questionOptions(string $key): array
    {
        return array_values(array_unique(array_merge(...self::optionsByForm($key))));
    }

    /**
     * Se a mesma pergunta tem opções diferentes de um formulário para outro: as
     * respostas de tipos de pedido diferentes não podem ser comparadas entre si.
     */
    public static function hasMixedOptions(string $key): bool
    {
        return count(array_unique(array_map(fn (array $options): string => implode('|', $options), self::optionsByForm($key)))) > 1;
    }

    /**
     * Rótulo atual de uma pergunta (o do formulário mais recente que a tem).
     */
    public static function questionLabel(string $key): string
    {
        foreach (self::questionFields($key) as $field) {
            return Value::string($field['label'] ?? null, $key);
        }

        return $key;
    }

    /**
     * Tipo de pedido com mais respostas a uma pergunta no período (OTHER = sem tipo).
     *
     * @param  Filters  $filters
     */
    public static function topCategoryFor(string $key, Period $period, array $filters = []): ?string
    {
        $row = self::base(ReportMetric::SUBMISSIONS, $period, $filters)
            ->whereRaw('JSON_CONTAINS(data, ?)', [(string) json_encode(['key' => $key])])
            ->whereRaw('NOT JSON_CONTAINS(data, ?)', [(string) json_encode(['key' => $key, 'value' => null])])
            ->selectRaw('category_name, COUNT(*) as total')
            ->groupBy('category_name')
            ->orderByDesc('total')
            ->orderBy('category_name')
            ->first();

        return is_object($row) ? Value::string($row->category_name ?? self::OTHER) : null;
    }

    /**
     * Valores dos filtros em português, para dizer o que um quadro mostra.
     *
     * @param  Filters  $filters
     * @return list<string>
     */
    public static function filterLabels(array $filters): array
    {
        $labels = [];

        foreach ($filters as $key => $values) {
            $dimension = ReportDimension::tryFrom($key);

            foreach ($values as $value) {
                $labels[] = $dimension === null ? $value : self::label($dimension, $value);
            }
        }

        return $labels;
    }

    /**
     * @return list<list<string>>
     */
    private static function optionsByForm(string $key): array
    {
        $options = [];

        foreach (self::questionFields($key) as $field) {
            if (is_array($field['options'] ?? null) && $field['options'] !== []) {
                $options[] = array_values(array_map(fn (mixed $option): string => Value::string($option), $field['options']));
            }
        }

        return $options;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function questionFields(string $key): array
    {
        $fields = [];

        foreach (ReportFilters::forms() as $form) {
            foreach ($form->fields() as $field) {
                if (($field['key'] ?? null) === $key) {
                    $fields[] = $field;
                }
            }
        }

        return $fields;
    }

    /**
     * Calcula uma medida de respostas sobre linhas já carregadas.
     *
     * @param  list<\stdClass>  $rows
     */
    private static function valueOf(ReportMetric $metric, array $rows): float|int|null
    {
        $status = fn (\stdClass $row): string => Value::string($row->status ?? '');
        $closed = array_values(array_filter($rows, fn (\stdClass $row): bool => $status($row) === 'closed'));
        $values = array_values(array_filter(array_map(fn (\stdClass $row): ?int => is_numeric($row->project_value ?? null) ? (int) $row->project_value : null, $closed), fn (?int $value): bool => $value !== null));
        $finished = count(array_filter($rows, fn (\stdClass $row): bool => in_array($status($row), ['closed', 'discarded'], true)));

        return match ($metric) {
            ReportMetric::Submissions => count($rows),
            ReportMetric::Qualified => count(array_filter($rows, fn (\stdClass $row): bool => in_array($status($row), ['qualified', 'closed'], true))),
            ReportMetric::Closed => count($closed),
            ReportMetric::ClosedValue => array_sum($values) / 100,
            ReportMetric::AverageTicket => $values === [] ? null : array_sum($values) / count($values) / 100,
            ReportMetric::CloseRate => self::ratio(count($closed), $finished),
            ReportMetric::FirstResponse => self::median(array_values(array_filter(array_map(
                fn (\stdClass $row): ?float => $row->contacted_at === null ? null : (float) Carbon::parse(Value::string($row->created_at))->diffInMinutes(Carbon::parse(Value::string($row->contacted_at)), true),
                $rows,
            ), fn (?float $minutes): bool => $minutes !== null))),
            default => null,
        };
    }

    /**
     * @return literal-string
     */
    private static function aggregate(ReportMetric $metric): string
    {
        return match ($metric) {
            ReportMetric::Visitors => 'COUNT(DISTINCT visitor)',
            ReportMetric::Qualified => "SUM(status IN ('qualified', 'closed'))",
            ReportMetric::Closed => "SUM(status = 'closed')",
            ReportMetric::ClosedValue => "COALESCE(SUM(CASE WHEN status = 'closed' THEN project_value END), 0) / 100",
            ReportMetric::AverageTicket => "AVG(CASE WHEN status = 'closed' THEN project_value END) / 100",
            ReportMetric::CloseRate => "SUM(status = 'closed') / NULLIF(SUM(status IN ('closed', 'discarded')), 0)",
            default => 'COUNT(*)',
        };
    }

    /**
     * Chaves de todos os intervalos de tempo do período, para preencher com zero.
     *
     * @return list<string>
     */
    private static function timeKeys(ReportDimension $dimension, Period $period): array
    {
        $keys = [];

        if ($dimension === ReportDimension::Weekday) {
            return array_map('strval', range(0, 6));
        }

        if ($dimension === ReportDimension::Hour) {
            return array_map('strval', range(0, 23));
        }

        [$cursor, $step, $format] = match ($dimension) {
            ReportDimension::Week => [$period->from->copy()->startOfWeek(Carbon::MONDAY), 'addWeek', 'Y-m-d'],
            ReportDimension::Month => [$period->from->copy()->startOfMonth(), 'addMonth', 'Y-m'],
            default => [$period->from->copy()->startOfDay(), 'addDay', 'Y-m-d'],
        };

        while ($cursor->lte($period->until)) {
            $keys[] = $cursor->format($format);
            $cursor->{$step}();
        }

        return $keys;
    }

    private static function number(mixed $value): float|int|null
    {
        if (! is_numeric($value)) {
            return null;
        }

        return str_contains((string) $value, '.') ? (float) $value : (int) $value;
    }

    /**
     * @template T
     *
     * @param  array<mixed>  $key
     * @param  \Closure(): T  $callback
     * @return T
     */
    private static function remember(array $key, \Closure $callback): mixed
    {
        return Cache::remember('reports:'.hash('sha256', json_encode($key, JSON_THROW_ON_ERROR)), self::CACHE_SECONDS, $callback);
    }
}
