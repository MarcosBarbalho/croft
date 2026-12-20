<?php

use App\Enums\SitePage;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Settings\LayoutSettings;

it('shows the default content with published projects and posts', function (): void {
    $project = Project::factory()->published()->create();
    $draftProject = Project::factory()->create();
    $post = Post::factory()->published()->create();
    $draftPost = Post::factory()->draft()->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee(__('pages.defaults.home.architect.quote'))
        ->assertSee($project->title)
        ->assertSee($post->title)
        ->assertDontSee($draftProject->title)
        ->assertDontSee($draftPost->title);
});

it('shows the most recent projects first', function (): void {
    Project::factory(4)->published()->create(['published_at' => now()->subMonth()]);
    $latest = Project::factory()->published()->create(['published_at' => now()->subDay()]);

    $this->get(route('home'))->assertSeeInOrder([$latest->title, __('pages.defaults.home.about.title')]);
    expect(substr_count($this->get(route('home'))->getContent(), 'class="project-tile '))->toBe(4);
});

it('shows only published content and hides hidden sections', function (): void {
    $page = Page::for(SitePage::Home);
    $content = $page->draftContent();
    $content['architect']['quote'] = 'Ana Croft';
    $content['about']['visible'] = false;
    $page->saveDraft($content);

    $this->get(route('home'))
        ->assertDontSee('Ana Croft')
        ->assertSee(__('pages.defaults.home.about.title'));

    $page->publish();

    $this->get(route('home'))
        ->assertSee('Ana Croft')
        ->assertDontSee(__('pages.defaults.home.about.title'));
});

it('drops sections whose page is turned off', function (): void {
    Project::factory()->published()->create(['title' => 'Casa Pátio']);
    app(LayoutSettings::class)->fill(['projects_enabled' => false, 'about_enabled' => false])->save();

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Casa Pátio')
        ->assertDontSee(__('pages.defaults.home.about.link_label'));
});
