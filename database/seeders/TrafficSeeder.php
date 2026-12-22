<?php

namespace Database\Seeders;

use App\Enums\BlockReason;
use App\Enums\DeviceType;
use App\Enums\ProjectCategory;
use App\Enums\SubmissionStatus;
use App\Enums\TrafficSource;
use App\Models\ContactCategory;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Post;
use App\Models\Project;
use App\Models\SubmissionNote;
use App\Models\User;
use App\Settings\ContactSettings;
use App\Support\Value;
use Database\Seeders\Support\FormScenarios;
use Database\Seeders\Support\SubmissionAnswers;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Um ano de uso do site, para o dashboard: visitas sessão a sessão (origem, aparelho,
 * cidade, páginas, horário), com crescimento ao longo do ano, sazonalidade, dias da
 * semana, horários de pico, picos depois de cada post e campanhas pagas em dois
 * períodos. As respostas nascem das sessões que chegam ao Contato, então origem,
 * páginas vistas, minutos até o envio, tipo do pedido e "Como nos conheceu?" batem
 * entre si; o status e as anotações seguem a idade e a origem de cada pedido.
 * Também gera os envios barrados pela proteção (com ondas de robôs).
 */
class TrafficSeeder extends Seeder
{
    private const int DAYS = 365;

    /** Sessões por dia no começo e no fim do ano (o site cresce). */
    private const int SESSIONS_START = 16;

    private const int SESSIONS_END = 42;

    /** Ajuste fino para chegar a ~250 respostas no ano. */
    private const float CONVERSION_SCALE = 0.4;

    private const int MAX_PAGES = 9;

    /** @var array<int, float> sazonalidade por mês (1 = janeiro) */
    private const array SEASONALITY = [1 => 0.7, 2 => 0.9, 3 => 1.25, 4 => 1.1, 5 => 1.0, 6 => 0.95, 7 => 0.9, 8 => 1.2, 9 => 1.1, 10 => 1.05, 11 => 0.95, 12 => 0.65];

    /** @var array<int, float> por dia da semana (0 = domingo) */
    private const array WEEKDAYS = [0 => 0.75, 1 => 1.15, 2 => 1.2, 3 => 1.15, 4 => 1.1, 5 => 0.95, 6 => 0.7];

    /** @var list<float> peso de cada hora em dias úteis (picos no almoço e à noite) */
    private const array HOURS_WEEKDAY = [1, 0.5, 0.3, 0.2, 0.2, 0.4, 1, 2.5, 4, 5, 5.5, 6, 7, 6.5, 5, 5, 5, 5, 5.5, 6.5, 8, 8.5, 6, 3];

    /** @var list<float> peso de cada hora no fim de semana (manhã mais tarde) */
    private const array HOURS_WEEKEND = [2, 1, 0.5, 0.3, 0.2, 0.3, 0.6, 1, 2, 4, 6, 7, 6, 5, 5, 5.5, 6, 6, 5.5, 6, 7, 7, 5, 3];

    /** @var array<string, float> */
    private const array SOURCES = ['search' => 38, 'social' => 27, 'direct' => 18, 'referral' => 9, 'email' => 3];

    /** @var array<string, array<string, float>> página de entrada por origem */
    private const array LANDINGS = [
        'search' => ['post' => 55, 'home' => 22, 'project' => 10, 'projects' => 5, 'about' => 5, 'contact' => 3],
        'social' => ['home' => 30, 'project' => 35, 'post' => 20, 'projects' => 12, 'about' => 3],
        'direct' => ['home' => 65, 'contact' => 10, 'projects' => 10, 'project' => 5, 'post' => 5, 'about' => 5],
        'referral' => ['project' => 50, 'post' => 25, 'home' => 20, 'about' => 5],
        'email' => ['home' => 50, 'projects' => 30, 'contact' => 20],
        'campaign' => ['contact' => 40, 'projects' => 30, 'home' => 30],
    ];

