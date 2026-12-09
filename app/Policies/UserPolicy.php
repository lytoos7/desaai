<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    /**
     * Halaman Pengguna boleh dibuka pengelola penuh (super_admin,
     * admin_desa) dan operator desa — operator hanya untuk
     * mengaktifkan/menonaktifkan akun warga (lihat update()).
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdminDesa() || $user->hasRole(UserRole::OPERATOR->value);
    }

    public function update(User $user, User $target): bool
    {
        // Tidak ada yang boleh mengubah akunnya sendiri dari halaman ini.
        if ($user->id === $target->id) {
            return false;
        }

        // Pengelolaan akun selalu terbatas pada desa yang sama.
        if ($user->desa_id === null || $user->desa_id !== $target->desa_id) {
            return false;
        }

        // Akun super_admin hanya boleh disentuh oleh super_admin lain.
        if ($target->hasRole(UserRole::SUPER_ADMIN->value) && ! $user->hasRole(UserRole::SUPER_ADMIN->value)) {
            return false;
        }

        if ($user->isAdminDesa()) {
            return true;
        }

        // Operator: hanya akun non-staf (warga/pelaku), dan hanya untuk
        // mengaktifkan/menonaktifkan — perubahan peran dibatasi di
        // UpdatePenggunaRequest dan PenggunaController.
        if ($user->hasRole(UserRole::OPERATOR->value)) {
            return ! $target->isStafDesa();
        }

        return false;
    }
}
