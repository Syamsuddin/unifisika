<?php

use App\Models\Branch;
use App\Models\CandidateScore;
use App\Models\Claim;
use App\Models\Criterion;
use App\Models\Experiment;
use App\Models\OpenProblem;
use App\Models\Relation;
use App\Models\Theory;
use App\Models\User;
use App\Services\GraphService;
use App\Services\ToeIndexService;
use Database\Seeders\BranchSeeder;
use Database\Seeders\CriterionSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// Isi graf diambil dari berkas seed resmi; tes tidak menulis isi fisika sendiri.
function seedGraph(): void
{
    test()->seed(BranchSeeder::class);
    test()->artisan('unifisika:seed-import', ['path' => 'database/seed/peta-awal.json'])->assertSuccessful();
}

beforeEach(fn () => seedGraph());

it('memuat semua simpul berprefiks t:/e:/p: dan semua tepi di /graf.json', function () {
    $graph = $this->getJson('/graf.json')->assertOk()->json();

    $nodes = collect($graph['nodes']);
    expect($nodes->filter(fn ($n) => str_starts_with($n['id'], 't:'))->count())->toBe(62)
        ->and($nodes->filter(fn ($n) => str_starts_with($n['id'], 'e:'))->count())->toBe(23)
        ->and($nodes->filter(fn ($n) => str_starts_with($n['id'], 'p:'))->count())->toBe(2)
        ->and($nodes->count())->toBe(87)
        ->and($nodes->pluck('id')->unique()->count())->toBe(87);

    $edges = collect($graph['edges']);
    expect($edges->where('kind', 'relation')->count())->toBe(99)
        ->and($edges->where('kind', 'experiment')->count())->toBe(31)
        ->and($edges->where('kind', 'problem')->count())->toBe(4)
        ->and($edges->pluck('id')->unique()->count())->toBe(134);

    $ids = $nodes->pluck('id')->flip();
    expect($edges->every(fn ($e) => isset($ids[$e['source']], $ids[$e['target']])))->toBeTrue();

    expect($graph['variables'])->toHaveCount(80)
        ->and($graph['usages'])->toHaveCount(DB::table('theory_variable')->count())
        ->and($graph['branches'])->toHaveCount(13);
});

it('mengikuti arah relasi dari basis data: source = from, target = to', function () {
    $relation = Relation::with(['from', 'to'])->orderBy('id')->first();
    $edge = collect($this->getJson('/graf.json')->json('edges'))->firstWhere('id', "r:{$relation->id}");

    expect($edge['source'])->toBe("t:{$relation->from->slug}")
        ->and($edge['target'])->toBe("t:{$relation->to->slug}")
        ->and($edge['type'])->toBe($relation->type);
});

it('melayani respons kedua dari cache tanpa kueri ke tabel graf', function () {
    $first = $this->getJson('/graf.json')->assertOk()->json();
    expect(Cache::has(GraphService::cacheKey('id')))->toBeTrue();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $second = $this->getJson('/graf.json')->assertOk()->json();
    $graphQueries = collect(DB::getQueryLog())
        ->filter(fn ($q) => preg_match('/\b(theories|experiments|open_problems|relations|variables|claims)\b/', $q['query']));
    DB::disableQueryLog();

    expect($graphQueries)->toBeEmpty()
        ->and($second)->toBe($first);
});

it('membuang cache setelah tulis ke entitas graf', function () {
    $this->getJson('/graf.json')->assertOk();
    $this->withSession(['locale' => 'en'])->getJson('/graf.json')->assertOk();
    expect(Cache::has('graf:id'))->toBeTrue()->and(Cache::has('graf:en'))->toBeTrue();

    $theory = Theory::orderBy('id')->first();
    $theory->update(['year_label' => 'label uji']);

    expect(Cache::has('graf:id'))->toBeFalse()->and(Cache::has('graf:en'))->toBeFalse();
    $node = collect($this->getJson('/graf.json')->json('nodes'))->firstWhere('id', "t:{$theory->slug}");
    expect($node['year_label'])->toBe('label uji');
});

it('membuang cache lewat perintah unifisika:graph-flush', function () {
    $this->getJson('/graf.json')->assertOk();

    $this->artisan('unifisika:graph-flush')->assertSuccessful();

    expect(Cache::has('graf:id'))->toBeFalse();
});

