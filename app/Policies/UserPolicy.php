<?php

namespace App\Policies;

use App\Models\User;

/**
 * Só o Suporte gerencia usuários. O Dono edita apenas o próprio perfil (página de perfil do painel).
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSupport();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isSupport();
    }

    public function create(User $user): bool
    {
        return $user->isSupport();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isSupport();
    }

    public function delete(User $user, User $model): bool
    {
        return $user->isSupport() && ! $user->is($model);
    }
}
