<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Andamento de uma resposta na triagem. Toda resposta começa como "Novo"; sair de
 * "Novo" marca a primeira resposta do escritório (tempo de resposta no painel).
 */
enum SubmissionStatus: string implements HasColor, HasLabel
{
    case New = 'new';
    case Contacted = 'contacted';
    case Qualified = 'qualified';
    case Discarded = 'discarded';
    case Closed = 'closed';

    /**
     * Status em que o pedido ainda espera algo do escritório.
     */
    public function isOpen(): bool
    {
        return $this === self::New || $this === self::Contacted || $this === self::Qualified;
    }

    public function getLabel(): string
    {
        return __("submissions.statuses.{$this->value}");
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Contacted => 'warning',
            self::Qualified => 'primary',
            self::Discarded => 'gray',
            self::Closed => 'success',
        };
    }
}
