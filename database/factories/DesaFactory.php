<?php

namespace Database\Factories;

use App\Models\Desa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Desa>
 */
class DesaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kode_desa' => fake()->unique()->numerify('##########'),
            'nama_desa' => 'Sukamaju',
            'kecamatan' => 'Mekarwangi',
            'kabupaten' => 'Sukaharja',
            'provinsi' => 'Jawa Barat',
            'kode_pos' => '43100',
            'alamat' => 'Jl. Raya Sukamaju No. 1',
            'telepon' => '0266-000000',
            'email' => 'pemdes@sukamaju.desa.id',
            'nama_kepala_desa' => 'H. Dedi Supriadi',
            'deskripsi' => 'Desa contoh untuk keperluan demonstrasi DesaAI.',
            'aktif' => true,
        ];
    }
}
