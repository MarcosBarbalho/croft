<?php

namespace App\Policies;

use App\Models\SubmissionNotice;
use App\Models\User;

/**
 * Avisos são criados pelo sistema: no painel só aparecem (o reenvio é uma ação da
 * própria resposta).
 */
class SubmissionNoticePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, SubmissionNotice $notice): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, SubmissionNotice $notice): bool
    {
        return false;
    }

    public function delete(User $user, SubmissionNotice $notice): bool
    {
        return false;
    }
}
