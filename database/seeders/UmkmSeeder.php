<?php

namespace Database\Seeders;

use App\Models\Desa;
use App\Models\Umkm;
use Illuminate\Database\Seeder;

/** UMKM contoh (fiktif) untuk direktori publik. */
class UmkmSeeder extends Seeder
{
    public function run(): void
    {
        $desa = Desa::query()->where('aktif', true)->first() ?? Desa::query()->first();

        $contoh = [
            ['nama_usaha' => 'Warung Makan Bu Siti', 'nama_pemilik' => 'Siti Rahayu', 'kategori' => 'kuliner', 'deskripsi' => 'Masakan rumahan khas Sunda, buka setiap hari 07.00–20.00.', 'kontak' => '081200000001', 'alamat' => 'Jl. Raya Sukamaju No. 12'],
            ['nama_usaha' => 'Kopi Robusta Sukamaju', 'nama_pemilik' => 'Agus Wijaya', 'kategori' => 'pertanian', 'deskripsi' => 'Biji kopi robusta petik merah dari kebun warga, tersedia bubuk dan sangrai.', 'kontak' => '081200000002', 'alamat' => 'Kp. Sukamaju RT 002 RW 001'],
            ['nama_usaha' => 'Anyaman Bambu Dewi', 'nama_pemilik' => 'Dewi Lestari', 'kategori' => 'kerajinan', 'deskripsi' => 'Kerajinan anyaman bambu: tampah, boboko, dan hiasan rumah.', 'kontak' => '081200000003', 'alamat' => 'Kp. Sukamaju RT 003 RW 001'],
            ['nama_usaha' => 'Bengkel Motor Udin', 'nama_pemilik' => 'Udin Saefudin', 'kategori' => 'jasa', 'deskripsi' => 'Servis ringan, ganti oli, dan tambal ban untuk warga desa.', 'kontak' => '081200000004', 'alamat' => 'Jl. Raya Sukamaju No. 45'],
        ];

        foreach ($contoh as $data) {
            Umkm::firstOrCreate(
                ['desa_id' => $desa?->id, 'nama_usaha' => $data['nama_usaha']],
                [...$data, 'desa_id' => $desa?->id, 'aktif' => true]
            );
        }
    }
}
