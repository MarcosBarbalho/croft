<?php

use App\Filament\Pages\Dashboard;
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
