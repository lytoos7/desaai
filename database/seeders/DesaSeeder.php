<?php

namespace Database\Seeders;

use App\Models\Desa;
use Illuminate\Database\Seeder;

/**
 * Satu desa contoh (FICTIF) untuk demonstrasi. Ganti dengan data desa
 * asli melalui menu Profil Desa setelah instalasi.
 */
class DesaSeeder extends Seeder
{
    public function run(): void
    {
        Desa::firstOrCreate(
            ['kode_desa' => '3201012001'],
            [
                'nama_desa' => 'Sukamaju',
                'kecamatan' => 'Mekarwangi',
                'kabupaten' => 'Sukaharja',
                'provinsi' => 'Jawa Barat',
                'kode_pos' => '43100',
                'alamat' => 'Jl. Raya Sukamaju No. 1',
                'telepon' => '0266-000000',
                'email' => 'pemdes@sukamaju.desa.id',
                'nama_kepala_desa' => 'H. Dedi Supriadi',
                'deskripsi' => 'Desa Sukamaju adalah desa contoh (fiktif) untuk demonstrasi DesaAI. '
                    .'Seluruh nama, alamat, dan data warga pada instalasi contoh ini adalah karangan '
                    .'dan tidak merujuk pada desa atau orang yang sebenarnya.',
                'aktif' => true,
            ]
        );
    }
}
