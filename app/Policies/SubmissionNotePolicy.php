<?php

namespace App\Policies;

use App\Models\SubmissionNote;
use App\Models\User;

/**
 * Anotações internas: qualquer usuário do painel lê e escreve; só quem escreveu
 * (ou o Suporte) edita e exclui.
 */
class SubmissionNotePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, SubmissionNote $note): bool
    {
        return $note->user_id === $user->id || $user->isSupport();
    }

    public function delete(User $user, SubmissionNote $note): bool
    {
        return $this->update($user, $note);
    }
}
