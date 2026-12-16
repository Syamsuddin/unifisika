<?php

use App\Models\Branch;
use App\Models\OpenProblem;
use App\Models\Relation;
use App\Models\Theory;
use App\Models\Variable;
use App\Services\GraphService;
use App\Services\ToeIndexService;
use Database\Seeders\BranchSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// F-06 — Head to head di Analisis › Head to head (`/head-to-head`, docs/23). Isi uji sengaja netral (bukan fakta fisika, docs/20); harapan pada
// data seed diturunkan dari basis data dengan SQL, bukan dari daftar slug yang ditulis tangan.

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

function h2hTheory(string $slug, ?string $pillar, array $extra = []): Theory
{
    return Theory::create([
        'branch_id' => Branch::orderBy('id')->value('id'),
        'slug' => $slug,
        'name' => ['id' => "Nama {$slug}", 'en' => "Name {$slug}"],
        'summary' => ['id' => "Ringkasan {$slug}"],
        'category' => 'core',
        'pillar' => $pillar,
        ...$extra,
    ]);
}

function h2hRelation(Theory $from, Theory $to, string $type, ?string $label = null): Relation
{
    return Relation::create([
        'from_theory_id' => $from->id, 'to_theory_id' => $to->id, 'type' => $type,
        'label' => $label === null ? null : ['id' => $label],
    ]);
}

function h2hProps($test): array
{
    app(GraphService::class)->flush(); // tulis pivot lewat DB::table tidak memicu observer

    $props = null;
    $test->get('/head-to-head')->assertOk()->assertInertia(function (Assert $page) use (&$props) {
        $page->component('Analysis/HeadToHead')->has('headToHead');
        $props = $page->toArray()['props']['headToHead'];
    });

    return $props;
}

function slugsOf(array $rows, string $side = 'theory'): array
{
    return collect($rows)->map(fn ($row) => $row[$side]['slug'])->all();
}

function sideSlugs(array $row, string $pillar): array
{
    return collect($row[$pillar])->map(fn ($e) => $e['theory']['slug'])->sort()->values()->all();
}

/** Graf netral kecil: dua pilar, satu titik temu, satu jembatan, konflik, masalah, kandidat. */
function h2hFixture(): array
{
    $root = h2hTheory('akar', 'shared');
    $g1 = h2hTheory('g-satu', 'gr');
    $g2 = h2hTheory('g-dua', 'gr');
    $q1 = h2hTheory('q-satu', 'qm');
    $q2 = h2hTheory('q-dua', 'qm');
    $bridge = h2hTheory('jembatan', 'shared');
    $lone = h2hTheory('sendiri', 'shared');
    $cand = h2hTheory('calon', null, ['evidence_status' => 'speculative', 'is_candidate' => true]);

    // akar → g-satu & q-satu (akar bersama); g-dua & q-dua → jembatan (jembatan); sendiri → g-dua saja.
    h2hRelation($root, $g1, 'inherits');
    h2hRelation($root, $q1, 'inherits');
    h2hRelation($g2, $bridge, 'inherits');
    h2hRelation($q2, $bridge, 'inherits');
    h2hRelation($lone, $g2, 'inherits');
    // Rantai: g-satu → q-dua tidak menjadikan akar leluhur q-dua (hanya induk langsung yang dihitung).
    h2hRelation($g1, $q2, 'math_prerequisite');
    // Konflik lintas pilar (arah qm → gr) dan konflik sepilar (diabaikan).
    h2hRelation($q1, $g2, 'conflicts_with', 'Label konflik uji');
    h2hRelation($g1, $g2, 'conflicts_with');

    $shared = Variable::create(['slug' => 'var-bersama', 'symbol' => 'vb', 'name' => ['id' => 'Variabel bersama'], 'unit' => 'u', 'dimension' => 'd', 'kind' => 'quantity']);
    $generic = Variable::create(['slug' => 'var-umum', 'symbol' => 'vu', 'name' => ['id' => 'Variabel umum'], 'unit' => 'u', 'dimension' => 'd', 'kind' => 'quantity', 'is_generic' => true]);
    $grOnly = Variable::create(['slug' => 'var-gr', 'symbol' => 'vg', 'name' => ['id' => 'Variabel gr'], 'unit' => 'u', 'dimension' => 'd', 'kind' => 'quantity']);
    $usage = fn (Theory $t, Variable $v, ?string $note) => DB::table('theory_variable')->insert([
        'theory_id' => $t->id, 'variable_id' => $v->id, 'note' => $note === null ? null : json_encode(['id' => $note]), 'sort_order' => 0,
    ]);
    $usage($g1, $generic, null);
    $usage($q1, $generic, null);
    $usage($g1, $shared, 'Peran di g-satu');
    $usage($q2, $shared, 'Peran di q-dua');
    $usage($root, $shared, 'Peran di akar');
    $usage($g2, $grOnly, null);

    $both = OpenProblem::create(['slug' => 'masalah-dua-pilar', 'name' => ['id' => 'Masalah dua pilar'], 'description' => ['id' => 'Deskripsi uji'], 'severity' => 'high']);
    $one = OpenProblem::create(['slug' => 'masalah-satu-pilar', 'name' => ['id' => 'Masalah satu pilar'], 'description' => ['id' => 'Deskripsi uji']]);
    DB::table('problem_theory')->insert([
        ['problem_id' => $both->id, 'theory_id' => $g1->id, 'role' => 'involves', 'label' => json_encode(['id' => 'Kaitan g'])],
        ['problem_id' => $both->id, 'theory_id' => $q1->id, 'role' => 'involves', 'label' => null],
        ['problem_id' => $one->id, 'theory_id' => $g1->id, 'role' => 'involves', 'label' => null],
    ]);

    return compact('root', 'g1', 'g2', 'q1', 'q2', 'bridge', 'lone', 'cand');
}

