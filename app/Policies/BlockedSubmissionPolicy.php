<?php

namespace App\Policies;

use App\Models\User;

/**
 * Envios barrados são gravados pela proteção do site: no painel só aparecem nos relatórios.
 */
class BlockedSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }
}
