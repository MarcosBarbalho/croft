<?php

namespace App\Support\Reports;

use App\Enums\ReportDimension;
use Illuminate\Support\Carbon;

/**
 * Intervalo de datas de um relatório (dias inteiros, no fuso do site) e o período
 * anterior de mesma duração, usado nas comparações.
 */
final readonly class Period
{
    public const PRESETS = ['7d' => 7, '30d' => 30, '90d' => 90, '12m' => 365];

    public const DEFAULT = '30d';

    public function __construct(public Carbon $from, public Carbon $until) {}

    /** Início mais antigo aceito, em anos: uma data absurda na URL geraria milhares de meses. */
    private const MAX_YEARS = 10;

    /**
     * Período a partir de um atalho ("30d") ou de datas escolhidas (Y-m-d). As datas
     * vêm da URL: se alguma for inválida, vale o período padrão.
     */
    public static function resolve(string $preset, ?string $from = null, ?string $until = null): self
    {
        if ($preset === 'custom' && self::isDate($from) && self::isDate($until)) {
            $start = Carbon::parse($from)->startOfDay();
            $end = Carbon::parse($until)->endOfDay();

            if ($start->gt($end)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }

            $oldest = now()->subYears(self::MAX_YEARS)->startOfDay();
            $today = now();
            $limit = fn (Carbon $date): Carbon => match (true) {
                $date->lt($oldest) => $oldest->copy(),
                $date->gt($today) => $today->copy(),
                default => $date,
            };

            return new self($limit($start)->startOfDay(), $limit($end)->endOfDay());
        }

        $days = self::PRESETS[$preset] ?? self::PRESETS[self::DEFAULT];

        return new self(now()->subDays($days - 1)->startOfDay(), now()->endOfDay());
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->until, true) + 1;
    }

    public function previous(): self
    {
        $days = $this->days();

        return new self($this->from->copy()->subDays($days), $this->from->copy()->subSecond());
    }

    /**
     * Agrupamento de tempo que cabe bem no período: dias até um mês, semanas até
     * quatro meses, meses acima disso.
     */
    public function granularity(): ReportDimension
    {
        return match (true) {
            $this->days() <= 31 => ReportDimension::Day,
            $this->days() <= 120 => ReportDimension::Week,
            default => ReportDimension::Month,
        };
    }

    public function key(): string
    {
        return $this->from->toDateString().'_'.$this->until->toDateString();
    }

    private static function isDate(?string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $date, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
