<?php

namespace Database\Seeders;

use App\Models\Desa;
use App\Models\User;
use App\Models\Warga;
use Illuminate\Database\Seeder;

/**
 * Data warga CONTOH — seluruh nama dan NIK di sini FICTIONAL (karangan)
 * untuk demonstrasi dan pengujian. Jangan memakai NIK orang sungguhan.
 */
class WargaSeeder extends Seeder
{
    public function run(): void
    {
        $desa = Desa::query()->where('aktif', true)->first() ?? Desa::query()->first();
        $akunWarga = User::query()->where('email', 'warga@desaai.id')->first();

        $contoh = [
            ['nama' => 'Budi Santoso', 'nik' => '3201010101800001', 'nomor_kk' => '3201010101200001', 'jenis_kelamin' => 'laki-laki', 'tempat_lahir' => 'Sukaharja', 'tanggal_lahir' => '1980-01-01', 'pekerjaan' => 'Petani', 'user_id' => $akunWarga?->id],
            ['nama' => 'Siti Rahayu', 'nik' => '3201010202850002', 'nomor_kk' => '3201010101200001', 'jenis_kelamin' => 'perempuan', 'tempat_lahir' => 'Sukaharja', 'tanggal_lahir' => '1985-02-02', 'pekerjaan' => 'Ibu Rumah Tangga'],
            ['nama' => 'Agus Wijaya', 'nik' => '3201010303780003', 'nomor_kk' => '3201010303200002', 'jenis_kelamin' => 'laki-laki', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '1978-03-03', 'pekerjaan' => 'Wiraswasta'],
            ['nama' => 'Dewi Lestari', 'nik' => '3201010404900004', 'nomor_kk' => '3201010303200002', 'jenis_kelamin' => 'perempuan', 'tempat_lahir' => 'Sukaharja', 'tanggal_lahir' => '1990-04-04', 'pekerjaan' => 'Guru'],
            ['nama' => 'Joko Prasetyo', 'nik' => '3201010505750005', 'nomor_kk' => '3201010505200003', 'jenis_kelamin' => 'laki-laki', 'tempat_lahir' => 'Sukaharja', 'tanggal_lahir' => '1975-05-05', 'pekerjaan' => 'Buruh'],
            ['nama' => 'Rina Marlina', 'nik' => '3201010606920006', 'nomor_kk' => '3201010505200003', 'jenis_kelamin' => 'perempuan', 'tempat_lahir' => 'Bogor', 'tanggal_lahir' => '1992-06-06', 'pekerjaan' => 'Pedagang'],
            ['nama' => 'Udin Saefudin', 'nik' => '3201010708680007', 'nomor_kk' => '3201010707200004', 'jenis_kelamin' => 'laki-laki', 'tempat_lahir' => 'Sukaharja', 'tanggal_lahir' => '1968-07-07', 'pekerjaan' => 'Petani'],
            ['nama' => 'Ani Kusuma', 'nik' => '3201010808950008', 'nomor_kk' => '3201010707200004', 'jenis_kelamin' => 'perempuan', 'tempat_lahir' => 'Sukaharja', 'tanggal_lahir' => '1995-08-08', 'pekerjaan' => 'Perangkat Desa'],
        ];

        foreach ($contoh as $i => $data) {
            Warga::firstOrCreate(
                ['desa_id' => $desa?->id, 'nik' => $data['nik']],
                [
                    ...$data,
                    'desa_id' => $desa?->id,
                    'alamat' => 'Kp. Sukamaju',
                    'rt' => str_pad((string) (($i % 3) + 1), 3, '0', STR_PAD_LEFT),
                    'rw' => '001',
                    'dusun' => 'Sukamaju',
                    'agama' => 'Islam',
                    'status_perkawinan' => 'kawin',
                    'status' => Warga::STATUS_AKTIF,
                ]
            );
        }
    }
}
