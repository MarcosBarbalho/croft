<?php

namespace App\Support\Theme;

/**
 * Operações com cores hexadecimais: normalização, mistura e contraste (WCAG 2.1).
 */
final class Color
{
    private const string FALLBACK = '#000000';

    /**
     * Garante o formato #rrggbb. Qualquer outro valor vira preto, então nada além de
     * uma cor válida chega ao CSS.
     */
    public static function normalize(?string $hex): string
    {
        $hex = strtolower(trim((string) $hex));

        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $hex, $m)) {
            return "#{$m[1]}{$m[1]}{$m[2]}{$m[2]}{$m[3]}{$m[3]}";
        }

        return preg_match('/^#[0-9a-f]{6}$/', $hex) ? $hex : self::FALLBACK;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    public static function rgb(string $hex): array
    {
        $hex = self::normalize($hex);

        return [(int) hexdec(substr($hex, 1, 2)), (int) hexdec(substr($hex, 3, 2)), (int) hexdec(substr($hex, 5, 2))];
    }

    /**
     * Mistura $from com $to na proporção $amount (0 = só $from, 1 = só $to).
     */
    public static function mix(string $from, string $to, float $amount): string
    {
        $a = self::rgb($from);
        $b = self::rgb($to);
        $channels = array_map(
            fn (int $x, int $y): string => str_pad(dechex((int) round($x + ($y - $x) * $amount)), 2, '0', STR_PAD_LEFT),
            $a,
            $b,
        );

        return '#'.implode('', $channels);
    }

    public static function withAlpha(string $hex, float $alpha): string
    {
        [$r, $g, $b] = self::rgb($hex);

        return "rgb({$r} {$g} {$b} / {$alpha})";
    }

    public static function luminance(string $hex): float
    {
        $linear = array_map(function (int $channel): float {
            $value = $channel / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }

    /**
     * Razão de contraste entre duas cores (de 1 a 21). O mínimo recomendado para
     * texto é 4,5.
     */
    public static function contrast(string $a, string $b): float
    {
        $values = [self::luminance($a), self::luminance($b)];

        return (max($values) + 0.05) / (min($values) + 0.05);
    }

    public static function isDark(string $hex): bool
    {
        return self::luminance($hex) < 0.18;
    }
}
