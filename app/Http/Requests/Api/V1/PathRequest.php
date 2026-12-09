<?php

namespace App\Http\Requests\Api\V1;

/**
 * `/api/v1/jalur`: `dari` dan `ke` wajib, berbentuk slug (salah bentuk → 422). Slug berbentuk benar tetapi
 * tak dikenal → 404 dari GraphQueryService (docs/06 P6).
 */
class PathRequest extends ApiRequest
{
    protected function endpointRules(): array
    {
        return [
            'dari' => ['required', 'string', 'max:120', 'regex:'.self::SLUG],
            'ke' => ['required', 'string', 'max:120', 'regex:'.self::SLUG],
        ];
    }
}
