<?php

namespace Database\Factories;

use App\Models\Desa;
use App\Models\Warga;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Warga>
 */
class WargaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'desa_id' => Desa::factory(),
            'user_id' => null,
            'nama' => fake('id_ID')->name(),
            'nik' => fake()->unique()->numerify('################'),
            'nomor_kk' => fake()->numerify('################'),
            'jenis_kelamin' => fake()->randomElement(['laki-laki', 'perempuan']),
            'tempat_lahir' => fake('id_ID')->city(),
            'tanggal_lahir' => fake()->dateTimeBetween('-70 years', '-17 years')->format('Y-m-d'),
            'alamat' => 'Kp. Sukamaju RT 001 RW 001',
            'rt' => '001',
            'rw' => '001',
            'dusun' => 'Sukamaju',
            'agama' => 'Islam',
            'status_perkawinan' => 'kawin',
            'pekerjaan' => fake()->randomElement(['Petani', 'Buruh', 'Wiraswasta', 'Guru']),
            'status' => Warga::STATUS_AKTIF,
        ];
    }
}
