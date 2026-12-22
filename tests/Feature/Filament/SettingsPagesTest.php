<?php

use App\Enums\ThemePreset;
use App\Filament\Pages\ManageAppearance;
use App\Filament\Pages\ManageContact;
use App\Filament\Pages\ManageLayout;
use App\Models\User;
use App\Notifications\TestNotice;
use App\Settings\AppearanceSettings;
use App\Settings\ColorHistorySettings;
use App\Settings\ContactSettings;
use App\Settings\LayoutSettings;
use App\Settings\NotificationSettings;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->actingAs(User::factory()->owner()->create());
});

it('opens every settings page', function (string $url): void {
    $this->get($url)->assertOk();
})->with(['/admin/site/appearance', '/admin/site/contact', '/admin/site/layout']);

it('saves the site name without approval when the colors do not change', function (): void {
    Livewire::test(ManageAppearance::class)
        ->fillForm(['site_name' => 'Ateliê Croft'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(AppearanceSettings::class)->refresh()->site_name)->toBe('Ateliê Croft');
});

it('requires approving the preview to change colors', function (): void {
    Livewire::test(ManageAppearance::class)
        ->fillForm(['color_accent' => '#ff6600'])
        ->call('save')
        ->assertHasFormErrors(['approve_colors' => 'accepted']);

    expect(app(AppearanceSettings::class)->refresh()->color_accent)->not->toBe('#ff6600');

    Livewire::test(ManageAppearance::class)
        ->fillForm(['color_accent' => '#ff6600', 'approve_colors' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(AppearanceSettings::class)->refresh()->color_accent)->toBe('#ff6600')
        ->and(Activity::where('description', 'settings.appearance')->sole()->properties['attributes'])
        ->toBe(['color_accent' => '#ff6600']);
});

it('keeps a history of the colors used and restores an old palette', function (): void {
    Livewire::test(ManageAppearance::class)
        ->fillForm(['color_accent' => '#ff6600', 'palette_name' => 'Laranja', 'approve_colors' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    $palettes = app(ColorHistorySettings::class)->refresh()->palettes;

    expect($palettes)->toHaveCount(2)
        ->and($palettes[0]['name'])->toBe('Laranja')
        ->and($palettes[0]['colors']['color_accent'])->toBe('#ff6600')
        ->and($palettes[1]['name'])->toBe('Padrão')
        ->and($palettes[1]['colors']['color_accent'])->toBe('#7aa2c7');

    // Voltar à combinação anterior: "Usar" preenche as cores para revisar e salvar.
    Livewire::test(ManageAppearance::class)
        ->assertSee('Laranja')
        ->call('usePalette', 1)
        ->assertSchemaStateSet(['color_accent' => '#7aa2c7']);
});

it('moves a reused palette to the top of the history instead of duplicating it', function (): void {
    $history = app(ColorHistorySettings::class);
    $colors = app(AppearanceSettings::class)->colors();

    $history->record($colors, 'Padrão');
    $history->record([...$colors, 'color_accent' => '#ff6600']);
    $history->record($colors);

    expect($history->palettes)->toHaveCount(2)
        ->and($history->palettes[0]['name'])->toBe('Padrão')
        ->and($history->palettes[0]['colors'])->toBe($colors);
});

it('removes palettes from the history but keeps the default and the live one', function (): void {
    $default = app(AppearanceSettings::class)->colors();
    $orange = [...$default, 'color_accent' => '#ff6600'];
    $green = [...$default, 'color_accent' => '#00aa55'];

    // Laranja no ar; histórico: laranja, verde, padrão.
    app(AppearanceSettings::class)->fill($orange)->save();
    $history = app(ColorHistorySettings::class);
    $history->record($green);
    $history->record($orange);
    $history->save();

    $component = Livewire::test(ManageAppearance::class);

    $component->call('removePalette', 0)->assertNotified(__('settings.appearance.history_protected'));
    $component->call('removePalette', 2)->assertNotified(__('settings.appearance.history_protected'));
    $component->call('removePalette', 1)->assertNotified(__('settings.appearance.history_removed'));

    expect(array_column($history->refresh()->palettes, 'colors'))->toBe([$orange, $default]);
});

it('offers presets that all pass the minimum contrast', function (ThemePreset $preset): void {
    expect(ManageAppearance::contrastWarnings($preset->colors()))->toBe([]);
})->with(ThemePreset::cases());

it('warns about low contrast without blocking', function (): void {
    $colors = array_combine(AppearanceSettings::colorFields(), array_fill(0, 7, '#777777'));

    expect(ManageAppearance::contrastWarnings($colors))->toHaveCount(6);
});

it('saves the social links list', function (): void {
    Repeater::fake();

    Livewire::test(ManageContact::class)
        ->fillForm([
            'email' => 'contato@example.com',
            'social_links' => [
                ['network' => 'instagram', 'url' => 'https://instagram.com/croft', 'label' => null, 'visible' => true],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(ContactSettings::class)->refresh()->visibleSocialLinks())->toHaveCount(1);
});

it('rejects a social link that is not http', function (): void {
    Repeater::fake();

    Livewire::test(ManageContact::class)
        ->fillForm([
            'social_links' => [
                ['network' => 'other', 'url' => 'javascript:alert(1)', 'visible' => true],
            ],
        ])
        ->call('save')
        ->assertHasFormErrors();
});

it('turns pages off from the panel', function (): void {
    Livewire::test(ManageLayout::class)
        ->fillForm(['blog_enabled' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(LayoutSettings::class)->refresh()->isEnabled('blog'))->toBeFalse();
});

it('keeps the saved Telegram token when the field is left blank', function (): void {
    $save = fn (array $state) => Livewire::test(ManageContact::class)
        ->fillForm(['notifications' => $state])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertSet('data.notifications.telegram_token', null)
        ->assertDontSee('secret');

    $save(['emails' => ['a@croft.test'], 'telegram_enabled' => true, 'telegram_token' => '123:secret', 'telegram_chat_id' => '42']);
    $save(['telegram_token' => null, 'telegram_chat_id' => '-10042']);

    $settings = app(NotificationSettings::class)->refresh();
    expect($settings->telegram_token)->toBe('123:secret')
        ->and($settings->telegram_chat_id)->toBe('-10042')
        ->and($settings->emails)->toBe(['a@croft.test']);

    // Desligar o Telegram guarda os dados para religar depois.
    $save(['telegram_enabled' => false]);
    expect($settings->refresh())->telegram_token->toBe('123:secret')->telegram_chat_id->toBe('-10042')->usesTelegram()->toBeFalse();
});

it('validates who receives the notices', function (array $state, string $field): void {
    Livewire::test(ManageContact::class)
        ->fillForm(['notifications' => $state])
        ->call('save')
        ->assertHasFormErrors([$field]);
})->with([
    'invalid email' => [['emails' => ['sem-arroba']], 'notifications.emails.0'],
    'accented domain' => [['emails' => ['contato@escritório.com.br']], 'notifications.emails.0'],
    'too many emails' => [['emails' => ['a@x.test', 'b@x.test', 'c@x.test', 'd@x.test', 'e@x.test', 'f@x.test']], 'notifications.emails'],
    'missing token' => [['telegram_enabled' => true, 'telegram_chat_id' => '42'], 'notifications.telegram_token'],
    'malformed token' => [['telegram_enabled' => true, 'telegram_chat_id' => '42', 'telegram_token' => '1/../x'], 'notifications.telegram_token'],
]);

it('sends a test through each channel', function (): void {
    Notification::fake();
    Http::fake(['api.telegram.org/*' => Http::sequence()->push(['ok' => true])->push(status: 401)]);
    app(NotificationSettings::class)->fill(['telegram_token' => '123:saved'])->save();
    $action = fn (string $name): TestAction => TestAction::make($name)->schemaComponent('notifications', schema: 'form');

    Livewire::test(ManageContact::class)
        ->callAction($action('testEmail'))
        ->assertNotified(__('notices.test.failed'))
        ->fillForm(['notifications' => ['emails' => ['a@croft.test'], 'telegram_enabled' => true, 'telegram_chat_id' => '42']])
        ->callAction($action('testEmail'))
        ->assertNotified(__('notices.test.sent'))
        ->callAction($action('testTelegram'))
        ->assertNotified(__('notices.test.sent'))
        ->callAction($action('testTelegram'))
        ->assertNotified(__('notices.test.failed'));

    Notification::assertSentOnDemandTimes(TestNotice::class, 1);
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'bot123:saved/') && $request['chat_id'] === '42');
});
