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

    public static function nullableString(mixed $value): ?string
    {
        $string = self::string($value);

        return $string === '' ? null : $string;
    }
}
