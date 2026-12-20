<?php

namespace App\Policies;

use App\Models\FormSubmission;
use App\Models\User;

/**
 * Respostas vêm do site: no painel só podem ser vistas e excluídas.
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

    public function delete(User $user, FormSubmission $submission): bool
    {
        return true;
    }
}
