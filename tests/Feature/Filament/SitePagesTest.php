<?php

use App\Enums\SitePage;
use App\Filament\Pages\ManageArchitect;
use App\Filament\Pages\SitePages\ManageHomePage;
use App\Models\Page;
use App\Models\User;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->actingAs(User::factory()->owner()->create());
});

it('edits the global architect block used on the home page', function (): void {
    $this->get('/admin/site/architect')->assertOk();

    Livewire::test(ManageArchitect::class)
        ->fillForm(['name' => 'Ana Croft', 'registration' => 'CAU A123'])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get(route('home'))->assertSee('Ana Croft')->assertSee('CAU A123');
});

it('opens the page editors', function (string $url, string $section): void {
    $this->get($url)->assertOk()->assertSee(__($section));
})->with([
    ['/admin/pages/home', 'pages.sections.home.architect'],
    ['/admin/pages/about', 'pages.sections.about.behind_the_scenes'],
    ['/admin/pages/contact', 'pages.sections.contact.success'],
    ['/admin/pages/privacy', 'pages.sections.privacy.content'],
    ['/admin/pages/projects', 'pages.sections.projects.header'],
    ['/admin/pages/blog', 'pages.sections.blog.author'],
]);

it('saves a draft without changing the live site, then publishes it', function (): void {
    Livewire::test(ManageHomePage::class)
        ->fillForm(['architect.quote' => 'Ana Croft', 'blog.visible' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    $page = Page::for(SitePage::Home);

    expect($page->draftContent()['architect']['quote'])->toBe('Ana Croft')
        ->and($page->publishedContent()['architect']['quote'])->not->toBe('Ana Croft')
        ->and(Activity::where('event', 'draft_saved')->sole()->properties['attributes'])->toHaveKeys(['architect', 'blog']);

    Livewire::test(ManageHomePage::class)
        ->callAction('publish')
        ->assertHasNoActionErrors();

    expect(Page::for(SitePage::Home)->publishedContent()['architect']['quote'])->toBe('Ana Croft')
        ->and(Activity::where('event', 'published')->exists())->toBeTrue();
});

it('requires the fields marked as required', function (): void {
    Livewire::test(ManageHomePage::class)
        ->fillForm(['projects.title' => ''])
        ->call('save')
        ->assertHasFormErrors(['projects.title' => 'required']);
});

it('discards the draft back to the live content', function (): void {
    Livewire::test(ManageHomePage::class)
        ->fillForm(['architect.quote' => 'Ana Croft'])
        ->call('save')
        ->callAction('discard')
        ->assertFormSet(['architect.quote' => __('pages.defaults.home.architect.quote')]);

    expect(Page::for(SitePage::Home)->hasUnpublishedChanges())->toBeFalse();
});

it('previews the draft only through a signed link', function (): void {
    $page = Page::for(SitePage::Home);
    $content = $page->draftContent();
    $content['architect']['quote'] = 'Ana Croft';
    $page->saveDraft($content);

    $this->get(URL::temporarySignedRoute('home', now()->addHour(), ['preview' => 1]))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('Ana Croft')
        ->assertSee(__('pages.preview_banner'));

    $this->get(route('home', ['preview' => 1]))
        ->assertOk()
        ->assertDontSee('Ana Croft')
        ->assertDontSee(__('pages.preview_banner'));
});
