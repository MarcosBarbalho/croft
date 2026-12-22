<?php

namespace App\Policies;

use App\Models\ContactCategory;
use App\Models\User;

/**
 * Dono e Suporte gerenciam as categorias do Contato. Categoria com respostas
 * só pode ser ocultada (o banco também bloqueia a exclusão).
 */
class ContactCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ContactCategory $category): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, ContactCategory $category): bool
    {
        return true;
    }

    public function reorder(User $user): bool
    {
        return true;
    }

    public function delete(User $user, ContactCategory $category): bool
    {
        return ! $category->submissions()->exists();
    }
}
