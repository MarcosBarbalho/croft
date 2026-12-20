<?php

use App\Models\Post;
use App\Models\Project;

it('highlights published projects and the latest published posts', function (): void {
    $featured = Project::factory()->published()->featured()->create(['sort_order' => 9]);
    $draftProject = Project::factory()->create();
    $post = Post::factory()->published()->create();
    $draftPost = Post::factory()->draft()->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee($featured->title)
        ->assertSee($post->title)
        ->assertDontSee($draftProject->title)
        ->assertDontSee($draftPost->title);
});

it('shows at most three projects, featured first', function (): void {
    Project::factory(3)->published()->create(['sort_order' => 0]);
    $featured = Project::factory()->published()->featured()->create(['sort_order' => 9]);

    $this->get(route('home'))->assertViewHas('projects', fn ($projects): bool => $projects->count() === 3
        && $projects->first()->is($featured));
});

it('hides empty sections', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee(__('site.home.from_blog'));
});
