<?php

namespace App\Policies;

use App\Models\Umkm;
use App\Models\User;

class UmkmPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // halaman kelola: staf semua, warga miliknya
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Umkm $umkm): bool
    {
        return $user->isStafDesa() || $umkm->user_id === $user->id;
    }

    public function delete(User $user, Umkm $umkm): bool
    {
        return $user->isStafDesa() || $umkm->user_id === $user->id;
    }
}
