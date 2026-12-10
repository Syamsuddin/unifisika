<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Masukan tanya graf (docs/08 `POST /tanya`, docs/06 P3): satu pertanyaan bahasa biasa. Hanya baca, terbuka untuk
 * semua peran (docs/05); laju dibatasi di rute (docs/21). Teks diperlakukan sebagai data, tidak pernah instruksi.
 */
class AskRequest extends FormRequest
{
    /** Panjang maksimum pertanyaan (karakter). */
    public const MAX_LENGTH = 500;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pertanyaan' => ['required', 'string', 'max:'.self::MAX_LENGTH],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('pertanyaan'))) {
            $this->merge(['pertanyaan' => trim($this->input('pertanyaan'))]);
        }
    }
}
