<?php

namespace Database\Seeders;

use App\Models\Berita;
use App\Models\Desa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Berita contoh (fiktif) untuk halaman publik. */
class BeritaSeeder extends Seeder
{
    public function run(): void
    {
        $desa = Desa::query()->where('aktif', true)->first() ?? Desa::query()->first();
        $penulis = User::query()->where('email', 'operator@desaai.id')->first()
            ?? User::query()->first();

        $contoh = [
            [
                'judul' => 'Musyawarah Desa Sukamaju Bahas APBDes Tahun Anggaran Baru',
                'ringkasan' => 'Pemerintah Desa Sukamaju menggelar musyawarah desa untuk membahas rencana APBDes bersama BPD dan perwakilan warga.',
                'isi' => "Pemerintah Desa Sukamaju menggelar musyawarah desa (musdes) yang dihadiri perangkat desa, BPD, ketua RT/RW, dan perwakilan warga.\n\nAgenda utama musdes adalah pembahasan rencana Anggaran Pendapatan dan Belanja Desa (APBDes) tahun anggaran baru, termasuk prioritas pembangunan infrastruktur jalan desa dan pemberdayaan UMKM.\n\nKepala Desa menyampaikan bahwa seluruh usulan warga akan ditampung dan diprioritaskan berdasarkan urgensi serta ketersediaan anggaran.",
            ],
            [
                'judul' => 'Posyandu Sukamaju Layani 120 Balita pada Kegiatan Bulan Ini',
                'ringkasan' => 'Kegiatan posyandu rutin bulan ini melayani penimbangan dan imunisasi bagi 120 balita di Desa Sukamaju.',
                'isi' => "Kader Posyandu Desa Sukamaju melaksanakan kegiatan rutin bulanan yang melayani 120 balita dari seluruh dusun.\n\nKegiatan meliputi penimbangan berat badan, pengukuran tinggi badan, pemberian vitamin, dan imunisasi dasar.\n\nBidan desa mengingatkan orang tua untuk membawa buku KIA pada setiap kunjungan agar tumbuh kembang anak terpantau dengan baik.",
            ],
            [
                'judul' => 'Pelatihan Digital untuk Pelaku UMKM Desa Sukamaju',
                'ringkasan' => 'Sebanyak 30 pelaku UMKM mengikuti pelatihan pemasaran digital yang diselenggarakan pemerintah desa.',
                'isi' => "Sebanyak 30 pelaku UMKM Desa Sukamaju mengikuti pelatihan pemasaran digital di balai desa.\n\nMateri pelatihan mencakup pembuatan katalog produk, pemanfaatan media sosial, dan pendaftaran usaha ke direktori UMKM desa pada situs DesaAI.\n\nPemerintah desa berharap pelatihan ini membantu produk warga menjangkau pembeli di luar desa.",
            ],
        ];

        foreach ($contoh as $data) {
            Berita::firstOrCreate(
                ['slug' => Str::slug($data['judul'])],
                [
                    ...$data,
                    'desa_id' => $desa?->id,
                    'user_id' => $penulis?->id,
                    'diterbitkan_pada' => now(),
                ]
            );
        }
    }
}
