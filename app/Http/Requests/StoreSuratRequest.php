<?php

namespace App\Http\Requests;

use App\Enums\JenisSurat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSuratRequest extends FormRequest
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
        $rules = [
            'jenis' => ['required', Rule::in(JenisSurat::values())],
            'keperluan' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ];

        // Staf boleh mengajukan atas nama warga mana pun; warga hanya untuk
        // data kependudukan yang terhubung dengan akunnya.
        if ($this->user()->isStafDesa()) {
            $rules['warga_id'] = [
                'required',
                Rule::exists('wargas', 'id')->where('desa_id', $this->user()->desa_id),
            ];
        }

        return $rules;
    }
}
