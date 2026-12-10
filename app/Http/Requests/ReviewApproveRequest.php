<?php

namespace App\Http\Requests;

use App\Models\Claim;
use App\Services\ProposalService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Sahkan usulan (F-17): status tinjauan klaim; `verified` wajib bersumber (docs/06 P2.2, ditegakkan juga di ReviewService). */
class ReviewApproveRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Peran + pengusul ≠ peninjau (kecuali admin) diperiksa sebelum validasi: tinjau sendiri selalu 403.
        try {
            app(ProposalService::class)->authorizeReviewer($this->route('proposal'), $this->user());

            return true;
        } catch (AuthorizationException) {
            return false;
        }
    }

    public function rules(): array
    {
        return [
            'review_status' => ['required', Rule::in(Claim::REVIEW_STATUSES)],
            'source_id' => ['nullable', 'integer', 'required_if:review_status,verified', Rule::exists('sources', 'id')],
        ];
    }

    public function messages(): array
    {
        return ['source_id.required_if' => __('admin.verified_requires_source')];
    }
}
