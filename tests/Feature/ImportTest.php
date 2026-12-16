<?php

use App\Models\Branch;
use App\Models\Claim;
use App\Models\Experiment;
use App\Models\IntakeBatch;
use App\Models\OpenProblem;
use App\Models\Person;
use App\Models\Proposal;
use App\Models\Regime;
use App\Models\Relation;
use App\Models\Revision;
use App\Models\Source;
use App\Models\Theory;
use App\Models\User;
use App\Models\Variable;
use App\Services\GraphService;
use App\Services\IntakeService;
use App\Services\ReviewService;
use App\Support\ImportValidator;
use Database\Seeders\BranchSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// F-16 — impor dan ekspor JSON (docs/23; alur docs/06 P2). Isi memakai teks uji netral, bukan fakta fisika (docs/20).

function imBranch(): string
{
    return Branch::orderBy('id')->value('slug');
}

function imTheoryRow(string $slug, array $overrides = []): array
{
    return [
        'slug' => $slug,
        'branch' => imBranch(),
        'name' => ['id' => "Nama {$slug}", 'en' => "Name {$slug}"],
        'summary' => ['id' => "Ringkasan {$slug}.", 'en' => null],
        'category' => 'extension',
        'evidence_status' => 'speculative',
        ...$overrides,
    ];
}

function imTheory(string $slug): Theory
{
    return Theory::create([
        'branch_id' => Branch::orderBy('id')->value('id'),
        'slug' => $slug,
        'name' => ['id' => "Nama {$slug}", 'en' => "Name {$slug}"],
        'summary' => ['id' => "Ringkasan {$slug}."],
        'category' => 'extension',
        'evidence_status' => 'speculative',
    ]);
}

function imPayload(array $tables = []): array
{
    return ['schema' => 'unifisika.import.v1', ...$tables];
}

function imFile(mixed $payload, string $name = 'impor-uji.json'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, is_string($payload) ? $payload : json_encode($payload, JSON_UNESCAPED_UNICODE));
}

function imPreview(User $user, mixed $payload)
{
    return test()->actingAs($user)->post('/admin/impor/pratinjau', ['file' => imFile($payload)], ['Accept' => 'application/json']);
}

function imConfirm(User $user, mixed $payload)
{
    return test()->actingAs($user)->post('/admin/impor/konfirmasi', ['file' => imFile($payload)]);
}

/** Jumlah baris semua tabel yang ditulis sahkan: impor tidak boleh mengubahnya. */
function imWrites(): array
{
    return [
        Theory::withTrashed()->count(), Experiment::count(), OpenProblem::count(), Variable::count(), Relation::count(),
        DB::table('experiment_theory')->count(), DB::table('problem_theory')->count(), DB::table('theory_variable')->count(),
        Person::count(), DB::table('theory_person')->count(), Regime::count(), Claim::count(), Revision::count(),
    ];
}

/** Isi uji kecil: dua teori, satu eksperimen, satu masalah, satu variabel, dengan relasi, tautan, dan satu rezim. */
function imSeedGraph(): void
{
    $a = imTheory('teori-a-uji');
    $b = imTheory('teori-b-uji');
    $e = Experiment::create(['slug' => 'eksperimen-uji', 'name' => ['id' => 'Eksperimen uji']]);
    $p = OpenProblem::create(['slug' => 'masalah-uji', 'name' => ['id' => 'Masalah uji'], 'description' => ['id' => 'Deskripsi uji.']]);
    $v = Variable::create(['slug' => 'var-uji', 'symbol' => 'q', 'name' => ['id' => 'Variabel uji'], 'unit' => '1', 'dimension' => '1', 'kind' => 'quantity']);
    Relation::create(['from_theory_id' => $a->id, 'to_theory_id' => $b->id, 'type' => 'inherits', 'label' => ['id' => 'Label uji']]);
    DB::table('experiment_theory')->insert(['experiment_id' => $e->id, 'theory_id' => $a->id, 'outcome' => 'tests', 'label' => null]);
    DB::table('problem_theory')->insert(['problem_id' => $p->id, 'theory_id' => $b->id, 'role' => 'involves', 'label' => null]);
    DB::table('theory_variable')->insert(['theory_id' => $a->id, 'variable_id' => $v->id, 'note' => json_encode(['id' => 'Catatan uji', 'en' => null]), 'sort_order' => 0]);
    Regime::create(['theory_id' => $a->id, 'axis' => 'length_m', 'min_exp' => -2, 'max_exp' => 3.5, 'tested' => true, 'note' => ['id' => 'Catatan rezim uji']]);
}

/** Tokoh uji bertautan ke teori-a-uji; nama sintetis, bukan biodata siapa pun (docs/20). */
function imSeedPerson(string $slug = 'tokoh-uji', string $role = 'founder'): Person
{
    $person = Person::create(['slug' => $slug, 'name' => "Tokoh {$slug}"]);
    DB::table('theory_person')->insert([
        'theory_id' => Theory::where('slug', 'teori-a-uji')->value('id'), 'person_id' => $person->id, 'role' => $role, 'sort_order' => 0,
    ]);

    return $person;
}

/** Baris rezim uji; bilangannya sintetis, bukan wilayah berlaku teori mana pun (docs/20). */
function imRegimeRow(string $theory, array $overrides = []): array
{
    return ['theory' => $theory, 'axis' => 'length_m', 'min_exp' => -2, 'max_exp' => 3.5, 'tested' => true, ...$overrides];
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
    $this->admin = User::factory()->role('admin')->create();
    $this->curator = User::factory()->role('curator')->create();
});

describe('halaman dan akses', function () {
    it('menampilkan halaman impor untuk admin beserta riwayat impor', function () {
        $this->actingAs($this->admin)->get('/admin/impor')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Import')->has('batches', 0));
    });

    it('menolak kurator dan tamu di semua rute impor dan ekspor', function () {
        foreach (['/admin/impor', '/admin/ekspor'] as $url) {
            $this->actingAs($this->curator)->get($url)->assertForbidden();
        }
        imPreview($this->curator, imPayload())->assertForbidden();
        imConfirm($this->curator, imPayload(['theories' => [imTheoryRow('teori-baru-uji')]]))->assertForbidden();
        expect(Proposal::count())->toBe(0);

        auth()->logout();
        $this->get('/admin/impor')->assertRedirect('/masuk');
        $this->get('/admin/ekspor')->assertRedirect('/masuk');
    });
});

