<?php

namespace App\Support\Reports;

use App\Enums\PublicationStatus;
use App\Enums\ReportDimension;
use App\Enums\ReportMetric;
use App\Enums\SubmissionStatus;
use App\Enums\TrafficSource;
use App\Models\ContactCategory;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Post;
use App\Settings\ContactSettings;
use App\Support\Value;
use Illuminate\Support\Carbon;

/**
 * Dados das abas prontas do dashboard, montados sobre o motor (Reports). O que não
 * é "medida × divisão" (funil, efeito dos posts, formulários) fica aqui.
 *
 * @phpstan-import-type Row from Reports
 *
 * @phpstan-type Kpi array{metric: ReportMetric, value: float|int|null, previous: float|int|null, change: ?float}
 */
final class DashboardData
{
    /** Tipos com cor própria nos gráficos; os outros entram em "Demais". */
    private const CATEGORY_LIMIT = 5;

    private const EXPLORE_ROUTES = ['projects.index', 'projects.show', 'posts.index', 'posts.show', 'posts.tag', 'about'];

    public function __construct(private Period $period) {}

    /**
     * @return Kpi
     */
    public function kpi(ReportMetric $metric): array
    {
        $value = Reports::total($metric, $this->period);
        $previous = Reports::total($metric, $this->period->previous());

        return ['metric' => $metric, 'value' => $value, 'previous' => $previous, 'change' => Reports::change($value, $previous)];
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        $granularity = $this->period->granularity();
        $waiting = FormSubmission::query()->where('status', SubmissionStatus::New);

        return [
            'kpis' => [
                $this->kpi(ReportMetric::Visitors),
                $this->kpi(ReportMetric::Submissions),
                $this->kpi(ReportMetric::Conversion),
                $this->kpi(ReportMetric::FirstResponse),
                $this->kpi(ReportMetric::Closed),
                $this->kpi(ReportMetric::ClosedValue),
            ],
            'waiting' => ['count' => (clone $waiting)->count(), 'oldest' => (clone $waiting)->min('created_at')],
            'visitors' => Reports::breakdown(ReportMetric::Visitors, $granularity, $this->period),
            'submissions' => Reports::breakdown(ReportMetric::Submissions, $granularity, $this->period),
            'posts' => $this->publishedPosts($granularity),
            'funnel' => $this->funnel(),
            'categories' => $this->categoryTotals(),
            'latest' => FormSubmission::query()
                ->whereIn('status', [SubmissionStatus::New, SubmissionStatus::Contacted])
                ->latest()
                ->limit(6)
                ->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function traffic(): array
    {
        $sources = [];

        foreach (TrafficSource::cases() as $source) {
            if ($source === TrafficSource::Internal) {
                continue;
            }

            $filters = ['source' => [$source->value]];
            $visitors = Reports::total(ReportMetric::Visitors, $this->period, $filters);
            $submissions = Reports::total(ReportMetric::Submissions, $this->period, $filters);
            $sources[] = [
                'label' => $source->getLabel(),
                'visitors' => $visitors ?? 0,
                'submissions' => $submissions ?? 0,
                'conversion' => Reports::ratio($submissions, $visitors),
                'closed' => Reports::total(ReportMetric::Closed, $this->period, $filters) ?? 0,
            ];
        }

        usort($sources, fn (array $a, array $b): int => $b['visitors'] <=> $a['visitors']);

        return [
            'sources' => $sources,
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
        $visitors = fn (?array $routes = null): int => (int) Reports::base(ReportMetric::VIEWS, $this->period)
            ->when($routes !== null, fn ($query) => $query->whereIn('route', $routes))
            ->distinct()
            ->count('visitor');
        $submissions = Reports::base(ReportMetric::SUBMISSIONS, $this->period);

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
     * Pedidos do período por tipo, do maior para o menor, com a cor de cada um.
     *
     * @return list<array{key: string, label: string, value: float|int|null, color: string}>
     */
    private function categoryTotals(): array
    {
        $rows = Reports::breakdown(ReportMetric::Submissions, ReportDimension::Category, $this->period, limit: self::CATEGORY_LIMIT);
        $slots = CategoryColors::slots(array_column($rows, 'key'));

        return array_map(fn (array $row): array => [...$row, 'color' => CategoryColors::css($slots[$row['key']] ?? null)], $rows);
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
