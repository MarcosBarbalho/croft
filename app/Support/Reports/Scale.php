<?php

namespace App\Support\Reports;

/**
 * Escala "redonda" para o eixo dos gráficos (0, 10, 20, 30…).
 */
final class Scale
{
    /**
     * Topo do eixo e passo entre as linhas de grade, para cerca de quatro linhas.
     *
     * @return array{0: float, 1: float}
     */
    public static function nice(float|int $max, int $lines = 4): array
    {
        if ($max <= 0) {
            return [1.0, 0.25];
        }

        $raw = $max / $lines;
        $magnitude = 10 ** floor(log10($raw));
        $step = match (true) {
            $raw / $magnitude <= 1 => 1,
            $raw / $magnitude <= 2 => 2,
            $raw / $magnitude <= 2.5 => 2.5,
            $raw / $magnitude <= 5 => 5,
            default => 10,
        } * $magnitude;

        return [ceil($max / $step) * $step, $step];
    }
}
