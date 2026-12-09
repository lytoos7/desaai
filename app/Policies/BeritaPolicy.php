<?php

namespace App\Policies;

use App\Models\Berita;
use App\Models\User;

class BeritaPolicy
{
    /** Mengelola berita hanya staf desa. */
    public function viewAny(User $user): bool
    {
        return $user->isStafDesa();
    }

    public function create(User $user): bool
    {
        return $user->isStafDesa();
    }

    public function update(User $user, Berita $berita): bool
    {
        return $user->isStafDesa() && $user->desa_id === $berita->desa_id;
    }

    public function delete(User $user, Berita $berita): bool
    {
        return $user->isStafDesa() && $user->desa_id === $berita->desa_id;
    }
}
