<?php

namespace App\Http\Controllers;

use App\Models\OpenProblem;
use App\Services\AnalysisService;
use App\Services\GraphService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman menu Analisis (docs/12). Frontier (docs/08 F-11): daftar hanya kerangka Inertia — masalah
 * terbuka dan tautannya diproyeksikan klien dari `/graf.json`; detail membawa isi yang tidak ada di
 * graf (sumber, teori terkait beserta label) dari GraphService. Konflik (F-12) dan peta rezim (F-10)
 * dihitung AnalysisService.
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

    /** Pemeriksa konflik (F-12): relasi `conflicts_with` + variabel non-umum bersama dari graf. */
    public function conflicts(AnalysisService $analysis): Response
    {
        return Inertia::render('Analysis/Conflicts', ['conflicts' => $analysis->conflicts()]);
    }

    /** Peta rezim (F-10): `?sumbu=` memilih sumbu; nilai tak dikenal jatuh ke sumbu pertama. */
    public function regimes(Request $request, AnalysisService $analysis): Response
    {
        $axis = $request->query('sumbu');

        return Inertia::render('Analysis/Regimes', ['regimes' => $analysis->regimes(is_string($axis) ? $axis : null)]);
    }
}