it('menunda buang cache sampai transaksi terluar di-commit, dan tidak membuangnya bila di-rollback', function () {
    $graph = app(GraphService::class);
    $graph->graph('id');

    DB::transaction(function () use ($graph) {
        DB::transaction(fn () => $graph->flush());
        // Pembaca lain belum boleh membangun ulang dari isi yang belum di-commit: cache lama tetap dipakai.
        expect(Cache::has('graf:id'))->toBeTrue();
    });
    expect(Cache::has('graf:id'))->toBeFalse();

    $graph->graph('id');
    try {
        DB::transaction(function () use ($graph) {
            $graph->flush();
            throw new RuntimeException('rollback uji');
        });
    } catch (RuntimeException) {
    }
    expect(Cache::has('graf:id'))->toBeTrue();
});

it('membuang cache setelah commit untuk tulis pivot lewat DB::table yang tidak memicu observer', function () {
    $experiment = Experiment::orderBy('id')->first();
    $theory = Theory::whereNotIn('id', DB::table('experiment_theory')->where('experiment_id', $experiment->id)->pluck('theory_id'))->orderBy('id')->first();
    $this->getJson('/graf.json')->assertOk();

    DB::transaction(function () use ($experiment, $theory) {
        DB::table('experiment_theory')->insert(['experiment_id' => $experiment->id, 'theory_id' => $theory->id, 'outcome' => 'tests', 'label' => null]);
        app(GraphService::class)->flush();
        expect(Cache::has('graf:id'))->toBeTrue();
    });

    expect(Cache::has('graf:id'))->toBeFalse();
    $edges = collect($this->getJson('/graf.json')->json('edges'));
    expect($edges->contains(fn ($e) => $e['source'] === "e:{$experiment->slug}" && $e['target'] === "t:{$theory->slug}"))->toBeTrue();
});

it('jatuh ke teks id dengan tanda untranslated pada locale en', function () {
    $theory = Theory::orderBy('id')->first();
    $theory->update(['name' => ['id' => $theory->name['id'], 'en' => 'English name']]);
    $other = Theory::orderBy('id')->skip(1)->first();

    $nodes = collect($this->withSession(['locale' => 'en'])->getJson('/graf.json')->assertOk()->json('nodes'));

    $translated = $nodes->firstWhere('id', "t:{$theory->slug}");
    expect($translated['name'])->toBe('English name')
        ->and($translated['untranslated'])->not->toContain('name');

    $fallback = $nodes->firstWhere('id', "t:{$other->slug}");
    expect($fallback['name'])->toBe($other->name['id'])
        ->and($fallback['untranslated'])->toContain('name', 'summary');

    $idNode = collect($this->withSession(['locale' => 'id'])->getJson('/graf.json')->json('nodes'))
        ->firstWhere('id', "t:{$other->slug}");
    expect($idNode['untranslated'])->toBe([]);
});

it('tidak memuat teori ter-soft-delete beserta tepinya', function () {
    $theory = Theory::has('outgoingRelations')->orderBy('id')->first();
    $theory->delete();

    $graph = $this->getJson('/graf.json')->json();
    $id = "t:{$theory->slug}";

    expect(collect($graph['nodes'])->pluck('id'))->not->toContain($id)
        ->and(collect($graph['edges'])->filter(fn ($e) => $e['source'] === $id || $e['target'] === $id))->toBeEmpty()
        ->and(Relation::where('from_theory_id', $theory->id)->exists())->toBeTrue();
});

it('menampilkan halaman kartu penuh /teori/{slug} dengan isi yang sama seperti JSON modal', function () {
    $theory = Theory::has('equations')->orderBy('id')->first();

    $response = $this->getJson("/teori/{$theory->slug}")->assertOk();
    expect($response->headers->get('Vary'))->toContain('Accept');
    $json = $response->json();
    expect($json['slug'])->toBe($theory->slug)
        ->and($json['name'])->toBe($theory->name['id'])
        ->and($json['content']['idea'])->toBe($theory->idea['id'] ?? null)
        ->and($json['equations'][0]['latex'])->toBe($theory->equations->first()->latex);

    $this->get("/teori/{$theory->slug}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Explore/Theory')
        ->where('detail', $json));
});

