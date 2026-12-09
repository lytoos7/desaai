<?php

namespace App\Policies;

use App\Models\Desa;
use App\Models\User;

class DesaPolicy
{
    /** Mengubah profil desa hanya pengelola penuh dan kepala desa. */
    public function update(User $user, Desa $desa): bool
    {
        return $user->desa_id === $desa->id
            && ($user->isAdminDesa() || $user->hasRole('kepala_desa'));
    }
}
