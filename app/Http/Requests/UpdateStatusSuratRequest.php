<?php

namespace App\Http\Requests;

use App\Enums\StatusSurat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatusSuratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('proses', $this->route('surat'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(StatusSurat::values())],
            'catatan_operator' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
