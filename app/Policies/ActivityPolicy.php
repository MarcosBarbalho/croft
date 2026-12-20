<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Activitylog\Models\Activity;

/**
 * O log de auditoria é somente leitura e visível apenas para o Suporte.
 * Sem métodos de criação/edição/exclusão: o Gate nega por padrão.
 */
class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSupport();
    }

    public function view(User $user, Activity $activity): bool
    {
        return $user->isSupport();
    }
}
