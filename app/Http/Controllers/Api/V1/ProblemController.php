<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ProblemIndexRequest;
use App\Http\Resources\Api\V1\Envelope;
use App\Services\GraphQueryService;
use Illuminate\Http\JsonResponse;

/** F-23 — `GET /api/v1/masalah` (docs/08 §API baca v1). */
class ProblemController extends Controller
{
    public function index(ProblemIndexRequest $request, GraphQueryService $query): JsonResponse
    {
        return Envelope::list($query->problems($request->branch(), $request->locale()), $request->page(), $request->perPage(), $request->locale());
    }
}
