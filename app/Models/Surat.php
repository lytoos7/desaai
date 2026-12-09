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

    /** Staf yang memproses surat ini. */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }
}
