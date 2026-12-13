<?php

namespace App\Http\Requests;

use App\Models\Source;
use App\Support\ImportValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SourceStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /** Kolom docs/07 sources; URL hanya http(s) (docs/21 §Keluaran). */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:300'],
            'authors' => ['nullable', 'string', 'max:300'],
            'year' => ['nullable', 'integer', 'between:-32768,32767'],
            'url' => ['nullable', 'string', 'max:500', ImportValidator::sourceUrlRule()],
            'kind' => ['required', Rule::in(Source::KINDS)],
        ];
    }

    public function attributes(): array
    {
        return __('admin.source_attr');
    }
}
