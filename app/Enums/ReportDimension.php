<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Como separar um relatório. Cada divisão vira uma expressão SQL na tabela da
 * medida; as de tempo são preenchidas com zeros para não sumir dias sem dados.
 */
enum ReportDimension: string implements HasLabel
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';
    case Weekday = 'weekday';
    case Hour = 'hour';
    case Source = 'source';
    case Campaign = 'campaign';
    case Page = 'page';
    case Category = 'category';
    case Form = 'form';
    case Status = 'status';
    case City = 'city';
    case Device = 'device';
    case Reason = 'reason';
    case Answer = 'answer';

    public function isTime(): bool
    {
        return in_array($this, [self::Day, self::Week, self::Month, self::Weekday, self::Hour], true);
    }

    /**
     * Expressão SQL da divisão na tabela, ou null se a tabela não tem esse dado.
     *
     * @return literal-string|null
     */
    public function expression(string $table): ?string
    {
        $common = match ($this) {
            self::Day => 'DATE(created_at)',
            self::Week => 'DATE(DATE_SUB(created_at, INTERVAL WEEKDAY(created_at) DAY))',
            self::Month => "DATE_FORMAT(created_at, '%Y-%m')",
            self::Weekday => 'WEEKDAY(created_at)',
            self::Hour => 'HOUR(created_at)',
            default => null,
        };

        if ($common !== null) {
            return $common;
        }

        return match ($table) {
            ReportMetric::VIEWS => match ($this) {
                self::Source => 'source',
                self::Campaign => 'utm_campaign',
                self::Page => 'path',
                self::City => 'city',
                self::Device => 'device',
                default => null,
            },
            ReportMetric::SUBMISSIONS => match ($this) {
                self::Source => 'source',
                self::Campaign => 'utm_campaign',
                self::Page => 'landing_path',
                self::Category => 'category_name',
                self::Form => 'form_id',
                self::Status => 'status',
                self::City => 'city',
                self::Device => 'device',
                default => null,
            },
            ReportMetric::BLOCKED => match ($this) {
                self::Category => 'category',
                self::Device => 'device',
                self::Reason => 'reason',
                default => null,
            },
            default => null,
        };
    }

    /**
     * Se a medida pode ser separada assim (conversão precisa da divisão nas duas tabelas).
     */
    public function supports(ReportMetric $metric): bool
    {
        if ($this === self::Answer) {
            return $metric->table() === ReportMetric::SUBMISSIONS;
        }

        if ($metric === ReportMetric::Conversion) {
            return $this->expression(ReportMetric::VIEWS) !== null && $this->expression(ReportMetric::SUBMISSIONS) !== null;
        }

        return $this->expression($metric->table()) !== null;
    }

    public function getLabel(): string
    {
        return __("reports.dimensions.{$this->value}");
    }
}