    /** @var array<string, array<string, float>> próxima página (ou saída) a partir de cada tipo */
    private const array NEXT = [
        'home' => ['projects' => 30, 'project' => 15, 'blog' => 12, 'post' => 8, 'about' => 15, 'contact' => 15, 'exit' => 40],
        'projects' => ['project' => 60, 'home' => 5, 'contact' => 10, 'exit' => 35],
        'project' => ['project' => 25, 'projects' => 15, 'contact' => 18, 'post' => 6, 'about' => 6, 'exit' => 45],
        'blog' => ['post' => 60, 'tag' => 15, 'exit' => 30],
        'tag' => ['post' => 60, 'exit' => 35],
        'post' => ['post' => 20, 'blog' => 10, 'project' => 8, 'contact' => 7, 'about' => 5, 'home' => 5, 'exit' => 60],
        'about' => ['contact' => 30, 'projects' => 25, 'exit' => 40],
        'contact' => ['privacy' => 8, 'home' => 5, 'projects' => 5, 'exit' => 60],
        'privacy' => ['contact' => 30, 'exit' => 70],
    ];

    /** @var array<string, float> chance de enviar o formulário ao chegar no Contato, por origem */
    private const array CONVERSION = ['referral' => 0.30, 'direct' => 0.28, 'campaign' => 0.22, 'email' => 0.20, 'search' => 0.16, 'social' => 0.13];

    /** @var list<array{0: string, 1: string, 2: string, 3: float}> país, região, cidade, peso */
    private const array PLACES = [
        ['BR', 'São Paulo', 'São Paulo', 35], ['BR', 'São Paulo', 'Campinas', 10], ['BR', 'São Paulo', 'Santos', 5],
        ['BR', 'São Paulo', 'Sorocaba', 5], ['BR', 'São Paulo', 'Ribeirão Preto', 4], ['BR', 'Rio de Janeiro', 'Rio de Janeiro', 8],
        ['BR', 'Minas Gerais', 'Belo Horizonte', 7], ['BR', 'Paraná', 'Curitiba', 7], ['BR', 'Santa Catarina', 'Florianópolis', 5],
        ['BR', 'Rio Grande do Sul', 'Porto Alegre', 4], ['BR', 'Distrito Federal', 'Brasília', 4], ['BR', 'Bahia', 'Salvador', 2],
        ['BR', 'Pernambuco', 'Recife', 2], ['PT', 'Lisboa', 'Lisboa', 2], ['PT', 'Porto', 'Porto', 1],
        ['US', 'Florida', 'Miami', 1], ['US', 'New York', 'New York', 0.7], ['AR', 'Buenos Aires', 'Buenos Aires', 0.5], ['ES', 'Madrid', 'Madrid', 0.3],
    ];

    /** @var array<string, list<string>> anotações internas por status */
    private const array NOTES = [
        'contacted' => [
            'Liguei e deixei recado; retorno combinado para amanhã.',
            'Respondi por email com a apresentação do escritório e as etapas do projeto.',
            'Conversamos pelo WhatsApp; quer marcar uma visita ao terreno.',
            'Pediu para retornar depois das férias.',
        ],
        'qualified' => [
            'Orçamento compatível; reunião marcada para apresentar a proposta.',
            'Terreno já escriturado, quer começar ainda este semestre.',
            'Enviada proposta de estudo preliminar.',
            'Visita ao imóvel feita; levantamento de medidas agendado.',
        ],
        'discarded' => [
            'Orçamento muito abaixo do necessário para o escopo.',
            'Procurava só execução de obra, sem projeto.',
            'Sem retorno após três tentativas de contato.',
            'Cidade fora da região atendida.',
            'Já contratou outro escritório.',
        ],
        'closed' => [
            'Contrato assinado: estudo preliminar e projeto executivo.',
            'Fechou só a consultoria de compra do imóvel.',
            'Contrato assinado; início em duas semanas.',
            'Fechou o projeto de interiores com marcenaria.',
        ],
    ];

    /** @var list<array<string, mixed>> */
    private array $buffer = [];

    /** @var list<array{slug: string, published_at: Carbon, weight: float, renovation: bool}> */
    private array $posts = [];

    /** @var list<array{slug: string, category: ?ProjectCategory, weight: float}> */
    private array $projects = [];

