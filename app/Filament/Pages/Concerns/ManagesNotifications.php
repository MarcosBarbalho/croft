<?php

namespace App\Filament\Pages\Concerns;

use App\Enums\NoticeError;
use App\Exceptions\NoticeFailed;
use App\Notifications\TestNotice;
use App\Settings\NotificationSettings;
use App\Support\Notifications\Telegram;
use App\Support\Value;
use Filament\Actions\Action;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Notification as Mailer;
use Throwable;

/**
 * Seção "Avisos de novos pedidos" da tela Contato. A SettingsPage só cuida de uma
 * classe de configurações; aqui a página carrega e salva também NotificationSettings,
 * no estado `notifications`. O token salvo nunca volta para o navegador.
 */
trait ManagesNotifications
{
    /** Limite de emails avisados (definido no código). */
    private const int MAX_EMAILS = 5;

    private const string TOKEN_PATTERN = '/^\d+:[\w-]+$/';

    private function notificationsSection(): Section
    {
        return Section::make(__('notices.settings.title'))
            ->key('notifications')
            ->statePath('notifications')
            ->description(__('notices.settings.help'))
            ->columnSpanFull()
            ->columns(2)
            ->schema([
                Callout::make(__('notices.settings.nobody'))
                    ->warning()
                    ->columnSpanFull()
                    ->visible(fn (Get $get): bool => self::emails($get('emails')) === [] && ! $get('telegram_enabled')),
                TagsInput::make('emails')
                    ->label(__('notices.settings.emails'))
                    ->helperText(__('notices.settings.emails_help', ['max' => self::MAX_EMAILS]))
                    ->placeholder(__('notices.settings.emails_placeholder'))
                    ->splitKeys([',', ';', ' ', 'Tab'])
                    ->rules(['array', 'max:'.self::MAX_EMAILS])
                    ->nestedRecursiveRules(['email:filter', 'max:255', 'distinct:ignore_case'])
                    ->live()
                    ->columnSpanFull(),
                Toggle::make('telegram_enabled')
                    ->label(__('notices.settings.telegram'))
                    ->helperText(__('notices.settings.telegram_help'))
                    ->live()
                    ->columnSpanFull(),
                TextInput::make('telegram_token')
                    ->label(__('notices.settings.token'))
                    ->helperText(fn (): string => __($this->hasSavedToken() ? 'notices.settings.token_saved' : 'notices.settings.token_help'))
                    ->password()
                    ->autocomplete('new-password')
                    ->trim()
                    ->regex(self::TOKEN_PATTERN)
                    ->validationMessages(['regex' => __('notices.errors.invalid_token')])
                    ->required(fn (): bool => ! $this->hasSavedToken())
                    ->visible(fn (Get $get): bool => (bool) $get('telegram_enabled')),
                TextInput::make('telegram_chat_id')
                    ->label(__('notices.settings.chat_id'))
                    ->helperText(__('notices.settings.chat_id_help'))
                    ->trim()
                    ->regex('/^(-?\d+|@\w+)$/')
                    ->required()
                    ->visible(fn (Get $get): bool => (bool) $get('telegram_enabled')),
            ])
            ->footerActions([
                Action::make('testEmail')
                    ->label(__('notices.settings.test_email'))
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->color('gray')
                    ->action(fn () => $this->sendTestEmail()),
                Action::make('testTelegram')
                    ->label(__('notices.settings.test_telegram'))
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->color('gray')
                    ->visible(fn (): bool => (bool) $this->typed('telegram_enabled'))
                    ->action(fn () => $this->sendTestTelegram()),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function notificationsState(): array
    {
        $settings = app(NotificationSettings::class);

        return [
            'emails' => $settings->emails,
            'telegram_enabled' => $settings->telegram_enabled,
            'telegram_token' => null,
            'telegram_chat_id' => $settings->telegram_chat_id,
        ];
    }

    /**
     * Campos escondidos (Telegram desligado) e o token em branco mantêm o que já estava.
     */
    private function saveNotifications(mixed $data): void
    {
        $data = is_array($data) ? $data : [];
        $settings = app(NotificationSettings::class);

        $settings->fill([
            'emails' => self::emails($data['emails'] ?? []),
            'telegram_enabled' => (bool) ($data['telegram_enabled'] ?? false),
            'telegram_token' => Value::nullableString($data['telegram_token'] ?? null) ?? $settings->telegram_token,
            'telegram_chat_id' => Value::nullableString($data['telegram_chat_id'] ?? null) ?? $settings->telegram_chat_id,
        ])->save();
    }

    /**
     * Depois de salvo, o token digitado sai do estado da página.
     */
    private function forgetTypedToken(): void
    {
        if (is_array($this->data['notifications'] ?? null)) {
            $this->data['notifications']['telegram_token'] = null;
        }
    }

    private function sendTestEmail(): void
    {
        $emails = array_slice(self::emails($this->typed('emails')), 0, self::MAX_EMAILS);

        if ($emails === []) {
            $this->testFailed(__('notices.test.no_email'));

            return;
        }

        try {
            Mailer::route('mail', $emails)->notifyNow(new TestNotice);
        } catch (Throwable $exception) {
            report($exception);
            $this->testFailed(__('notices.test.unavailable'));

            return;
        }

        $this->testSent(__('notices.test.email_sent', ['emails' => implode(', ', $emails)]));
    }

    private function sendTestTelegram(): void
    {
        $token = trim(Value::string($this->typed('telegram_token')));
        $token = $token === '' ? (string) app(NotificationSettings::class)->telegram_token : $token;
        $chatId = trim(Value::string($this->typed('telegram_chat_id')));

        if ($chatId === '' || preg_match(self::TOKEN_PATTERN, $token) !== 1) {
            $this->testFailed(($chatId === '' ? NoticeError::ChatNotFound : NoticeError::InvalidToken)->getLabel());

            return;
        }

        try {
            Telegram::send($token, $chatId, Value::string(__('notices.test.message')));
        } catch (NoticeFailed $exception) {
            $this->testFailed($exception->error === NoticeError::Unavailable ? __('notices.test.unavailable') : $exception->error->getLabel());

            return;
        }

        $this->testSent(__('notices.test.telegram_sent'));
    }

    private function testSent(string $body): void
    {
        Notification::make()->success()->title(__('notices.test.sent'))->body($body)->send();
    }

    private function testFailed(string $body): void
    {
        Notification::make()->danger()->title(__('notices.test.failed'))->body($body)->persistent()->send();
    }

    private function hasSavedToken(): bool
    {
        return filled(app(NotificationSettings::class)->telegram_token);
    }

    private function typed(string $field): mixed
    {
        $state = $this->data['notifications'] ?? [];

        return is_array($state) ? ($state[$field] ?? null) : null;
    }

    /**
     * Só os emails válidos, sem repetir.
     *
     * @return list<string>
     */
    private static function emails(mixed $state): array
    {
        $emails = array_map(fn (mixed $email): string => trim(Value::string($email)), is_array($state) ? $state : []);

        return array_values(array_unique(array_filter($emails, fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)));
    }
}
