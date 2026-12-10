<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ApiRequest;
use App\Http\Requests\Api\V1\RelationRequest;
use App\Http\Requests\Api\V1\TheoryIndexRequest;
use App\Http\Resources\Api\V1\Envelope;
use App\Services\GraphQueryService;
use Illuminate\Http\JsonResponse;

/** F-23 — `GET /api/v1/teori`, `/teori/{slug}`, `/teori/{slug}/relasi` (docs/08 §API baca v1). */
class TheoryController extends Controller
{
    public function index(TheoryIndexRequest $request, GraphQueryService $query): JsonResponse
    {
        return Envelope::list($query->theoriesBy($request->filters(), $request->locale()), $request->page(), $request->perPage(), $request->locale());
    }

    public function show(ApiRequest $request, string $slug, GraphQueryService $query): JsonResponse
    {
        return Envelope::item($query->theory($slug, $request->locale()), $request->locale());
    }

    public function relations(RelationRequest $request, string $slug, GraphQueryService $query): JsonResponse
    {
        return Envelope::item($query->relations($slug, $request->depth(), $request->locale()), $request->locale());
    }
}
