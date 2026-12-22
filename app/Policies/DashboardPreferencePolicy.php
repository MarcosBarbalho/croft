<?php

namespace App\Policies;

use App\Models\DashboardPreference;
use App\Models\User;

/**
 * Preferências do dashboard são pessoais: nem o Suporte mexe nas de outro usuário.
 */
class DashboardPreferencePolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, DashboardPreference $preference): bool
    {
        return $preference->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, DashboardPreference $preference): bool
    {
        return $preference->user_id === $user->id;
    }

    public function delete(User $user, DashboardPreference $preference): bool
    {
        return $preference->user_id === $user->id;
    }
}
