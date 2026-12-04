<?php

namespace App\Http\Requests;

use App\Models\Variable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VariableStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /** Kolom docs/07 variables; slug peka huruf besar-kecil (collation utf8mb4_bin, `G` ≠ `g`). */
    public function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/', $this->uniqueSlug()],
            'symbol' => ['required', 'string', 'max:40'],
            'unit' => ['required', 'string', 'max:80'],
            'dimension' => ['required', 'string', 'max:60'],
            'value' => ['nullable', 'string', 'max:120'],
            'kind' => ['required', Rule::in(Variable::KINDS)],
            'is_generic' => ['boolean'],
            ...TheoryStoreRequest::translationRules('name', true),
            ...TheoryStoreRequest::translationRules('evolution', false),
            ...TheoryStoreRequest::reviewRules(),
        ];
    }

    public function messages(): array
    {
        return ['source_id.required_if' => __('admin.verified_requires_source')];
    }

    protected function uniqueSlug(): mixed
    {
        return Rule::unique('variables', 'slug');
    }
}
