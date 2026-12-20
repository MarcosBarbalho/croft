<?php

use App\Settings\AppearanceSettings;
use App\Settings\ContactSettings;
use App\Settings\LayoutSettings;

it('injects the theme colors and site name into the layout', function (): void {
    app(AppearanceSettings::class)->fill(['site_name' => 'Ateliê Croft', 'color_accent' => '#FF6600'])->save();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('--color-accent: #ff6600;', false)
        ->assertSee('Ateliê Croft');
});

it('never lets an invalid color reach the CSS', function (): void {
    app(AppearanceSettings::class)->fill(['color_accent' => 'red;}</style><script>alert(1)</script>'])->save();

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('alert(1)', false)
        ->assertSee('--color-accent: #000000;', false);
});

it('turns off a disabled page and removes it from the menu', function (): void {
    app(LayoutSettings::class)->fill(['blog_enabled' => false])->save();

    $this->get(route('posts.index'))->assertNotFound();
    $this->get(route('home'))->assertOk()->assertDontSee('href="'.route('posts.index').'"', false);
});

it('keeps home, contact and privacy always on', function (): void {
    app(LayoutSettings::class)->fill(['projects_enabled' => false, 'blog_enabled' => false, 'about_enabled' => false])->save();

    $this->get(route('home'))->assertOk();
    $this->get(route('contact'))->assertOk();
    $this->get(route('privacy'))->assertOk();
    $this->get(route('about'))->assertNotFound();
});

it('shows only visible and safe social links', function (): void {
    app(ContactSettings::class)->fill([
        'email' => 'contato@example.com',
        'social_links' => [
            ['network' => 'instagram', 'url' => 'https://instagram.com/croft', 'label' => null, 'visible' => true],
            ['network' => 'linkedin', 'url' => 'https://linkedin.com/in/hidden', 'label' => null, 'visible' => false],
            ['network' => 'other', 'url' => 'javascript:alert(1)', 'label' => 'Ruim', 'visible' => true],
            ['network' => 'other', 'url' => 'https://portfolio.example.com', 'label' => 'Portfólio', 'icon' => null, 'visible' => true],
            ['network' => 'other', 'url' => 'https://houzz.example.com', 'label' => 'Próprio', 'icon' => 'social-icons/meu.svg', 'visible' => true],
        ],
    ])->save();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('mailto:contato@example.com', false)
        ->assertSee('https://instagram.com/croft', false)
        ->assertDontSee('linkedin.com/in/hidden', false)
        ->assertDontSee('javascript:alert(1)', false)
        ->assertSee('Portfólio')
        ->assertSee('<circle cx="12" cy="12" r="9"/>', false) // globo padrão
        ->assertSee("/storage/social-icons/meu.svg')", false);
});

it('ignores a tampered custom icon path', function (): void {
    app(ContactSettings::class)->fill([
        'social_links' => [
            ['network' => 'other', 'url' => 'https://example.com', 'icon' => '../../.env', 'visible' => true],
        ],
    ])->save();

    $this->get(route('home'))->assertOk()->assertDontSee('.env', false);
});

it('shows the final contact block everywhere but the contact page', function (): void {
    $title = app(LayoutSettings::class)->final_cta_title;

    $this->get(route('about'))->assertSee($title);
    // O título padrão do Contato é igual ao do bloco; confere pela marcação do bloco.
    $this->get(route('contact'))->assertDontSee('class="final-cta"', false);

    app(LayoutSettings::class)->fill(['final_cta_visible' => false])->save();

    $this->get(route('about'))->assertDontSee($title);
});
