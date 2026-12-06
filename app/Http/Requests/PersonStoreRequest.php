<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PersonStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /** Kolom docs/07 people; foto dipilih dari berkas admin media (F-04). */
    public function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/', $this->uniqueSlug()],
            'name' => ['required', 'string', 'max:160'],
            'born_year' => ['nullable', 'integer', 'between:-32768,32767'],
            'died_year' => ['nullable', 'integer', 'between:-32768,32767'],
            'country' => ['nullable', 'string', 'max:80'],
            'photo_media_id' => ['nullable', 'integer', 'exists:media,id'],
            ...TheoryStoreRequest::translationRules('bio', false),
            ...TheoryStoreRequest::reviewRules(),
        ];
    }

    public function messages(): array
    {
        return ['source_id.required_if' => __('admin.verified_requires_source')];
    }

    protected function uniqueSlug(): mixed
    {
        return Rule::unique('people', 'slug');
    }
}
