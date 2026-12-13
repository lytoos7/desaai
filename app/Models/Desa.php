<?php

namespace App\Models;

use Database\Factories\DesaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'kode_desa', 'nama_desa', 'kecamatan', 'kabupaten', 'provinsi', 'kode_pos',
    'alamat', 'telepon', 'email', 'website', 'logo', 'nama_kepala_desa', 'nip_kepala_desa',
    'deskripsi', 'aktif',
])]
class Desa extends Model
{
    /** @use HasFactory<DesaFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function wargas(): HasMany
    {
        return $this->hasMany(Warga::class);
    }

    public function surats(): HasMany
    {
        return $this->hasMany(Surat::class);
    }

    public function pengaduans(): HasMany
    {
        return $this->hasMany(Pengaduan::class);
    }

    public function umkms(): HasMany
    {
        return $this->hasMany(Umkm::class);
    }

    public function beritas(): HasMany
    {
        return $this->hasMany(Berita::class);
    }

    /** Alamat lengkap satu baris untuk kop surat dan halaman publik. */
    public function alamatLengkap(): string
    {
        $parts = array_filter([
            $this->alamat,
            'Kecamatan '.$this->kecamatan,
            'Kabupaten '.$this->kabupaten,
            'Provinsi '.$this->provinsi,
            $this->kode_pos,
        ]);

        return implode(', ', $parts);
    }
}
