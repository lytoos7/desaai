<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfilDesaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->desa && $this->user()->can('update', $this->user()->desa);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_desa' => ['required', 'string', 'max:255'],
            'kecamatan' => ['required', 'string', 'max:255'],
            'kabupaten' => ['required', 'string', 'max:255'],
            'provinsi' => ['required', 'string', 'max:255'],
            'kode_pos' => ['nullable', 'string', 'max:10'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'logo' => ['nullable', 'url:http,https', 'max:255'],
            'nama_kepala_desa' => ['nullable', 'string', 'max:255'],
            'nip_kepala_desa' => ['nullable', 'string', 'max:50'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
