<?php

namespace App\Http\Requests;

use App\Services\ProposalService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

/** Tolak usulan (F-17): catatan wajib (docs/07 aturan #5). */
class ReviewRejectRequest extends FormRequest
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
            'review_note' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['review_note.required' => __('admin.proposal_note_required')];
    }
}
