<?php

namespace App\Policies;

use App\Models\FormSubmission;
use App\Models\User;

/**
 * Respostas vêm do site: no painel são vistas, triadas (status, valor) e excluídas;
 * as respostas em si nunca mudam.
 */
class FormSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, FormSubmission $submission): bool
    {
        return true;
    }

    public function update(User $user, FormSubmission $submission): bool
    {
        return true;
    }

    public function delete(User $user, FormSubmission $submission): bool
    {
        return true;
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }
}
