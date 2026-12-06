<?php

namespace App\Http\Controllers;

use App\Services\AnalysisService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman view graf (docs/12): hanya kerangka Inertia; data diambil klien dari `/graf.json`
 * sekali dan diproyeksikan dari store (docs/06 P1.1–2).
 */
class ViewController extends Controller
{
    /** Beranda head to head (F-06): tabel aspek dan tiga daftar dihitung AnalysisService dari graf. */
    public function headToHead(AnalysisService $analysis): Response
    {
        return Inertia::render('Home/HeadToHead', ['headToHead' => $analysis->headToHead()]);
    }

    /** Kubus konstanta (F-08): delapan sudut c/G/ħ dihitung AnalysisService dari graf. */
    public function constantCube(AnalysisService $analysis): Response
    {
        return Inertia::render('Variables/ConstantCube', ['cube' => $analysis->constantCube()]);
    }

    public function relationMap(): Response
    {
        return Inertia::render('Explore/RelationMap');
    }

    public function timeline(): Response
    {
        return Inertia::render('Explore/Timeline');
    }

    /** Pohon penyatuan (F-09): pohon dibangun klien dari tepi `unifies` di store graf. */
    public function unificationTree(): Response
    {
        return Inertia::render('Explore/UnificationTree');
    }
}