    /** @var list<string> */
    private array $tags = [];

    private ?User $owner = null;

    private int $submissions = 0;

    public function __construct(
        private readonly FormScenarios $scenarios,
        private readonly SubmissionAnswers $answers,
    ) {}

    public function run(): void
    {
        $this->owner = User::query()->first();
        $this->catalog();

        for ($daysAgo = self::DAYS - 1; $daysAgo >= 0; $daysAgo--) {
            $day = now()->subDays($daysAgo)->startOfDay();

            foreach (range(1, $this->sessionsOn($day, $daysAgo)) as $ignored) {
                $this->session($day);
            }

            $this->blocked($day);
            $this->flush(1000);
        }

        $this->flush();
        $this->command?->info("TrafficSeeder: {$this->submissions} respostas.");
    }

    /**
     * Posts publicados, projetos publicados e tags, com um peso de popularidade.
     */
    private function catalog(): void
    {
        foreach (Post::query()->published()->with('tags')->get() as $post) {
            $this->posts[] = [
                'slug' => Value::string($post->slug),
                // Posts publicados antes do período entram desde o começo.
                'published_at' => ($post->published_at ?? now())->copy()->max(now()->subDays(self::DAYS + 30)),
                'weight' => fake()->randomFloat(2, 0.5, 3),
                'renovation' => $post->tags->contains(fn ($tag): bool => str_contains(Value::string($tag->slug), 'reforma')) || str_contains(Value::string($post->slug), 'reforma'),
            ];
        }

        foreach (Project::query()->published()->get() as $project) {
            $this->projects[] = ['slug' => Value::string($project->slug), 'category' => $project->category, 'weight' => fake()->randomFloat(2, 0.5, 3)];
        }

        $this->tags = array_values(array_map(Value::string(...), DB::table('tags')->pluck('slug')->all()));
    }

    /**
     * Quantas sessões no dia: crescimento, sazonalidade, dia da semana, picos depois
     * de posts e um pouco de acaso.
     */
    private function sessionsOn(Carbon $day, int $daysAgo): int
    {
        $growth = self::SESSIONS_START + (self::SESSIONS_END - self::SESSIONS_START) * (1 - $daysAgo / self::DAYS);
        $spike = 1.0;

        foreach ($this->posts as $post) {
            $since = (int) $post['published_at']->copy()->startOfDay()->diffInDays($day, false);

            if ($since >= 0 && $since < 5) {
                $spike += 1.6 / ($since + 1);
            }
        }

        $sessions = $growth * self::SEASONALITY[(int) $day->format('n')] * self::WEEKDAYS[(int) $day->format('w')] * $spike * fake()->randomFloat(2, 0.75, 1.25);

        return max(1, (int) round($sessions));
    }

    private function session(Carbon $day): void
    {
        $hours = $day->isWeekend() ? self::HOURS_WEEKEND : self::HOURS_WEEKDAY;
        $at = $day->copy()->setTime((int) $this->pick($hours), fake()->numberBetween(0, 59), fake()->numberBetween(0, 59));

        if ($at->isFuture()) {
            return;
        }

        $source = (string) $this->pick([...self::SOURCES, 'campaign' => $this->campaignWeight($at)]);
        $origin = $this->origin($source, $at);
        $device = $this->device($source);
        [$browser, $os] = $this->browser($device, $origin['referrer_host'] === 'l.instagram.com');
        $place = self::PLACES[(int) $this->pick(array_map(fn (array $place): float|int => $place[3], self::PLACES))];
        $visitor = hash('sha256', random_bytes(16));

        $type = (string) $this->pick(self::LANDINGS[$source]);
        $pages = [];

        for ($step = 0; $step < self::MAX_PAGES && $type !== 'exit'; $step++) {
            $page = $this->page($type, $at);

            if ($page !== null && ! $at->isFuture()) {
                $pages[] = [...$page, 'type' => $type, 'at' => $at->copy()];
                $at->addSeconds(fake()->numberBetween(15, 240));
            }

            $type = (string) $this->pick(self::NEXT[$type]);
        }

        foreach ($pages as $index => $page) {
            $first = $index === 0;
            $this->buffer[] = [
                'visitor' => $visitor,
                'path' => $page['path'],
                'route' => $page['route'],
                'source' => $first ? $source : TrafficSource::Internal->value,
                'referrer_host' => $first ? $origin['referrer_host'] : null,
                'utm_source' => $first ? $origin['utm_source'] : null,
                'utm_medium' => $first ? $origin['utm_medium'] : null,
                'utm_campaign' => $first ? $origin['utm_campaign'] : null,
                'device' => $device->value,
                'browser' => $browser,
                'os' => $os,
                'country' => $place[0],
                'region' => $place[1],
                'city' => $place[2],
                'created_at' => $page['at']->format('Y-m-d H:i:s'),
            ];
        }

        $contact = collect($pages)->firstWhere('type', 'contact');
        $chance = self::CONVERSION[$source] * self::CONVERSION_SCALE * ($device === DeviceType::Desktop ? 1.2 : 0.85);

        if ($contact !== null && fake()->boolean((int) round($chance * 100))) {
            $this->submit($pages, $contact, $source, $origin, $device, $place);
        }
    }

