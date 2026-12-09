<?php

namespace App\Http\Controllers;

use App\Http\Requests\PathRequest;
use App\Models\OpenProblem;
use App\Models\Theory;
use App\Services\AnalysisService;
use App\Services\GraphService;
use App\Services\ToeIndexService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman menu Analisis (docs/12). Frontier (docs/08 F-11): daftar hanya kerangka Inertia — masalah
 * terbuka dan tautannya diproyeksikan klien dari `/graf.json`; detail membawa isi yang tidak ada di
 * graf (sumber, teori terkait beserta label) dari GraphService. Konflik (F-12) dan peta rezim (F-10)
 * dihitung AnalysisService, begitu juga kartu skor kandidat (F-13). Indeks ToE (F-22) dihitung ToeIndexService.
 * Pelacak jalur (F-14) dihitung GraphService dari graf ter-cache.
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

    /**
     * Kartu skor kandidat (F-13) + Indeks ToE (F-22): `?profil=` (tak dikenal → `inti`) dan `?himpunan=slug,slug`
     * (≤ 12); validasi keduanya di ToeIndexService karena nilai salah tidak ditolak, hanya dilaporkan.
     */
    public function candidates(Request $request, AnalysisService $analysis, ToeIndexService $toe): Response
    {
        return Inertia::render('Analysis/Candidates', [
            'scorecard' => $analysis->scorecard(),
            'index' => $toe->page($request->query('profil'), $request->query('himpunan')),
        ]);
    }

    /** Pelacak jalur (F-14): halaman hanya kerangka — pilihan teori/variabel diproyeksikan klien dari `/graf.json`. */
    public function path(): Response
    {
        return Inertia::render('Analysis/Path');
    }

    /** Hitung jalur (F-14): dua teori → BFS; satu variabel → subgraf teori pemakai (docs/06 P3). */
    public function findPath(PathRequest $request, GraphService $graph): JsonResponse
    {
        $input = $request->validated();

        return response()->json($input['mode'] === 'variable'
            ? $graph->variablePath($input['variabel'])
            : $graph->path($input['dari'], $input['ke']));
    }

    /** Detail skor satu teori (F-13) + rincian Indeks ToE-nya sendirian (F-22, docs/06 P5 "Satu teori"). */
    public function candidate(Request $request, Theory $theory, AnalysisService $analysis, ToeIndexService $toe): Response
    {
        $profile = $toe->resolveProfile($request->query('profil'));

        return Inertia::render('Analysis/Candidate', [
            'detail' => $analysis->candidateDetail($theory),
            'index' => [
                'profile' => $profile,
                'profiles' => $toe->profiles(),
                'inti' => $toe->forTheory($theory->slug),
                'selected' => $profile === 'inti' ? null : $toe->forTheory($theory->slug, $profile),
            ],
        ]);
    }
}
