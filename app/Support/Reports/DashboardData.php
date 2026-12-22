<?php

namespace App\Support\Reports;

use App\Enums\DeviceType;
use App\Enums\PublicationStatus;
use App\Enums\ReportDimension;
use App\Enums\ReportMetric;
use App\Enums\SubmissionStatus;
use App\Enums\TrafficSource;
use App\Models\ContactCategory;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Post;
use App\Models\Project;
use App\Settings\ContactSettings;
use App\Support\Value;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Dados das abas prontas do dashboard, montados sobre o motor (Reports). O que não
 * é "medida × divisão" (funil, efeito dos posts, formulários) fica aqui.
 *
 * @phpstan-import-type Row from Reports
 * @phpstan-import-type Filters from Reports
 *
 * @phpstan-type Kpi array{metric: ReportMetric, value: float|int|null, previous: float|int|null, change: ?float}
 */
final class DashboardData
{
    /** Tipos com cor própria nos gráficos; os outros entram em "Demais". */
    private const CATEGORY_LIMIT = 5;

    private const EXPLORE_ROUTES = ['projects.index', 'projects.show', 'posts.index', 'posts.show', 'posts.tag', 'about'];

    /** Linhas dos quadros curtos; o que passar entra em "Demais". */
    private const ROW_LIMIT = 5;

    /**
     * @param  Filters  $filters  valem só para os indicadores e quadros da visão geral
     */
    public function __construct(private Period $period, private array $filters = []) {}

    /**
     * @return Kpi
     */
    public function kpi(ReportMetric $metric): array
    {
        $value = Reports::total($metric, $this->period, $this->filters);
        $previous = Reports::total($metric, $this->period->previous(), $this->filters);

        return ['metric' => $metric, 'value' => $value, 'previous' => $previous, 'change' => Reports::change($value, $previous)];
    }

    /**
     * @param  list<Block>  $blocks  quadros visíveis, na ordem da tela
     * @return array<string, mixed>
     */
    public function overview(array $blocks): array
    {
        $granularity = $this->period->granularity();
        $series = fn (ReportMetric $metric): array => Reports::breakdown($metric, $granularity, $this->period, $this->filters);

        return [
            'attention' => Attention::items($this->period),
            'kpis' => array_map(fn (ReportMetric $metric): array => ['kpi' => $this->kpi($metric), 'series' => $metric === ReportMetric::FirstResponse ? [] : $series($metric), 'ignored' => $this->ignoredBy([$metric])], [
                ReportMetric::Visitors,
                ReportMetric::Submissions,
                ReportMetric::Conversion,
                ReportMetric::Qualified,
                ReportMetric::Closed,
                ReportMetric::FirstResponse,
            ]),
            'blocks' => array_map(fn (Block $block): array => ['block' => $block, 'data' => $this->block($block), 'ignored' => $this->ignoredBy($block->metrics())], $blocks),
        ];
    }

    /**
     * Aviso de que um filtro da tela não vale para o quadro inteiro ou para a parte
     * dele que conta visitas.
     *
     * @param  list<ReportMetric>  $metrics
     */
    private function ignoredBy(array $metrics): ?string
    {
        foreach ($metrics as $metric) {
            $filters = implode(', ', ReportFilters::ignoredBy($metric, $this->filters));

            if ($filters !== '') {
                return Value::string(__(count($metrics) > 1 || $metric === ReportMetric::Conversion ? 'reports.filters.ignored_by_visitors' : 'reports.filters.ignored', ['filters' => $filters]));
            }
        }

        return null;
    }

