<?php

namespace App\Filament\Pages;

use App\Enums\ReportDimension;
use App\Enums\ReportMetric;
use App\Models\DashboardPreference;
use App\Models\User;
use App\Support\Reports\Block;
use App\Support\Reports\DashboardData;
use App\Support\Reports\Period;
use App\Support\Reports\ReportFilters;
use App\Support\Reports\Reports;
use App\Support\Value;
use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * Dashboard de triagem e uso do site (página inicial do painel), em abas prontas. Cada usuário
 * filtra, organiza e monta os quadros da visão geral (DashboardPreference).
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
     * Descarta o que veio inválido na URL (inclusive bytes que não formam texto, que o
     * Livewire não consegue devolver ao navegador).
     */
    public function mount(): void
    {
        $this->filters = $this->activeFilters();
        $this->setTab($this->tab);
        $this->setPeriod($this->period);

        foreach (['from', 'until'] as $date) {
            $this->{$date} = mb_check_encoding((string) $this->{$date}, 'UTF-8') ? $this->{$date} : null;
        }
    }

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

    /** Modo Personalizar da visão geral. */
    public bool $editing = false;

    /**
     * Quadro em montagem: id (null = novo), metric, split (divisão ou
     * "answer:<pergunta>"), format, title e filters. Vem do navegador: use sempre
     * draftBlock().
     *
     * @var array<mixed>|null
     */
    public ?array $draft = null;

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

    public function applySearch(string $name): void
    {
        $this->filters = array_column($this->preference()->savedSearches(), 'filters', 'name')[$name] ?? $this->filters;
    }

    public function deleteSearch(string $name): void
    {
        $preference = $this->preference();
        $preference->searches = array_values(array_filter($preference->savedSearches(), fn (array $search): bool => $search['name'] !== $name));
        $preference->save();
    }

    /**
     * Nova ordem dos quadros visíveis, vinda do arrastar. Ids desconhecidos são
     * ignorados e os que faltam (escondidos) ficam no fim.
     *
     * @param  array<mixed>  $ids
     */
    public function reorder(array $ids): void
    {
        $blocks = array_column($this->preference()->blockList(), null, 'id');
        $ordered = [];

        foreach ($ids as $id) {
            if (is_string($id) && isset($blocks[$id])) {
                $ordered[$id] = $blocks[$id];
            }
        }

        $this->preference()->saveBlocks(array_values([...$ordered, ...array_diff_key($blocks, $ordered)]));
    }

    public function moveBlock(string $id, int $step): void
    {
        $ids = array_column($this->visibleBlocks(), 'id');
        $from = array_search($id, $ids, true);
        $to = $from === false ? null : $from + ($step <=> 0);

        if ($from === false || ! isset($ids[$to])) {
            return;
        }

        [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
        $this->reorder($ids);
    }

    public function resizeBlock(string $id, int $size): void
    {
        if (in_array($size, Block::SIZES, true)) {
            $this->changeBlock($id, fn (Block $block): Block => $block->with(size: $size));
        }
    }

    public function toggleBlock(string $id): void
    {
        $this->changeBlock($id, fn (Block $block): Block => $block->with(hidden: ! $block->hidden));
    }

    /**
     * Volta aos quadros padrão. As buscas salvas ficam.
     */
    public function resetBlocks(): void
    {
        $preference = $this->preference();
        $preference->blocks = null;
        $preference->save();
        $this->draft = null;
    }

    public function newBlock(): void
    {
        $this->draft = ['id' => null, 'metric' => ReportMetric::Submissions->value, 'split' => ReportDimension::Source->value, 'format' => 'bars', 'title' => '', 'filters' => []];
        $this->resetErrorBag();
    }

    public function editBlock(string $id): void
    {
        $block = $this->findBlock($id);

        if ($block === null || $block->view !== null) {
            return;
        }

        $this->draft = [
            'id' => $id,
            'metric' => $block->metric?->value,
            'split' => $block->answerKey === null ? $block->dimension?->value : ReportFilters::ANSWER.$block->answerKey,
            'format' => $block->format,
            'title' => $block->title ?? '',
            'filters' => $block->filters,
        ];
        $this->resetErrorBag();
    }

    /**
     * Trocar a medida pode invalidar a divisão: volta para a primeira que ela aceita.
     */
    public function updatedDraft(): void
    {
        if ($this->draft === null) {
            return;
        }

        $splits = $this->splits();

        if (! array_key_exists(Value::string($this->draft['split'] ?? null), $splits)) {
            $this->draft['split'] = array_key_first($splits);
        }
    }

    public function toggleDraftFilter(string $key, string $value): void
    {
        if ($this->draft !== null) {
            $this->draft['filters'] = ReportFilters::toggle(ReportFilters::sanitize($this->draft['filters'] ?? null), $key, $value);
        }
    }

    public function saveBlock(): void
    {
        $block = $this->draftBlock();

        if ($block === null) {
            return;
        }

        $preference = $this->preference();
        $blocks = $preference->blockList();
        $index = array_search($block->id, array_column($blocks, 'id'), true);

        if ($index !== false) {
            $blocks[$index] = $block;
        } elseif (count(array_filter($blocks, fn (Block $block): bool => $block->isCustom())) >= DashboardPreference::MAX_CUSTOM_BLOCKS) {
            $this->addError('block', Value::string(__('reports.builder.limit', ['max' => DashboardPreference::MAX_CUSTOM_BLOCKS])));

            return;
        } else {
            array_unshift($blocks, $block);
        }

        $preference->saveBlocks(array_values($blocks));
        $this->draft = null;
    }

    public function deleteBlock(string $id): void
    {
        $this->preference()->saveBlocks(array_values(array_filter(
            $this->preference()->blockList(),
            fn (Block $block): bool => $block->id !== $id || ! $block->isCustom(),
        )));

        if (($this->draft['id'] ?? null) === $id) {
            $this->draft = null;
        }
    }

    /**
     * O quadro em montagem, validado, ou null se a combinação não for possível.
     */
    private function draftBlock(): ?Block
    {
        if ($this->draft === null) {
            return null;
        }

        $current = $this->findBlock(Value::string($this->draft['id'] ?? null));
        $current = $current?->view === null ? $current : null;
        $split = Value::string($this->draft['split'] ?? null);
        $isAnswer = str_starts_with($split, ReportFilters::ANSWER);

        // Só as divisões oferecidas: uma pergunta aberta (nome, telefone) nunca entra.
        if (($this->draft['format'] ?? null) !== 'number' && ! array_key_exists($split, $this->splits())) {
            return null;
        }

        return Block::fromArray([
            ...$this->draft,
            'id' => $current->id ?? 'c_'.Str::lower(Str::random(8)),
            'size' => $current->size ?? 6,
            'hidden' => false,
            'dimension' => $isAnswer ? ReportDimension::Answer->value : $split,
            'answerKey' => $isAnswer ? substr($split, strlen(ReportFilters::ANSWER)) : null,
        ]);
    }

    private function draftMetric(): ReportMetric
    {
        return ReportMetric::tryFrom(Value::string($this->draft['metric'] ?? null)) ?? ReportMetric::Submissions;
    }

    /**
     * Divisões que a medida em montagem aceita. A pergunta atual do quadro continua na
     * lista mesmo que não exista mais, para o cliente ver o que precisa trocar.
     *
     * @return array<string, string>
     */
    private function splits(): array
    {
        $metric = $this->draftMetric();
        $splits = [];

        foreach (ReportDimension::cases() as $dimension) {
            if ($dimension !== ReportDimension::Answer && $dimension->supports($metric)) {
                $splits[$dimension->value] = $dimension->getLabel();
            }
        }

        if (ReportDimension::Answer->supports($metric)) {
            $questions = ReportFilters::questions();
            $current = $this->findBlock(Value::string($this->draft['id'] ?? null))?->answerKey;

            foreach ($current === null ? $questions : $questions + [$current => $current] as $key => $label) {
                $splits[ReportFilters::ANSWER.$key] = Value::string(__('reports.builder.answer', ['question' => $label]));
            }
        }

        return $splits;
    }

    private function findBlock(string $id): ?Block
    {
        return array_column($this->preference()->blockList(), null, 'id')[$id] ?? null;
    }

    /**
     * @param  callable(Block): Block  $change
     */
    private function changeBlock(string $id, callable $change): void
    {
        $preference = $this->preference();
        $preference->saveBlocks(array_map(fn (Block $block): Block => $block->id === $id ? $change($block) : $block, $preference->blockList()));
    }

    /**
     * @return list<Block>
     */
    private function visibleBlocks(): array
    {
        return array_values(array_filter($this->preference()->blockList(), fn (Block $block): bool => ! $block->hidden));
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
                default => $data->overview($this->visibleBlocks()),
            },
            ...($isOverview && $this->editing ? $this->editorData($data) : []),
        ];
    }

    /**
     * Dados do modo Personalizar: quadros escondidos e o quadro em montagem.
     *
     * @return array<string, mixed>
     */
    private function editorData(DashboardData $data): array
    {
        $hidden = array_values(array_filter($this->preference()->blockList(), fn (Block $block): bool => $block->hidden));

        if ($this->draft === null) {
            return ['hiddenBlocks' => $hidden];
        }

        $block = $this->draftBlock();
        $table = $this->draftMetric()->table();

        return [
            'hiddenBlocks' => $hidden,
            'draftBlock' => $block,
            'draftData' => $block === null ? [] : $data->block($block),
            'draftFilters' => $block->filters ?? [],
            'draftOptions' => array_filter(ReportFilters::options(), fn (string $key): bool => Reports::accepts($table, $key), ARRAY_FILTER_USE_KEY),
            'splits' => $this->splits(),
        ];
    }
}
