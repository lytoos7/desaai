<?php

namespace Database\Factories;

use App\Enums\JenisSurat;
use App\Enums\StatusSurat;
use App\Models\Desa;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Surat>
 */
class SuratFactory extends Factory
{
    public function definition(): array
    {
        return [
            'desa_id' => Desa::factory(),
            'warga_id' => Warga::factory(),
            'user_id' => User::factory(),
            'jenis' => JenisSurat::DOMISILI,
            'keperluan' => 'Persyaratan administrasi',
            'keterangan' => null,
            'status' => StatusSurat::DIAJUKAN,
        ];
    }

    public function selesai(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusSurat::SELESAI,
            'nomor_surat' => '470/1/DOMISILI/I/2026',
            'tanggal_selesai' => now(),
        ]);
    }
}