    /**
     * Dados de um quadro da visão geral.
     *
     * @return array<string, mixed>
     */
    public function block(Block $block): array
    {
        $granularity = $this->period->granularity();

        return match ($block->view) {
            null => $this->report($block),
            'timeline' => [
                'visitors' => Reports::breakdown(ReportMetric::Visitors, $granularity, $this->period, $this->filters),
                'submissions' => Reports::breakdown(ReportMetric::Submissions, $granularity, $this->period, $this->filters),
                'posts' => $this->publishedPosts($granularity),
            ],
            'funnel' => ['steps' => $this->funnel()],
            'categories' => ['rows' => $this->categories()],
            'sources' => ['rows' => $this->crossed(ReportDimension::Source)],
            'devices' => ['rows' => $this->crossed(ReportDimension::Device)],
            'statuses' => ['rows' => $this->statuses()],
            'projects' => ['rows' => $this->mostViewed('projects.show', Project::class)],
            'posts' => ['rows' => $this->mostViewed('posts.show', Post::class)],
            'latest' => ['rows' => $this->latest()],
            default => [],
        };
    }

    /**
     * Quadro montado sobre o motor. Os filtros do quadro vencem os da tela na mesma
     * chave. Perguntas com opções diferentes por formulário mostram um tipo por vez.
     *
     * @return array{rows: list<Row>, total: float|int|null, format: string, filters: string}
     */
    private function report(Block $block): array
    {
        $metric = $block->metric ?? ReportMetric::Submissions;
        $dimension = $block->dimension;
        $own = $block->filters;
        // O nome automático já diz os filtros do quadro.
        $described = $block->title === null ? [] : $own;
        $filters = [...$this->filters, ...$own];

        if ($dimension === ReportDimension::Answer && count($filters['category'] ?? []) !== 1 && Reports::hasMixedOptions((string) $block->answerKey)) {
            $category = Reports::topCategoryFor((string) $block->answerKey, $this->period, $filters);

            if ($category !== null) {
                $described['category'] = $filters['category'] = [$category];
            }
        }

        $isOpen = in_array($dimension, [ReportDimension::City, ReportDimension::Page, ReportDimension::Campaign], true)
            || ($dimension === ReportDimension::Answer && Reports::questionOptions((string) $block->answerKey) === []);

        return [
            'rows' => $block->format === 'number' || $dimension === null ? [] : Reports::breakdown($metric, $dimension, $this->period, $filters, $isOpen ? self::ROW_LIMIT : 0, $block->answerKey),
            'total' => $block->format === 'number' ? Reports::total($metric, $this->period, $filters) : null,
            'format' => $metric->format(),
            'filters' => implode(', ', Reports::filterLabels($described)),
        ];
    }

    /**
     * Visitantes, pedidos, conversão e fechados por origem ou aparelho.
     *
     * @return list<array{label: string, visitors: float|int, submissions: float|int, conversion: ?float, closed: float|int}>
     */
    private function crossed(ReportDimension $dimension): array
    {
        $values = fn (ReportMetric $metric): array => array_column(Reports::breakdown($metric, $dimension, $this->period, $this->filters), 'value', 'key');
        $visitors = $values(ReportMetric::Visitors);
        $submissions = $values(ReportMetric::Submissions);
        $closed = $values(ReportMetric::Closed);
        $rows = [];

        foreach ($dimension === ReportDimension::Source ? TrafficSource::cases() : DeviceType::cases() as $case) {
            $isExcluded = isset($this->filters[$dimension->value]) && ! in_array($case->value, $this->filters[$dimension->value], true);

            // "Navegação interna" não é uma origem: a visita já estava no site.
            if ($case === TrafficSource::Internal || $isExcluded) {
                continue;
            }

            $rows[] = [
                'label' => $case->getLabel(),
                'visitors' => $visitors[$case->value] ?? 0,
                'submissions' => $submissions[$case->value] ?? 0,
                'conversion' => Reports::ratio($submissions[$case->value] ?? 0, $visitors[$case->value] ?? 0),
                'closed' => $closed[$case->value] ?? 0,
            ];
        }

        usort($rows, fn (array $a, array $b): int => $b['visitors'] <=> $a['visitors']);

        return $rows;
    }

