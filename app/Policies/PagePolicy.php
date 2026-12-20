<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

/**
 * Dono e Suporte editam o conteúdo das páginas. Páginas não são criadas nem
 * excluídas pelo painel: a lista é fixa no código.
 */
class PagePolicy
{
    public function update(User $user, ?Page $page = null): bool
    {
        return true;
    }
}
