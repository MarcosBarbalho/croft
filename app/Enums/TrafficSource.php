<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * De onde veio a visita. "Internal" é a navegação dentro do próprio site (não conta
 * como origem; a origem da visita é a da primeira página do dia).
 */
enum TrafficSource: string implements HasLabel
{
    case Direct = 'direct';
    case Search = 'search';
    case Social = 'social';
    case Referral = 'referral';
    case Email = 'email';
    case Campaign = 'campaign';
    case Internal = 'internal';

    public function getLabel(): string
    {
        return __("analytics.sources.{$this->value}");
    }
}