it('beranda publik menampilkan tiga lajur dari AnalysisService', function () {
    h2hFixture();

    $props = h2hProps($this);

    expect(array_keys($props))->toBe(['aspects', 'shared_roots', 'bridges', 'collision_zones', 'candidates', 'baseline']);
});

it('aspek berasal dari variabel bersama dan relasi conflicts_with lintas pilar, bukan teks di kode', function () {
    h2hFixture();

    $aspects = h2hProps($this)['aspects'];

    // var-gr hanya dipakai satu pilar → tidak tampil; variabel non-umum lebih dulu dari variabel umum.
    $variables = collect($aspects)->where('kind', 'variable')->values();
    expect($variables->pluck('variable.slug')->all())->toBe(['var-bersama', 'var-umum'])
        ->and($variables[1]['variable']['is_generic'])->toBeTrue();

    // Catatan tiap teori ikut; teori titik temu (akar) tidak masuk lajur gr/qm.
    $row = $variables[0];
    expect(sideSlugs($row, 'gr'))->toBe(['g-satu'])
        ->and(sideSlugs($row, 'qm'))->toBe(['q-dua'])
        ->and($row['gr'][0]['note'])->toBe('Peran di g-satu')
        ->and($row['qm'][0]['note'])->toBe('Peran di q-dua');

    // Hanya konflik lintas pilar; arah relasi tidak menentukan lajur.
    $conflicts = collect($aspects)->where('kind', 'conflict')->values();
    expect($conflicts)->toHaveCount(1)
        ->and($conflicts[0]['relation']['label'])->toBe('Label konflik uji')
        ->and(sideSlugs($conflicts[0], 'gr'))->toBe(['g-dua'])
        ->and(sideSlugs($conflicts[0], 'qm'))->toBe(['q-satu']);

    // Tanpa data → tanpa aspek (tidak ada baris keras di kode).
    DB::table('theory_variable')->delete();
    Relation::query()->delete();
    expect(h2hProps($this)['aspects'])->toBe([]);
});

it('akar bersama, jembatan, dan zona tabrakan sesuai definisi docs/06 (induk langsung)', function () {
    h2hFixture();

    $props = h2hProps($this);

    expect(slugsOf($props['shared_roots']))->toBe(['akar'])
        ->and(sideSlugs($props['shared_roots'][0], 'gr'))->toBe(['g-satu'])
        ->and(sideSlugs($props['shared_roots'][0], 'qm'))->toBe(['q-satu'])
        // `sendiri` hanya berketurunan di gr; jembatan punya induk di kedua pilar.
        ->and(slugsOf($props['bridges']))->toBe(['jembatan'])
        ->and(sideSlugs($props['bridges'][0], 'gr'))->toBe(['g-dua'])
        ->and(sideSlugs($props['bridges'][0], 'qm'))->toBe(['q-dua'])
        ->and(slugsOf($props['collision_zones'], 'problem'))->toBe(['masalah-dua-pilar'])
        ->and($props['collision_zones'][0]['problem']['severity'])->toBe('high')
        ->and($props['collision_zones'][0]['gr'][0]['note'])->toBe('Kaitan g');
});

