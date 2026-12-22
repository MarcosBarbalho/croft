<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Por onde um aviso de novo pedido é enviado.
 */
enum NoticeChannel: string implements HasLabel
{
    case Email = 'email';
    case Telegram = 'telegram';

    public function getLabel(): string
    {
        return __("notices.channels.{$this->value}");
    }
}
