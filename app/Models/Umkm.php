<?php

namespace App\Models;

use Database\Factories\UmkmFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'desa_id', 'user_id', 'nama_usaha', 'nama_pemilik', 'kategori',
    'deskripsi', 'kontak', 'alamat', 'aktif',
])]
class Umkm extends Model
{
    /** @use HasFactory<UmkmFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class);
    }

    /** Akun pemilik usaha (bila terdaftar dari akun warga). */
    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
