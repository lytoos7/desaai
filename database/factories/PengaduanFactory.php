<?php

namespace Database\Factories;

use App\Enums\StatusPengaduan;
use App\Models\Desa;
use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pengaduan>
 */
class PengaduanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'desa_id' => Desa::factory(),
            'user_id' => User::factory(),
            'judul' => 'Laporan warga',
            'kategori' => 'infrastruktur',
            'isi' => 'Isi laporan contoh untuk pengujian.',
            'status' => StatusPengaduan::BARU,
        ];
    }
}
