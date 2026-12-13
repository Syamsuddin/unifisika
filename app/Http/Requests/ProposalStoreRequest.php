<?php

namespace App\Http\Requests;

use App\Models\Theory;
use App\Support\ImportValidator;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form usulan pengguna (F-17). Aturan bentuk di sini; isi baris tetap diperiksa ImportValidator di
 * ProposalService (docs/21 §Validasi: payload usulan melewati validator yang sama dengan impor).
 */
class ProposalStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $tr = fn (bool $required) => [
            ...($required ? ['required', 'array'] : ['nullable', 'array']),
        ];
        $text = ['nullable', 'string', 'max:5000'];

        return [
            'action' => ['required', Rule::in(['create', 'update'])],
            'theory' => ['required_if:action,update', 'nullable', 'string', Rule::exists('theories', 'slug')->whereNull('deleted_at')],
            'row' => ['required', 'array'],
            'row.slug' => ['required_if:action,create', 'nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'row.branch' => ['required', 'string', Rule::exists('branches', 'slug')],
            'row.name' => $tr(true),
            'row.name.id' => ['required', 'string', 'max:200'],
            'row.name.en' => ['nullable', 'string', 'max:200'],
            'row.summary' => $tr(true),
            'row.summary.id' => ['required', 'string', 'max:2000'],
            'row.summary.en' => ['nullable', 'string', 'max:2000'],
            ...collect(['problem', 'idea', 'postulates', 'gap'])->flatMap(fn (string $f) => [
                "row.{$f}" => $tr(false),
                "row.{$f}.id" => $text,
                "row.{$f}.en" => $text,
            ])->all(),
            'row.year_label' => ['nullable', 'string', 'max:60'],
            'row.category' => ['required', Rule::in(Theory::CATEGORIES)],
            'row.pillar' => ['nullable', Rule::in(Theory::PILLARS)],
            'row.evidence_status' => ['nullable', Rule::in(Theory::EVIDENCE_STATUSES)],
            'sources' => ['nullable', 'array', 'max:10'],
            'sources.*.title' => ['required', 'string', 'max:300'],
            // Aturan URL sama dengan rujukan baris impor F-16 (ImportValidator::isSourceUrl): http/https, diperiksa pada
            // bentuk percent-encoded agar URL berkarakter non-ASCII (mis. judul artikel bertanda pisah) tetap sah.
            'sources.*.url' => ['required', 'string', 'max:500', function (string $attribute, mixed $value, Closure $fail) {
                if (! ImportValidator::isSourceUrl($value)) {
                    $fail('validation.url')->translate();
                }
            }],
        ];
    }

    public function attributes(): array
    {
        return __('admin.proposal_attr');
    }
}
