<?php

use App\Models\Post;
use App\Models\Project;

dataset('public pages', [
    'home' => '/',
    'projects' => '/projetos',
    'blog' => '/blog',
    'about' => '/sobre',
    'contact' => '/contato',
    'privacy' => '/privacidade',
]);

it('renders public pages without errors or accessibility issues', function (string $url): void {
    visit($url)->assertNoSmoke()->assertNoAccessibilityIssues();
})->with('public pages');

it('renders public pages on mobile', function (string $url): void {
    visit($url)->on()->mobile()->assertNoSmoke()->assertNoAccessibilityIssues();
})->with('public pages');

it('renders post and project detail pages', function (): void {
    $post = Post::factory()->published()->create();
    $project = Project::factory()->published()->create();

    visit(["/blog/{$post->slug}", "/projetos/{$project->slug}"])->assertNoSmoke();
});

it('opens and closes the mobile menu', function (): void {
    visit('/')->on()->mobile()
        ->assertMissing('#site-nav-menu')
        ->click('@nav-toggle')
        ->assertVisible('#site-nav-menu')
        ->assertAttribute('@nav-toggle', 'aria-expanded', 'true')
        // Fechar tem transição de saída: confere o estado, não a visibilidade instantânea.
        ->click('@nav-toggle')
        ->assertAttribute('@nav-toggle', 'aria-expanded', 'false');
});

it('renders the panel login page without JavaScript errors or console logs', function (): void {
    visit('/admin/login')->assertNoSmoke();
});
