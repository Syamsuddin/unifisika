<?php

namespace App\Http\Requests\Api\V1;

use App\Services\GraphQueryService;

/** `/api/v1/teori/{slug}/relasi`: `kedalaman` 1–3, bawaan 1 (docs/08). */
class RelationRequest extends ApiRequest
{
    protected function endpointRules(): array
    {
        return [
            'kedalaman' => ['sometimes', 'integer', 'min:1', 'max:'.GraphQueryService::MAX_DEPTH],
        ];
    }

    public function depth(): int
    {
        return (int) $this->query('kedalaman', 1);
    }
}