    /**
     * Situação atual dos pedidos do período, na ordem do atendimento.
     *
     * @return list<array{label: string, value: float|int, share: ?float}>
     */
    private function statuses(): array
    {
        $values = array_column(Reports::breakdown(ReportMetric::Submissions, ReportDimension::Status, $this->period, $this->filters), 'value', 'key');
        $total = array_sum($values);

        return array_map(fn (SubmissionStatus $status): array => [
            'label' => $status->getLabel(),
            'value' => $values[$status->value] ?? 0,
            'share' => Reports::ratio($values[$status->value] ?? 0, $total),
        ], SubmissionStatus::cases());
    }

    /**
     * Projetos ou posts com mais visitantes, pelo título.
     *
     * @param  class-string<Project>|class-string<Post>  $model
     * @return list<Row>
     */
    private function mostViewed(string $route, string $model): array
    {
        $views = Reports::base(ReportMetric::VIEWS, $this->period, $this->filters)
            ->where('route', $route)
            ->selectRaw('path, COUNT(DISTINCT visitor) as total')
            ->groupBy('path')
            ->orderByDesc('total')
            ->limit(self::ROW_LIMIT)
            ->pluck('total', 'path');
        $slugs = $views->keys()->map(fn (mixed $path): string => basename(Value::string($path)));
        $titles = $model::query()->whereIn('slug', $slugs)->pluck('title', 'slug');
        $rows = [];

        foreach ($views as $path => $total) {
            $slug = basename((string) $path);
            $rows[] = ['key' => $slug, 'label' => Value::string($titles[$slug] ?? $slug), 'value' => (int) Value::string($total)];
        }

        return $rows;
    }