describe('pratinjau', function () {
    it('melaporkan galat per baris tanpa menulis apa pun', function () {
        imSeedGraph();
        $before = imWrites();
        app(GraphService::class)->graph('id');

        $res = imPreview($this->admin, imPayload([
            'theories' => [imTheoryRow('teori-baru-uji'), imTheoryRow('teori-cacat-uji', ['summary' => null, 'category' => 'bukan-kategori'])],
            'relations' => [['from' => 'teori-baru-uji', 'to' => 'teori-tak-ada-uji', 'type' => 'inherits']],
            'theory_variables' => [['node' => 'teori-a-uji', 'node_kind' => 'theory', 'variable' => 'var-tak-ada-uji']],
        ]))->assertOk();

        expect($res->json('errors'))->toContain(
            'theories[1].summary: wajib diisi.',
            "theories[1].category: nilai 'bukan-kategori' tidak sah.",
            "relations[0].to: rujukan 'teori-tak-ada-uji' tidak ditemukan di theories.",
            "theory_variables[0].variable: rujukan 'var-tak-ada-uji' tidak ditemukan di variables.",
        )->and($res->json('rows'))->toBe([])
            ->and(imWrites())->toBe($before)
            ->and(Proposal::count())->toBe(0)
            ->and(IntakeBatch::count())->toBe(0)
            ->and(Cache::has('graf:id'))->toBeTrue();
    });

    it('merencanakan tiap baris: baru, berubah, sama, dilewati; rujukan boleh ke entitas di basis data', function () {
        imSeedGraph();

        $res = imPreview($this->admin, imPayload([
            'theories' => [
                imTheoryRow('teori-baru-uji'),
                imTheoryRow('teori-a-uji', ['summary' => ['id' => 'Ringkasan diubah uji.', 'en' => '']]),
                imTheoryRow('teori-b-uji'),
            ],
            'relations' => [
                ['from' => 'teori-baru-uji', 'to' => 'teori-a-uji', 'type' => 'inherits'],
                ['from' => 'teori-a-uji', 'to' => 'teori-b-uji', 'type' => 'inherits', 'label' => ['id' => 'Label uji', 'en' => null]],
            ],
            'theory_variables' => [
                ['node' => 'teori-a-uji', 'node_kind' => 'theory', 'variable' => 'var-uji', 'note' => ['id' => 'Catatan baru uji', 'en' => '']],
                ['node' => 'eksperimen-uji', 'node_kind' => 'experiment', 'variable' => 'var-uji'],
            ],
        ]))->assertOk();

        expect($res->json('errors'))->toBe([])
            ->and(collect($res->json('rows'))->map(fn ($r) => [$r['table'], $r['index'], $r['action'], $r['changed']])->all())->toBe([
                ['theories', 0, 'create', []],
                ['theories', 1, 'update', ['summary']],
                ['theories', 2, 'unchanged', []],
                ['relations', 0, 'create', []],
                ['relations', 1, 'unchanged', []],
                ['theory_variables', 0, 'update', ['note']],
                ['theory_variables', 1, 'skipped', []],
            ])
            ->and($res->json('counts.theories'))->toBe(['create' => 1, 'update' => 1, 'unchanged' => 1])
            ->and(Proposal::count())->toBe(0);
    });

    it('tidak menghitung kolom kosong di baris sebagai perubahan: impor tidak mengosongkan kolom', function () {
        imSeedGraph();
        Experiment::where('slug', 'eksperimen-uji')->update(['year_label' => 'Tahun uji', 'precision' => '1 bagian']);
        Variable::where('slug', 'var-uji')->update(['value' => 'Nilai uji']);

        $res = imPreview($this->admin, imPayload([
            'experiments' => [['slug' => 'eksperimen-uji', 'name' => ['id' => 'Eksperimen uji'], 'year_label' => '', 'precision' => null]],
            'variables' => [['slug' => 'var-uji', 'symbol' => 'q', 'name' => ['id' => 'Variabel uji diubah'], 'unit' => '1', 'dimension' => '1', 'kind' => 'quantity', 'value' => '']],
            'theory_variables' => [['node' => 'teori-a-uji', 'node_kind' => 'theory', 'variable' => 'var-uji', 'note' => ['id' => '', 'en' => '']]],
        ]))->assertOk();

        expect($res->json('errors'))->toBe([])
            ->and(collect($res->json('rows'))->map(fn ($r) => [$r['table'], $r['action'], $r['changed']])->all())->toBe([
                ['experiments', 'unchanged', []],
                ['variables', 'update', ['name']],
                ['theory_variables', 'unchanged', []],
            ]);

        // Baris yang hanya "mengosongkan" kolom tidak menjadi usulan; klaim yang ada tidak tersentuh.
        imConfirm($this->admin, imPayload([
            'experiments' => [['slug' => 'eksperimen-uji', 'name' => ['id' => 'Eksperimen uji'], 'year_label' => '', 'precision' => null]],
        ]))->assertSessionHasErrors(['file' => __('admin.import_nothing')]);
        expect(IntakeBatch::count())->toBe(0)->and(Proposal::count())->toBe(0)
            ->and(Experiment::where('slug', 'eksperimen-uji')->value('year_label'))->toBe('Tahun uji');
    });

    it('menolak slug milik teori yang sudah dihapus', function () {
        imTheory('teori-hapus-uji')->delete();

        $res = imPreview($this->admin, imPayload(['theories' => [imTheoryRow('teori-hapus-uji')]]))->assertOk();

        expect($res->json('errors'))->toHaveCount(1)
            ->and($res->json('errors.0'))->toStartWith("theories[0]: slug 'teori-hapus-uji'");
    });

    it('menolak berkas yang bukan JSON, bukan .json, atau lebih dari 5 MB dengan 422', function () {
        imPreview($this->admin, '{bukan json')->assertUnprocessable()->assertJsonValidationErrors(['file' => __('admin.import_invalid_json')]);

        $this->actingAs($this->admin)->post('/admin/impor/pratinjau', ['file' => UploadedFile::fake()->createWithContent('impor.txt', '{}')], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->actingAs($this->admin)->post('/admin/impor/pratinjau', ['file' => UploadedFile::fake()->create('besar.json', 5121, 'application/json')], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors(['file' => __('admin.import_size')]);
    });

    it('menolak skema yang salah sebagai galat pratinjau', function () {
        $res = imPreview($this->admin, ['schema' => 'lain', 'theories' => []])->assertOk();

        expect($res->json('errors'))->toBe(['schema: harus "unifisika.import.v1".']);
    });

    it('meloloskan berkas kandidat Wikipedia sebagai teori baru semua tanpa galat', function () {
        $payload = json_decode(file_get_contents(base_path('database/seed/wikipedia-2026-12/teori.import.json')), true);

        $preview = app(IntakeService::class)->preview($payload);

        expect($preview['errors'])->toBe([])
            ->and($preview['counts']['theories'])->toBe(['create' => count($payload['theories'])]);
    });
});

describe('konfirmasi', function () {
    it('membuat intake_batches(type=json) dan satu usulan pending per baris baru atau berubah, tanpa menulis entitas', function () {
        imSeedGraph();
        $before = imWrites();

        imConfirm($this->admin, imPayload([
            'theories' => [imTheoryRow('teori-baru-uji', ['equation_text' => 'x = y']), imTheoryRow('teori-b-uji')],
            'experiments' => [['slug' => 'eksperimen-uji', 'name' => ['id' => 'Eksperimen uji diubah']]],
            'variables' => [['slug' => 'var-baru-uji', 'symbol' => 'w', 'name' => ['id' => 'Variabel baru uji'], 'unit' => '1', 'dimension' => '1', 'kind' => 'quantity']],
            'relations' => [['from' => 'teori-baru-uji', 'to' => 'teori-a-uji', 'type' => 'inherits']],
            'experiment_theory' => [['experiment' => 'eksperimen-uji', 'theory' => 'teori-b-uji', 'outcome' => 'tests']],
            'problem_theory' => [['problem' => 'masalah-uji', 'theory' => 'teori-b-uji', 'role' => 'addresses']],
        ]))->assertRedirect('/admin/impor')->assertSessionHas('success');

        $batch = IntakeBatch::sole();
        $proposals = Proposal::orderBy('id')->get();

        expect(imWrites())->toBe($before)
            ->and($batch->type)->toBe('json')
            ->and($batch->user_id)->toBe($this->admin->id)
            ->and($batch->status)->toBe('done')
            ->and($batch->scope)->toBe(['file' => 'impor-uji.json'])
            ->and($batch->stats['theories'])->toBe(['create' => 1, 'unchanged' => 1])
            ->and($proposals->map(fn (Proposal $p) => [$p->subject_type, $p->action])->all())->toBe([
                ['theory', 'create'],
                ['experiment', 'update'],
                ['variable', 'create'],
                ['relation', 'create'],
                ['experiment_theory', 'create'],
                ['problem_theory', 'create'],
            ])
            ->and($proposals->every(fn (Proposal $p) => $p->status === 'pending' && $p->batch_id === $batch->id && $p->user_id === $this->admin->id))->toBeTrue()
            ->and($proposals->every(fn (Proposal $p) => $p->payload['schema'] === 'unifisika.import.v1' && count($p->payload) === 2))->toBeTrue()
            ->and($proposals[0]->payload['theories'][0]['equation_text'])->toBe('x = y')
            ->and($proposals[1]->subject_id)->toBe(Experiment::where('slug', 'eksperimen-uji')->value('id'))
            ->and($proposals[4]->subject_id)->toBeNull();
    });

    it('menolak konfirmasi berkas bergalat atau tanpa perubahan dan tidak membuat batch', function () {
        imSeedGraph();

        imConfirm($this->admin, imPayload(['theories' => [imTheoryRow('teori-cacat-uji', ['summary' => null])]]))
            ->assertSessionHasErrors('file');
        imConfirm($this->admin, imPayload(['theories' => [imTheoryRow('teori-a-uji')]]))
            ->assertSessionHasErrors(['file' => __('admin.import_nothing')]);

        expect(IntakeBatch::count())->toBe(0)->and(Proposal::count())->toBe(0);
    });

    it('menampilkan usulan impor di antrean dengan jenis dan banding', function () {
        imSeedGraph();
        imConfirm($this->admin, imPayload([
            'experiments' => [['slug' => 'eksperimen-uji', 'name' => ['id' => 'Eksperimen uji diubah'], 'precision' => '1 bagian']],
        ]));
        $proposal = Proposal::sole();

        $this->actingAs($this->curator)->get('/kurasi/tinjauan')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('proposals.data.0.kind', 'experiment')
                ->where('proposals.data.0.name', 'Eksperimen uji diubah')->where('proposals.data.0.batch', true));
        $this->actingAs($this->curator)->get("/kurasi/tinjauan/{$proposal->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('proposal.kind', 'experiment')->where('canReview', true)
                ->where('diff', [
                    ['field' => 'slug', 'before' => 'eksperimen-uji', 'after' => 'eksperimen-uji', 'changed' => false],
                    ['field' => 'name', 'before' => ['id' => 'Eksperimen uji', 'en' => null], 'after' => ['id' => 'Eksperimen uji diubah', 'en' => null], 'changed' => true],
                    ['field' => 'precision', 'before' => null, 'after' => '1 bagian', 'changed' => true],
                ]));
    });

    it('menjadikan source_url dan source_urls_extra baris sebagai rujukan usulan yang tampil di layar tinjauan', function () {
        imSeedGraph();
        $before = imWrites();

        imConfirm($this->admin, imPayload([
            'experiments' => [[
                'slug' => 'eksperimen-sumber-uji', 'name' => ['id' => 'Eksperimen sumber uji'],
                'source_url' => 'https://www.example.org/rujukan-uji',
                'source_urls_extra' => ['https://example.net/pendamping-uji', 'https://www.example.org/rujukan-uji'],
            ]],
            'experiment_theory' => [['experiment' => 'eksperimen-uji', 'theory' => 'teori-b-uji', 'outcome' => 'tests', 'source_url' => 'http://example.com/tautan-uji']],
            'problem_theory' => [['problem' => 'masalah-uji', 'theory' => 'teori-b-uji', 'role' => 'addresses']],
        ]))->assertRedirect('/admin/impor');

        [$experiment, $link, $plain] = Proposal::orderBy('id')->get();
        expect(imWrites())->toBe($before)
            ->and($experiment->source_refs)->toEqual([
                ['title' => 'example.org', 'url' => 'https://www.example.org/rujukan-uji'],
                ['title' => 'example.net', 'url' => 'https://example.net/pendamping-uji'],
            ])
            ->and($link->source_refs)->toEqual([['title' => 'example.com', 'url' => 'http://example.com/tautan-uji']])
            ->and($plain->source_refs)->toBeNull()
            ->and($experiment->payload['experiments'][0])->not->toHaveKeys(['source_url', 'source_urls_extra']);

        $this->actingAs($this->curator)->get("/kurasi/tinjauan/{$experiment->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('proposal.source_refs', [
                ['title' => 'example.org', 'url' => 'https://www.example.org/rujukan-uji', 'source_id' => null],
                ['title' => 'example.net', 'url' => 'https://example.net/pendamping-uji', 'source_id' => null],
            ]));
    });

    it('menolak URL sumber yang bukan http/https, daftar tambahan yang bukan daftar, atau lebih dari sepuluh URL', function () {
        $row = fn (array $extra) => ['slug' => 'eksperimen-url-uji-'.substr(md5(json_encode($extra)), 0, 8), 'name' => ['id' => 'Eksperimen URL uji'], ...$extra];

        $errors = app(ImportValidator::class)->validate(imPayload(['experiments' => [
            $row(['source_url' => 'javascript:alert(1)']),
            $row(['source_url' => 'bukan url']),
            $row(['source_urls_extra' => 'https://example.org/satu']),
            $row(['source_urls_extra' => ['ftp://example.org/berkas']]),
            $row(['source_url' => 'https://example.org/0', 'source_urls_extra' => array_map(fn ($i) => "https://example.org/{$i}", range(1, 10))]),
            $row(['source_url' => 'https://example.org/wiki/A–B_uji', 'source_urls_extra' => ['http://example.org/c?d=1']]),
        ]]), Branch::pluck('slug')->all());

        expect($errors)->toBe([
            'experiments[0].source_url: harus URL http atau https maksimum 500 karakter.',
            'experiments[1].source_url: harus URL http atau https maksimum 500 karakter.',
            'experiments[2].source_urls_extra: harus berupa daftar URL.',
            'experiments[3].source_urls_extra[0]: harus URL http atau https maksimum 500 karakter.',
            'experiments[4]: paling banyak 10 URL sumber per baris.',
        ]);
    });
});

