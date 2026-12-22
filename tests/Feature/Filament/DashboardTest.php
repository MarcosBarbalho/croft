<?php

use App\Enums\ReportDimension;
use App\Enums\ReportMetric;
use App\Filament\Pages\Dashboard;
use App\Models\DashboardPreference;
use App\Models\FormSubmission;
use App\Models\PageView;
use App\Models\User;
use App\Support\Reports\Block;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::factory()->owner()->create());
});

it('opens on the overview with the last 30 days', function (): void {
    PageView::query()->create(['visitor' => 'a', 'path' => '/', 'route' => 'home', 'source' => 'search', 'device' => 'desktop', 'created_at' => now()->subDay()]);
    FormSubmission::factory()->create(['category_name' => 'Reforma']);

    $this->get(Dashboard::getUrl())->assertOk()->assertSee('Do clique ao contrato')->assertSee('Reforma');

    Livewire::test(Dashboard::class)
        ->assertSet('period', '30d')
        ->assertSee(now()->subDays(29)->format('d/m/Y'));
});

it('switches tabs and periods', function (string $tab, string $text): void {
    Livewire::test(Dashboard::class)
        ->call('setTab', $tab)
        ->assertSee($text)
        ->call('setPeriod', '12m')
        ->assertSee(now()->subDays(364)->format('d/m/Y'))
        ->call('setPeriod', 'custom')
        ->set('from', '2026-01-01')
        ->set('until', '2026-01-31')
        ->assertSee('01/01/2026 – 31/01/2026');
})->with([
    'overview' => ['overview', 'O que pedem e o que fecha'],
    'traffic' => ['traffic', 'Horários de pico'],
    'pipeline' => ['pipeline', 'Proteção contra spam'],
]);

it('is visible to Support too', function (): void {
    $this->actingAs(User::factory()->support()->create());

    Livewire::test(Dashboard::class)->call('setTab', 'pipeline')->assertOk();
});

it('opens with an invalid date in the URL', function (): void {
    $this->get(Dashboard::getUrl(['period' => 'custom', 'from' => 'abc', 'until' => '2026-12-01']))->assertOk();
    $this->get(Dashboard::getUrl(['tab' => "\xFF", 'period' => 'custom', 'from' => "\xFF", 'until' => '2026-12-01']))->assertOk();
});

it('renders the overview with an empty database', function (): void {
    Livewire::test(Dashboard::class)
        ->assertOk()
        ->assertSee('Nenhuma resposta a esta pergunta no período.')
        ->assertDontSeeHtml('<section class="tdash-attention"');
});

it('filters submissions by category without changing the visitors', function (): void {
    foreach (['a', 'b', 'c'] as $visitor) {
        PageView::query()->create(['visitor' => $visitor, 'path' => '/', 'route' => 'home', 'source' => 'search', 'device' => 'desktop', 'created_at' => now()->subDay()]);
    }
    FormSubmission::factory()->create(['category_name' => 'Reforma']);
    FormSubmission::factory()->count(2)->create(['category_name' => 'Residencial']);

    $values = fn ($page): array => collect($page->viewData('data')['kpis'])->take(2)->pluck('kpi.value')->all();
    $page = Livewire::test(Dashboard::class);

    expect($values($page))->toBe([3, 3]);

    $page->call('toggleFilter', 'category', 'Reforma')
        ->assertSee('Não usa o filtro: Tipo do pedido.')
        ->assertSee('As visitas não usam o filtro: Tipo do pedido.');

    expect($values($page))->toBe([3, 1]);
});

it('ignores invalid filters in the URL', function (mixed $filters): void {
    $this->get(Dashboard::getUrl(['filters' => $filters]))->assertOk();
    Livewire::withQueryParams(['filters' => $filters])->test(Dashboard::class)->assertViewHas('activeFilters', []);
})->with([
    'text' => ['abc'],
    'unknown key' => [['hack' => ['1']]],
    'text instead of a list' => [['source' => 'search']],
    'nested list' => [['category' => [['a' => 'b']]]],
    'unknown value' => [['device' => ['fridge']]],
    'broken text' => [['city' => ["\xFF"]]],
]);

