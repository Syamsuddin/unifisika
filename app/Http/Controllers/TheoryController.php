<?php

namespace App\Http\Controllers;

use App\Models\Theory;
use App\Services\GraphService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TheoryController extends Controller
{
    /**
     * Satu rute, dua wujud (docs/06 P1.3): halaman kartu penuh untuk peramban, dan JSON bagian
     * berat kartu untuk modal yang dibuka dari view.
     */
    public function show(Request $request, Theory $theory, GraphService $graph): Response|JsonResponse
    {
        $detail = $graph->theoryDetail($theory);

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json($detail, 200, ['Vary' => 'Accept'], JSON_UNESCAPED_UNICODE);
        }

        return Inertia::render('Explore/Theory', ['detail' => $detail]);
    }
}
