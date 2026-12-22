<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * O que um relatório mede. Cada medida vem de uma tabela (visitas, respostas ou
 * envios barrados); conversão cruza visitas e respostas.
 */
enum ReportMetric: string implements HasLabel
{
    case Visitors = 'visitors';
    case PageViews = 'page_views';
    case Submissions = 'submissions';
    case Conversion = 'conversion';
    case Qualified = 'qualified';
    case Closed = 'closed';
    case ClosedValue = 'closed_value';
    case AverageTicket = 'average_ticket';
    case CloseRate = 'close_rate';
    case FirstResponse = 'first_response';
    case Blocked = 'blocked';

    public const VIEWS = 'page_views';

    public const SUBMISSIONS = 'form_submissions';

    public const BLOCKED = 'blocked_submissions';

    public function table(): string
    {
        return match ($this) {
            self::Visitors, self::PageViews, self::Conversion => self::VIEWS,
            self::Blocked => self::BLOCKED,
            default => self::SUBMISSIONS,
        };
    }

    /**
     * Formato do valor: contagem, porcentagem (0–1), reais ou horas.
     */
    public function format(): string
    {
        return match ($this) {
            self::Conversion, self::CloseRate => 'percent',
            self::ClosedValue, self::AverageTicket => 'money',
            self::FirstResponse => 'hours',
            default => 'count',
        };
    }

    /**
     * Se um valor maior é melhor (para colorir a comparação com o período
     * anterior), ou null quando a variação não é boa nem ruim.
     */
    public function higherIsBetter(): ?bool
    {
        return match ($this) {
            self::FirstResponse => false,
            self::Blocked => null,
            default => true,
        };
    }

    public function getLabel(): string
    {
        return __("reports.metrics.{$this->value}");
    }

    /**
     * Explicação para o cliente, por parte: o que mostra, como é calculada, como ler.
     *
     * @return array<string, string>
     */
    public function info(): array
    {
        /** @var array<string, string> $info */
        $info = __("dashboard-info.metrics.{$this->value}");

        return $info;
    }
}
