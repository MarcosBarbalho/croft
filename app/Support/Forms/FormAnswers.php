<?php

namespace App\Support\Forms;

use App\Enums\FieldType;
use App\Support\Value;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Respostas de cada tipo de pergunta: regras de validação (a partir da definição
 * feita no painel) e o valor guardado, já legível (datas em dd/mm/aaaa, números
 * com a unidade, escolhas múltiplas como lista).
 */
final class FormAnswers
{
    /** Data digitada pelo visitante e guardada na resposta. */
    public const string DATE_FORMAT = 'd/m/Y';

    /** Anos oferecidos no campo de mês e ano, a partir do ano atual. */
    public const int YEARS_BACK = 50;

    public const int YEARS_AHEAD = 10;

    /**
     * Regras da resposta e das suas partes (faixa, mês e ano, opções marcadas).
     *
     * @param  array<string, mixed>  $field
     * @param  string  $attribute  caminho da resposta na requisição (ex.: answers.area)
     * @return array<string, list<mixed>>
     */
    public static function rules(array $field, string $attribute): array
    {
        $type = FieldType::tryFrom(Value::string($field['type'] ?? null));
        $required = (bool) ($field['required'] ?? false);
        $presence = $required ? 'required' : 'nullable';

        $rules = match ($type) {
            FieldType::Checkbox => ['' => $required ? ['accepted'] : ['nullable', 'boolean']],
            FieldType::MultiChoice, FieldType::CheckboxList => [
                '' => [$presence, 'array', ...(is_int($field['max_choices'] ?? null) ? ['max:'.$field['max_choices']] : [])],
                '.*' => ['string', Rule::in(self::options($field))],
            ],
            FieldType::Number => ($field['range'] ?? false) ? [
                '' => ['array', self::rangeOrder()],
                '.from' => self::numberRules($field, $presence),
                '.to' => self::numberRules($field, $presence),
            ] : ['' => self::numberRules($field, $presence)],
            FieldType::Date => ($field['date_mode'] ?? 'date') === 'month' ? [
                '' => ['array', self::monthInRange(Value::string($field['date_range'] ?? 'any'))],
                '.month' => [$presence, "required_with:{$attribute}.year", 'integer', 'between:1,12'],
                '.year' => [$presence, "required_with:{$attribute}.month", 'integer', ...self::yearBounds(Value::string($field['date_range'] ?? 'any'))],
            ] : ['' => [$presence, 'date_format:'.self::DATE_FORMAT, ...match ($field['date_range'] ?? 'any') {
                'future' => ['after_or_equal:today'],
                'past' => ['before_or_equal:today'],
                default => [],
            }]],
            FieldType::Email => ['' => [$presence, 'string', 'email', 'max:255']],
            FieldType::Tel => ['' => [$presence, 'string', 'max:30', 'regex:/^[0-9\s()+.\-]{8,30}$/']],
            FieldType::Textarea => ['' => [$presence, 'string', 'max:5000']],
            FieldType::Select, FieldType::Choice => ['' => [$presence, 'string', Rule::in(self::options($field))]],
            default => ['' => [$presence, 'string', 'max:255']],
        };

        $prefixed = [];

        foreach ($rules as $suffix => $fieldRules) {
            $prefixed[$attribute.$suffix] = $fieldRules;
        }

        return $prefixed;
    }

    /**
     * Valor guardado na resposta: sim/não, lista, texto legível ou null.
     *
     * @param  array<string, mixed>  $field
     * @return bool|string|list<string>|null
     */
    public static function value(array $field, mixed $answer): bool|string|array|null
    {
        $type = FieldType::tryFrom(Value::string($field['type'] ?? null));

        return match ($type) {
            FieldType::Checkbox => filter_var($answer, FILTER_VALIDATE_BOOLEAN),
            // Na ordem das opções, não na ordem dos cliques.
            FieldType::MultiChoice, FieldType::CheckboxList => array_values(array_intersect(self::options($field), FormConditions::answerValues($field, $answer))) ?: null,
            FieldType::Number => self::numberValue($field, $answer),
            FieldType::Date => self::dateValue($field, $answer),
            default => Value::nullableString(trim(Value::string($answer))),
        };
    }

    /**
     * Anos do campo de mês e ano, conforme a restrição (futuro, passado ou qualquer).
     *
     * @return list<int>
     */
    public static function years(string $dateRange): array
    {
        $year = (int) now()->format('Y');
        $years = range(
            $dateRange === 'future' ? $year : $year - self::YEARS_BACK,
            $dateRange === 'past' ? $year : $year + self::YEARS_AHEAD,
        );

        // Futuro: do mais próximo ao mais distante; passado: do mais recente ao mais antigo.
        return $dateRange === 'future' ? $years : array_reverse($years);
    }

