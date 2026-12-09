<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Desa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun demo. Seluruh akun memakai kata sandi "password" — WAJIB diganti
 * atau dihapus sebelum instalasi dipakai sungguhan.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $desa = Desa::query()->where('aktif', true)->first() ?? Desa::query()->first();

        $akun = [
            ['name' => 'Super Admin DesaAI', 'email' => 'admin@desaai.id', 'role' => UserRole::SUPER_ADMIN],
            ['name' => 'Operator Desa', 'email' => 'operator@desaai.id', 'role' => UserRole::OPERATOR],
            ['name' => 'H. Dedi Supriadi', 'email' => 'kades@desaai.id', 'role' => UserRole::KEPALA_DESA],
            ['name' => 'Budi Santoso', 'email' => 'warga@desaai.id', 'role' => UserRole::WARGA],
        ];

        foreach ($akun as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'desa_id' => $desa?->id,
                    'aktif' => true,
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles([$data['role']->value]);
        }
    }
}
