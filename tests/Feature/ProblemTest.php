<?php

use App\Models\Branch;
use App\Models\Claim;
use App\Models\OpenProblem;
use App\Models\Revision;
use App\Models\Source;
use App\Models\Theory;
use App\Models\User;
use App\Services\GraphService;
use Database\Seeders\BranchSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// F-11 — Papan frontier (docs/23). Bagian publik memakai berkas seed resmi; harapan diturunkan dari basis
// data. Bagian admin memakai isi uji netral (bukan fakta fisika): docs/20 melarang mengarang isi fisika di tes.

function problemTheory(string $slug): Theory
{
    return Theory::create([
        'branch_id' => Branch::orderBy('id')->value('id'),
        'slug' => $slug,
        'name' => ['id' => "Teori {$slug}"],
        'summary' => ['id' => "Ringkasan {$slug}"],
        'category' => 'classical',
    ]);
}

function problemRecord(string $slug, array $attributes = []): OpenProblem
{
    return OpenProblem::create([
        'slug' => $slug, 'name' => ['id' => "Masalah {$slug}"], 'description' => ['id' => "Deskripsi {$slug}"], ...$attributes,
    ]);
}

function problemPayload(array $overrides = []): array
{
    return array_replace([
        'slug' => 'masalah-uji', 'name' => ['id' => 'Masalah uji', 'en' => 'Test problem'],
        'description' => ['id' => 'Deskripsi uji', 'en' => null], 'severity' => 'high', 'status' => 'open',
        'map_col' => null, 'map_row' => null, 'review_status' => 'unverified', 'source_id' => null, 'theories' => [],
    ], $overrides);
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

describe('frontier publik (butir 1)', function () {
    beforeEach(function () {
        $this->artisan('unifisika:seed-import', ['path' => 'database/seed/peta-awal.json'])->assertSuccessful();
    });

    it('menampilkan /frontier untuk tamu dan pengguna', function () {
        $this->get('/frontier')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Analysis/Frontier'));

        $this->actingAs(User::factory()->create())->get('/frontier')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Analysis/Frontier'));
    });

    it('graf membawa tiap masalah terbuka dengan keparahan dan tautan ke teori terkait', function () {
        $graph = $this->getJson('/graf.json')->assertOk()->json();
        $nodes = collect($graph['nodes'])->where('kind', 'problem')->keyBy('slug');
        $edges = collect($graph['edges'])->where('kind', 'problem');

        expect(OpenProblem::count())->toBeGreaterThan(0)
            ->and($nodes)->toHaveCount(OpenProblem::count())
            ->and($edges)->toHaveCount(DB::table('problem_theory')->count());

        OpenProblem::with('theories')->get()->each(function (OpenProblem $problem) use ($nodes, $edges) {
            $node = $nodes[$problem->slug];
            expect($node['severity'])->toBe($problem->severity)
                ->and($node['status'])->toBe($problem->status)
                ->and($node['name'])->toBe($problem->name['id'])
                ->and($node['review_status'])->toBe('unverified');

            $targets = $edges->where('source', "p:{$problem->slug}")->pluck('target')->sort()->values()->all();
            expect($targets)->toBe($problem->theories->map(fn ($t) => "t:{$t->slug}")->sort()->values()->all());
        });
    });

    it('detail /frontier/{slug} memuat deskripsi, keparahan, dan teori terkait beserta peran dan label', function () {
        $row = DB::table('problem_theory')->whereNotNull('label')->orderBy('problem_id')->orderBy('theory_id')->first();
        $problem = OpenProblem::findOrFail($row->problem_id);
        $theory = Theory::findOrFail($row->theory_id);
        $links = DB::table('problem_theory')->where('problem_id', $problem->id)->count();

        $this->get("/frontier/{$problem->slug}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Analysis/Problem')
            ->where('problem.slug', $problem->slug)
            ->where('problem.name', $problem->name['id'])
            ->where('problem.description', $problem->description['id'])
            ->where('problem.severity', $problem->severity)
            ->where('problem.review_status', 'unverified')
            ->has('problem.theories', $links)
            ->where('problem.theories', fn ($theories) => collect($theories)->contains(fn ($t) => $t['slug'] === $theory->slug
                && $t['id'] === "t:{$theory->slug}"
                && $t['role'] === $row->role
                && $t['label'] === json_decode($row->label, true)['id'])));
    });

    it('detail menandai teks yang belum diterjemahkan pada locale en', function () {
        $problem = OpenProblem::whereNotNull('description')->orderBy('id')->firstOrFail();
        $detail = app(GraphService::class)->problemDetail($problem, 'en');

        if (blank($problem->name['en'] ?? null)) {
            expect($detail['untranslated'])->toContain('name')->and($detail['name'])->toBe($problem->name['id']);
        }
        if (blank($problem->description['en'] ?? null)) {
            expect($detail['untranslated'])->toContain('description');
        }
    });

    it('mengembalikan 404 untuk masalah yang tidak ada', function () {
        $this->get('/frontier/tidak-ada-masalah-ini')->assertNotFound();
    });
});

describe('detail masalah terbuka (isi netral)', function () {
    it('tidak memuat teori ter-soft-delete dan mengurutkan peran involves sebelum addresses', function () {
        $problem = problemRecord('urut');
        [$a, $b, $gone] = [problemTheory('urut-a'), problemTheory('urut-b'), problemTheory('urut-hapus')];
        DB::table('problem_theory')->insert([
            ['problem_id' => $problem->id, 'theory_id' => $a->id, 'role' => 'addresses', 'label' => null],
            ['problem_id' => $problem->id, 'theory_id' => $b->id, 'role' => 'involves', 'label' => null],
            ['problem_id' => $problem->id, 'theory_id' => $gone->id, 'role' => 'involves', 'label' => null],
        ]);
        $gone->delete();

        $theories = app(GraphService::class)->problemDetail($problem, 'id')['theories'];
        expect(array_column($theories, 'slug'))->toBe(['urut-b', 'urut-a'])
            ->and(array_column($theories, 'role'))->toBe(['involves', 'addresses']);
    });

    it('menampilkan sumber klaim dan status tinjauannya', function () {
        $problem = problemRecord('bersumber');
        $source = Source::create(['title' => 'Sumber uji', 'kind' => 'other']);
        $claim = new Claim(['subject_type' => 'open_problem', 'subject_id' => $problem->id, 'field' => '*', 'origin' => 'admin',
            'source_id' => $source->id]);
        $claim->review_status = 'verified';
        $claim->save();

        $this->get('/frontier/bersumber')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('problem.review_status', 'verified')
            ->where('problem.sources.0.title', 'Sumber uji')
            ->has('problem.theories', 0));
    });
});

