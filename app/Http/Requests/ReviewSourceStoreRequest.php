<?php

namespace App\Http\Requests;

use App\Models\Source;
use App\Services\ProposalService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Jadikan sumber dari rujukan usulan (F-17, Mode Pembaruan 2026-12-13). URL tidak diterima dari permintaan:
 * ProposalService mengambilnya dari `proposals.source_refs` lewat indeks `ref` (docs/23).
 */
class ReviewSourceStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Sama dengan sahkan: kurator/admin, dan kurator tidak memproses usulannya sendiri.
        try {
            app(ProposalService::class)->authorizeReviewer($this->route('proposal'), $this->user());

            return true;
        } catch (AuthorizationException) {
            return false;
        }
    }

    /** Kolom docs/07 sources selain URL; batas sama dengan form sumber admin (SourceStoreRequest). */
    public function rules(): array
    {
        return [
            'ref' => ['required', 'integer', 'min:0'],
            'title' => ['required', 'string', 'max:300'],
            'authors' => ['nullable', 'string', 'max:300'],
            'year' => ['nullable', 'integer', 'between:-32768,32767'],
            'kind' => ['required', Rule::in(Source::KINDS)],
        ];
    }

    public function attributes(): array
    {
        return [...__('admin.source_attr'), 'ref' => __('admin.source_ref_attr')];
    }
}