describe('ekspor', function () {
    it('mengunduh berkas yang lulus pratinjau impor tanpa satu pun perubahan', function () {
        imSeedGraph();
        imSeedPerson();
        $gone = imTheory('teori-hapus-uji');
        DB::table('theory_person')->insert(['theory_id' => $gone->id, 'person_id' => Person::value('id'), 'role' => 'critic', 'sort_order' => 1]);
        $gone->delete();

        $res = $this->actingAs($this->admin)->get('/admin/ekspor')->assertOk()->assertDownload();
        expect($res->headers->get('content-type'))->toStartWith('application/json');
        $payload = json_decode($res->streamedContent(), true);

        $preview = imPreview($this->admin, $payload)->assertOk();

        expect($preview->json('errors'))->toBe([])
            ->and(collect($preview->json('rows'))->pluck('action')->unique()->values()->all())->toBe(['unchanged'])
            ->and(collect($payload['theories'])->pluck('slug')->all())->toBe(['teori-a-uji', 'teori-b-uji'])
            ->and(array_map('count', array_diff_key($payload, ['schema' => 1])))->toBe([
                'theories' => 2, 'experiments' => 1, 'open_problems' => 1, 'variables' => 1, 'people' => 1, 'relations' => 1,
                'experiment_theory' => 1, 'problem_theory' => 1, 'theory_person' => 1, 'theory_variables' => 1, 'regimes' => 1,
            ])
            ->and($payload['theory_person'])->toBe([['theory' => 'teori-a-uji', 'person' => 'tokoh-uji', 'role' => 'founder', 'sort_order' => 0]]);
    });

    it('menghasilkan berkas mandiri: lulus validator tanpa rujukan ke basis data, dan menjadi teori baru di graf kosong', function () {
        imSeedGraph();
        imSeedPerson();
        $payload = app(IntakeService::class)->export();

        expect(app(ImportValidator::class)->validate($payload, Branch::pluck('slug')->all()))->toBe([]);

        DB::table('theory_variable')->delete();
        Relation::query()->delete();
        Theory::query()->forceDelete();
        $preview = app(IntakeService::class)->preview($payload);

        expect($preview['errors'])->toBe([])
            ->and($preview['counts']['theories'])->toBe(['create' => 2])
            ->and($preview['counts']['relations'])->toBe(['create' => 1])
            ->and($preview['counts']['theory_person'])->toBe(['create' => 1]);
    });

    it('menulis berkas yang sama lewat unifisika:export', function () {
        imSeedGraph();
        $path = storage_path('framework/testing/ekspor-uji.json');
        @mkdir(dirname($path), 0777, true);

        $this->artisan('unifisika:export', ['path' => $path])->assertSuccessful();

        expect(json_decode(file_get_contents($path), true))->toBe(app(IntakeService::class)->export());
        @unlink($path);
    });
});