    /**
     * Campanhas pagas só em março–abril e agosto–setembro.
     */
    private function campaignWeight(Carbon $at): float
    {
        return in_array((int) $at->format('n'), [3, 4, 8, 9], true) ? 9 : 0;
    }

    /**
     * Site de onde veio e parâmetros UTM, coerentes com a origem (e com a classificação
     * de App\Support\Analytics\TrafficClassifier).
     *
     * @return array{referrer_host: ?string, utm_source: ?string, utm_medium: ?string, utm_campaign: ?string}
     */
    private function origin(string $source, Carbon $at): array
    {
        $origin = ['referrer_host' => null, 'utm_source' => null, 'utm_medium' => null, 'utm_campaign' => null];

        return match ($source) {
            'search' => [...$origin, 'referrer_host' => (string) $this->pick(['google.com' => 80, 'bing.com' => 8, 'duckduckgo.com' => 6, 'ecosia.org' => 3, 'search.yahoo.com' => 3])],
            'social' => [...$origin, ...match ((string) $this->pick(['instagram' => 55, 'instagram_bio' => 15, 'facebook' => 8, 'pinterest' => 10, 'linkedin' => 7, 'whatsapp' => 5])) {
                'instagram' => ['referrer_host' => 'l.instagram.com'],
                'instagram_bio' => ['utm_source' => 'instagram', 'utm_medium' => 'bio'],
                'facebook' => ['referrer_host' => 'l.facebook.com'],
                'pinterest' => ['referrer_host' => 'pinterest.com'],
                'linkedin' => ['referrer_host' => 'linkedin.com'],
                default => ['utm_source' => 'whatsapp'],
            }],
            'referral' => [...$origin, 'referrer_host' => (string) $this->pick(['archdaily.com.br' => 30, 'houzz.com.br' => 20, 'casavogue.globo.com' => 15, 'archello.com' => 10, 'revistaprojeto.com.br' => 10, 'moveisparceiro.com.br' => 10, 'caubr.gov.br' => 5])],
            'email' => [...$origin, 'referrer_host' => fake()->boolean(30) ? 'mail.google.com' : null, 'utm_source' => 'assinatura-email', 'utm_medium' => 'email'],
            'campaign' => fake()->boolean(60)
                ? [...$origin, 'utm_source' => 'instagram', 'utm_medium' => 'paid', 'utm_campaign' => (int) $at->format('n') <= 4 ? 'reformas-outono' : 'casa-nova-primavera']
                : [...$origin, 'referrer_host' => 'google.com', 'utm_source' => 'google', 'utm_medium' => 'cpc', 'utm_campaign' => (int) $at->format('n') <= 4 ? 'reformas-outono' : 'projeto-residencial'],
            default => $origin,
        };
    }

