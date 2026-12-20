<?php

namespace App\Policies;

use App\Models\StoredImage;
use App\Models\User;

/**
 * Registro interno da deduplicação de uploads: não aparece no painel, então
 * ninguém o lista, vê ou edita diretamente.
 */
class StoredImagePolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, StoredImage $storedImage): bool
    {
        return false;
    }
}
