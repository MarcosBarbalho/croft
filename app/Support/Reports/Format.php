<?php

namespace App\Support\Reports;

use App\Enums\ReportMetric;
use App\Support\Value;

/**
 * Números do dashboard em português: contagens com ponto de milhar, porcentagens com
 * vírgula, reais abreviados (R$ 1,3 mi) e horas.
 */
final class Format
{
    public static function value(float|int|null $value, string $format): string
    {
        if ($value === null) {
            return '—';
        }

        return match ($format) {
            'percent' => self::percent($value),
            'money' => self::money($value),
            'hours' => self::hours($value),
            default => number_format($value, 0, ',', '.'),
        };
    }

    public static function metric(ReportMetric $metric, float|int|null $value): string
    {
        return self::value($value, $metric->format());
    }

    public static function percent(float|int|null $ratio): string
    {
        if ($ratio === null) {
            return '—';
        }

        $percent = $ratio * 100;

        return number_format($percent, $percent < 10 && $percent > 0 ? 1 : 0, ',', '.').'%';
    }

    /**
     * Reais abreviados: R$ 950, R$ 210 mil, R$ 1,3 mi.
     */
    public static function money(float|int $reais): string
    {
        return match (true) {
            $reais >= 1_000_000 => 'R$ '.number_format($reais / 1_000_000, 1, ',', '.').' mi',
            $reais >= 1_000 => 'R$ '.number_format($reais / 1_000, 0, ',', '.').' mil',
            default => 'R$ '.number_format($reais, 0, ',', '.'),
        };
    }

    public static function hours(float|int $hours): string
    {
        return $hours >= 48
            ? number_format($hours / 24, 1, ',', '.').' '.Value::string(__('reports.days'))
            : number_format($hours, $hours < 10 ? 1 : 0, ',', '.').' h';
    }

    /**
     * Variação com seta: "↑ 14%", "↓ 3%", ou null sem base. Acima de 999% (período
     * anterior quase vazio) o número exato não diz nada: "↑ mais de 999%".
     */
    public static function change(?float $change): ?string
    {
        if ($change === null) {
            return null;
        }

        $arrow = $change > 0 ? '↑' : ($change < 0 ? '↓' : '→');

        return $arrow.' '.($change > 9.99 ? Value::string(__('reports.over_limit')) : self::percent(abs($change)));
    }
}
