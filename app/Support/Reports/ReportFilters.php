<?php

namespace App\Support\Reports;

use App\Enums\DeviceType;
use App\Enums\FieldType;
use App\Enums\ReportDimension;
use App\Enums\ReportMetric;
use App\Enums\TrafficSource;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Support\Value;
use Illuminate\Support\Facades\DB;

/**
 * Filtros do dashboard. É a porta de entrada do que vem da URL e das preferências
 * salvas: o que não é um filtro válido é descartado. Respostas usam a chave
 * "answer:<pergunta>", e só perguntas de escolha viram filtro (nunca nome, email,
 * telefone ou texto livre).
 *
 * @phpstan-import-type Filters from Reports
 */
final class ReportFilters
{
    public const ANSWER = 'answer:';

    private const KEYS = ['category', 'source', 'city', 'device'];

    private const MAX_VALUES = 30;

    private const CITY_OPTIONS = 30;

    /**
     * @return Filters
     */
    public static function sanitize(mixed $input): array
    {
        if (! is_array($input)) {
            return [];
        }

        $filters = [];

        foreach ($input as $key => $values) {
            if (! is_string($key) || ! is_array($values) || ! self::isAllowed($key)) {
                continue;
            }

            $valid = array_filter($values, fn (mixed $value): bool => is_string($value) && $value !== '' && mb_check_encoding($value, 'UTF-8') && mb_strlen($value) <= 255 && match ($key) {
                'source' => TrafficSource::tryFrom($value) !== null,
                'device' => DeviceType::tryFrom($value) !== null,
                default => true,
            });

            if ($valid !== []) {
                $filters[$key] = array_slice(array_values(array_unique($valid)), 0, self::MAX_VALUES);
            }
        }

        ksort($filters);

        return $filters;
    }

    /**
     * Liga ou desliga um valor de um filtro.
     *
     * @param  Filters  $filters
     * @return Filters
     */
    public static function toggle(array $filters, string $key, string $value): array
    {
        $values = $filters[$key] ?? [];
        $filters[$key] = in_array($value, $values, true) ? array_values(array_diff($values, [$value])) : [...$values, $value];

        return self::sanitize($filters);
    }

    /**
     * Filtros oferecidos na tela, com as opções de cada um.
     *
     * @return array<string, array{label: string, options: array<string, string>}>
     */
    public static function options(): array
    {
        $categories = DB::table(ReportMetric::SUBMISSIONS)->whereNotNull('category_name')->distinct()->orderBy('category_name')->pluck('category_name');
        $cities = DB::table(ReportMetric::VIEWS)->whereNotNull('city')->selectRaw('city, COUNT(*) as total')->groupBy('city')->orderByDesc('total')->limit(self::CITY_OPTIONS)->pluck('city')->sort();
        $named = function (iterable $values): array {
            $names = [];

            foreach ($values as $value) {
                $names[Value::string($value)] = Value::string($value);
            }

            return $names;
        };
        $sources = [];
        $devices = [];

        foreach (TrafficSource::cases() as $source) {
            if ($source !== TrafficSource::Internal) {
                $sources[$source->value] = $source->getLabel();
            }
        }

        foreach (DeviceType::cases() as $device) {
            $devices[$device->value] = $device->getLabel();
        }

        $options = [
            'category' => $named($categories) + (DB::table(ReportMetric::SUBMISSIONS)->whereNull('category_name')->exists() ? [Reports::OTHER => Reports::label(ReportDimension::Category, Reports::OTHER)] : []),
            'source' => $sources,
            'city' => $named($cities),
            'device' => $devices,
        ];

        foreach (self::choiceQuestions() as $key => $label) {
            $options[self::ANSWER.$key] = $named(Reports::questionOptions($key));
        }

        $filters = [];

        foreach ($options as $key => $values) {
            $filters[$key] = ['label' => self::label($key), 'options' => $values];
        }

        return $filters;
    }

    /**
     * Perguntas de escolha de todos os formulários.
     *
     * @return array<string, string> chave => rótulo
     */
    public static function choiceQuestions(): array
    {
        return self::questionsWhere(fn (?FieldType $type): bool => $type?->hasOptions() ?? false);
    }

    /**
     * Perguntas pelas quais um quadro pode ser separado: as de escolha e a de cidade.
     *
     * @return array<string, string> chave => rótulo
     */
    public static function questions(): array
    {
        return self::questionsWhere(fn (?FieldType $type, string $key): bool => ($type?->hasOptions() ?? false) || in_array($key, FormSubmission::CITY_KEYS, true));
    }

    /**
     * Pergunta aberta (nome, email, telefone, texto): não pode aparecer em relatórios.
     * Uma chave desconhecida (pergunta renomeada ou apagada) é aceita e só não traz dados.
     */
    public static function isPrivateQuestion(string $key): bool
    {
        return ! array_key_exists($key, self::questions()) && array_key_exists($key, self::questionsWhere(fn (): bool => true));
    }

    /**
     * Rótulos dos filtros que a medida não usa (visitas não têm tipo nem respostas).
     *
     * @param  Filters  $filters
     * @return list<string>
     */
    public static function ignoredBy(ReportMetric $metric, array $filters): array
    {
        $ignored = array_filter(array_keys($filters), fn (string $key): bool => ! Reports::accepts($metric->table(), $key));

        return array_values(array_map(self::label(...), $ignored));
    }

    public static function label(string $key): string
    {
        return match (true) {
            str_starts_with($key, self::ANSWER) => Reports::questionLabel(substr($key, strlen(self::ANSWER))),
            $key === 'city' => Value::string(__('reports.filters.city')),
            default => Value::string(__("reports.dimensions.{$key}")),
        };
    }

    private static function isAllowed(string $key): bool
    {
        if (! str_starts_with($key, self::ANSWER)) {
            return in_array($key, self::KEYS, true);
        }

        $question = substr($key, strlen(self::ANSWER));

        return preg_match('/^\w{1,100}$/', $question) === 1
            && ! in_array($question, FormSubmission::CITY_KEYS, true)
            && ! self::isPrivateQuestion($question);
    }

    /**
     * @param  callable(?FieldType, string): bool  $accepts
     * @return array<string, string>
     */
    private static function questionsWhere(callable $accepts): array
    {
        $questions = [];

        foreach (self::forms() as $form) {
            foreach ($form->fields() as $field) {
                $key = Value::string($field['key'] ?? null);

                if ($key !== '' && ! isset($questions[$key]) && $accepts(FieldType::tryFrom(Value::string($field['type'] ?? null)), $key)) {
                    $questions[$key] = Value::string($field['label'] ?? null, $key);
                }
            }
        }

        return $questions;
    }

    /**
     * Formulários, inclusive os excluídos (que ainda têm respostas), do mais novo para
     * o mais antigo. Lidos uma vez por requisição.
     *
     * @return iterable<Form>
     */
    public static function forms(): iterable
    {
        return once(fn (): iterable => Form::withTrashed()->latest('id')->get());
    }
}