    private function device(string $source): DeviceType
    {
        $mobile = ['social' => 85, 'campaign' => 70, 'search' => 60, 'direct' => 50, 'referral' => 45, 'email' => 35][$source] ?? 50;

        return match (true) {
            fake()->boolean(5) => DeviceType::Tablet,
            fake()->boolean($mobile) => DeviceType::Mobile,
            default => DeviceType::Desktop,
        };
    }

    /**
     * @return array{0: string, 1: string} navegador e sistema
     */
    private function browser(DeviceType $device, bool $fromInstagram): array
    {
        if ($device === DeviceType::Mobile && $fromInstagram && fake()->boolean(60)) {
            return ['Instagram', fake()->boolean(55) ? 'iOS' : 'Android'];
        }

        $options = match ($device) {
            DeviceType::Mobile => ['Safari|iOS' => 45, 'Chrome|Android' => 40, 'Samsung Internet|Android' => 10, 'Chrome|iOS' => 5],
            DeviceType::Tablet => ['Safari|iOS' => 70, 'Chrome|Android' => 30],
            DeviceType::Desktop => ['Chrome|Windows' => 50, 'Safari|macOS' => 18, 'Chrome|macOS' => 15, 'Edge|Windows' => 10, 'Firefox|Windows' => 4, 'Firefox|Linux' => 3],
        };

        [$browser, $os] = explode('|', (string) $this->pick($options), 2) + [1 => ''];

        return [$browser, $os];
    }

    /**
     * Caminho e rota de um tipo de página (null se não há o que mostrar, ex.: blog sem posts ainda).
     *
     * @return array{path: string, route: string}|null
     */
    private function page(string $type, Carbon $at): ?array
    {
        return match ($type) {
            'home' => ['path' => '/', 'route' => 'home'],
            'projects' => ['path' => '/projetos', 'route' => 'projects.index'],
            'project' => ($slug = $this->project()) === null ? null : ['path' => "/projetos/{$slug}", 'route' => 'projects.show'],
            'blog' => ['path' => '/blog', 'route' => 'posts.index'],
            'post' => ($slug = $this->post($at)) === null ? null : ['path' => "/blog/{$slug}", 'route' => 'posts.show'],
            'tag' => $this->tags === [] ? null : ['path' => '/blog/tag/'.Value::string(fake()->randomElement($this->tags)), 'route' => 'posts.tag'],
            'about' => ['path' => '/sobre', 'route' => 'about'],
            'contact' => ['path' => '/contato', 'route' => 'contact'],
            'privacy' => ['path' => '/privacidade', 'route' => 'privacy'],
            default => null,
        };
    }

    private function project(): ?string
    {
        if ($this->projects === []) {
            return null;
        }

        return $this->projects[(int) $this->pick(array_column($this->projects, 'weight'))]['slug'];
    }

    /**
     * Post já publicado na data, com mais chance para os recém-publicados.
     */
    private function post(Carbon $at): ?string
    {
        $weights = [];

        foreach ($this->posts as $index => $post) {
            if ($post['published_at']->lte($at)) {
                $since = $post['published_at']->diffInDays($at, true);
                $weights[$index] = $post['weight'] * ($since < 10 ? 1 + 6 / ($since + 1) : 1);
            }
        }

        return $weights === [] ? null : $this->posts[(int) $this->pick($weights)]['slug'];
    }

