<?php

namespace App\Http\Requests;

use App\Models\OpenProblem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProblemStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /** Kolom docs/07 open_problems + tautan problem_theory. */
    public function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/', $this->uniqueSlug()],
            'severity' => ['required', Rule::in(OpenProblem::SEVERITIES)],
            'status' => ['required', Rule::in(OpenProblem::STATUSES)],
            'map_col' => ['nullable', 'integer', 'between:-32768,32767'],
            'map_row' => ['nullable', 'integer', 'between:-32768,32767'],
            ...TheoryStoreRequest::translationRules('name', true),
            ...TheoryStoreRequest::translationRules('description', true),
            ...TheoryStoreRequest::reviewRules(),

            'theories' => ['array'],
            'theories.*.theory_id' => ['required', 'integer', 'exists:theories,id'],
            'theories.*.role' => ['required', Rule::in(OpenProblem::ROLES)],
            ...TheoryStoreRequest::translationRules('theories.*.label', false),
        ];
    }

    public function messages(): array
    {
        return ['source_id.required_if' => __('admin.verified_requires_source')];
    }

    protected function uniqueSlug(): mixed
    {
        return Rule::unique('open_problems', 'slug');
    }
}