    /**
     * Número formatado (vírgula decimal) com a unidade.
     *
     * @param  array<string, mixed>  $field
     */
    public static function formatNumber(array $field, string $number): string
    {
        $formatted = str_replace('.', ',', $number);
        $unit = Value::nullableString($field['unit'] ?? null);

        return $unit === null ? $formatted : "{$formatted} {$unit}";
    }

    /**
     * @param  array<string, mixed>  $field
     * @return list<mixed>
     */
    private static function numberRules(array $field, string $presence): array
    {
        return [
            $presence,
            'numeric',
            ...(($field['decimals'] ?? false) ? [] : ['integer']),
            ...(is_numeric($field['min'] ?? null) ? ['min:'.$field['min']] : []),
            ...(is_numeric($field['max'] ?? null) ? ['max:'.$field['max']] : []),
        ];
    }

    /**
     * Na faixa, o valor final não pode ser menor que o inicial.
     */
    private static function rangeOrder(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $from = is_array($value) ? ($value['from'] ?? null) : null;
            $to = is_array($value) ? ($value['to'] ?? null) : null;

            if (is_numeric($from) && is_numeric($to) && +$to < +$from) {
                $fail(__('forms.public.validation.range'));
            }
        };
    }

    /**
     * Mês e ano dentro da restrição de período.
     */
    private static function monthInRange(string $dateRange): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($dateRange): void {
            $month = is_array($value) && is_numeric($value['month'] ?? null) ? (int) $value['month'] : null;
            $year = is_array($value) && is_numeric($value['year'] ?? null) ? (int) $value['year'] : null;

            if ($month === null || $year === null || $dateRange === 'any') {
                return;
            }

            $chosen = $year * 12 + $month;
            $current = (int) now()->format('Y') * 12 + (int) now()->format('n');

            if ($dateRange === 'future' && $chosen < $current) {
                $fail(__('forms.public.validation.after_or_equal'));
            }

            if ($dateRange === 'past' && $chosen > $current) {
                $fail(__('forms.public.validation.before_or_equal'));
            }
        };
    }

    /**
     * @return list<string>
     */
    private static function yearBounds(string $dateRange): array
    {
        $year = (int) now()->format('Y');
        $first = $dateRange === 'future' ? $year : $year - self::YEARS_BACK;
        $last = $dateRange === 'past' ? $year : $year + self::YEARS_AHEAD;

        return ["between:{$first},{$last}"];
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private static function numberValue(array $field, mixed $answer): ?string
    {
        if (! ($field['range'] ?? false)) {
            return is_numeric($answer) ? self::formatNumber($field, self::number($answer)) : null;
        }

        $from = is_array($answer) && is_numeric($answer['from'] ?? null) ? self::number($answer['from']) : null;
        $to = is_array($answer) && is_numeric($answer['to'] ?? null) ? self::number($answer['to']) : null;

        return match (true) {
            $from !== null && $to !== null => self::formatNumber($field, "{$from} – {$to}"),
            $from !== null => Value::string(__('forms.public.range_from', ['value' => self::formatNumber($field, $from)])),
            $to !== null => Value::string(__('forms.public.range_to', ['value' => self::formatNumber($field, $to)])),
            default => null,
        };
    }

    /**
     * Número sem zeros sobrando ("92.50" → "92.5", "250.0" → "250").
     */
    private static function number(mixed $value): string
    {
        $number = trim(Value::string($value));

        return str_contains($number, '.') ? rtrim(rtrim($number, '0'), '.') : $number;
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private static function dateValue(array $field, mixed $answer): ?string
    {
        if (($field['date_mode'] ?? 'date') === 'month') {
            $month = is_array($answer) && is_numeric($answer['month'] ?? null) ? (int) $answer['month'] : null;
            $year = is_array($answer) && is_numeric($answer['year'] ?? null) ? (int) $answer['year'] : null;

            return $month !== null && $year !== null ? sprintf('%02d/%d', $month, $year) : null;
        }

        $date = Value::nullableString($answer);

        return $date !== null && Carbon::canBeCreatedFromFormat($date, self::DATE_FORMAT) ? $date : null;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return list<string>
     */
    private static function options(array $field): array
    {
        return array_values(array_map(Value::string(...), is_array($field['options'] ?? null) ? $field['options'] : []));
    }
}