    /**
     * Resposta da sessão: tipo do pedido conforme o que a pessoa viu, formulário e
     * versão da época, origem da visita e acompanhamento conforme a idade.
     *
     * @param  list<array{path: string, route: string, type: string, at: Carbon}>  $pages
     * @param  array{path: string, route: string, type: string, at: Carbon}  $contact
     * @param  array{referrer_host: ?string, utm_source: ?string, utm_medium: ?string, utm_campaign: ?string}  $origin
     * @param  array{0: string, 1: string, 2: string, 3: float}  $place
     */
    private function submit(array $pages, array $contact, string $source, array $origin, DeviceType $device, array $place): void
    {
        $at = $contact['at']->copy()->addMinutes(fake()->numberBetween(2, 9));

        if ($at->isFuture()) {
            return;
        }

        $choice = $this->choice($pages, $at);

        if ($choice === null) {
            return;
        }

        [$form, $category, $categoryName] = $choice;
        $version = $this->scenarios->formAt($form, $at);
        $name = fake()->firstName().' '.fake()->lastName();
        $pagesBefore = array_values(array_filter($pages, fn (array $page): bool => $page['at']->lte($contact['at'])));

        $submission = new FormSubmission([
            'form_id' => $form->id,
            'form_version' => $version['version'],
            'contact_category_id' => $category?->id,
            'category_name' => $categoryName,
            'data' => $this->answers->data($version['groups'], $name, Value::string($form->name), $this->forcedAnswers($source, $origin), $at),
            'ip' => fake()->ipv4(),
            'consented_at' => $at,
            'source' => $source,
            'referrer_host' => $origin['referrer_host'],
            'utm_source' => $origin['utm_source'],
            'utm_medium' => $origin['utm_medium'],
            'utm_campaign' => $origin['utm_campaign'],
            'landing_path' => $pages[0]['path'],
            'pages_viewed' => count($pagesBefore),
            'minutes_to_submit' => (int) $pages[0]['at']->diffInMinutes($at, true),
            'device' => $device,
            'country' => $place[0],
            'city' => $place[2],
            ...$this->followUp($at, $source, $category === null),
        ]);
        $submission->created_at = $at;
        $submission->project_value = $submission->status === SubmissionStatus::Closed ? $this->projectValue($submission->data) : null;
        $submission->save();
        $this->submissions++;

        $this->notes($submission);
    }

    /**
     * Formulário, categoria e nome da categoria na época. Quem viu projetos de um tipo
     * ou posts sobre reforma tende a pedir aquele tipo.
     *
     * @param  list<array{path: string, route: string, type: string, at: Carbon}>  $pages
     * @return array{0: Form, 1: ?ContactCategory, 2: string}|null
     */
    private function choice(array $pages, Carbon $at): ?array
    {
        $categories = ContactCategory::query()->visible()->with('form')->get()->keyBy('slug');
        $default = Form::query()->find(app(ContactSettings::class)->form_id);
        $legacy = $this->scenarios->legacyDefault !== null && $this->scenarios->legacyUntil?->gt($at);
        // Com o formulário antigo, "Outro" era bem mais usado (servia para quase tudo).
        $weights = ['residencial' => 32, 'reforma' => 28, 'interiores' => 17, 'comercial' => 11, 'outro' => $legacy ? 30 : 8];

        foreach ($pages as $page) {
            $project = $page['type'] === 'project' ? collect($this->projects)->firstWhere('slug', basename($page['path'])) : null;
            $post = $page['type'] === 'post' ? collect($this->posts)->firstWhere('slug', basename($page['path'])) : null;

            match (true) {
                ($project['category'] ?? null) === ProjectCategory::Residential => $weights['residencial'] += 25,
                ($project['category'] ?? null) === ProjectCategory::Commercial => $weights['comercial'] += 25,
                ($project['category'] ?? null) === ProjectCategory::Interiors => $weights['interiores'] += 25,
                ($post['renovation'] ?? false) === true => $weights['reforma'] += 30,
                default => null,
            };
        }

        $retired = $this->scenarios->retiredCategory;

        $from = $this->scenarios->retiredFrom;
        $until = $this->scenarios->retiredUntil;

        if ($retired !== null && $this->scenarios->retiredForm !== null && $from !== null && $until !== null && $at->between($from, $until)) {
            $weights['consultoria'] = 9;
        }

        $slug = (string) $this->pick($weights);

        if ($slug === 'consultoria' && $retired !== null && $this->scenarios->retiredForm !== null) {
            return [$this->scenarios->retiredForm, $retired, $this->scenarios->categoryNameAt($retired, $at)];
        }

        $category = $categories->get($slug);

        if ($category === null) {
            // "Outro": formulário padrão; antes da troca, o padrão antigo.
            $form = $legacy ? $this->scenarios->legacyDefault : $default;

            return $form === null ? null : [$form, null, 'Outro'];
        }

        $form = $category->form ?? $default;

        return $form === null ? null : [$form, $category, $this->scenarios->categoryNameAt($category, $at)];
    }

