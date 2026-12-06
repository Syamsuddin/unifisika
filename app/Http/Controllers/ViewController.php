<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman view graf (docs/12): hanya kerangka Inertia; data diambil klien dari `/graf.json`
 * sekali dan diproyeksikan dari store (docs/06 P1.1–2).
 */
class ViewController extends Controller
{
    public function relationMap(): Response
    {
        return Inertia::render('Explore/RelationMap');
    }

    public function timeline(): Response
    {
        return Inertia::render('Explore/Timeline');
    }
}
