<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\GraphService;
use App\Services\ToeIndexService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Metrik docs/15. Usulan pending (F-17) dan batch terakhir (F-15) bernilai null sampai tabelnya
     * dibangun; halaman menampilkannya sebagai "belum tersedia" (keputusan pemilik 2026-12-05).
     */
    public function show(GraphService $graph, ToeIndexService $toe): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => $graph->stats(),
            'completeness' => $toe->completeness(),
            'pendingProposals' => null,
            'lastBatch' => null,
        ]);
    }
}
