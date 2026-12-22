<?php

namespace App\Support\Forms;

use App\Enums\FieldType;
use App\Support\Value;
use Illuminate\Support\Str;

/**
 * Estrutura dos formulários: grupos com campos. Garante chaves únicas e estáveis
 * (geradas do rótulo só na criação do campo) e opções só nos tipos de escolha.
 * O "tipo do pedido" é a categoria do Contato, não uma pergunta.
 */
final class FormFields
{
    /**
     * @param  array<mixed>  $groups
     * @return list<array{title: ?string, fields: list<array<string, mixed>>}>
     */
    public static function normalize(array $groups): array
    {
        $usedKeys = [];
        $normalized = [];

        foreach ($groups as $group) {
            if (! is_array($group)) {
                continue;
            }

            $fields = [];

            foreach (is_array($group['fields'] ?? null) ? $group['fields'] : [] as $field) {
                $type = is_array($field) ? FieldType::tryFrom(Value::string($field['type'] ?? null)) : null;
                $label = is_array($field) ? trim(Value::string($field['label'] ?? null)) : '';

                if ($type === null || $label === '') {
                    continue;
                }

                $key = self::uniqueKey(Value::string($field['key'] ?? null) ?: $label, $usedKeys);

                $fields[] = [
                    'key' => $key,
                    'label' => $label,
                    'type' => $type->value,
                    'required' => (bool) ($field['required'] ?? false),
                    'placeholder' => Value::nullableString($field['placeholder'] ?? null),
                    'options' => $type->hasOptions() ? self::options($field['options'] ?? []) : [],
                    'half' => (bool) ($field['half'] ?? false),
                ];
            }

            $normalized[] = ['title' => Value::nullableString($group['title'] ?? null), 'fields' => $fields];
        }

        return $normalized;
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
}
