<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Theory;
use Illuminate\Validation\Rule;

/** `/api/v1/teori`: saringan rumpun (slug yang ada), status bukti, pilar, kategori (enum docs/07), dan `q`. */
class TheoryIndexRequest extends ApiRequest
{
    protected function endpointRules(): array
    {
        return [
            'rumpun' => ['sometimes', 'string', 'regex:'.self::SLUG, Rule::exists('branches', 'slug')],
            'status' => ['sometimes', 'string', Rule::in(Theory::EVIDENCE_STATUSES)],
            'pilar' => ['sometimes', 'string', Rule::in(Theory::PILLARS)],
            'kategori' => ['sometimes', 'string', Rule::in(Theory::CATEGORIES)],
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    /** @return array{rumpun: ?string, status: ?string, pilar: ?string, kategori: ?string, q: ?string} */
    public function filters(): array
    {
        return [
            'rumpun' => $this->query('rumpun'),
            'status' => $this->query('status'),
            'pilar' => $this->query('pilar'),
            'kategori' => $this->query('kategori'),
            'q' => $this->query('q'),
        ];
    }
}