describe('sahkan usulan impor', function () {
    function imApprove(User $user, Proposal $proposal, string $status = 'unverified')
    {
        return test()->actingAs($user)->post("/kurasi/tinjauan/{$proposal->id}/sahkan", ['review_status' => $status]);
    }

    it('menahan relasi ke teori yang usulannya belum disahkan, lalu mengesahkannya setelah teori ada', function () {
        imSeedGraph();
        imConfirm($this->admin, imPayload([
            'theories' => [imTheoryRow('teori-baru-uji')],
            'relations' => [['from' => 'teori-baru-uji', 'to' => 'teori-a-uji', 'type' => 'challenges', 'label' => ['id' => 'Label relasi uji']]],
        ]));
        [$theoryProposal, $relationProposal] = Proposal::orderBy('id')->get()->all();

        imApprove($this->curator, $relationProposal)->assertSessionHasErrors('payload');
        expect($relationProposal->fresh()->status)->toBe('pending');

        imApprove($this->curator, $theoryProposal)->assertRedirect('/kurasi/tinjauan');
        app(GraphService::class)->graph('id');
        imApprove($this->curator, $relationProposal)->assertRedirect('/kurasi/tinjauan');

        $relation = Relation::where('type', 'challenges')->sole();
        $claim = Claim::where('subject_type', 'relation')->where('subject_id', $relation->id)->sole();
        expect($relation->from->slug)->toBe('teori-baru-uji')
            ->and($relation->label)->toBe(['id' => 'Label relasi uji', 'en' => null])
            ->and($claim->origin)->toBe('web')
            ->and($claim->reviewed_by)->toBe($this->curator->id)
            ->and(Revision::where('subject_type', 'relation')->where('subject_id', $relation->id)->value('proposal_id'))->toBe($relationProposal->id)
            ->and($relationProposal->fresh()->status)->toBe('approved')
            ->and(Cache::has('graf:id'))->toBeFalse();
    });

    it('mengesahkan koreksi variabel hanya pada kolom yang diusulkan, dengan klaim origin web', function () {
        imSeedGraph();
        imConfirm($this->admin, imPayload([
            'variables' => [['slug' => 'var-uji', 'symbol' => 'q', 'name' => ['id' => 'Variabel uji'], 'unit' => '2', 'dimension' => '1', 'kind' => 'quantity']],
        ]));

        imApprove($this->curator, Proposal::sole())->assertRedirect('/kurasi/tinjauan');

        $variable = Variable::where('slug', 'var-uji')->sole();
        expect($variable->unit)->toBe('2')
            ->and($variable->theories()->count())->toBe(1)
            ->and(Claim::where('subject_type', 'variable')->where('subject_id', $variable->id)->value('origin'))->toBe('web');
    });

    it('mengesahkan tautan pivot tanpa klaim, dengan revisi pada entitas induk yang merujuk usulan', function () {
        imSeedGraph();
        imConfirm($this->admin, imPayload([
            'experiment_theory' => [['experiment' => 'eksperimen-uji', 'theory' => 'teori-b-uji', 'outcome' => 'motivates', 'label' => ['id' => 'Tautan uji']]],
            'theory_variables' => [['node' => 'teori-a-uji', 'node_kind' => 'theory', 'variable' => 'var-uji', 'note' => ['id' => 'Catatan diubah uji'], 'sort_order' => 3]],
        ]))->assertRedirect('/admin/impor');
        [$link, $usage] = Proposal::orderBy('id')->get()->all();
        $claims = Claim::count();
        app(GraphService::class)->graph('id');

        imApprove($this->curator, $link)->assertRedirect('/kurasi/tinjauan');
        imApprove($this->curator, $usage)->assertRedirect('/kurasi/tinjauan');

        $experiment = Experiment::where('slug', 'eksperimen-uji')->sole();
        $theory = Theory::where('slug', 'teori-a-uji')->sole();
        $pivot = DB::table('theory_variable')->where('theory_id', $theory->id)->sole();
        expect(json_decode(DB::table('experiment_theory')->where(['experiment_id' => $experiment->id, 'outcome' => 'motivates'])->value('label'), true))
            ->toEqual(['id' => 'Tautan uji', 'en' => null])
            ->and(json_decode($pivot->note, true))->toEqual(['id' => 'Catatan diubah uji', 'en' => null])
            ->and((int) $pivot->sort_order)->toBe(3)
            ->and(Claim::count())->toBe($claims)
            ->and(Revision::where('subject_type', 'experiment')->where('subject_id', $experiment->id)->value('proposal_id'))->toBe($link->id)
            ->and(Revision::where('subject_type', 'theory')->where('subject_id', $theory->id)->value('proposal_id'))->toBe($usage->id)
            ->and(Cache::has('graf:id'))->toBeFalse();
    });

    it('menolak sahkan usulan baru bila entitasnya sudah ada sejak konfirmasi', function () {
        imConfirm($this->admin, imPayload([
            'experiments' => [['slug' => 'eksperimen-baru-uji', 'name' => ['id' => 'Eksperimen baru uji']]],
        ]));
        Experiment::create(['slug' => 'eksperimen-baru-uji', 'name' => ['id' => 'Sudah ada uji']]);

        imApprove($this->curator, Proposal::sole())->assertSessionHasErrors(['proposal' => __('admin.proposal_subject_exists')]);
        expect(Proposal::sole()->status)->toBe('pending');
    });

    it('menolak basis bukti limit tanpa status terverifikasi saat mengesahkan relasi', function () {
        imSeedGraph();
        imConfirm($this->admin, imPayload([
            'relations' => [['from' => 'teori-b-uji', 'to' => 'teori-a-uji', 'type' => 'limit_of', 'basis' => 'independent']],
        ]));

        imApprove($this->curator, Proposal::sole())->assertSessionHasErrors(['basis' => __('admin.basis_requires_verified')]);
        expect(Relation::where('type', 'limit_of')->exists())->toBeFalse();
    });
});

