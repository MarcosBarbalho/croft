<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Dono e Suporte gerenciam projetos. Excluir de vez (fora da lixeira) é só do Suporte.
 */
class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Project $project): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Project $project): bool
    {
        return true;
    }

    public function delete(User $user, Project $project): bool
    {
        return true;
    }

    public function restore(User $user, Project $project): bool
    {
        return true;
    }

    public function forceDelete(User $user, Project $project): bool
    {
        return $user->isSupport();
    }
}
