<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BeritaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $berita = $this->route('berita');

        return $berita
            ? $this->user()->can('update', $berita)
            : $this->user()->can('create', \App\Models\Berita::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'ringkasan' => ['nullable', 'string', 'max:500'],
            'isi' => ['required', 'string', 'max:20000'],
            'gambar' => ['nullable', 'url:http,https', 'max:255'],
            'terbit' => ['sometimes', 'boolean'],
        ];
    }
}