// F-10 lewat jalur masuk (Mode Pembaruan 2026-12-11): `regimes[]` di unifisika.import.v1, kunci (theory, axis, tested).
describe('tautan tokoh–teori di jalur impor (Mode Pembaruan 2026-12-16)', function () {
    it('merencanakan tautan sebagai baru, sama, atau berubah (peran/urutan), dengan rujukan ke tokoh di berkas yang sama', function () {
        imSeedGraph();
        imSeedPerson();

        $res = imPreview($this->admin, imPayload([
            'people' => [['slug' => 'tokoh-baru-uji', 'name' => 'Tokoh baru uji']],
            'theory_person' => [
                ['theory' => 'teori-a-uji', 'person' => 'tokoh-uji', 'role' => 'founder', 'sort_order' => 0],
                ['theory' => 'teori-a-uji', 'person' => 'tokoh-baru-uji', 'role' => 'contributor', 'sort_order' => 1],
                ['theory' => 'teori-b-uji', 'person' => 'tokoh-uji'],
            ],
        ]))->assertOk();

        expect($res->json('errors'))->toBe([])
            ->and(collect($res->json('rows'))->where('table', 'theory_person')->map(fn ($r) => [$r['label'], $r['action']])->values()->all())->toBe([
                ['tokoh-uji ↔ teori-a-uji', 'unchanged'],
                ['tokoh-baru-uji ↔ teori-a-uji', 'create'],
                ['tokoh-uji ↔ teori-b-uji', 'create'],
            ]);

        $changed = imPreview($this->admin, imPayload([
            'theory_person' => [['theory' => 'teori-a-uji', 'person' => 'tokoh-uji', 'role' => 'critic']],
        ]))->assertOk();
        expect($changed->json('rows.0.action'))->toBe('update')
            ->and($changed->json('rows.0.changed'))->toBe(['role']);
    });

    it('menolak di pratinjau tautan ke tokoh yang tidak ada di berkas maupun basis data, tanpa menulis apa pun', function () {
        imSeedGraph();
        $before = imWrites();

        $res = imPreview($this->admin, imPayload([
            'theory_person' => [['theory' => 'teori-a-uji', 'person' => 'tokoh-tak-ada-uji']],
        ]))->assertOk();

        expect($res->json('errors'))->toBe(["theory_person[0].person: rujukan 'tokoh-tak-ada-uji' tidak ditemukan di people."])
            ->and(imWrites())->toBe($before);
    });

    it('menahan tautan sampai tokohnya disahkan, lalu menulis pivot tanpa klaim dengan revisi tokoh yang merujuk usulan', function () {
        imSeedGraph();
        imConfirm($this->admin, imPayload([
            'people' => [['slug' => 'tokoh-baru-uji', 'name' => 'Tokoh baru uji']],
            'theory_person' => [['theory' => 'teori-b-uji', 'person' => 'tokoh-baru-uji', 'role' => 'contributor', 'sort_order' => 2]],
        ]))->assertRedirect('/admin/impor');
        [$personProposal, $linkProposal] = Proposal::orderBy('id')->get()->all();
        expect($linkProposal->subject_type)->toBe('theory_person')
            ->and(DB::table('theory_person')->count())->toBe(0);

        imApprove($this->curator, $linkProposal)->assertSessionHasErrors('payload');
        expect($linkProposal->fresh()->status)->toBe('pending');

        imApprove($this->curator, $personProposal)->assertRedirect('/kurasi/tinjauan');
        $claims = Claim::count();
        app(GraphService::class)->graph('id');
        imApprove($this->curator, $linkProposal)->assertRedirect('/kurasi/tinjauan');

        $person = Person::where('slug', 'tokoh-baru-uji')->sole();
        $pivot = DB::table('theory_person')->where('person_id', $person->id)->sole();
        $revision = Revision::where('subject_type', 'person')->where('subject_id', $person->id)->where('proposal_id', $linkProposal->id)->sole();
        expect($pivot->theory_id)->toBe(Theory::where('slug', 'teori-b-uji')->value('id'))
            ->and($pivot->role)->toBe('contributor')
            ->and((int) $pivot->sort_order)->toBe(2)
            ->and(Claim::count())->toBe($claims)
            ->and($revision->after['theories'] ?? null)->toHaveCount(1)
            ->and($revision->before['theories'] ?? null)->toBe([])
            ->and($linkProposal->fresh()->status)->toBe('approved')
            ->and(Cache::has('graf:id'))->toBeFalse();
    });

    it('mengesahkan koreksi peran tautan yang ada tanpa menggandakan baris, dan memakai DEFAULT founder bila peran kosong', function () {
        imSeedGraph();
        $person = imSeedPerson('tokoh-uji', 'contributor');
        imConfirm($this->admin, imPayload([
            'theory_person' => [
                ['theory' => 'teori-a-uji', 'person' => 'tokoh-uji', 'role' => 'founder'],
                ['theory' => 'teori-b-uji', 'person' => 'tokoh-uji'],
            ],
        ]))->assertRedirect('/admin/impor');
        [$correction, $create] = Proposal::orderBy('id')->get()->all();
        expect($correction->action)->toBe('update')->and($create->action)->toBe('create');

        imApprove($this->curator, $correction)->assertRedirect('/kurasi/tinjauan');
        imApprove($this->curator, $create)->assertRedirect('/kurasi/tinjauan');

        $links = DB::table('theory_person')->where('person_id', $person->id)->orderBy('theory_id')->get(['theory_id', 'role'])
            ->map(fn ($r) => [Theory::find($r->theory_id)->slug, $r->role])->all();
        expect($links)->toBe([['teori-a-uji', 'founder'], ['teori-b-uji', 'founder']]);
    });

    it('menampilkan usulan tautan tokoh di antrean dan halaman tinjauan sebagai tautan dengan banding per kolom', function () {
        imSeedGraph();
        imSeedPerson();
        imConfirm($this->admin, imPayload([
            'theory_person' => [['theory' => 'teori-b-uji', 'person' => 'tokoh-uji', 'role' => 'critic', 'source_url' => 'https://example.org/sumber-uji']],
        ]));
        $proposal = Proposal::sole();

        $this->actingAs($this->curator)->get("/kurasi/tinjauan/{$proposal->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('proposal.kind', 'theory_person')
                ->where('proposal.source_refs.0.url', 'https://example.org/sumber-uji')
                ->etc());
    });
});

