<?php

namespace App\Http\Requests;

use App\Models\CandidateScore;
use App\Models\Claim;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Kartu skor satu teori (docs/07 candidate_scores, F-13). Simpan baru memilih teori yang belum punya kartu;
 * perbarui memakai teori dari rute dan boleh mengosongkan kartu. Aturan integritas #1, #2, #8 juga
 * ditegakkan ReviewService.
 */
class CandidateScoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        $creating = $this->route('theory') === null;

        return [
            'theory_id' => $creating
                ? ['required', 'integer', Rule::exists('theories', 'id')->whereNull('deleted_at'), Rule::unique('candidate_scores', 'theory_id')]
                : ['prohibited'],
            'scores' => $creating ? ['required', 'array', 'min:1'] : ['present', 'array'],
            'scores.*.criterion_id' => ['required', 'integer', 'distinct', 'exists:criteria,id'],
            'scores.*.achievement' => ['required', 'numeric', 'between:0,1'],
            'scores.*.basis' => ['required', Rule::in(CandidateScore::BASES)],
            'scores.*.review_status' => ['required', Rule::in(Claim::REVIEW_STATUSES)],
            'scores.*.source_id' => [
                'nullable', 'integer', 'exists:sources,id',
                'required_if:scores.*.basis,'.implode(',', CandidateScore::SOURCED_BASES),
                'required_if:scores.*.review_status,verified',
            ],
            ...TheoryStoreRequest::translationRules('scores.*.note', false),
        ];
    }

    public function messages(): array
    {
        return [
            'theory_id.unique' => __('admin.score_theory_has_card'),
            'scores.*.source_id.required_if' => __('admin.score_basis_requires_source'),
        ];
    }
}
