<?php

namespace App\Filament\Pages;

use App\Models\DashboardPreference;
use App\Models\User;
use App\Support\Reports\DashboardData;
use App\Support\Reports\Period;
use App\Support\Reports\ReportFilters;
use App\Support\Value;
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
     * Filtros da visão geral. Vêm da URL: use sempre activeFilters().
     *
     * @var array<mixed>
     */
    #[Url]
    public array $filters = [];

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

    /**
     * @return array<string, list<string>>
     */
    public function activeFilters(): array
    {
        return ReportFilters::sanitize($this->filters);
    }

    public function toggleFilter(string $key, string $value): void
    {
        $this->filters = ReportFilters::toggle($this->activeFilters(), $key, $value);
    }

    public function clearFilters(): void
    {
        $this->filters = [];
    }

    /**
     * Guarda os filtros atuais com um nome. Um nome repetido substitui o anterior.
     */
    public function saveSearch(string $name): void
    {
        $name = trim($name);
        $filters = $this->activeFilters();
        $preference = $this->preference();
        $searches = $preference->savedSearches();
        $index = array_search($name, array_column($searches, 'name'), true);

        $error = match (true) {
            $filters === [] => 'empty',
            $name === '', mb_strlen($name) > DashboardPreference::MAX_NAME_LENGTH => 'name_required',
            $index === false && count($searches) >= DashboardPreference::MAX_SEARCHES => 'limit',
            default => null,
        };

        if ($error !== null) {
            $this->addError('search', Value::string(__("reports.searches.errors.{$error}", ['max' => $error === 'limit' ? DashboardPreference::MAX_SEARCHES : DashboardPreference::MAX_NAME_LENGTH])));

            return;
        }

        $searches[$index === false ? count($searches) : $index] = ['name' => $name, 'filters' => $filters];
        $preference->searches = $searches;
        $preference->save();
        $this->resetErrorBag();
    }

    public function applySearch(int $index): void
    {
        $this->filters = $this->preference()->savedSearches()[$index]['filters'] ?? $this->filters;
    }

    public function deleteSearch(int $index): void
    {
        $preference = $this->preference();
        $searches = $preference->savedSearches();
        unset($searches[$index]);
        $preference->searches = array_values($searches);
        $preference->save();
    }

    /**
     * Sempre as do usuário logado: nenhum id vem do navegador.
     */
    private function preference(): DashboardPreference
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return DashboardPreference::for($user);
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
        $isOverview = $tab === 'overview';
        $filters = $isOverview ? $this->activeFilters() : [];
        $data = new DashboardData($period, $filters);

        return [
            'activeFilters' => $filters,
            'filterOptions' => $isOverview ? ReportFilters::options() : [],
            'searches' => $isOverview ? $this->preference()->savedSearches() : [],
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
