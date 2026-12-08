<?php

namespace App\Http\Controllers;

use App\Models\OpenProblem;
use App\Services\GraphService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman menu Analisis (docs/12). Frontier (docs/08 F-11): daftar hanya kerangka Inertia — masalah
 * terbuka dan tautannya diproyeksikan klien dari `/graf.json`; detail membawa isi yang tidak ada di
 * graf (sumber, teori terkait beserta label) dari GraphService.
 */
class AnalysisController extends Controller
{
    public function frontier(): Response
    {
        return Inertia::render('Analysis/Frontier');
    }

    public function problem(OpenProblem $problem, GraphService $graph): Response
    {
        return Inertia::render('Analysis/Problem', ['problem' => $graph->problemDetail($problem)]);
    }
}
