<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

/** `/api/v1/masalah`: saringan `rumpun` (slug yang ada). */
class ProblemIndexRequest extends ApiRequest
{
    protected function endpointRules(): array
    {
        return [
            'rumpun' => ['sometimes', 'string', 'regex:'.self::SLUG, Rule::exists('branches', 'slug')],
        ];
    }

    public function branch(): ?string
    {
        return $this->query('rumpun');
    }
}