    /**
     * "Como nos conheceu?" coerente com a origem da visita.
     *
     * @param  array{referrer_host: ?string, utm_source: ?string, utm_medium: ?string, utm_campaign: ?string}  $origin
     * @return array<string, string>
     */
    private function forcedAnswers(string $source, array $origin): array
    {
        $answer = match ($source) {
            'search' => fake()->boolean(85) ? 'Google' : 'Outro',
            'social' => in_array($origin['referrer_host'], ['pinterest.com', 'linkedin.com'], true) ? 'Outro' : (fake()->boolean(85) ? 'Instagram' : 'Indicação'),
            'campaign' => $origin['utm_source'] === 'google' ? 'Google' : 'Instagram',
            'direct' => (string) $this->pick(['Indicação' => 60, 'Instagram' => 20, 'Google' => 10, 'Outro' => 10]),
            'email' => fake()->boolean(70) ? 'Indicação' : 'Outro',
            default => (string) $this->pick(['Outro' => 50, 'Indicação' => 30, 'Google' => 20]),
        };

        return ['como_nos_conheceu' => $answer];
    }

    /**
     * Valor fechado (em centavos), dentro da faixa de investimento respondida; sem a
     * pergunta, entre R$ 60 mil e R$ 400 mil. Arredondado ao milhar.
     *
     * @param  list<array{key: string, label: string, value: mixed}>  $data
     */
    private function projectValue(array $data): int
    {
        [$min, $max] = [60_000, 400_000];

        foreach ($data as $answer) {
            if (str_contains($answer['key'], 'investimento') && is_string($answer['value'])) {
                preg_match_all('/([\d.,]+)\s*(mil|milh)/u', $answer['value'], $matches, PREG_SET_ORDER);
                $values = array_map(fn (array $match): float => (float) str_replace(',', '.', $match[1]) * ($match[2] === 'mil' ? 1_000 : 1_000_000), $matches);

                if ($values !== []) {
                    [$min, $max] = match (true) {
                        str_starts_with($answer['value'], 'Até') => [$values[0] * 0.5, $values[0]],
                        str_starts_with($answer['value'], 'Acima') => [$values[0], $values[0] * 1.6],
                        default => [$values[0], end($values)],
                    };
                }
            }
        }

        return fake()->numberBetween((int) ($min / 1_000), (int) ($max / 1_000)) * 1_000 * 100;
    }

    /**
     * Status, primeira resposta e última mudança, conforme a idade do pedido. Indicações
     * e acesso direto fecham mais; campanhas e "Outro", menos.
     *
     * @return array{status: SubmissionStatus, contacted_at: ?Carbon, status_changed_at: ?Carbon}
     */
    private function followUp(Carbon $at, string $source, bool $isOther): array
    {
        $age = $at->diffInDays(now(), true);
        $closing = match (true) {
            $isOther => 0.4,
            in_array($source, ['referral', 'direct'], true) => 1.6,
            $source === 'campaign' => 0.7,
            default => 1.0,
        };
        $weights = match (true) {
            $age < 2 => ['new' => 85, 'contacted' => 15],
            $age < 7 => ['new' => 35, 'contacted' => 40, 'qualified' => 15, 'discarded' => 10],
            $age < 30 => ['new' => 8, 'contacted' => 30, 'qualified' => 27, 'discarded' => 20 / $closing, 'closed' => 15 * $closing],
            default => ['new' => 2, 'contacted' => 6, 'qualified' => 12, 'discarded' => 42 / $closing, 'closed' => 38 * $closing],
        };
        $status = SubmissionStatus::from((string) $this->pick($weights));

        if ($status === SubmissionStatus::New) {
            return ['status' => $status, 'contacted_at' => null, 'status_changed_at' => null];
        }

        // Primeira resposta: quase sempre no mesmo dia útil ou no seguinte.
        $contactedAt = $at->copy()->addMinutes(match ((string) $this->pick(['same_day' => 60, 'next_day' => 30, 'later' => 10])) {
            'same_day' => fake()->numberBetween(20, 360),
            'next_day' => fake()->numberBetween(16 * 60, 30 * 60),
            default => fake()->numberBetween(2 * 24 * 60, 5 * 24 * 60),
        })->min(now()->subMinutes(5))->max($at);
        $changedAt = $status === SubmissionStatus::Contacted
            ? $contactedAt
            : $contactedAt->copy()->addDays(fake()->numberBetween(1, 20))->min(now()->subMinutes(1));

        return ['status' => $status, 'contacted_at' => $contactedAt, 'status_changed_at' => $changedAt];
    }

