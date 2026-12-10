<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ApiRequest;
use App\Http\Resources\Api\V1\Envelope;
use App\Services\GraphQueryService;
use Illuminate\Http\JsonResponse;

/** F-23 — `GET /api/v1/variabel/{slug}` (docs/08 §API baca v1). */
class VariableController extends Controller
{
    public function show(ApiRequest $request, string $slug, GraphQueryService $query): JsonResponse
    {
        return Envelope::item($query->variable($slug, $request->locale()), $request->locale());
    }
}