it('saves, applies and deletes a search only for the current user', function (): void {
    $other = User::factory()->support()->create();
    $searches = fn (User $user): array => DashboardPreference::for($user)->savedSearches();

    $page = Livewire::test(Dashboard::class)
        ->call('toggleFilter', 'device', 'mobile')
        ->call('saveSearch', 'Só celular')
        ->assertHasNoErrors()
        ->call('clearFilters')
        ->call('applySearch', 'Só celular')
        ->assertSet('filters', ['device' => ['mobile']]);

    expect($searches(auth()->user()))->toBe([['name' => 'Só celular', 'filters' => ['device' => ['mobile']]]])
        ->and($searches($other))->toBe([]);

    $page->call('deleteSearch', 'Outra')->call('deleteSearch', 'Só celular');

    expect($searches(auth()->user()))->toBe([]);
});

it('stops at 10 saved searches', function (): void {
    $page = Livewire::test(Dashboard::class)->call('toggleFilter', 'device', 'mobile');

    foreach (range(1, 10) as $number) {
        $page->call('saveSearch', "Busca {$number}")->assertHasNoErrors();
    }

    $page->call('saveSearch', 'Busca 1')->assertHasNoErrors()
        ->call('saveSearch', 'Busca 11')->assertHasErrors('search');
});

it('reorders, resizes and hides blocks only for the current user', function (): void {
    $other = User::factory()->support()->create();
    $ids = fn (User $user): array => array_column(DashboardPreference::for($user)->blockList(), 'id');
    $default = $ids($other);

    $page = Livewire::test(Dashboard::class)
        ->set('editing', true)
        ->call('reorder', ['latest', 'nope', 'funnel'])
        ->call('moveBlock', 'funnel', -1)
        ->call('resizeBlock', 'funnel', 12)
        ->call('resizeBlock', 'latest', 99)
        ->call('toggleBlock', 'latest')
        ->assertSee('Escondidos:');

    $blocks = array_column(DashboardPreference::for(auth()->user())->blockList(), null, 'id');

    expect(array_slice($ids(auth()->user()), 0, 2))->toBe(['funnel', 'latest'])
        ->and($blocks)->toHaveCount(count($default))
        ->and($blocks['funnel']->size)->toBe(12)
        ->and($blocks['latest']->size)->toBe(12)
        ->and($blocks['latest']->hidden)->toBeTrue()
        ->and(array_column(array_column($page->viewData('data')['blocks'], 'block'), 'id'))->not->toContain('latest')
        ->and($ids($other))->toBe($default);
});

it('creates, edits and deletes a block', function (): void {
    $page = Livewire::test(Dashboard::class)
        ->set('editing', true)
        ->call('newBlock')
        ->set('draft.split', 'status')
        ->set('draft.metric', 'visitors')
        ->assertSet('draft.split', 'day')
        ->set('draft.split', 'device')
        ->call('saveBlock')
        ->assertSet('draft', null)
        ->assertSee('Visitantes por aparelho');

    $id = DashboardPreference::for(auth()->user())->blockList()[0]->id;

    $page->call('editBlock', $id)
        ->set('draft.title', 'Meu quadro')
        ->call('saveBlock')
        ->assertSee('Meu quadro')
        ->call('deleteBlock', 'funnel')
        ->call('deleteBlock', $id)
        ->assertDontSee('Meu quadro')
        ->assertSee('Do clique ao contrato');
});

it('stops at 20 custom blocks', function (): void {
    $blocks = array_map(fn (int $n): array => ['id' => 'c_'.str_pad((string) $n, 8, '0', STR_PAD_LEFT), 'size' => 3, 'metric' => 'submissions', 'format' => 'number'], range(1, 20));
    DashboardPreference::factory()->for(auth()->user())->create(['blocks' => $blocks]);

    Livewire::test(Dashboard::class)->set('editing', true)->call('newBlock')->call('saveBlock')->assertHasErrors('block');
});

