<?php

use App\Enums\ProjectCategory;
use App\Enums\ProjectSituation;
use App\Models\Project;

it('only exposes published projects whose date has arrived', function (): void {
    $visible = Project::factory()->published()->create();
    Project::factory()->create();
    Project::factory()->scheduled()->create();

    expect(Project::published()->pluck('id')->all())->toBe([$visible->id]);
});

it('orders projects by manual order, then by most recent', function (): void {
    $older = Project::factory()->published()->create(['sort_order' => 1, 'published_at' => now()->subYear()]);
    $newer = Project::factory()->published()->create(['sort_order' => 1, 'published_at' => now()->subDay()]);
    $first = Project::factory()->published()->create(['sort_order' => 0]);

    expect(Project::ordered()->pluck('id')->all())->toBe([$first->id, $newer->id, $older->id]);
});

it('casts category and situation', function (): void {
    $project = Project::factory()->create(['category' => ProjectCategory::Interiors, 'situation' => ProjectSituation::Completed])->fresh();

    expect($project?->category)->toBe(ProjectCategory::Interiors)
        ->and($project?->situation)->toBe(ProjectSituation::Completed);
});
