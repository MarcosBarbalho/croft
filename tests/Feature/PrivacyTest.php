<?php

use App\Enums\SitePage;
use App\Models\Page;
use App\Settings\AppearanceSettings;
use App\Settings\ContactSettings;
use App\Support\Pages\TableOfContents;

it('shows the default policy with an index and the site data filled in', function (): void {
    app(AppearanceSettings::class)->fill(['site_name' => 'Ateliê Croft'])->save();
    app(ContactSettings::class)->fill(['email' => 'dados@example.com'])->save();

    $this->get(route('privacy'))
        ->assertOk()
        ->assertSee('Ateliê Croft é responsável', false)
        ->assertSee('dados@example.com')
        ->assertSee('href="#quem-somos"', false)
        ->assertSee('id="quem-somos"', false)
        ->assertDontSee('{escritorio}');
});

it('shows the last publication date', function (): void {
    $this->travelTo('2026-12-20 10:00');
    $page = Page::for(SitePage::Privacy);
    $page->saveDraft($page->draftContent());
    $page->publish();

    $this->get(route('privacy'))->assertSee(__('pages.updated_at', ['date' => now()->isoFormat('LL')]));
});

it('strips unsafe markup from the policy text', function (): void {
    $page = Page::for(SitePage::Privacy);
    $content = $page->draftContent();
    $content['content']['body'] = '<h2>Título</h2><p>Oi</p><script>alert(1)</script>';
    $page->saveDraft($content);
    $page->publish();

    $this->get(route('privacy'))->assertSee('Título')->assertDontSee('alert(1)', false);
});

it('gives repeated headings unique ids', function (): void {
    $toc = TableOfContents::from('<h2>Dados</h2><p>a</p><h2>Dados</h2>');

    expect(array_column($toc->items, 'id'))->toBe(['dados', 'dados-2']);
});
