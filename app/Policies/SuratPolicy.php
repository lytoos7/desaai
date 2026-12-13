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
        // Staf hanya melihat surat di desanya sendiri.
        if ($user->isStafDesa()) {
            return $user->desa_id === $surat->desa_id;
        }

        // Warga HANYA lewat tautan data kependudukannya
        // (warga.user_id). surats.user_id adalah pencatat entri —
        // bisa staf yang membantu — dan TIDAK memberi hak akses:
        // operator yang didemosi menjadi warga tidak boleh tetap
        // membuka/mencetak surat yang dulu ia buatkan untuk orang lain,
        // dan akun yang tautannya dicabut kehilangan akses seketika.
        return $surat->warga !== null && $surat->warga->user_id === $user->id;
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
