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
        $surat = $this->route('surat');

        return [
            'status' => [
                'required',
                Rule::in(StatusSurat::values()),
                // Transisi status harus mengikuti alur: surat yang sudah
                // selesai/ditolak tidak dapat dibuka kembali.
                function (string $attribute, mixed $value, \Closure $fail) use ($surat) {
                    $tujuan = StatusSurat::tryFrom((string) $value);
                    if ($surat && $tujuan && ! $surat->status->bolehPindahKe($tujuan)) {
                        $fail("Status tidak dapat diubah dari {$surat->status->label()} menjadi {$tujuan->label()}.");
                    }
                },
            ],
            'catatan_operator' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
