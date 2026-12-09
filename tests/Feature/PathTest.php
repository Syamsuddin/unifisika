<?php

use App\Models\Branch;
use App\Models\Experiment;
use App\Models\Relation;
use App\Models\Theory;
use App\Models\Variable;
use App\Services\GraphService;
use Database\Seeders\BranchSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// F-14 — Pelacak jalur (docs/23, docs/06 P3, docs/13 "Unit — GraphService"). Isi uji sengaja netral
// (bukan fakta fisika, docs/20): slug dan tipe relasi hanya membentuk topologi graf.

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

function pathTheory(string $slug): Theory
{
    return Theory::create([
        'branch_id' => Branch::orderBy('id')->value('id'),
        'slug' => $slug,
        'name' => ['id' => "Nama {$slug}", 'en' => "Name {$slug}"],
        'summary' => ['id' => "Ringkasan {$slug}"],
        'category' => 'core',
    ]);
}

function pathRelation(Theory $from, Theory $to, string $type = 'inherits'): Relation
{
    return Relation::create(['from_theory_id' => $from->id, 'to_theory_id' => $to->id, 'type' => $type]);
}

function pathVariable(string $slug): Variable
{
    return Variable::create([
        'slug' => $slug, 'symbol' => "sim-{$slug}", 'name' => ['id' => "Variabel {$slug}"],
        'unit' => 'u', 'dimension' => 'd', 'kind' => 'quantity', 'is_generic' => false,
    ]);
}

function pathUse(Theory $theory, Variable $variable): void
{
    DB::table('theory_variable')->insert(['theory_id' => $theory->id, 'variable_id' => $variable->id, 'sort_order' => 0]);
    app(GraphService::class)->flush(); // tulis pivot lewat DB::table tidak memicu observer
}

function pathIds(array $items): array
{
    return array_column($items, 'id');
}

it('halaman /jalur publik merender Analysis/Path', function () {
    $this->get('/jalur')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Analysis/Path'));
});

it('BFS menemukan rantai berurutan dengan arah relasi diabaikan saat mencari dan dipertahankan di hasil', function () {
    [$a, $b, $c] = [pathTheory('a'), pathTheory('b'), pathTheory('c')];
    $ba = pathRelation($b, $a); // berlawanan arah jalur a → c
    $bc = pathRelation($b, $c, 'unifies');

    $result = app(GraphService::class)->path('a', 'c');

    expect($result['found'])->toBeTrue()
        ->and(pathIds($result['nodes']))->toBe(['t:a', 't:b', 't:c'])
        ->and(pathIds($result['edges']))->toBe(["r:{$ba->id}", "r:{$bc->id}"])
        ->and($result['edges'][0])->toMatchArray(['source' => 't:b', 'target' => 't:a', 'type' => 'inherits'])
        ->and($result['edges'][1])->toMatchArray(['source' => 't:b', 'target' => 't:c', 'type' => 'unifies']);
});

it('BFS memilih jalur terpendek', function () {
    [$a, $b, $c, $d] = [pathTheory('a'), pathTheory('b'), pathTheory('c'), pathTheory('d')];
    pathRelation($a, $b);
    pathRelation($b, $c);
    pathRelation($c, $d);
    $direct = pathRelation($d, $a, 'challenges');

    $result = app(GraphService::class)->path('a', 'd');

    expect(pathIds($result['nodes']))->toBe(['t:a', 't:d'])
        ->and(pathIds($result['edges']))->toBe(["r:{$direct->id}"]);
});

it('dua teori tanpa relasi penghubung → tidak ada jalur', function () {
    [$a, $b] = [pathTheory('a'), pathTheory('b')];
    pathTheory('c');
    pathRelation($a, $b);

    expect(app(GraphService::class)->path('a', 'c'))->toBe(['found' => false, 'nodes' => [], 'edges' => []]);
});

it('simpul sama → jalur satu simpul tanpa tepi', function () {
    pathTheory('a');

    $result = app(GraphService::class)->path('a', 'a');

    expect($result['found'])->toBeTrue()
        ->and(pathIds($result['nodes']))->toBe(['t:a'])
        ->and($result['edges'])->toBe([]);
});

it('hanya relasi antarteori yang menghubungkan; eksperimen bersama bukan jalur', function () {
    [$a, $b] = [pathTheory('a'), pathTheory('b')];
    $experiment = Experiment::create(['slug' => 'eks', 'name' => ['id' => 'Eksperimen uji']]);
    DB::table('experiment_theory')->insert([
        ['experiment_id' => $experiment->id, 'theory_id' => $a->id, 'outcome' => 'tests'],
        ['experiment_id' => $experiment->id, 'theory_id' => $b->id, 'outcome' => 'tests'],
    ]);
    app(GraphService::class)->flush();

    expect(app(GraphService::class)->path('a', 'b')['found'])->toBeFalse();
});

