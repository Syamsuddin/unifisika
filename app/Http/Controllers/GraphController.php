<?php

namespace App\Http\Controllers;

use App\Services\GraphService;
use App\Services\ToeIndexService;
use Illuminate\Http\JsonResponse;

class GraphController extends Controller
{
    /** Graf ter-cache + `toe_index_inti` per teori yang dihitung saat dilayani (docs/08). */
    public function show(GraphService $graph, ToeIndexService $toe): JsonResponse
    {
        return response()->json($toe->withTheoryIndex($graph->graph()), 200, [], JSON_UNESCAPED_UNICODE);
    }
}
