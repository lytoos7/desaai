<?php

namespace Database\Factories;

use App\Models\Desa;
use App\Models\Umkm;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Umkm>
 */
class UmkmFactory extends Factory
{
    public function definition(): array
    {
        return [
            'desa_id' => Desa::factory(),
            'user_id' => null,
            'nama_usaha' => 'Warung Contoh',
            'nama_pemilik' => fake('id_ID')->name(),
            'kategori' => 'kuliner',
            'deskripsi' => 'Usaha contoh untuk pengujian.',
            'kontak' => '081200000000',
            'alamat' => 'Kp. Sukamaju',
            'aktif' => true,
        ];
    }
}
