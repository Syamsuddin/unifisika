<?php

namespace App\Http\Requests;

use App\Models\Claim;
use App\Models\Relation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RelationStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        $from = $this->route('theory');
        $strongBasis = in_array($this->input('basis'), ['independent', 'experimental'], true);

        return [
            'to_theory_id' => [
                'required', 'integer', Rule::notIn([$from->id]),
                Rule::exists('theories', 'id')->whereNull('deleted_at'),
                Rule::unique('relations', 'to_theory_id')->where('from_theory_id', $from->id)->where('type', $this->input('type')),
            ],
            'type' => ['required', Rule::in(Relation::TYPES)],
            // docs/07 aturan #7 dan #2: basis hanya untuk limit_of; basis kuat wajib klaim verified.
            'basis' => ['nullable', 'prohibited_unless:type,limit_of', Rule::in(Relation::BASES)],
            ...TheoryStoreRequest::translationRules('label', false),
            ...TheoryStoreRequest::reviewRules(),
            'review_status' => ['required', Rule::in($strongBasis ? ['verified'] : Claim::REVIEW_STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'source_id.required_if' => __('admin.verified_requires_source'),
            'to_theory_id.not_in' => __('admin.relation_self'),
            'to_theory_id.unique' => __('admin.relation_exists'),
            'basis.prohibited_unless' => __('admin.basis_limit_only'),
            'review_status.in' => __('admin.basis_requires_verified'),
        ];
    }
}
