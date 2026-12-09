<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Masukan pelacak jalur (docs/08 `POST /jalur`, docs/06 P3): dua teori (`dari`, `ke`) atau satu
 * variabel (`variabel`). Hanya baca — terbuka untuk semua peran (docs/05); laju dibatasi di rute.
 */
class PathRequest extends FormRequest
{
    public const MODES = ['theories', 'variable'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $theory = ['required_if:mode,theories', 'nullable', 'string', Rule::exists('theories', 'slug')->whereNull('deleted_at')];

        return [
            'mode' => ['required', Rule::in(self::MODES)],
            'dari' => $theory,
            'ke' => $theory,
            'variabel' => ['required_if:mode,variable', 'nullable', 'string', 'exists:variables,slug'],
        ];
    }
}
