<?php

use App\Enums\SitePage;
use App\Models\Page;
use App\Settings\ArchitectSettings;
use App\Settings\LayoutSettings;
use Illuminate\Support\Facades\URL;

it('shows the about sections with the global architect block', function (): void {
    app(ArchitectSettings::class)->fill(['name' => 'Ana Croft'])->save();

    $this->get(route('about'))
        ->assertOk()
        ->assertSee(__('pages.defaults.about.hero.title'))
        ->assertSee(__('pages.defaults.about.behind_the_scenes.title'))
        ->assertSee('Ana Croft');
});

it('keeps fixed sections visible and hides the others', function (): void {
    $page = Page::for(SitePage::About);
    $content = $page->draftContent();
    $content['hero']['visible'] = false;
    $content['numbers']['visible'] = false;
    $page->saveDraft($content);
    $page->publish();

    $this->get(route('about'))
        ->assertSee(__('pages.defaults.about.hero.title'))
        ->assertDontSee(__('pages.defaults.about.numbers.items.0.label'));
});

it('previews a turned off page through a signed link', function (): void {
    app(LayoutSettings::class)->fill(['about_enabled' => false])->save();

    $this->get(route('about'))->assertNotFound();
    $this->get(URL::temporarySignedRoute('about', now()->addHour(), ['preview' => 1]))->assertOk();
});
