<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Por que um envio do Contato foi barrado.
 */
enum BlockReason: string implements HasLabel
{
    case Honeypot = 'honeypot';
    case RateLimit = 'rate_limit';
    case Turnstile = 'turnstile';

    public function getLabel(): string
    {
        return __("submissions.block_reasons.{$this->value}");
    }
}
