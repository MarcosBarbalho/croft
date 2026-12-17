<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Papéis de acesso ao painel.
 *
 * Owner: o cliente, edita apenas conteúdo.
 * Support: o desenvolvedor, gerencia usuários e vê o log de auditoria.
 */
enum Role: string implements HasLabel
{
    case Owner = 'owner';
    case Support = 'support';

    public function getLabel(): string
    {
        return __("roles.{$this->value}");
    }
}
