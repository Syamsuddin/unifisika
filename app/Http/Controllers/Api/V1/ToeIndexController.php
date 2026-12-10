<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ToeIndexRequest;
use App\Http\Resources\Api\V1\Envelope;
use App\Services\GraphQueryService;
use Illuminate\Http\JsonResponse;

/** F-23 — `GET /api/v1/indeks` (docs/08 §API baca v1); angka sama dengan `/kandidat`. */
class ToeIndexController extends Controller
{
    public function show(ToeIndexRequest $request, GraphQueryService $query): JsonResponse
    {
        return Envelope::item($query->toeIndex($request->slugs(), $request->profile(), $request->locale()), $request->locale());
    }
}
