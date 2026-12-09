<?php

namespace App\Http\Requests;

use App\Models\Warga;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WargaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $warga = $this->route('warga');

        // Pisahkan dengan tegas: membuat data baru memakai izin create,
        // mengubah data yang ada memakai izin update atas data tersebut
        // (termasuk pemeriksaan desa_id di WargaPolicy).
        return $warga
            ? $this->user()->can('update', $warga)
            : $this->user()->can('create', Warga::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $warga = $this->route('warga');
        $desaId = $this->user()->desa_id;

        return [
            'nama' => ['required', 'string', 'max:255'],
            'nik' => [
                'required', 'string', 'digits:16',
                Rule::unique('wargas', 'nik')
                    ->where(fn ($query) => $query->where('desa_id', $desaId))
                    ->ignore($warga?->id),
            ],
            'nomor_kk' => ['nullable', 'string', 'digits:16'],
            'jenis_kelamin' => ['required', Rule::in(['laki-laki', 'perempuan'])],
            'tempat_lahir' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'alamat' => ['required', 'string', 'max:1000'],
            'rt' => ['required', 'string', 'max:3'],
            'rw' => ['required', 'string', 'max:3'],
            'dusun' => ['nullable', 'string', 'max:255'],
            'agama' => ['nullable', 'string', 'max:50'],
            'status_perkawinan' => ['nullable', Rule::in(['belum_kawin', 'kawin', 'cerai_hidup', 'cerai_mati'])],
            'pekerjaan' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in([Warga::STATUS_AKTIF, Warga::STATUS_PINDAH, Warga::STATUS_MENINGGAL])],
            // Penautan akun pengguna ↔ data kependudukan: akun harus berasal
            // dari desa yang sama dan belum terhubung ke data warga lain
            // (hubungan 1-ke-1).
            'user_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('desa_id', $desaId),
                Rule::unique('wargas', 'user_id')->ignore($warga?->id),
            ],
        ];
    }
}
