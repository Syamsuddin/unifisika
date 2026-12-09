<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PathRequest;
use App\Http\Resources\Api\V1\Envelope;
use App\Services\GraphQueryService;
use Illuminate\Http\JsonResponse;

/** F-23 — `GET /api/v1/jalur` (docs/08 §API baca v1). */
class PathController extends Controller
{
    public function show(PathRequest $request, GraphQueryService $query): JsonResponse
    {
        return Envelope::item($query->pathBetween($request->query('dari'), $request->query('ke'), $request->locale()), $request->locale());
    }
}