it('lets the filter of the block win over the one of the page', function (): void {
    FormSubmission::factory()->count(3)->create(['category_name' => 'Reforma', 'source' => 'search']);
    FormSubmission::factory()->create(['category_name' => 'Residencial', 'source' => 'search']);
    FormSubmission::factory()->create(['category_name' => 'Residencial', 'source' => 'social']);
    DashboardPreference::factory()->for(auth()->user())->create(['blocks' => [
        ['id' => 'c_abcd1234', 'size' => 3, 'metric' => 'submissions', 'format' => 'number', 'filters' => ['category' => ['Residencial']]],
    ]]);

    $page = Livewire::withQueryParams(['filters' => ['category' => ['Reforma'], 'source' => ['search']]])->test(Dashboard::class);

    expect($page->viewData('data')['blocks'][0]['data']['total'])->toBe(1);
});

it('restores the default layout and keeps the searches', function (): void {
    Livewire::test(Dashboard::class)
        ->call('toggleFilter', 'device', 'mobile')
        ->call('saveSearch', 'Só celular')
        ->set('editing', true)
        ->call('newBlock')
        ->call('saveBlock')
        ->call('resetBlocks');

    $preference = DashboardPreference::for(auth()->user());

    expect($preference->blocks)->toBeNull()
        ->and($preference->savedSearches())->toHaveCount(1);
});

it('survives a tampered draft', function (array $draft): void {
    Livewire::test(Dashboard::class)->set('editing', true)->set('draft', $draft)->call('saveBlock')->assertOk();

    expect(DashboardPreference::for(auth()->user())->blocks)->toBeNull();
})->with([
    'empty' => [[]],
    'lists' => [['id' => ['x'], 'metric' => ['y'], 'split' => ['z'], 'format' => [], 'title' => [], 'filters' => 'q']],
]);

it('never builds a block from an open question', function (): void {
    Livewire::test(Dashboard::class)
        ->set('editing', true)
        ->call('newBlock')
        ->set('draft.split', 'answer:nome')
        ->assertSet('draft.split', 'day')
        ->call('saveBlock');

    expect(DashboardPreference::for(auth()->user())->blockList()[0]->answerKey)->toBeNull();
});

it('explains every card of each tab', function (string $locale): void {
    app()->setLocale($locale);
    FormSubmission::factory()->create(['category_name' => 'Reforma']);

    foreach (['overview', 'traffic', 'pipeline'] as $tab) {
        $html = Livewire::test(Dashboard::class)->call('setTab', $tab)->html();

        // Uma chave de tradução que falta apareceria no texto.
        expect($html)->toContain('tdash-info__panel')->not->toContain('dashboard-info.');
    }

    foreach (ReportMetric::cases() as $metric) {
        expect(array_keys($metric->info()))->toBe(['what', 'how', 'read']);
    }

    foreach (ReportDimension::cases() as $dimension) {
        expect(__("dashboard-info.dimensions.{$dimension->value}"))->not->toContain('dashboard-info.');
    }

    foreach (['unanswered', 'stalled_contacted', 'stalled_qualified', 'abandoned'] as $item) {
        expect(__("dashboard-info.attention.{$item}"))->toHaveKeys(['what', 'how', 'read']);
    }
})->with(['pt_BR', 'en']);

it('explains a custom block by its metric and split', function (): void {
    $block = Block::fromArray(['id' => 'c_abcd1234', 'size' => 4, 'metric' => 'closed', 'dimension' => 'source', 'format' => 'bars']);

    expect($block?->info())->toMatchArray([
        'how' => __('dashboard-info.metrics.closed.how'),
        'split' => __('dashboard-info.dimensions.source'),
    ]);
});
