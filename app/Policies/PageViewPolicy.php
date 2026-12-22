<?php

namespace App\Policies;

use App\Models\User;

/**
 * Visitas são gravadas pelo site: no painel só aparecem nos relatórios.
 */
class PageViewPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }
}
