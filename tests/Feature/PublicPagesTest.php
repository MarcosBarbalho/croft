<?php

use App\Models\Post;
use App\Models\Project;

it('renders the static public pages', function (string $route): void {
    $this->get(route($route))->assertOk();
})->with(['home', 'projects.index', 'posts.index', 'about', 'contact', 'privacy']);

it('shows a published post and hides drafts and scheduled posts', function (): void {
    $published = Post::factory()->published()->create();

    $this->get(route('posts.show', $published->slug))->assertOk()->assertSee($published->title);
    $this->get(route('posts.show', Post::factory()->draft()->create()->slug))->assertNotFound();
    $this->get(route('posts.show', Post::factory()->scheduled()->create()->slug))->assertNotFound();
});

it('shows a published project and hides drafts', function (): void {
    $published = Project::factory()->published()->create();

    $this->get(route('projects.show', $published->slug))->assertOk()->assertSee($published->title);
    $this->get(route('projects.show', Project::factory()->create()->slug))->assertNotFound();
});

it('renders the custom 404 page', function (): void {
    $this->get('/pagina-que-nao-existe')
        ->assertNotFound()
        ->assertSee(__('site.errors.404.title'));
});
