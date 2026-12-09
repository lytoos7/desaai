<?php

namespace App\Http\Requests;

use App\Enums\StatusPengaduan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TanggapiPengaduanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('tanggapi', $this->route('pengaduan'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(StatusPengaduan::values())],
            'tanggapan' => ['required', 'string', 'max:5000'],
        ];
    }
}
