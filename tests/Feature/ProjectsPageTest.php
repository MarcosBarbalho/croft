<?php

use App\Enums\ProjectCategory;
use App\Http\Controllers\ProjectController;
use App\Models\Project;

it('lists published projects with category filters and counts', function (): void {
    Project::factory()->published()->count(2)->create(['category' => ProjectCategory::Residential, 'year' => 2020]);
    Project::factory()->published()->create(['category' => ProjectCategory::Commercial, 'year' => 2025, 'title' => 'Loja Centro']);
    Project::factory()->create(['title' => 'Rascunho secreto']);

    $this->get(route('projects.index'))
        ->assertOk()
        ->assertSee(trans_choice('pages.projects.count', 3).' · 2020–2025')
        ->assertSee('categoria=residential', false)
        ->assertDontSee('categoria=interiors', false)
        ->assertDontSee('Rascunho secreto');

    $this->get(route('projects.index', ['categoria' => 'commercial']))
        ->assertSee('Loja Centro')
        ->assertSeeInOrder(['aria-current="page"', ProjectCategory::Commercial->getLabel()], false);
});

it('paginates the mosaic', function (): void {
    Project::factory()->published()->count(ProjectController::PER_PAGE + 1)->create();

    $this->get(route('projects.index'))->assertSee('rel="next"', false);
    $this->get(route('projects.index', ['page' => 2]))->assertOk()->assertSee('rel="prev"', false);
});

it('shows a project with its facts and the neighbours', function (): void {
    $older = Project::factory()->published()->create(['published_at' => now()->subDays(3), 'title' => 'Casa Antiga']);
    $project = Project::factory()->published()->create(['published_at' => now()->subDays(2), 'location' => 'Curitiba', 'area' => 280]);
    $newer = Project::factory()->published()->create(['published_at' => now()->subDay(), 'title' => 'Casa Nova']);

    $this->get(route('projects.show', $project->slug))
        ->assertOk()
        ->assertSee('Curitiba')
        ->assertSee('280 m²')
        ->assertSee(route('projects.show', $newer->slug))
        ->assertSeeInOrder([__('pages.projects.next'), 'Casa Antiga']);
});

it('wraps around to the newest project after the oldest', function (): void {
    $oldest = Project::factory()->published()->create(['published_at' => now()->subDays(2)]);
    Project::factory()->published()->create(['published_at' => now()->subDay(), 'title' => 'Mais Nova']);

    $this->get(route('projects.show', $oldest->slug))
        ->assertSeeInOrder([__('pages.projects.next'), 'Mais Nova']);
});

it('has no previous link on the newest project', function (): void {
    Project::factory()->published()->create(['published_at' => now()->subDay()]);
    $newest = Project::factory()->published()->create(['published_at' => now()->subMinute()]);

    $this->get(route('projects.show', $newest->slug))->assertDontSee(__('pages.projects.previous'));
});
