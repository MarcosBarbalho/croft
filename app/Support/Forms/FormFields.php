<?php

namespace App\Support\Forms;

use App\Enums\FieldType;
use App\Support\Value;
use Illuminate\Support\Str;

/**
 * Estrutura dos formulários: grupos com campos. Garante ids e chaves únicos e
 * estáveis (a chave sai do rótulo só na criação do campo), opções só nos tipos de
 * escolha, ajustes só nos tipos a que se aplicam e condições só para perguntas
 * anteriores (o que evita ciclos). O "tipo do pedido" é a categoria do Contato.
 */
final class FormFields
{
    /** Datas: restrição de período e modo (data completa ou mês e ano). */
    public const array DATE_RANGES = ['any', 'future', 'past'];

    public const array DATE_MODES = ['date', 'month'];

    /** Combinação das condições: todas ("e") ou qualquer uma ("ou"). */
    public const array MATCHES = ['all', 'any'];

    public const int MAX_CONDITIONS = 4;

    /**
     * @param  array<mixed>  $groups
     * @return list<array{title: ?string, conditions: list<array{field: string, values: list<string>}>, match: string, fields: list<array<string, mixed>>}>
     */
    public static function normalize(array $groups): array
    {
        $usedKeys = [];
        $usedIds = [];
        /** @var array<string, array<string, mixed>> $earlier campos já vistos, por id (alvos possíveis de condição) */
        $earlier = [];
        $normalized = [];

        foreach ($groups as $group) {
            if (! is_array($group)) {
                continue;
            }

            // Grupo só depende de perguntas de grupos anteriores.
            $groupConditions = self::conditions($group['conditions'] ?? null, $earlier);
            $fields = [];

            foreach (is_array($group['fields'] ?? null) ? $group['fields'] : [] as $field) {
                $type = is_array($field) ? FieldType::tryFrom(Value::string($field['type'] ?? null)) : null;
                $label = is_array($field) ? trim(Value::string($field['label'] ?? null)) : '';

                if (! is_array($field) || $type === null || $label === '') {
                    continue;
                }

                $conditions = self::conditions($field['conditions'] ?? null, $earlier);
                $options = $type->hasOptions() ? self::options($field['options'] ?? []) : [];

                $id = self::uniqueId(Value::string($field['id'] ?? null), $usedIds);
                $normalizedField = [
                    'id' => $id,
                    'key' => self::uniqueKey(Value::string($field['key'] ?? null) ?: $label, $usedKeys),
                    'label' => $label,
                    'type' => $type->value,
                    'required' => (bool) ($field['required'] ?? false),
                    'placeholder' => $type->hasPlaceholder() ? Value::nullableString($field['placeholder'] ?? null) : null,
                    'options' => $options,
                    'half' => $type->canBeHalf() && (bool) ($field['half'] ?? false),
                    ...self::settings($type, $field, $options),
                    'conditions' => $conditions,
                    'match' => self::match($field['match'] ?? null),
                ];

                $fields[] = $normalizedField;
                $earlier[$id] = $normalizedField;
            }

            $normalized[] = [
                'title' => Value::nullableString($group['title'] ?? null),
                'conditions' => $groupConditions,
                'match' => self::match($group['match'] ?? null),
                'fields' => $fields,
            ];
        }

        return $normalized;
    }

    /**
     * Id novo para um campo: estável, usado pelas condições (a chave sai do rótulo
     * só no salvamento, então não serve para campos ainda não salvos).
     */
    public static function newId(): string
    {
        return Str::lower(Str::random(10));
    }

    /**
     * @param  array<mixed>  $groups
     * @return list<array<string, mixed>>
     */
    public static function flatten(array $groups): array
    {
        $fields = [];

        foreach ($groups as $group) {
            foreach (is_array($group) && is_array($group['fields'] ?? null) ? $group['fields'] : [] as $field) {
                if (is_array($field)) {
                    /** @var array<string, mixed> $field */
                    $fields[] = $field;
                }
            }
        }

        return $fields;
    }

    /**
     * Linhas de exibição: duas perguntas de meia largura seguidas ficam lado a lado;
     * as demais ocupam a linha toda.
     *
     * @param  list<array<string, mixed>>  $fields
     * @return list<list<array<string, mixed>>>
     */
    public static function rows(array $fields): array
    {
        $rows = [];
        $pending = null;

        foreach ($fields as $field) {
            if (! ($field['half'] ?? false)) {
                if ($pending !== null) {
                    $rows[] = [$pending];
                    $pending = null;
                }

                $rows[] = [$field];

                continue;
            }

            if ($pending === null) {
                $pending = $field;

                continue;
            }

            $rows[] = [$pending, $field];
            $pending = null;
        }

        if ($pending !== null) {
            $rows[] = [$pending];
        }

        return $rows;
    }

