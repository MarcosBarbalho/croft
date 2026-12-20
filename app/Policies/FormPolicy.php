<?php

namespace App\Policies;

use App\Models\Form;
use App\Models\User;

/**
 * Dono e Suporte gerenciam formulários. Excluir de vez é só do Suporte
 * e só quando não há respostas (o banco também bloqueia).
 */
class FormPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Form $form): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Form $form): bool
    {
        return true;
    }

    public function delete(User $user, Form $form): bool
    {
        return true;
    }

    public function restore(User $user, Form $form): bool
    {
        return true;
    }

    public function forceDelete(User $user, Form $form): bool
    {
        return $user->isSupport() && ! $form->submissions()->exists();
    }
}
