<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Por que um aviso não foi entregue, em termos que o cliente consegue resolver.
 */
enum NoticeError: string implements HasLabel
{
    case InvalidToken = 'invalid_token';
    case ChatNotFound = 'chat_not_found';
    case BotBlocked = 'bot_blocked';
    case NotConfigured = 'not_configured';
    case Unavailable = 'unavailable';

    /**
     * Tentar de novo não resolve: depende de alguém corrigir a configuração.
     */
    public function isPermanent(): bool
    {
        return $this !== self::Unavailable;
    }

    public function getLabel(): string
    {
        return __("notices.errors.{$this->value}");
    }
}
