<?php

namespace App\Policies;

use App\Models\Surat;
use App\Models\User;

class SuratPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // daftar difilter di controller: staf melihat semua, warga hanya miliknya
    }

    public function view(User $user, Surat $surat): bool
    {
        return $user->isStafDesa() || $surat->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Mengubah status / memberi nomor surat hanya staf desa. */
    public function proses(User $user, Surat $surat): bool
    {
        return $user->isStafDesa() && $user->desa_id === $surat->desa_id;
    }

    /** Mencetak surat hanya bila sudah selesai dan berhak melihat. */
    public function cetak(User $user, Surat $surat): bool
    {
        return $this->view($user, $surat);
    }
}
