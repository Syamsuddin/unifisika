<?php

namespace App\Http\Controllers;

use App\Services\AnalysisService;
use App\Services\GraphService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman view graf (docs/12): hanya kerangka Inertia; data diambil klien dari `/graf.json`
 * sekali dan diproyeksikan dari store (docs/06 P1.1–2).
 */
class ViewController extends Controller
{
    /** Mode sumbu tegak graf 3D, bawaan lebih dulu (docs/06 P1). */
    public const GRAPH3D_AXES = ['indeks', 'tahun', 'bebas'];

    /** Beranda (F-25, docs/06 P1): bola graf digambar klien dari store; server hanya mengirim hitungan dan tokoh. */
    public function home(GraphService $graph): Response
    {
        return Inertia::render('Home/Landing', ['landing' => $graph->landing()]);
    }

    /** Analisis › Head to head (F-06): tabel aspek dan tiga daftar dihitung AnalysisService dari graf. */
    public function headToHead(AnalysisService $analysis): Response
    {
        return Inertia::render('Analysis/HeadToHead', ['headToHead' => $analysis->headToHead()]);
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

    /** Graf 3D (F-25): `?sumbu=` memilih sumbu tegak (docs/06 P1); nilai tak dikenal jatuh ke `indeks`. */
    public function graph3d(Request $request): Response
    {
        $axis = $request->query('sumbu');

        return Inertia::render('Explore/Graph3D', [
            'axis' => in_array($axis, self::GRAPH3D_AXES, true) ? $axis : self::GRAPH3D_AXES[0],
            'axes' => self::GRAPH3D_AXES,
        ]);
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