describe('rezim di jalur impor', function () {
    it('merencanakan baris rezim sebagai sama, berubah, atau baru, lalu konfirmasi hanya membuat usulan', function () {
        imSeedGraph();
        $existing = Regime::sole();
        $payload = imPayload(['regimes' => [
            imRegimeRow('teori-a-uji', ['fuzzy' => true, 'note' => ['id' => 'Catatan rezim uji', 'en' => null]]),
            imRegimeRow('teori-a-uji', ['tested' => false, 'min_exp' => 3.5, 'max_exp' => 6]),
            imRegimeRow('teori-b-uji', ['axis' => 'energy_ev', 'min_exp' => 0, 'max_exp' => 1.004]),
        ]]);

        $preview = imPreview($this->admin, $payload)->assertOk();
        expect($preview->json('errors'))->toBe([])
            ->and($preview->json('counts.regimes'))->toBe(['unchanged' => 1, 'create' => 2])
            ->and(collect($preview->json('rows'))->pluck('label')->all())->toBe(['teori-a-uji · length_m', 'teori-a-uji · length_m', 'teori-b-uji · energy_ev']);

        $payload['regimes'][0]['max_exp'] = 4;
        $payload['regimes'][0]['fuzzy'] = false;
        $changed = imPreview($this->admin, $payload)->assertOk();
        expect($changed->json('rows.0.action'))->toBe('update')
            ->and($changed->json('rows.0.changed'))->toBe(['max_exp', 'fuzzy']);

        $before = imWrites();
        imConfirm($this->admin, $payload)->assertRedirect('/admin/impor');

        $proposals = Proposal::orderBy('id')->get();
        expect(imWrites())->toBe($before)
            ->and($proposals)->toHaveCount(3)
            ->and($proposals->pluck('subject_type')->unique()->all())->toBe(['regime'])
            ->and($proposals->pluck('status')->unique()->all())->toBe(['pending'])
            ->and($proposals->pluck('action')->all())->toBe(['update', 'create', 'create'])
            ->and($proposals->pluck('subject_id')->all())->toBe([$existing->id, null, null])
            ->and(array_keys($proposals[2]->payload))->toEqualCanonicalizing(['schema', 'regimes'])
            ->and($proposals[2]->payload['regimes'])->toHaveCount(1)
            // Kolom JSON MySQL mengurutkan ulang kunci objek; batas dibulatkan ke dua desimal (1.004 → 1).
            ->and($proposals[2]->row())->toEqual(['theory' => 'teori-b-uji', 'axis' => 'energy_ev', 'min_exp' => 0, 'max_exp' => 1, 'tested' => true])
            ->and(array_keys($proposals[1]->row()))->toEqualCanonicalizing(['theory', 'axis', 'min_exp', 'max_exp', 'tested'])
            ->and($proposals[1]->row()['max_exp'])->toBe(6)
            ->and($proposals[1]->row()['min_exp'])->toBe(3.5);
    });

    it('menolak di pratinjau baris yang kuncinya cocok dengan lebih dari satu rezim di basis data', function () {
        imSeedGraph();
        Regime::create(['theory_id' => Theory::where('slug', 'teori-a-uji')->value('id'), 'axis' => 'length_m', 'min_exp' => 5, 'max_exp' => 6, 'tested' => true]);

        $preview = imPreview($this->admin, imPayload(['regimes' => [imRegimeRow('teori-a-uji', ['max_exp' => 9])]]))->assertOk();

        expect($preview->json('errors'))->toBe(['regimes[0]: '.__('admin.import_regime_ambiguous')])
            ->and($preview->json('rows'))->toBe([]);
    });

    it('mengesahkan rezim baru: tulis rezim dan klaim rezim itu ber-origin web; klaim teori tidak berubah; revisi teori merujuk usulan', function () {
        imSeedGraph();
        imConfirm($this->admin, imPayload(['regimes' => [
            imRegimeRow('teori-b-uji', ['axis' => 'speed_c', 'min_exp' => -8, 'max_exp' => -2, 'tested' => false, 'note' => ['id' => 'Catatan usulan uji']]),
        ]]));
        $proposal = Proposal::sole();
        $theory = Theory::where('slug', 'teori-b-uji')->sole();
        $source = Source::create(['title' => 'Sumber teori uji', 'kind' => 'other']);
        app(ReviewService::class)->applyTheoryProposal($theory, [], null, ['review_status' => 'verified', 'source_id' => $source->id], $this->admin, 'admin', $proposal->id);
        $theoryClaim = Claim::where('subject_type', 'theory')->where('subject_id', $theory->id)->sole()->only(['origin', 'review_status', 'source_id', 'reviewed_by']);
        app(GraphService::class)->graph('id');

        imApprove($this->curator, $proposal)->assertRedirect('/kurasi/tinjauan');

        $regime = Regime::where('theory_id', $theory->id)->sole();
        $claim = Claim::where('subject_type', 'regime')->where('subject_id', $regime->id)->sole();
        $revision = Revision::where('subject_type', 'theory')->where('subject_id', $theory->id)->latest('id')->first();
        expect($regime->only(['axis', 'min_exp', 'max_exp', 'tested', 'fuzzy']))
            ->toBe(['axis' => 'speed_c', 'min_exp' => -8.0, 'max_exp' => -2.0, 'tested' => false, 'fuzzy' => true])
            ->and($regime->note)->toBe(['id' => 'Catatan usulan uji', 'en' => null])
            ->and($claim->only(['field', 'locale', 'origin', 'review_status', 'source_id', 'reviewed_by']))
            ->toBe(['field' => '*', 'locale' => null, 'origin' => 'web', 'review_status' => 'unverified', 'source_id' => null, 'reviewed_by' => $this->curator->id])
            ->and(Claim::where('subject_type', 'theory')->where('subject_id', $theory->id)->sole()->only(['origin', 'review_status', 'source_id', 'reviewed_by']))
            ->toBe($theoryClaim)
            ->and($revision->proposal_id)->toBe($proposal->id)
            ->and($revision->before['regimes'])->toBe([])
            ->and($revision->after['regimes'])->toHaveCount(1)
            ->and($revision->after['regimes'][0]['axis'])->toBe('speed_c')
            ->and($revision->after['regimes'][0]['claim'])->toEqual(['origin' => 'web', 'review_status' => 'unverified', 'source_id' => null])
            ->and($proposal->fresh()->status)->toBe('approved')
            ->and(Cache::has('graf:id'))->toBeFalse();
    });

    it('mengesahkan koreksi rezim pada baris yang sama tanpa menyentuh rezim lain teori itu', function () {
        imSeedGraph();
        $theory = Theory::where('slug', 'teori-a-uji')->sole();
        $other = Regime::create(['theory_id' => $theory->id, 'axis' => 'length_m', 'min_exp' => 3.5, 'max_exp' => 7, 'tested' => false]);
        $target = Regime::where('tested', true)->sole();
        imConfirm($this->admin, imPayload(['regimes' => [imRegimeRow('teori-a-uji', ['min_exp' => -4.25])]]));

        imApprove($this->curator, Proposal::sole())->assertRedirect('/kurasi/tinjauan');

        expect(Regime::count())->toBe(2)
            ->and($target->fresh()->min_exp)->toBe(-4.25)
            ->and($target->fresh()->max_exp)->toBe(3.5)
            ->and($target->fresh()->note)->toBe(['id' => 'Catatan rezim uji', 'en' => null])
            ->and($other->fresh()->only(['min_exp', 'max_exp', 'tested']))->toBe(['min_exp' => 3.5, 'max_exp' => 7.0, 'tested' => false])
            ->and(Revision::where('subject_type', 'theory')->where('subject_id', $theory->id)->value('proposal_id'))->toBe(Proposal::sole()->id);
    });

    it('tidak mengizinkan terverifikasi tanpa sumber saat mengesahkan rezim; dengan sumber, klaim rezim terverifikasi', function () {
        imSeedGraph();
        imConfirm($this->admin, imPayload(['regimes' => [imRegimeRow('teori-b-uji')]]));
        $before = imWrites();

        imApprove($this->curator, Proposal::sole(), 'verified')->assertSessionHasErrors('source_id');
        expect(imWrites())->toBe($before)->and(Proposal::sole()->status)->toBe('pending');

        $source = Source::create(['title' => 'Sumber rezim uji', 'kind' => 'other']);
        $this->actingAs($this->curator)->post('/kurasi/tinjauan/'.Proposal::sole()->id.'/sahkan', ['review_status' => 'verified', 'source_id' => $source->id])
            ->assertRedirect('/kurasi/tinjauan');
        $regime = Regime::where('theory_id', Theory::where('slug', 'teori-b-uji')->value('id'))->sole();
        expect($regime->claims()->sole()->only(['review_status', 'source_id']))->toBe(['review_status' => 'verified', 'source_id' => $source->id])
            ->and(Claim::where('subject_type', 'theory')->where('subject_id', $regime->theory_id)->exists())->toBeFalse();
    });

    it('menahan rezim untuk teori yang usulannya belum disahkan atau sudah dihapus, dan baris yang menjadi ambigu', function () {
        imSeedGraph();
        imConfirm($this->admin, imPayload([
            'theories' => [imTheoryRow('teori-baru-uji')],
            'regimes' => [imRegimeRow('teori-baru-uji'), imRegimeRow('teori-b-uji'), imRegimeRow('teori-a-uji', ['max_exp' => 8])],
        ]));
        [, $forNew, $forB, $forA] = Proposal::orderBy('id')->get()->all();
        $before = Regime::count();

        imApprove($this->curator, $forNew)->assertSessionHasErrors('payload');

        Theory::where('slug', 'teori-b-uji')->sole()->delete();
        imApprove($this->curator, $forB)->assertSessionHasErrors('payload');

        Regime::create(['theory_id' => Theory::where('slug', 'teori-a-uji')->value('id'), 'axis' => 'length_m', 'min_exp' => 5, 'max_exp' => 6, 'tested' => true]);
        imApprove($this->curator, $forA)->assertSessionHasErrors(['proposal' => __('admin.import_regime_ambiguous')]);

        expect(Regime::count())->toBe($before + 1)
            ->and(Proposal::whereIn('id', [$forNew->id, $forB->id, $forA->id])->pluck('status')->unique()->all())->toBe(['pending']);
    });

    it('menampilkan usulan rezim di antrean dan halaman tinjauan dengan banding per kolom', function () {
        imSeedGraph();
        imConfirm($this->admin, imPayload(['regimes' => [imRegimeRow('teori-a-uji', ['max_exp' => 4])]]));
        $proposal = Proposal::sole();

        $this->actingAs($this->curator)->get("/kurasi/tinjauan/{$proposal->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Curation/Review')
                ->where('proposal.kind', 'regime')
                ->where('proposal.action', 'update')
                ->where('proposal.name', 'teori-a-uji · length_m')
                ->where('canReview', true)
                ->where('diff', fn ($diff) => collect($diff)->pluck('changed', 'field')->all() === [
                    'theory' => false, 'axis' => false, 'min_exp' => false, 'max_exp' => true, 'tested' => false,
                ]));
    });

    it('memuat rezim saat isi awal diimpor ke basis data kosong, dicakup klaim teorinya', function () {
        $result = app(IntakeService::class)->seedImport(imPayload([
            'theories' => [imTheoryRow('teori-awal-uji')],
            'regimes' => [imRegimeRow('teori-awal-uji', ['fuzzy' => false])],
        ]));

        $regime = Regime::sole();
        expect($result['errors'])->toBe([])
            ->and($result['counts']['regimes'])->toBe(1)
            ->and($regime->theory->slug)->toBe('teori-awal-uji')
            ->and($regime->only(['min_exp', 'max_exp', 'tested', 'fuzzy']))->toBe(['min_exp' => -2.0, 'max_exp' => 3.5, 'tested' => true, 'fuzzy' => false])
            ->and($regime->claims()->sole()->only(['field', 'origin', 'review_status']))->toBe(['field' => '*', 'origin' => 'ai', 'review_status' => 'unverified']);
    });
});