it('detail teori membawa wilayah berlaku terurut per sumbu dengan status tinjauan per rezim; kosong bila belum ada', function () {
    $theory = Theory::orderBy('id')->first();
    expect($this->getJson("/teori/{$theory->slug}")->json('regimes'))->toBe([]);

    // Bilangan sintetis, bukan wilayah berlaku teori mana pun (docs/20).
    $energy = $theory->regimes()->create(['axis' => 'energy_ev', 'min_exp' => 0, 'max_exp' => 1, 'tested' => false, 'note' => ['id' => 'Catatan uji']]);
    $longHigh = $theory->regimes()->create(['axis' => 'length_m', 'min_exp' => 3, 'max_exp' => 4.5, 'tested' => false, 'fuzzy' => false]);
    $longLow = $theory->regimes()->create(['axis' => 'length_m', 'min_exp' => -2, 'max_exp' => 3, 'tested' => true]);
    Claim::create(['subject_type' => 'regime', 'subject_id' => $longLow->id, 'field' => '*', 'locale' => null, 'origin' => 'admin'])
        ->forceFill(['review_status' => 'sourced'])->save();

    $regimes = $this->getJson("/teori/{$theory->slug}")->assertOk()->json('regimes');
    $en = $this->withSession(['locale' => 'en'])->getJson("/teori/{$theory->slug}")->json('regimes');

    expect(array_column($regimes, 'id'))->toBe([$longLow->id, $longHigh->id, $energy->id])
        ->and($regimes[0])->toBe(['id' => $longLow->id, 'axis' => 'length_m', 'min_exp' => -2, 'max_exp' => 3, 'tested' => true, 'fuzzy' => true,
            'note' => null, 'untranslated' => [], 'review_status' => 'sourced'])
        ->and($regimes[1]['fuzzy'])->toBeFalse()
        ->and($regimes[1]['review_status'])->toBe('unverified')
        ->and($regimes[2]['note'])->toBe('Catatan uji')
        ->and($regimes[2]['untranslated'])->toBe([])
        ->and($en[2]['note'])->toBe('Catatan uji')
        ->and($en[2]['untranslated'])->toBe(['note']);
});

it('mengembalikan 404 untuk slug teori yang tidak ada atau terhapus', function () {
    $this->get('/teori/tidak-ada')->assertNotFound();

    $theory = Theory::orderBy('id')->first();
    $theory->delete();
    $this->getJson("/teori/{$theory->slug}")->assertNotFound();
});

// F-02 — peta relasi: halaman publik, data proyeksinya dari /graf.json.
it('menampilkan halaman peta relasi /peta untuk tamu dan pengguna', function () {
    $this->get('/peta')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Explore/RelationMap'));

    $user = User::factory()->create();
    $this->actingAs($user)->get('/peta')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Explore/RelationMap'));
});

it('membawa posisi preset map_col/map_row dan kolom saring untuk setiap simpul peta', function () {
    $nodes = collect($this->getJson('/graf.json')->assertOk()->json('nodes'))->keyBy('id');

    foreach (Theory::with('branch')->get() as $theory) {
        $node = $nodes["t:{$theory->slug}"];
        expect($node['map_col'])->toBe($theory->map_col)
            ->and($node['map_row'])->toBe($theory->map_row)
            ->and($node['branch'])->toBe($theory->branch?->slug)
            ->and($node['evidence_status'])->toBe($theory->evidence_status)
            ->and($node['pillar'])->toBe($theory->pillar)
            ->and($node['category'])->toBe($theory->category);
    }

    foreach ([Experiment::class => 'e', OpenProblem::class => 'p'] as $model => $prefix) {
        foreach ($model::all() as $row) {
            $node = $nodes["{$prefix}:{$row->slug}"];
            expect($node['map_col'])->toBe($row->map_col)->and($node['map_row'])->toBe($row->map_row);
        }
    }
});

it('membawa tipe, label, dan basis pada tepi relasi untuk gaya garis dan panel tepi', function () {
    $edges = collect($this->getJson('/graf.json')->assertOk()->json('edges'));
    $relations = $edges->where('kind', 'relation');

    expect($relations->pluck('type')->unique()->diff(Relation::TYPES))->toBeEmpty();
    $relations->each(fn ($e) => expect($e)->toHaveKeys(['type', 'label', 'basis', 'review_status', 'untranslated']));

    $limit = Relation::where('type', 'limit_of')->orderBy('id')->first();
    expect($relations->firstWhere('id', "r:{$limit->id}")['basis'])->toBe($limit->basis);

    $edges->whereIn('kind', ['experiment', 'problem'])
        ->each(fn ($e) => expect($e)->toHaveKeys(['type', 'label', 'untranslated']));
});