    /**
     * Pedidos em aberto mais recentes, em qualquer data.
     *
     * @return Collection<int, FormSubmission>
     */
    private function latest(): Collection
    {
        $query = FormSubmission::query()->whereIn('status', [SubmissionStatus::New, SubmissionStatus::Contacted]);
        Reports::applyFilters($query->getQuery(), ReportMetric::SUBMISSIONS, $this->filters, $this->period);

        return $query->latest()->limit(6)->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function traffic(): array
    {
        return [
            'sources' => $this->crossed(ReportDimension::Source),
            'heatmap' => Reports::matrix(ReportMetric::Visitors, ReportDimension::Weekday, ReportDimension::Hour, $this->period),
            'heatmapSubmissions' => Reports::matrix(ReportMetric::Submissions, ReportDimension::Weekday, ReportDimension::Hour, $this->period),
            'devices' => Reports::breakdown(ReportMetric::Visitors, ReportDimension::Device, $this->period),
            'cities' => Reports::breakdown(ReportMetric::Visitors, ReportDimension::City, $this->period, limit: 6),
            'pages' => $this->pages(),
            'posts' => $this->postEffect(),
            'campaigns' => $this->campaigns(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function pipeline(): array
    {
        $granularity = $this->period->granularity();

        return [
            'kpis' => [
                $this->kpi(ReportMetric::Submissions),
                $this->kpi(ReportMetric::CloseRate),
                $this->kpi(ReportMetric::AverageTicket),
                $this->kpi(ReportMetric::FirstResponse),
                $this->kpi(ReportMetric::Blocked),
            ],
            'open' => FormSubmission::query()->whereIn('status', [SubmissionStatus::New, SubmissionStatus::Contacted, SubmissionStatus::Qualified])->count(),
            'byCategory' => $this->categorySeries($granularity),
            'statuses' => Reports::breakdown(ReportMetric::Submissions, ReportDimension::Status, $this->period),
            'responseTimes' => $this->responseBuckets(),
            'closeByCategory' => Reports::breakdown(ReportMetric::CloseRate, ReportDimension::Category, $this->period),
            'closeBySource' => Reports::breakdown(ReportMetric::CloseRate, ReportDimension::Source, $this->period),
            'forms' => $this->forms(),
            'blocked' => Reports::breakdown(ReportMetric::Blocked, ReportDimension::Reason, $this->period),
            'blockedSeries' => Reports::breakdown(ReportMetric::Blocked, $granularity, $this->period),
        ];
    }

    /**
     * Visitantes → exploraram projetos ou posts → chegaram ao Contato → enviaram →
     * qualificados → fechados.
     *
     * @return list<array{label: string, value: int}>
     */
    public function funnel(): array
    {
        $visitors = fn (?array $routes = null): int => (int) Reports::base(ReportMetric::VIEWS, $this->period, $this->filters)
            ->when($routes !== null, fn ($query) => $query->whereIn('route', $routes))
            ->distinct()
            ->count('visitor');
        $submissions = Reports::base(ReportMetric::SUBMISSIONS, $this->period, $this->filters);

        return [
            ['label' => Value::string(__('reports.funnel.visitors')), 'value' => $visitors()],
            ['label' => Value::string(__('reports.funnel.explored')), 'value' => $visitors(self::EXPLORE_ROUTES)],
            ['label' => Value::string(__('reports.funnel.contact')), 'value' => $visitors(['contact'])],
            ['label' => Value::string(__('reports.funnel.submitted')), 'value' => (clone $submissions)->count()],
            ['label' => Value::string(__('reports.funnel.qualified')), 'value' => (clone $submissions)->whereIn('status', ['qualified', 'closed'])->count()],
            ['label' => Value::string(__('reports.funnel.closed')), 'value' => (clone $submissions)->where('status', 'closed')->count()],
        ];
    }

    /**
     * Páginas mais vistas e a conversão de quem entrou no site por elas (primeira
     * página do dia de cada visitante).
     *
     * @return array<int, array{path: string, views: int, landings: int, submissions: int, conversion: ?float}>
     */
    public function pages(): array
    {
        $landings = Reports::base(ReportMetric::VIEWS, $this->period)
            ->whereIn('id', Reports::base(ReportMetric::VIEWS, $this->period)->selectRaw('MIN(id)')->groupBy('visitor'))
            ->selectRaw('path, COUNT(*) as total')
            ->groupBy('path')
            ->pluck('total', 'path');
        $submissions = Reports::base(ReportMetric::SUBMISSIONS, $this->period)->selectRaw('landing_path, COUNT(*) as total')->groupBy('landing_path')->pluck('total', 'landing_path');

        return Reports::base(ReportMetric::VIEWS, $this->period)
            ->selectRaw('path, COUNT(*) as total')
            ->groupBy('path')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(function (\stdClass $row) use ($landings, $submissions): array {
                $path = Value::string($row->path);
                $landed = (int) Value::string($landings[$path] ?? 0);
                $sent = (int) Value::string($submissions[$path] ?? 0);

                return ['path' => $path, 'views' => (int) Value::string($row->total), 'landings' => $landed, 'submissions' => $sent, 'conversion' => $path === '/contato' ? null : Reports::ratio($sent, $landed)];
            })
            ->values()
            ->all();
    }

    /**
     * Efeito dos últimos posts: visitas ao post e às páginas do site nos 7 dias depois
     * de publicar (comparado com os 7 dias antes) e pedidos de quem entrou pelo post. A
     * variação só aparece depois que os 7 dias se completam.
     *
     * @return array<int, array{title: string, published_at: Carbon, views: int, lift: ?float, submissions: int}>
     */
    public function postEffect(): array
    {
        return Post::query()
            ->where('status', PublicationStatus::Published)
            ->whereBetween('published_at', [$this->period->from->copy()->subDays(90), now()])
            ->latest('published_at')
            ->limit(5)
            ->get()
            ->map(function (Post $post): array {
                $publishedAt = $post->published_at ?? now();
                $after = new Period($publishedAt->copy()->startOfDay(), $publishedAt->copy()->addDays(6)->endOfDay());
                $before = new Period($publishedAt->copy()->subDays(7)->startOfDay(), $publishedAt->copy()->subDay()->endOfDay());
                $path = '/blog/'.$post->slug;

                return [
                    'title' => $post->title,
                    'published_at' => $publishedAt,
                    'views' => Reports::base(ReportMetric::VIEWS, $after)->where('path', $path)->count(),
                    'lift' => $after->until->isFuture() ? null : Reports::change(Reports::total(ReportMetric::Visitors, $after), Reports::total(ReportMetric::Visitors, $before)),
                    'submissions' => FormSubmission::query()->where('landing_path', $path)->where('created_at', '>=', $publishedAt)->count(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{campaign: string, origin: string, visitors: int, submissions: int, conversion: ?float}>
     */
    public function campaigns(): array
    {
        $submissions = Reports::base(ReportMetric::SUBMISSIONS, $this->period)->whereNotNull('utm_campaign')->selectRaw('utm_campaign, COUNT(*) as total')->groupBy('utm_campaign')->pluck('total', 'utm_campaign');

        return Reports::base(ReportMetric::VIEWS, $this->period)
            ->whereNotNull('utm_campaign')
            ->selectRaw('utm_campaign, MAX(utm_source) as utm_source, MAX(utm_medium) as utm_medium, COUNT(DISTINCT visitor) as visitors')
            ->groupBy('utm_campaign')
            ->orderByDesc('visitors')
            ->get()
            ->map(function (\stdClass $row) use ($submissions): array {
                $campaign = Value::string($row->utm_campaign);
                $visitors = (int) Value::string($row->visitors);
                $sent = (int) Value::string($submissions[$campaign] ?? 0);

                return ['campaign' => $campaign, 'origin' => trim(Value::string($row->utm_source).' / '.Value::string($row->utm_medium), ' /'), 'visitors' => $visitors, 'submissions' => $sent, 'conversion' => Reports::ratio($sent, $visitors)];
            })
            ->values()
            ->all();
    }

    /**
     * Distribuição do tempo até a primeira resposta.
     *
     * @return list<array{label: string, value: int}>
     */
    public function responseBuckets(): array
    {
        $limits = ['4h' => 240, '12h' => 720, '24h' => 1440, '2d' => 2880, '3d' => 4320, 'more' => PHP_INT_MAX];
        $counts = array_fill_keys(array_keys($limits), 0);

        foreach (Reports::responseMinutes($this->period)->pluck('minutes') as $minutes) {
            foreach ($limits as $bucket => $limit) {
                if ((int) Value::string($minutes) < $limit) {
                    $counts[$bucket]++;

                    break;
                }
            }
        }

        return array_map(fn (string $bucket, int $count): array => ['label' => Value::string(__("reports.response_buckets.{$bucket}")), 'value' => $count], array_keys($counts), $counts);
    }

    /**
     * Respostas do período por formulário e versão, com a situação do formulário.
     *
     * @return array<int, array{name: string, versions: string, total: int, state: string}>
     */
    public function forms(): array
    {
        $default = app(ContactSettings::class)->form_id;
        $inUse = ContactCategory::query()->whereNotNull('form_id')->pluck('form_id')->all();
        $counts = Reports::base(ReportMetric::SUBMISSIONS, $this->period)->selectRaw('form_id, form_version, COUNT(*) as total')->groupBy('form_id', 'form_version')->get()->groupBy('form_id');

        return Form::withTrashed()->whereIn('id', $counts->keys())->get()
            ->map(function (Form $form) use ($counts, $default, $inUse): array {
                $versions = $counts->get($form->id, collect())->sortByDesc('form_version');

                return [
                    'name' => $form->name,
                    'versions' => $versions->map(fn (mixed $row): string => 'v'.Value::string(data_get($row, 'form_version')).': '.Value::string(data_get($row, 'total')))->implode(' · '),
                    'total' => (int) $versions->sum(fn (mixed $row): int => (int) Value::string(data_get($row, 'total'))),
                    'state' => match (true) {
                        $form->trashed() => 'trashed',
                        $form->id === $default => 'default',
                        in_array($form->id, $inUse, true) => 'in_use',
                        default => 'unused',
                    },
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();
    }

    /**
     * Pedidos no tempo por tipo: os maiores, cada um na sua série, e o resto somado em
     * "Demais", para o gráfico bater com o total. A ordem é a da paleta, para as cores
     * vizinhas continuarem distinguíveis.
     *
     * @return list<array{label: string, color: string, rows: list<Row>}>
     */
    private function categorySeries(ReportDimension $granularity): array
    {
        $categories = array_column(Reports::breakdown(ReportMetric::Submissions, ReportDimension::Category, $this->period), 'key');
        $slots = CategoryColors::slots(array_slice($categories, 0, self::CATEGORY_LIMIT));
        $rest = array_slice($categories, self::CATEGORY_LIMIT);
        asort($slots);
        $groups = [];

        foreach ($slots as $category => $slot) {
            $groups[] = ['label' => Reports::label(ReportDimension::Category, (string) $category), 'color' => CategoryColors::css($slot), 'names' => [(string) $category]];
        }

        if ($rest !== []) {
            $groups[] = ['label' => Value::string(__('reports.others')), 'color' => CategoryColors::REST, 'names' => $rest];
        }

        return array_map(fn (array $group): array => [
            'label' => $group['label'],
            'color' => $group['color'],
            'rows' => Reports::breakdown(ReportMetric::Submissions, $granularity, $this->period, [
                'category' => array_map(fn (string $name): string => $name === '' ? Reports::OTHER : $name, $group['names']),
            ]),
        ], $groups);
    }

    /**
     * Pedidos do período por tipo, do maior para o menor, com a cor de cada um e
     * quantos viraram projeto.
     *
     * @return list<array{key: string, label: string, value: float|int|null, color: string, closed: float|int, share: ?float}>
     */
    public function categories(): array
    {
        $rows = Reports::breakdown(ReportMetric::Submissions, ReportDimension::Category, $this->period, $this->filters, self::CATEGORY_LIMIT);
        $closed = array_column(Reports::breakdown(ReportMetric::Closed, ReportDimension::Category, $this->period, $this->filters), 'value', 'key');
        $slots = CategoryColors::slots(array_column($rows, 'key'));
        $named = array_sum(array_intersect_key($closed, array_column($rows, null, 'key')));

        return array_map(function (array $row) use ($closed, $slots, $named): array {
            $won = $row['key'] === Reports::OTHER.'_rest' ? array_sum($closed) - $named : ($closed[$row['key']] ?? 0);

            return [...$row, 'color' => CategoryColors::css($slots[$row['key']] ?? null), 'closed' => $won, 'share' => Reports::ratio($won, $row['value'])];
        }, $rows);
    }

    /**
     * Posts publicados no período, na chave de tempo do gráfico (marcas na linha).
     *
     * @return array<int, array{key: string, title: string}>
     */
    private function publishedPosts(ReportDimension $granularity): array
    {
        $format = match ($granularity) {
            ReportDimension::Month => 'Y-m',
            default => 'Y-m-d',
        };

        return Post::query()
            ->where('status', PublicationStatus::Published)
            ->whereBetween('published_at', [$this->period->from, min($this->period->until, now())])
            ->orderBy('published_at')
            ->get(['title', 'published_at'])
            ->map(fn (Post $post): array => [
                'key' => ($granularity === ReportDimension::Week ? $post->published_at?->copy()->startOfWeek(Carbon::MONDAY) : $post->published_at)?->format($format) ?? '',
                'title' => $post->title,
            ])
            ->values()
            ->all();
    }
}
