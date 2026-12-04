<?php

namespace App\Http\Requests;

use App\Models\Experiment;
use App\Models\Theory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExperimentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /** Kolom docs/07 experiments + tautan experiment_theory. */
    public function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/', $this->uniqueSlug()],
            'precision' => ['nullable', 'string', 'max:120'],
            'year_label' => ['nullable', 'string', 'max:60'],
            'year_sort' => ['nullable', 'integer', 'between:-32768,32767'],
            'pillar' => ['nullable', Rule::in(Theory::PILLARS)],
            'map_col' => ['nullable', 'integer', 'between:-32768,32767'],
            'map_row' => ['nullable', 'integer', 'between:-32768,32767'],
            ...TheoryStoreRequest::translationRules('name', true),
            ...TheoryStoreRequest::translationRules('summary', false),
            ...TheoryStoreRequest::translationRules('result', false),
            ...TheoryStoreRequest::reviewRules(),

            'theories' => ['array'],
            'theories.*.theory_id' => ['required', 'integer', 'exists:theories,id'],
            'theories.*.outcome' => ['required', Rule::in(Experiment::OUTCOMES)],
            ...TheoryStoreRequest::translationRules('theories.*.label', false),
        ];
    }

    public function messages(): array
    {
        return ['source_id.required_if' => __('admin.verified_requires_source')];
    }

    protected function uniqueSlug(): mixed
    {
        return Rule::unique('experiments', 'slug');
    }
}