it('menampilkan halaman garis waktu /waktu untuk tamu dan pengguna', function () {
    $this->get('/waktu')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Explore/Timeline'));

    $user = User::factory()->create();
    $this->actingAs($user)->get('/waktu')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Explore/Timeline'));
});

it('membawa year_sort dan year_label setiap teori untuk sumbu garis waktu', function () {
    $nodes = collect($this->getJson('/graf.json')->assertOk()->json('nodes'))->keyBy('id');

    foreach (Theory::all() as $theory) {
        $node = $nodes["t:{$theory->slug}"];
        expect($node)->toHaveKeys(['year_sort', 'year_label'])
            ->and($node['year_sort'])->toBe($theory->year_sort)
            ->and($node['year_label'])->toBe($theory->year_label);
    }

    // Urutan sumbu ditentukan year_sort: seed memuat lebih dari satu tahun berbeda.
    expect($nodes->where('kind', 'theory')->pluck('year_sort')->filter(fn ($y) => $y !== null)->unique()->count())
        ->toBeGreaterThan(1);
});

it('mengirim year_sort null untuk teori tanpa tahun agar tampil di lajur terpisah', function () {
    $theory = Theory::whereNotNull('year_sort')->orderBy('id')->first();
    $theory->update(['year_sort' => null]);

    $node = collect($this->getJson('/graf.json')->assertOk()->json('nodes'))->firstWhere('id', "t:{$theory->slug}");
    expect($node)->toHaveKey('year_sort')->and($node['year_sort'])->toBeNull();
});

// F-09 — Pohon penyatuan. Pohon dibangun klien (resources/js/views/tree.js) dari tepi `unifies`
// di /graf.json; isi uji di bawah sengaja netral (bukan fakta fisika, docs/20).

function treeTheory(string $slug): Theory
{
    return Theory::create([
        'branch_id' => Branch::orderBy('id')->value('id'),
        'slug' => $slug,
        'name' => ['id' => "Nama {$slug}", 'en' => "Name {$slug}"],
        'summary' => ['id' => "Ringkasan {$slug}"],
        'category' => 'extension',
    ]);
}

it('menampilkan halaman pohon penyatuan /penyatuan untuk tamu dan pengguna', function () {
    $this->get('/penyatuan')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Explore/UnificationTree'));

    $user = User::factory()->create();
    $this->actingAs($user)->get('/penyatuan')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Explore/UnificationTree'));
});

it('tepi unifies di /graf.json sama persis dengan relasi unifies di basis data (seed resmi)', function () {
    $edges = collect($this->getJson('/graf.json')->assertOk()->json('edges'))->where('type', 'unifies');

    // Jumlah diturunkan dari basis data; nol berarti halaman menampilkan pesan kosong.
    expect($edges->count())->toBe(Relation::where('type', 'unifies')->count());
});

it('membawa tepi unifies berarah anak → induk dengan label dan status tinjauan untuk dua pohon terpisah', function () {
    [$a, $b, $parent, $c, $otherParent] = array_map(fn ($s) => treeTheory($s), ['uji-a', 'uji-b', 'uji-induk', 'uji-c', 'uji-induk-lain']);

    $rel = fn (Theory $from, Theory $to, ?string $label = null) => Relation::create([
        'from_theory_id' => $from->id, 'to_theory_id' => $to->id, 'type' => 'unifies',
        'label' => $label === null ? null : ['id' => $label],
    ]);
    $first = $rel($a, $parent, 'Label penyatuan uji');
    $rel($b, $parent);
    $rel($c, $otherParent);
    app(GraphService::class)->flush();

    $edges = collect($this->getJson('/graf.json')->assertOk()->json('edges'))->where('type', 'unifies')->keyBy('id');

    expect($edges)->toHaveCount(Relation::where('type', 'unifies')->count())
        ->and($edges["r:{$first->id}"]['source'])->toBe('t:uji-a')
        ->and($edges["r:{$first->id}"]['target'])->toBe('t:uji-induk')
        ->and($edges["r:{$first->id}"]['label'])->toBe('Label penyatuan uji');
    $edges->each(fn ($e) => expect($e)->toHaveKeys(['source', 'target', 'label', 'review_status']));

    // Dua induk tanpa leluhur bersama → dua akar (teori yang tidak disatukan ke teori lain).
    $children = $edges->pluck('source')->unique();
    $roots = $edges->pluck('target')->unique()->reject(fn ($id) => $children->contains($id))->sort()->values();
    expect($roots->all())->toBe(['t:uji-induk', 't:uji-induk-lain']);
});

