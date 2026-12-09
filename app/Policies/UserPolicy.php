<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /** Mengelola akun pengguna hanya pengelola penuh. */
    public function viewAny(User $user): bool
    {
        return $user->isAdminDesa();
    }

    public function update(User $user, User $target): bool
    {
        return $user->isAdminDesa() && $user->id !== $target->id;
    }
}
