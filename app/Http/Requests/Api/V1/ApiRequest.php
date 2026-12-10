<?php

namespace App\Http\Requests\Api\V1;

use App\Services\GraphService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\Rule;

/**
 * Parameter umum API baca v1 (docs/08): `bahasa=id|en` (bawaan `id`), `halaman`, `per_halaman` (bawaan 50,
 * maks 200). Nilai salah → 422 amplop JSON (docs/21 §API baca v1). Locale aplikasi diatur dari `bahasa`
 * agar pesan validasi ikut bahasa yang diminta.
 */
class ApiRequest extends FormRequest
{
    public const DEFAULT_PER_PAGE = 50;

    public const MAX_PER_PAGE = 200;

    public const SLUG = '/^[a-z0-9-]+$/';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        App::setLocale($this->locale());
    }

    public function rules(): array
    {
        return [
            'bahasa' => ['sometimes', 'string', Rule::in(GraphService::LOCALES)],
            'halaman' => ['sometimes', 'integer', 'min:1'],
            'per_halaman' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
            ...$this->endpointRules(),
        ];
    }

    /** Aturan parameter khusus titik; ditimpa subkelas. */
    protected function endpointRules(): array
    {
        return [];
    }

    public function locale(): string
    {
        $locale = $this->query('bahasa');

        return is_string($locale) && in_array($locale, GraphService::LOCALES, true) ? $locale : 'id';
    }

    public function page(): int
    {
        return (int) $this->query('halaman', 1);
    }

    public function perPage(): int
    {
        return (int) $this->query('per_halaman', self::DEFAULT_PER_PAGE);
    }
}
