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
            // Nomor dibuat unik secara dinamis agar beberapa surat
            // selesai dalam satu desa tidak melanggar constraint
            // unique gabungan (desa_id, nomor_surat).
            'nomor_surat' => sprintf(
                '470/%03d/DOMISILI/I/%d',
                fake()->unique()->numberBetween(1, 999),
                now()->year,
            ),
            'tanggal_selesai' => now(),
        ]);
    }
}