it('teori ter-soft-delete tidak menjadi perantara maupun ujung jalur', function () {
    [$a, $x, $c] = [pathTheory('a'), pathTheory('x'), pathTheory('c')];
    pathRelation($a, $x);
    pathRelation($x, $c);
    $x->delete();

    $graph = app(GraphService::class);
    expect($graph->path('a', 'c')['found'])->toBeFalse()
        ->and($graph->path('a', 'x')['found'])->toBeFalse();
});

it('jalur variabel: teori pemakai + relasi di antara mereka saja', function () {
    [$a, $b, $c, $d] = [pathTheory('a'), pathTheory('b'), pathTheory('c'), pathTheory('d')];
    $v = pathVariable('v');
    pathRelation($a, $b); // b bukan pemakai → tepi tidak ikut
    $inner = pathRelation($a, $c);
    pathUse($a, $v);
    pathUse($c, $v);
    pathUse($d, $v);

    $result = app(GraphService::class)->variablePath('v');

    expect($result['found'])->toBeTrue()
        ->and($result['variable']['slug'])->toBe('v')
        ->and(pathIds($result['nodes']))->toBe(['t:a', 't:c', 't:d'])
        ->and(pathIds($result['edges']))->toBe(["r:{$inner->id}"]);
});

it('jalur variabel tanpa teori pemakai → tidak ditemukan', function () {
    pathTheory('a');
    pathVariable('v');

    $result = app(GraphService::class)->variablePath('v');

    expect($result['found'])->toBeFalse()
        ->and($result['nodes'])->toBe([])
        ->and($result['edges'])->toBe([]);
});

it('POST /jalur dua teori mengembalikan {found, nodes, edges} dengan status tinjauan', function () {
    [$a, $b] = [pathTheory('a'), pathTheory('b')];
    $r = pathRelation($a, $b);

    $this->postJson('/jalur', ['mode' => 'theories', 'dari' => 'b', 'ke' => 'a'])
        ->assertOk()
        ->assertJsonPath('found', true)
        ->assertJsonPath('nodes.0.id', 't:b')
        ->assertJsonPath('nodes.1.id', 't:a')
        ->assertJsonPath('nodes.0.review_status', 'unverified')
        ->assertJsonPath('edges.0.id', "r:{$r->id}")
        ->assertJsonPath('edges.0.source', 't:a');
});

it('POST /jalur tanpa jalur mengembalikan found=false', function () {
    pathTheory('a');
    pathTheory('b');

    $this->postJson('/jalur', ['mode' => 'theories', 'dari' => 'a', 'ke' => 'b'])
        ->assertOk()
        ->assertExactJson(['found' => false, 'nodes' => [], 'edges' => []]);
});

it('POST /jalur mode variabel mengembalikan subgraf pemakai', function () {
    $a = pathTheory('a');
    pathUse($a, pathVariable('v'));

    $this->postJson('/jalur', ['mode' => 'variable', 'variabel' => 'v'])
        ->assertOk()
        ->assertJsonPath('found', true)
        ->assertJsonPath('variable.slug', 'v')
        ->assertJsonPath('nodes.0.id', 't:a')
        ->assertJsonCount(0, 'edges');
});

it('POST /jalur menolak masukan tidak valid dengan 422', function (array $payload, array $invalid) {
    pathTheory('a');
    pathTheory('hapus')->delete();
    pathVariable('v');

    $this->postJson('/jalur', $payload)->assertStatus(422)->assertJsonValidationErrors($invalid);
})->with([
    'mode kosong' => [['dari' => 'a', 'ke' => 'a'], ['mode']],
    'mode tak dikenal' => [['mode' => 'semua', 'dari' => 'a', 'ke' => 'a'], ['mode']],
    'tujuan kosong' => [['mode' => 'theories', 'dari' => 'a'], ['ke']],
    'slug tak dikenal' => [['mode' => 'theories', 'dari' => 'a', 'ke' => 'tidak-ada'], ['ke']],
    'teori ter-soft-delete' => [['mode' => 'theories', 'dari' => 'hapus', 'ke' => 'a'], ['dari']],
    'variabel kosong' => [['mode' => 'variable'], ['variabel']],
    'variabel tak dikenal' => [['mode' => 'variable', 'variabel' => 'tidak-ada'], ['variabel']],
]);

it('POST /jalur dibatasi 60 permintaan per menit per IP', function () {
    pathTheory('a');
    $payload = ['mode' => 'theories', 'dari' => 'a', 'ke' => 'a'];

    for ($i = 0; $i < 60; $i++) {
        $this->postJson('/jalur', $payload)->assertOk();
    }

    $this->postJson('/jalur', $payload)->assertStatus(429);
});
