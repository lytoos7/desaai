<?php

namespace App\Models;

use Database\Factories\WargaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'desa_id', 'user_id', 'nama', 'nik', 'nomor_kk', 'jenis_kelamin',
    'tempat_lahir', 'tanggal_lahir', 'alamat', 'rt', 'rw', 'dusun',
    'agama', 'status_perkawinan', 'pekerjaan', 'status',
])]
class Warga extends Model
{
    /** @use HasFactory<WargaFactory> */
    use HasFactory;

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_PINDAH = 'pindah';
    public const STATUS_MENINGGAL = 'meninggal';

    /** Label Bahasa Indonesia untuk nilai status kependudukan. */
    public static function labelStatus(?string $status): string
    {
        return match ($status) {
            self::STATUS_AKTIF => 'Aktif',
            self::STATUS_PINDAH => 'Pindah',
            self::STATUS_MENINGGAL => 'Meninggal',
            default => ucfirst((string) $status),
        };
    }

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
        ];
    }

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function surats(): HasMany
    {
        return $this->hasMany(Surat::class);
    }
}
