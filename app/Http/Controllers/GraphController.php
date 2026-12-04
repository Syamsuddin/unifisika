<?php

namespace App\Http\Controllers;

use App\Services\GraphService;
use Illuminate\Http\JsonResponse;

class GraphController extends Controller
{
    public function show(GraphService $graph): JsonResponse
    {
        return response()->json($graph->graph(), 200, [], JSON_UNESCAPED_UNICODE);
    }
}
