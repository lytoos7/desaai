<?php

namespace App\Http\Requests;

use App\Enums\JenisSurat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AsistenSuratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::in(JenisSurat::values())],
            'nama' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:16'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'keperluan' => ['required', 'string', 'max:255'],
        ];
    }
}
