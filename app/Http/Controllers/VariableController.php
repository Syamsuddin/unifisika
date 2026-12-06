<?php

namespace App\Http\Controllers;

use App\Models\Variable;
use App\Services\GraphService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman variabel publik (docs/08 F-07). Matriks hanya kerangka Inertia — variabel dan pemakaian
 * diproyeksikan klien dari `/graf.json` (docs/06 P1.1–2); detail membawa isi yang tidak ada di graf
 * (perubahan makna, sumber) dari GraphService.
 */
class VariableController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Variables/Matrix');
    }

    public function show(Variable $variable, GraphService $graph): Response
    {
        return Inertia::render('Variables/Variable', ['variable' => $graph->variableDetail($variable)]);
    }
}
