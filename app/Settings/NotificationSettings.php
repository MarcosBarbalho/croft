<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Quem é avisado quando chega um pedido pelo Contato: lista única de emails e/ou um
 * chat do Telegram, pelo bot do próprio cliente.
 */
class NotificationSettings extends Settings
{
    /**
     * Só phpstan-var: o laravel-settings lê a tag var comum para converter tipos.
     *
     * @phpstan-var list<string>
     */
    public array $emails;

    public bool $telegram_enabled;

    /** Criptografado no banco; nunca volta para a tela nem entra na auditoria. */
    public ?string $telegram_token;

    public ?string $telegram_chat_id;

    public static function group(): string
    {
        return 'notifications';
    }

    /**
     * @return list<string>
     */
    public static function encrypted(): array
    {
        return ['telegram_token'];
    }

    public function usesTelegram(): bool
    {
        return $this->telegram_enabled && filled($this->telegram_token) && filled($this->telegram_chat_id);
    }
}
