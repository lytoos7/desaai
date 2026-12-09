<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Warga;

class WargaPolicy
{
    /** Data kependudukan hanya untuk staf kantor desa. */
    public function viewAny(User $user): bool
    {
        return $user->isStafDesa();
    }

    public function view(User $user, Warga $warga): bool
    {
        return $user->isStafDesa() && $user->desa_id === $warga->desa_id;
    }

    public function create(User $user): bool
    {
        return $user->isStafDesa();
    }

    public function update(User $user, Warga $warga): bool
    {
        return $user->isStafDesa() && $user->desa_id === $warga->desa_id;
    }

    public function delete(User $user, Warga $warga): bool
    {
        return $user->isStafDesa() && $user->desa_id === $warga->desa_id;
    }
}
