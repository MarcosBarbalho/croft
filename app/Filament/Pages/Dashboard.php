<?php

namespace App\Filament\Pages;

use App\Support\Reports\DashboardData;
use App\Support\Reports\Period;
use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/**
 * Dashboard de triagem e uso do site (página inicial do painel), em abas prontas.
 * Dono e Suporte veem tudo; o período padrão é de 30 dias.
 */
class Dashboard extends BaseDashboard
{
    public const TABS = ['overview', 'traffic', 'pipeline'];

    protected string $view = 'filament.pages.dashboard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    #[Url]
    public string $tab = 'overview';

    #[Url]
    public string $period = Period::DEFAULT;

    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $until = null;

    /**
     * O dashboard usa a tela toda: os quadros se distribuem em 12 colunas.
     */
    public function getMaxContentWidth(): Width
    {
        return Width::Full;
    }

    public static function getNavigationGroup(): string
    {
        return __('forms.navigation_group');
    }

    public function getTitle(): string
    {
        return __('reports.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('reports.title');
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, self::TABS, true) ? $tab : 'overview';
    }

    public function setPeriod(string $period): void
    {
        $this->period = array_key_exists($period, Period::PRESETS) || $period === 'custom' ? $period : Period::DEFAULT;

        if ($this->period === 'custom' && ($this->from === null || $this->until === null)) {
            $this->from = now()->subDays(29)->toDateString();
            $this->until = now()->toDateString();
        }
    }

    public function currentPeriod(): Period
    {
        return Period::resolve($this->period, $this->from, $this->until);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $tab = in_array($this->tab, self::TABS, true) ? $this->tab : 'overview';
        $period = $this->currentPeriod();
        $data = new DashboardData($period);

        return [
            'activeTab' => $tab,
            'range' => $period,
            'data' => match ($tab) {
                'traffic' => $data->traffic(),
                'pipeline' => $data->pipeline(),
                default => $data->overview(),
            },
        ];
    }
}
