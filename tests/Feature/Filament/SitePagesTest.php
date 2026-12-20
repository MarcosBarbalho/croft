<?php

use App\Enums\SitePage;
use App\Filament\Pages\SitePages\ManageHomePage;
use App\Models\Page;
use App\Models\User;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->actingAs(User::factory()->owner()->create());
});

it('opens the home editor', function (): void {
    $this->get('/admin/pages/home')->assertOk()->assertSee(__('pages.sections.home.architect'));
});

it('saves a draft without changing the live site, then publishes it', function (): void {
    Livewire::test(ManageHomePage::class)
        ->fillForm(['architect.name' => 'Ana Croft', 'blog.visible' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    $page = Page::for(SitePage::Home);

    expect($page->draftContent()['architect']['name'])->toBe('Ana Croft')
        ->and($page->publishedContent()['architect']['name'])->not->toBe('Ana Croft')
        ->and(Activity::where('event', 'draft_saved')->sole()->properties['attributes'])->toHaveKeys(['architect', 'blog']);

    Livewire::test(ManageHomePage::class)
        ->callAction('publish')
        ->assertHasNoActionErrors();

    expect(Page::for(SitePage::Home)->publishedContent()['architect']['name'])->toBe('Ana Croft')
        ->and(Activity::where('event', 'published')->exists())->toBeTrue();
});

it('requires the fields marked as required', function (): void {
    Livewire::test(ManageHomePage::class)
        ->fillForm(['architect.name' => ''])
        ->call('save')
        ->assertHasFormErrors(['architect.name' => 'required']);
});

it('discards the draft back to the live content', function (): void {
    Livewire::test(ManageHomePage::class)
        ->fillForm(['architect.name' => 'Ana Croft'])
        ->call('save')
        ->callAction('discard')
        ->assertFormSet(['architect.name' => __('pages.defaults.home.architect.name')]);

    expect(Page::for(SitePage::Home)->hasUnpublishedChanges())->toBeFalse();
});

it('previews the draft only through a signed link', function (): void {
    $page = Page::for(SitePage::Home);
    $content = $page->draftContent();
    $content['architect']['name'] = 'Ana Croft';
    $page->saveDraft($content);

    $this->get(URL::temporarySignedRoute('pages.preview', now()->addHour(), ['page' => SitePage::Home]))
        ->assertOk()
        ->assertSee('Ana Croft')
        ->assertSee(__('pages.preview_banner'));

    $this->get(route('pages.preview', ['page' => SitePage::Home]))->assertForbidden();
});