    /**
     * @param  array<string, true>  $usedKeys
     */
    private static function uniqueKey(string $base, array &$usedKeys): string
    {
        $slug = Str::slug($base, '_') ?: 'field';
        $key = $slug;

        for ($suffix = 2; isset($usedKeys[$key]); $suffix++) {
            $key = "{$slug}_{$suffix}";
        }

        $usedKeys[$key] = true;

        return $key;
    }

    /**
     * @return list<string>
     */
    private static function options(mixed $options): array
    {
        return array_values(collect(is_array($options) ? $options : [])
            ->map(fn (mixed $option): string => trim(Value::string($option)))
            ->filter()
            ->unique()
            ->all());
    }

    /**
     * Opções próprias de cada tipo (só as que se aplicam).
     *
     * @param  array<mixed>  $field
     * @param  list<string>  $options
     * @return array<string, mixed>
     */
    private static function settings(FieldType $type, array $field, array $options): array
    {
        return match ($type) {
            FieldType::MultiChoice, FieldType::CheckboxList => [
                'max_choices' => self::maxChoices($field['max_choices'] ?? null, count($options)),
            ],
            FieldType::Number => self::numberSettings($field),
            FieldType::Date => [
                'date_mode' => in_array($field['date_mode'] ?? null, self::DATE_MODES, true) ? $field['date_mode'] : 'date',
                'date_range' => in_array($field['date_range'] ?? null, self::DATE_RANGES, true) ? $field['date_range'] : 'any',
            ],
            default => [],
        };
    }

    /**
     * Limite de opções marcadas: só faz sentido entre 1 e o total de opções - 1.
     */
    private static function maxChoices(mixed $value, int $optionsCount): ?int
    {
        $max = is_numeric($value) ? (int) $value : null;

        return $max !== null && $max >= 1 && $max < $optionsCount ? $max : null;
    }

    /**
     * @param  array<mixed>  $field
     * @return array{min: int|float|null, max: int|float|null, unit: ?string, decimals: bool, range: bool}
     */
    private static function numberSettings(array $field): array
    {
        $decimals = (bool) ($field['decimals'] ?? false);
        $min = is_numeric($field['min'] ?? null) ? +$field['min'] : null;
        $max = is_numeric($field['max'] ?? null) ? +$field['max'] : null;

        if (! $decimals) {
            $min = $min === null ? null : (int) ceil($min);
            $max = $max === null ? null : (int) floor($max);
        }

        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        return [
            'min' => $min,
            'max' => $max,
            'unit' => Value::nullableString(trim(Value::string($field['unit'] ?? null))),
            'decimals' => $decimals,
            'range' => (bool) ($field['range'] ?? false),
        ];
    }

    /**
     * Condições válidas: cada uma aponta para uma pergunta anterior que pode servir
     * de condição, com valores que existem nela. Repetidas ou vazias saem.
     *
     * @param  array<string, array<string, mixed>>  $earlier
     * @return list<array{field: string, values: list<string>}>
     */
    private static function conditions(mixed $conditions, array $earlier): array
    {
        $normalized = [];

        foreach (is_array($conditions) ? $conditions : [] as $condition) {
            $target = is_array($condition) ? ($earlier[Value::string($condition['field'] ?? null)] ?? null) : null;

            $targetId = $target === null ? '' : Value::string($target['id'] ?? null);

            if ($target === null || isset($normalized[$targetId])) {
                continue;
            }

            $allowed = FormConditions::values($target);
            $values = array_values(array_intersect($allowed, self::options($condition['values'] ?? [])));

            if ($values !== []) {
                $normalized[$targetId] = ['field' => $targetId, 'values' => $values];
            }
        }

        return array_slice(array_values($normalized), 0, self::MAX_CONDITIONS);
    }

    private static function match(mixed $value): string
    {
        return in_array($value, self::MATCHES, true) ? $value : 'all';
    }

    /**
     * @param  array<string, true>  $usedIds
     */
    private static function uniqueId(string $id, array &$usedIds): string
    {
        if (preg_match('/^[a-z0-9]{6,16}$/', $id) !== 1 || isset($usedIds[$id])) {
            do {
                $id = self::newId();
            } while (isset($usedIds[$id]));
        }

        $usedIds[$id] = true;

        return $id;
    }
}
