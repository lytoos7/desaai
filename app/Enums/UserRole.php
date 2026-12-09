<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case ADMIN_DESA = 'admin_desa';
    case KEPALA_DESA = 'kepala_desa';
    case SEKRETARIS = 'sekretaris';
    case OPERATOR = 'operator';
    case RT = 'rt';
    case RW = 'rw';
    case PETANI = 'petani';
    case NELAYAN = 'nelayan';
    case UMKM = 'umkm';
    case WARGA = 'warga';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::ADMIN_DESA => 'Admin Desa',
            self::KEPALA_DESA => 'Kepala Desa',
            self::SEKRETARIS => 'Sekretaris Desa',
            self::OPERATOR => 'Operator Desa',
            self::RT => 'Ketua RT',
            self::RW => 'Ketua RW',
            self::PETANI => 'Petani',
            self::NELAYAN => 'Nelayan',
            self::UMKM => 'Pelaku UMKM',
            self::WARGA => 'Warga',
        };
    }

    /**
     * Peran staf kantor desa yang boleh mengelola data dan layanan.
     *
     * @return array<int, string>
     */
    public static function stafValues(): array
    {
        return [
            self::SUPER_ADMIN->value,
            self::ADMIN_DESA->value,
            self::KEPALA_DESA->value,
            self::SEKRETARIS->value,
            self::OPERATOR->value,
        ];
    }

    /**
     * Peran pengelola penuh (pengaturan desa & akun pengguna).
     *
     * @return array<int, string>
     */
    public static function adminValues(): array
    {
        return [
            self::SUPER_ADMIN->value,
            self::ADMIN_DESA->value,
        ];
    }

    /**
     * Semua nilai peran.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $role) => $role->value, self::cases());
    }
}