it('membuang tepi unifies milik teori ter-soft-delete dari /graf.json', function () {
    $child = treeTheory('uji-anak');
    $parent = treeTheory('uji-induk');
    Relation::create(['from_theory_id' => $child->id, 'to_theory_id' => $parent->id, 'type' => 'unifies']);
    app(GraphService::class)->flush();
    expect(collect($this->getJson('/graf.json')->json('edges'))->where('type', 'unifies'))->toHaveCount(1);

    $parent->delete();
    app(GraphService::class)->flush();
    expect(collect($this->getJson('/graf.json')->json('edges'))->where('type', 'unifies'))->toHaveCount(0);
});

// F-25 — Graf 3D: `toe_index_inti` per teori di /graf.json (docs/08) dan halaman /graf-3d (docs/23).

it('membawa toe_index_inti tiap teori di /graf.json, sama dengan ToeIndexService; teori math bernilai null', function () {
    $nodes = collect($this->getJson('/graf.json')->assertOk()->json('nodes'));
    $theories = $nodes->where('kind', 'theory');
    $toe = app(ToeIndexService::class);

    expect($theories)->toHaveCount(Theory::count());
    $theories->each(function (array $n) use ($toe) {
        expect($n)->toHaveKey('toe_index_inti');
        $n['category'] === 'math'
            ? expect($n['toe_index_inti'])->toBeNull()
            : expect($n['toe_index_inti'])->toEqual($toe->forTheory($n['slug'])['value']);
    });
    expect($theories->where('category', '!=', 'math')->every(fn ($n) => is_numeric($n['toe_index_inti'])))->toBeTrue()
        ->and($nodes->where('kind', '!=', 'theory')->every(fn ($n) => ! array_key_exists('toe_index_inti', $n)))->toBeTrue();
});

it('memberi toe_index_inti 0 pada teori refuted (gerbang G = 0)', function () {
    $theory = treeTheory('uji-refuted');
    $theory->update(['evidence_status' => 'refuted']);

    $node = collect($this->getJson('/graf.json')->assertOk()->json('nodes'))->firstWhere('id', 't:uji-refuted');

    expect($node['toe_index_inti'])->toEqual(0);
});

it('menghitung toe_index_inti dari skor kandidat terbaru meski cache graf tidak dibuang', function () {
    $this->seed(CriterionSeeder::class);
    $candidate = treeTheory('uji-kandidat');
    $candidate->update(['is_candidate' => true, 'evidence_status' => 'speculative']);

    $value = fn () => collect($this->getJson('/graf.json')->assertOk()->json('nodes'))->firstWhere('id', 't:uji-kandidat')['toe_index_inti'];
    $before = $value();
    expect(Cache::has(GraphService::cacheKey('id')))->toBeTrue();

    // Tulis skor tidak membuang cache graf; angka tetap harus segar.
    CandidateScore::create([
        'theory_id' => $candidate->id,
        'criterion_id' => Criterion::where('code', 'S01')->value('id'),
        'achievement' => 1,
        'basis' => 'experimental',
    ]);
    expect(Cache::has(GraphService::cacheKey('id')))->toBeTrue();

    $after = $value();
    expect($after)->toBeGreaterThan($before)
        ->and($after)->toEqual(app(ToeIndexService::class)->forTheory('uji-kandidat')['value']);
});

it('merender /graf-3d dengan sumbu bawaan indeks dan mempertahankan ?sumbu= yang dikenal', function (?string $query, string $axis) {
    $this->get('/graf-3d'.($query === null ? '' : "?sumbu={$query}"))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Explore/Graph3D')
            ->where('axis', $axis)
            ->where('axes', ['indeks', 'tahun', 'bebas']));
})->with([
    'tanpa query' => [null, 'indeks'],
    'indeks' => ['indeks', 'indeks'],
    'tahun' => ['tahun', 'tahun'],
    'bebas' => ['bebas', 'bebas'],
    'tak dikenal' => ['acak', 'indeks'],
    'huruf besar' => ['TAHUN', 'indeks'],
]);

it('menolak ?sumbu= berbentuk larik dengan jatuh ke indeks', function () {
    $this->get('/graf-3d?sumbu[]=tahun')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Explore/Graph3D')->where('axis', 'indeks'));
});
