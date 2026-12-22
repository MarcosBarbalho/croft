<?php

namespace App\Support;

/**
 * Conversões seguras de valores sem tipo (dados de formulário, JSON, config).
 */
final class Value
{
    /**
     * O valor, se for texto (ou número); senão o padrão. Nunca converte arrays ou objetos.
     */
    public static function string(mixed $value, string $default = ''): string
    {
        return match (true) {
            is_string($value) => $value,
            is_int($value), is_float($value) => (string) $value,
            default => $default,
        };
    }

    /**
     * O valor como inteiro, se for número (ou texto numérico); senão o padrão.
     */
    public static function int(mixed $value, int $default = 0): int
    {
        return is_numeric($value) ? (int) $value : $default;
    }

    public static function nullableString(mixed $value): ?string
    {
        $string = self::string($value);

        return $string === '' ? null : $string;
    }

    /**
     * Texto livre dividido em parágrafos (linhas em branco separam).
     *
     * @return list<string>
     */
    public static function paragraphs(mixed $value): array
    {
        $parts = preg_split('/\R\s*\R/', trim(self::string($value))) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn (string $part): bool => $part !== ''));
    }
}