describe('admin masalah terbuka (butir 2)', function () {
    beforeEach(function () {
        $this->admin = User::factory()->role('admin')->create();
    });

    $routes = [
        'daftar' => ['get', fn () => '/admin/masalah'],
        'form baru' => ['get', fn () => '/admin/masalah/buat'],
        'simpan' => ['post', fn () => '/admin/masalah'],
        'form ubah' => ['get', fn () => '/admin/masalah/'.problemRecord('akses-a')->id.'/ubah'],
        'perbarui' => ['put', fn () => '/admin/masalah/'.problemRecord('akses-b')->id],
        'hapus' => ['delete', fn () => '/admin/masalah/'.problemRecord('akses-c')->id],
    ];

    it('menolak kurator dan pengguna dengan 403', function (string $role, string $method, Closure $uri) {
        $this->actingAs(User::factory()->role($role)->create())->{$method}($uri(), problemPayload())->assertForbidden();

        expect(Revision::count())->toBe(0);
    })->with(['user', 'curator'])->with($routes);

    it('mengarahkan tamu ke halaman masuk', function (string $method, Closure $uri) {
        $this->{$method}($uri())->assertRedirect('/masuk');
    })->with($routes);

    it('daftar admin menyaring menurut keparahan dan kata cari', function () {
        problemRecord('saring-a', ['severity' => 'low']);
        problemRecord('saring-b', ['severity' => 'high']);
        problemRecord('lain-c', ['severity' => 'high']);

        $this->actingAs($this->admin)->get('/admin/masalah?keparahan=high&cari=saring')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Problems')
                ->has('problems.data', 1)
                ->where('problems.data.0.slug', 'saring-b')
                ->where('problems.data.0.severity', 'high')
                ->where('problems.data.0.review_status', 'unverified'));
    });

    it('membuat masalah terbuka beserta tautan teori, klaim, dan revisi; graf langsung memuatnya', function () {
        [$a, $b] = [problemTheory('buat-a'), problemTheory('buat-b')];
        $this->getJson('/graf.json')->assertOk();

        $this->actingAs($this->admin)->post('/admin/masalah', problemPayload(['theories' => [
            ['theory_id' => $a->id, 'role' => 'involves', 'label' => ['id' => 'Label uji', 'en' => null]],
            ['theory_id' => $b->id, 'role' => 'addresses', 'label' => null],
        ]]))->assertSessionHasNoErrors()->assertRedirect();

        $problem = OpenProblem::where('slug', 'masalah-uji')->sole();
        expect($problem->severity)->toBe('high')
            ->and($problem->theories()->orderBy('slug')->get()->map(fn ($t) => [$t->slug, $t->pivot->role])->all())
            ->toBe([['buat-a', 'involves'], ['buat-b', 'addresses']])
            ->and(Claim::where('subject_type', 'open_problem')->sole()->only(['origin', 'review_status']))
            ->toBe(['origin' => 'admin', 'review_status' => 'unverified'])
            ->and(Revision::where('subject_type', 'open_problem')->sole()->after['theories'])->toHaveCount(2);

        $edges = collect($this->getJson('/graf.json')->json('edges'))->where('source', 'p:masalah-uji');
        expect($edges->pluck('target')->sort()->values()->all())->toBe(['t:buat-a', 't:buat-b'])
            ->and($edges->firstWhere('target', 't:buat-a')['label'])->toBe('Label uji');

        $this->actingAs($this->admin)->get("/admin/masalah/{$problem->id}/ubah")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/ProblemForm')
                ->where('problem.slug', 'masalah-uji')
                ->has('problem.theories', 2)
                ->where('problem.claim.review_status', 'unverified'));
    });

    it('memperbarui masalah dan mengganti seluruh tautannya, dengan revisi sebelum/sesudah', function () {
        [$a, $b] = [problemTheory('ubah-a'), problemTheory('ubah-b')];
        $this->actingAs($this->admin)->post('/admin/masalah', problemPayload(['theories' => [
            ['theory_id' => $a->id, 'role' => 'involves'],
        ]]))->assertSessionHasNoErrors();
        $problem = OpenProblem::where('slug', 'masalah-uji')->sole();

        $this->actingAs($this->admin)->put("/admin/masalah/{$problem->id}", problemPayload([
            'severity' => 'low', 'status' => 'partly_resolved', 'theories' => [['theory_id' => $b->id, 'role' => 'addresses']],
        ]))->assertSessionHasNoErrors();

        $revision = Revision::where('subject_type', 'open_problem')->latest('id')->first();
        expect($problem->refresh()->only(['severity', 'status']))->toBe(['severity' => 'low', 'status' => 'partly_resolved'])
            ->and(DB::table('problem_theory')->get(['theory_id', 'role'])->map(fn ($r) => (array) $r)->all())
            ->toBe([['theory_id' => $b->id, 'role' => 'addresses']])
            ->and($revision->before['severity'])->toBe('high')
            ->and($revision->before['theories'][0]['theory_id'])->toBe($a->id)
            ->and($revision->after['theories'][0]['theory_id'])->toBe($b->id);
    });

    it('menolak tautan ganda (teori + peran sama) tanpa menulis apa pun', function () {
        $link = ['theory_id' => problemTheory('ganda')->id, 'role' => 'involves'];

        $this->actingAs($this->admin)->postJson('/admin/masalah', problemPayload(['theories' => [$link, $link]]))
            ->assertUnprocessable()->assertJsonValidationErrors('theories');

        expect(OpenProblem::count())->toBe(0)->and(Revision::count())->toBe(0)->and(Claim::count())->toBe(0);
    });

    it('menolak verified tanpa sumber dan menerima verified bersumber (docs/07 #1)', function () {
        $this->actingAs($this->admin)->postJson('/admin/masalah', problemPayload(['review_status' => 'verified']))
            ->assertUnprocessable()->assertJsonValidationErrors('source_id');
        expect(Revision::count())->toBe(0);

        $source = Source::create(['title' => 'Sumber uji', 'kind' => 'other']);
        $this->actingAs($this->admin)->post('/admin/masalah', problemPayload(['review_status' => 'verified', 'source_id' => $source->id]))
            ->assertSessionHasNoErrors();
        expect(Claim::where('subject_type', 'open_problem')->sole()->only(['review_status', 'source_id']))
            ->toBe(['review_status' => 'verified', 'source_id' => $source->id]);
    });

    it('menolak kolom wajib kosong, enum tak dikenal, dan slug ganda', function () {
        problemRecord('masalah-uji');

        $this->actingAs($this->admin)->postJson('/admin/masalah', problemPayload([
            'description' => ['id' => '', 'en' => 'only en'], 'severity' => 'bukan', 'status' => 'bukan',
            'theories' => [['theory_id' => 999999, 'role' => 'bukan']],
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'slug', 'description.id', 'severity', 'status', 'theories.0.theory_id', 'theories.0.role',
        ]);
    });

    it('menghapus masalah beserta tautan dan klaimnya; isinya tetap di revisi dan bisa dikembalikan', function () {
        $theory = problemTheory('hapus-a');
        $problem = problemRecord('masalah-hapus');
        DB::table('problem_theory')->insert(['problem_id' => $problem->id, 'theory_id' => $theory->id, 'role' => 'involves', 'label' => null]);
        Claim::create(['subject_type' => 'open_problem', 'subject_id' => $problem->id, 'field' => '*', 'origin' => 'web']);

        $this->actingAs($this->admin)->delete("/admin/masalah/{$problem->id}")->assertRedirect('/admin/masalah');

        $revision = Revision::where('subject_type', 'open_problem')->sole();
        expect(OpenProblem::count())->toBe(0)
            ->and(DB::table('problem_theory')->count())->toBe(0)
            ->and(Claim::where('subject_type', 'open_problem')->count())->toBe(0)
            ->and($revision->before['claim']['origin'])->toBe('web')
            ->and($revision->before['theories'][0]['theory_id'])->toBe($theory->id);
        expect(collect($this->getJson('/graf.json')->json('nodes'))->where('id', 'p:masalah-hapus'))->toBeEmpty();

        $this->actingAs($this->admin)->post("/admin/riwayat/{$revision->id}/kembalikan")->assertSessionHasNoErrors();

        $restored = OpenProblem::findOrFail($problem->id);
        expect($restored->slug)->toBe('masalah-hapus')
            ->and($restored->theories()->pluck('slug')->all())->toBe(['hapus-a'])
            ->and(Claim::where('subject_type', 'open_problem')->sole()->origin)->toBe('web');
    });
});