    /**
     * Anotações internas do escritório, em ordem, depois da primeira resposta.
     */
    private function notes(FormSubmission $submission): void
    {
        $texts = self::NOTES[$submission->status->value] ?? [];

        if ($texts === [] || $submission->contacted_at === null) {
            return;
        }

        $count = fake()->numberBetween(0, min(3, count($texts)));
        $at = $submission->contacted_at->copy();

        foreach (array_slice(Arr::shuffle($texts), 0, $count) as $text) {
            $at = $at->copy()->addHours(fake()->numberBetween(1, 72))->min(now());
            SubmissionNote::query()->create([
                'form_submission_id' => $submission->id,
                'user_id' => $this->owner?->id,
                'body' => $text,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }
    }

    /**
     * Envios barrados: isca para robôs todo dia (com ondas de ataque), Turnstile de vez
     * em quando e o limite por hora raramente.
     */
    private function blocked(Carbon $day): void
    {
        $wave = fake()->boolean(4);
        $counts = [
            BlockReason::Honeypot->value => $wave ? fake()->numberBetween(25, 70) : fake()->numberBetween(0, 4),
            BlockReason::Turnstile->value => fake()->numberBetween(0, 2),
            BlockReason::RateLimit->value => fake()->boolean(8) ? fake()->numberBetween(1, 3) : 0,
        ];
        $waveHour = fake()->numberBetween(0, 23);
        $rows = [];

        foreach ($counts as $reason => $count) {
            for ($index = 0; $index < $count; $index++) {
                // Ondas de robôs se concentram em poucas horas.
                $hour = $wave && $reason === BlockReason::Honeypot->value ? min(23, $waveHour + fake()->numberBetween(0, 2)) : fake()->numberBetween(0, 23);
                $at = $day->copy()->setTime($hour, fake()->numberBetween(0, 59), fake()->numberBetween(0, 59));

                if ($at->isFuture()) {
                    continue;
                }

                $rows[] = [
                    'reason' => $reason,
                    'category' => fake()->boolean(70) ? Value::string(fake()->randomElement(['residencial', 'reforma', 'interiores', 'comercial', 'outro'])) : null,
                    'device' => fake()->boolean(85) ? DeviceType::Desktop->value : DeviceType::Mobile->value,
                    'country' => (string) $this->pick(['US' => 25, 'BR' => 20, 'RU' => 12, 'CN' => 12, 'VN' => 8, 'IN' => 8, 'NL' => 8, 'DE' => 7]),
                    'created_at' => $at->format('Y-m-d H:i:s'),
                ];
            }
        }

        if ($rows !== []) {
            DB::table('blocked_submissions')->insert($rows);
        }
    }

    private function flush(int $atLeast = 0): void
    {
        if ($this->buffer === [] || count($this->buffer) < $atLeast) {
            return;
        }

        foreach (array_chunk($this->buffer, 1000) as $chunk) {
            DB::table('page_views')->insert($chunk);
        }

        $this->buffer = [];
    }

    /**
     * Sorteio ponderado: devolve a chave conforme os pesos.
     *
     * @param  array<array-key, float|int>  $weights
     */
    private function pick(array $weights): int|string
    {
        $remaining = fake()->randomFloat(6, 0, max(0.000001, array_sum($weights)));

        foreach ($weights as $key => $weight) {
            $remaining -= $weight;

            if ($remaining <= 0 && $weight > 0) {
                return $key;
            }
        }

        return (string) array_key_last(array_filter($weights, fn (float|int $weight): bool => $weight > 0));
    }
}
