<?php

use App\Filament\Pages\Dashboard;
use App\Models\DashboardPreference;
use App\Models\FormSubmission;
use App\Models\PageView;
use App\Models\User;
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
});

it('renders the overview with an empty database', function (): void {
    Livewire::test(Dashboard::class)
        ->assertOk()
        ->assertSee('Nenhuma resposta a esta pergunta no período.')
        ->assertDontSee('sem resposta');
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
]);

it('saves, applies and deletes a search only for the current user', function (): void {
    $other = User::factory()->support()->create();
    $searches = fn (User $user): array => DashboardPreference::for($user)->savedSearches();

    $page = Livewire::test(Dashboard::class)
        ->call('toggleFilter', 'device', 'mobile')
        ->call('saveSearch', 'Só celular')
        ->assertHasNoErrors()
        ->call('clearFilters')
        ->call('applySearch', 0)
        ->assertSet('filters', ['device' => ['mobile']]);

    expect($searches(auth()->user()))->toBe([['name' => 'Só celular', 'filters' => ['device' => ['mobile']]]])
        ->and($searches($other))->toBe([]);

    $page->call('deleteSearch', 0);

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
