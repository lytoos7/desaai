<?php

namespace App\Models;

use App\Enums\JenisSurat;
use App\Enums\StatusSurat;
use Database\Factories\SuratFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'desa_id', 'warga_id', 'user_id', 'jenis', 'keperluan', 'keterangan',
    'nomor_surat', 'status', 'catatan_operator', 'diproses_oleh', 'tanggal_selesai',
    // 'snapshot' sengaja TIDAK fillable: hanya server yang menulisnya
    // lewat forceFill() saat surat selesai (arsip tidak boleh
    // disuntikkan lewat mass-assignment).
])]
class Surat extends Model
{
    /** @use HasFactory<SuratFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'jenis' => JenisSurat::class,
            'status' => StatusSurat::class,
            'tanggal_selesai' => 'datetime',
            'snapshot' => 'array',
        ];
    }

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class);
    }

    public function warga(): BelongsTo
    {
        return $this->belongsTo(Warga::class);
    }

    /** Akun yang mengajukan surat ini. */
    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Salinan arsip surat pada saat selesai: data warga, kop desa,
     * penanda tangan, dan isi surat. Cetakan memakai snapshot ini
     * (bila ada) agar arsip resmi tidak berubah mengikuti data live.
     *
     * @return array<string, mixed>
     */
    public function buatSnapshot(): array
    {
        $this->loadMissing(['warga', 'desa']);
        $warga = $this->warga;
        $desa = $this->desa;

        return [
            'jenis' => $this->jenis->value,
            'label_jenis' => $this->jenis->label(),
            'nomor_surat' => $this->nomor_surat,
            'keperluan' => $this->keperluan,
            'keterangan' => $this->keterangan,
            'tanggal_selesai' => $this->tanggal_selesai?->toIso8601String(),
            'desa' => $desa?->only([
                'nama_desa', 'kecamatan', 'kabupaten', 'provinsi', 'kode_pos',
                'alamat', 'telepon', 'email', 'website', 'logo',
                'nama_kepala_desa', 'nip_kepala_desa',
            ]),
            'warga' => $warga ? array_merge(
                $warga->only([
                    'nama', 'nik', 'nomor_kk', 'jenis_kelamin', 'tempat_lahir',
                    'alamat', 'rt', 'rw', 'dusun', 'agama', 'status_perkawinan',
                    'pekerjaan',
                ]),
                ['tanggal_lahir' => $warga->tanggal_lahir?->toDateString()],
            ) : null,
        ];
    }

    /** Staf yang memproses surat ini. */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }
}
