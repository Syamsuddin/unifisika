<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Services\GraphService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman tokoh publik (docs/08 F-04): daftar dengan cari, dan profil dengan teori per peran.
 */
class PersonController extends Controller
{
    public function index(Request $request, GraphService $graph): Response
    {
        $term = $request->string('cari')->trim()->value();

        return Inertia::render('Explore/People', ['people' => $graph->peoplePage($term), 'filters' => ['cari' => $term]]);
    }

    public function show(Person $person, GraphService $graph): Response
    {
        return Inertia::render('Explore/Person', ['person' => $graph->personDetail($person)]);
    }
}
