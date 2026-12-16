<?php

namespace App\Http\Requests;

use App\Models\Claim;
use App\Models\Person;
use App\Models\Regime;
use App\Models\Theory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TheoryStoreRequest extends FormRequest
{
    /** Kolom dwibahasa wajib dan opsional teori (docs/07 theories). */
    private const REQUIRED_TR = ['name', 'summary'];

    private const OPTIONAL_TR = ['problem', 'idea', 'postulates', 'gap'];

    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        $rules = [
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/', $this->uniqueSlug()],
            'year_label' => ['nullable', 'string', 'max:60'],
            'year_sort' => ['nullable', 'integer', 'between:-32768,32767'],
            'category' => ['required', Rule::in(Theory::CATEGORIES)],
            'pillar' => ['nullable', Rule::in(Theory::PILLARS)],
            // docs/07 aturan integritas #3: kandidat selalu spekulatif.
            'evidence_status' => ['required', Rule::in($this->boolean('is_candidate') ? ['speculative'] : Theory::EVIDENCE_STATUSES)],
            'is_candidate' => ['boolean'],
            'is_framework_root' => ['boolean'],
            'map_col' => ['nullable', 'integer', 'between:-32768,32767'],
            'map_row' => ['nullable', 'integer', 'between:-32768,32767'],
            'image_media_id' => ['nullable', 'integer', 'exists:media,id'],
            ...self::reviewRules(),

            'variables' => ['array'],
            'variables.*.variable_id' => ['required', 'integer', 'distinct', 'exists:variables,id'],
            'variables.*.sort_order' => ['nullable', 'integer', 'between:-32768,32767'],
            ...self::translationRules('variables.*.note', false),

            'equations' => ['array'],
            'equations.*.latex' => ['required', 'string', 'max:5000'],
            'equations.*.sort_order' => ['nullable', 'integer', 'between:-32768,32767'],
            ...self::translationRules('equations.*.name', false),
            ...self::translationRules('equations.*.note', false),

            'regimes' => ['array'],
            // Baris ber-id memperbarui rezim teori ini (hanya saat mengedit); status tinjauan per rezim (docs/07 claims).
            'regimes.*.id' => $this->route('theory') instanceof Theory
                ? ['nullable', 'integer', 'distinct', Rule::exists('regimes', 'id')->where('theory_id', $this->route('theory')->id)]
                : ['prohibited'],
            'regimes.*.review_status' => ['required', Rule::in(Claim::REVIEW_STATUSES)],
            'regimes.*.source_id' => ['nullable', 'integer', 'required_if:regimes.*.review_status,verified', 'exists:sources,id'],
            'regimes.*.axis' => ['required', Rule::in(Regime::AXES)],
            'regimes.*.min_exp' => ['required', 'numeric', 'between:-9999.99,9999.99'],
            'regimes.*.max_exp' => ['required', 'numeric', 'between:-9999.99,9999.99', 'gte:regimes.*.min_exp'],
            'regimes.*.tested' => ['required', 'boolean'],
            'regimes.*.fuzzy' => ['boolean'],
            ...self::translationRules('regimes.*.note', false),

            'people' => ['array'],
            'people.*.person_id' => ['required', 'integer', 'distinct', 'exists:people,id'],
            'people.*.role' => ['required', Rule::in(Person::THEORY_ROLES)],
            'people.*.sort_order' => ['nullable', 'integer', 'between:-32768,32767'],
        ];
        foreach (self::REQUIRED_TR as $field) {
            $rules += self::translationRules($field, true);
        }
        foreach (self::OPTIONAL_TR as $field) {
            $rules += self::translationRules($field, false);
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'source_id.required_if' => __('admin.verified_requires_source'),
            'regimes.*.source_id.required_if' => __('admin.verified_requires_source'),
            'evidence_status.in' => $this->boolean('is_candidate') ? __('admin.candidate_speculative') : __('validation.in'),
        ];
    }

    /** Status tinjauan klaim seluruh baris yang ditulis bersama entitas (docs/06 P2.3; docs/07 #1). */
    public static function reviewRules(): array
    {
        return [
            'review_status' => ['required', Rule::in(Claim::REVIEW_STATUSES)],
            'source_id' => ['nullable', 'integer', 'required_if:review_status,verified', 'exists:sources,id'],
        ];
    }

    /**
     * Objek {id, en} (docs/07 aturan #4): `id` wajib bila kolom wajib atau bila `en` terisi.
     */
    public static function translationRules(string $field, bool $required): array
    {
        return [
            $field => [$required ? 'required' : 'nullable', 'array:id,en'],
            "{$field}.id" => [$required ? 'required' : "required_with:{$field}.en", 'nullable', 'string', 'max:20000'],
            "{$field}.en" => ['nullable', 'string', 'max:20000'],
        ];
    }

    protected function uniqueSlug(): mixed
    {
        return Rule::unique('theories', 'slug');
    }
}