it('kandidat tampil dengan Indeks ToE-nya sendirian (profil inti, F-22) dan garis dasar ikut tampil', function () {
    h2hFixture();

    $props = h2hProps($this);
    $candidates = $props['candidates'];
    $expected = app(ToeIndexService::class)->forTheory('calon');

    expect($candidates)->toHaveCount(1)
        ->and($candidates[0]['theory']['slug'])->toBe('calon')
        ->and($candidates[0]['theory']['evidence_status'])->toBe('speculative')
        ->and($candidates[0]['index'])->not->toBeNull()
        ->and($candidates[0]['index']['value'])->toEqual($expected['value']) // JSON: 0.0 tiba sebagai 0
        ->and($candidates[0]['index']['profile'])->toBe('inti')
        ->and(array_keys($candidates[0]['index']['components']))->toBe(['G', 'U', 'R', 'P'])
        ->and(array_column($candidates[0]['index']['frameworks'], 'slug'))->toBe(['calon'])
        ->and($props['baseline'])->toHaveKeys(['index', 'insufficient']);
});

it('status unverified tidak disembunyikan dan teori ter-soft-delete keluar dari head to head', function () {
    $f = h2hFixture();

    $props = h2hProps($this);
    expect($props['shared_roots'][0]['theory']['review_status'])->toBe('unverified');

    $f['root']->delete(); // soft delete
    $f['q1']->delete();

    $props = h2hProps($this);
    expect($props['shared_roots'])->toBe([])
        ->and(collect($props['aspects'])->where('kind', 'conflict')->all())->toBe([])
        ->and($props['collision_zones'])->toBe([]);
});

it('mengikuti locale aktif dan menandai teks yang jatuh ke id', function () {
    h2hFixture();

    $this->post('/bahasa', ['locale' => 'en']);
    $props = h2hProps($this);

    $root = $props['shared_roots'][0]['theory'];
    expect($root['name'])->toBe('Name akar')
        ->and($root['untranslated'])->toBe([])
        ->and($props['collision_zones'][0]['problem']['untranslated'])->toContain('name');
});

it('pada seed resmi hasilnya sama dengan hitungan SQL atas basis data', function () {
    $this->artisan('unifisika:seed-import', ['path' => 'database/seed/peta-awal.json'])->assertSuccessful();

    $props = h2hProps($this);

    $pillarUsers = fn (string $pillar) => DB::table('theory_variable')
        ->join('theories', 'theories.id', '=', 'theory_variable.theory_id')
        ->whereNull('theories.deleted_at')->where('theories.pillar', $pillar)
        ->distinct()->pluck('theory_variable.variable_id');
    $sharedVariables = Variable::whereIn('id', $pillarUsers('gr')->intersect($pillarUsers('qm')))->pluck('slug')->sort()->values()->all();

    $kinPillars = fn (string $self, string $kin) => DB::table('relations')
        ->join('theories as k', 'k.id', '=', "relations.{$kin}")
        ->where('relations.type', 'inherits')->whereIn('k.pillar', ['gr', 'qm'])->whereNull('k.deleted_at')
        ->groupBy("relations.{$self}")->havingRaw('count(distinct k.pillar) = 2')->pluck("relations.{$self}");
    $roots = Theory::whereIn('id', $kinPillars('from_theory_id', 'to_theory_id'))->where('pillar', 'shared')->pluck('slug')->sort()->values()->all();
    $bridges = Theory::whereIn('id', $kinPillars('to_theory_id', 'from_theory_id'))->pluck('slug')->sort()->values()->all();

    $zones = OpenProblem::whereIn('id', DB::table('problem_theory')
        ->join('theories', 'theories.id', '=', 'problem_theory.theory_id')
        ->whereIn('theories.pillar', ['gr', 'qm'])->whereNull('theories.deleted_at')
        ->groupBy('problem_id')->havingRaw('count(distinct theories.pillar) = 2')->pluck('problem_id'))
        ->pluck('slug')->sort()->values()->all();

    expect(collect($props['aspects'])->where('kind', 'variable')->pluck('variable.slug')->sort()->values()->all())->toBe($sharedVariables)
        ->and($sharedVariables)->not->toBeEmpty() // docs/06: "tidak mungkin kosong pada seed"
        ->and(collect(slugsOf($props['shared_roots']))->sort()->values()->all())->toBe($roots)
        ->and(collect(slugsOf($props['bridges']))->sort()->values()->all())->toBe($bridges)
        ->and(collect(slugsOf($props['collision_zones'], 'problem'))->sort()->values()->all())->toBe($zones)
        ->and(count($props['candidates']))->toBe(Theory::where('is_candidate', true)->count());
});
