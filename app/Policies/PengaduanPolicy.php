<?php

namespace App\Policies;

use App\Models\Pengaduan;
use App\Models\User;

class PengaduanPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // difilter di controller
    }

    public function view(User $user, Pengaduan $pengaduan): bool
    {
        if ($user->isStafDesa()) {
            return $user->desa_id === $pengaduan->desa_id;
        }

        return $pengaduan->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Menanggapi pengaduan hanya staf desa. */
    public function tanggapi(User $user, Pengaduan $pengaduan): bool
    {
        return $user->isStafDesa() && $user->desa_id === $pengaduan->desa_id;
    }
}
