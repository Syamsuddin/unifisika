<?php

use App\Models\Branch;
use App\Models\Claim;
use App\Models\Experiment;
use App\Models\Person;
use App\Models\Regime;
use App\Models\Relation;
use App\Models\Revision;
use App\Models\Source;
use App\Models\Theory;
use App\Models\User;
use App\Models\Variable;
use Database\Seeders\BranchSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Testing\AssertableInertia as Assert;

// Isi uji sengaja netral (bukan fakta fisika): docs/20 melarang mengarang isi fisika di tes.
function theoryPayload(array $overrides = []): array
{
    return array_replace([
        'branch_id' => Branch::orderBy('id')->value('id'),
        'slug' => 'teori-uji',
        'name' => ['id' => 'Teori uji', 'en' => 'Test theory'],
        'summary' => ['id' => 'Ringkasan uji', 'en' => null],
        'problem' => ['id' => null, 'en' => null],
        'idea' => ['id' => 'Ide uji', 'en' => null],
        'postulates' => null,
        'gap' => null,
        'year_label' => 'abad uji 1234',
        'year_sort' => null,
        'category' => 'core',
        'pillar' => 'shared',
        'evidence_status' => 'established',
        'is_candidate' => false,
        'is_framework_root' => false,
        'map_col' => 3,
        'map_row' => 4,
        'review_status' => 'unverified',
        'source_id' => null,
        'variables' => [],
        'equations' => [],
        'regimes' => [],
        'people' => [],
    ], $overrides);
}

function makeTheory(string $slug): Theory
{
    return Theory::create([
        'branch_id' => Branch::orderBy('id')->value('id'),
        'slug' => $slug,
        'name' => ['id' => "Nama {$slug}"],
        'summary' => ['id' => "Ringkasan {$slug}"],
        'category' => 'classical',
    ]);
}

function makeVariable(string $slug): Variable
{
    return Variable::create([
        'slug' => $slug, 'symbol' => $slug, 'name' => ['id' => "Variabel {$slug}"],
        'unit' => 'satuan uji', 'dimension' => 'dimensi uji', 'kind' => 'quantity',
    ]);
}

function makePerson(string $slug): Person
{
    return Person::create(['slug' => $slug, 'name' => "Tokoh {$slug}"]);
}

function makeExperiment(string $slug): Experiment
{
    return Experiment::create(['slug' => $slug, 'name' => ['id' => "Eksperimen {$slug}"]]);
}

function personPayload(array $overrides = []): array
{
    return array_replace([
        'slug' => 'tokoh-uji', 'name' => 'Tokoh Uji', 'born_year' => 1001, 'died_year' => 1002, 'country' => 'Negeri uji',
        'bio' => ['id' => 'Bio uji', 'en' => null], 'review_status' => 'unverified', 'source_id' => null,
    ], $overrides);
}

function variablePayload(array $overrides = []): array
{
    return array_replace([
        'slug' => 'vu', 'symbol' => 'v', 'name' => ['id' => 'Variabel uji', 'en' => 'Test variable'], 'unit' => 'satuan uji',
        'dimension' => 'dimensi uji', 'value' => '', 'kind' => 'quantity', 'is_generic' => false, 'evolution' => ['id' => '', 'en' => ''],
        'review_status' => 'unverified', 'source_id' => null,
    ], $overrides);
}

function experimentPayload(array $overrides = []): array
{
    return array_replace([
        'slug' => 'eksperimen-uji', 'name' => ['id' => 'Eksperimen uji', 'en' => null], 'summary' => ['id' => 'Ringkasan uji', 'en' => null],
        'result' => null, 'precision' => null, 'year_label' => 'abad uji 1500', 'year_sort' => null, 'pillar' => 'gr',
        'map_col' => null, 'map_row' => null, 'review_status' => 'unverified', 'source_id' => null, 'theories' => [],
    ], $overrides);
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
    $this->admin = User::factory()->role('admin')->create();
});

describe('akses /admin (docs/05, docs/13 Feature akses)', function () {
    $routes = [
        'dasbor' => ['get', fn () => '/admin'],
        'teori: daftar' => ['get', fn () => '/admin/teori'],
        'teori: form baru' => ['get', fn () => '/admin/teori/buat'],
        'teori: simpan' => ['post', fn () => '/admin/teori'],
        'teori: form ubah' => ['get', fn () => '/admin/teori/'.makeTheory('akses-a')->id.'/ubah'],
        'teori: perbarui' => ['put', fn () => '/admin/teori/'.makeTheory('akses-b')->id],
        'teori: hapus' => ['delete', fn () => '/admin/teori/'.makeTheory('akses-c')->id],
        'relasi: tambah' => ['post', fn () => '/admin/teori/'.makeTheory('akses-d')->id.'/relasi'],
        'relasi: hapus' => ['delete', fn () => '/admin/relasi/'.Relation::create([
            'from_theory_id' => makeTheory('akses-e')->id, 'to_theory_id' => makeTheory('akses-f')->id, 'type' => 'inherits',
        ])->id],
        'tokoh: daftar' => ['get', fn () => '/admin/tokoh'],
        'tokoh: form baru' => ['get', fn () => '/admin/tokoh/buat'],
        'tokoh: simpan' => ['post', fn () => '/admin/tokoh'],
        'tokoh: form ubah' => ['get', fn () => '/admin/tokoh/'.makePerson('akses-tokoh-a')->id.'/ubah'],
        'tokoh: perbarui' => ['put', fn () => '/admin/tokoh/'.makePerson('akses-tokoh-b')->id],
        'tokoh: hapus' => ['delete', fn () => '/admin/tokoh/'.makePerson('akses-tokoh-c')->id],
        'variabel: daftar' => ['get', fn () => '/admin/variabel'],
        'variabel: form baru' => ['get', fn () => '/admin/variabel/buat'],
        'variabel: simpan' => ['post', fn () => '/admin/variabel'],
        'variabel: form ubah' => ['get', fn () => '/admin/variabel/'.makeVariable('akses-variabel-a')->id.'/ubah'],
        'variabel: perbarui' => ['put', fn () => '/admin/variabel/'.makeVariable('akses-variabel-b')->id],
        'variabel: hapus' => ['delete', fn () => '/admin/variabel/'.makeVariable('akses-variabel-c')->id],
        'eksperimen: daftar' => ['get', fn () => '/admin/eksperimen'],
        'eksperimen: form baru' => ['get', fn () => '/admin/eksperimen/buat'],
        'eksperimen: simpan' => ['post', fn () => '/admin/eksperimen'],
        'eksperimen: form ubah' => ['get', fn () => '/admin/eksperimen/'.makeExperiment('akses-eksperimen-a')->id.'/ubah'],
        'eksperimen: perbarui' => ['put', fn () => '/admin/eksperimen/'.makeExperiment('akses-eksperimen-b')->id],
        'eksperimen: hapus' => ['delete', fn () => '/admin/eksperimen/'.makeExperiment('akses-eksperimen-c')->id],
        'pengguna: daftar' => ['get', fn () => '/admin/pengguna'],
        'pengguna: ubah peran' => ['patch', fn () => '/admin/pengguna/'.User::factory()->create()->id.'/peran'],
    ];

    it('menolak kurator dan pengguna dengan 403', function (string $role, string $method, Closure $uri) {
        $this->actingAs(User::factory()->role($role)->create())
            ->{$method}($uri(), ['role' => 'admin'])
            ->assertForbidden();

        expect(Revision::count())->toBe(0);
    })->with(['user', 'curator'])->with($routes);

    it('mengarahkan tamu ke halaman masuk', function (string $method, Closure $uri) {
        $this->{$method}($uri())->assertRedirect('/masuk');
    })->with($routes);

    it('mengarahkan admin yang belum verifikasi email ke halaman verifikasi', function () {
        $this->actingAs(User::factory()->role('admin')->unverified()->create())
            ->get('/admin')->assertRedirect('/email/verifikasi');
    });

    it('menampilkan menu Admin hanya untuk admin', function () {
        $this->actingAs($this->admin)->get('/admin')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Dashboard')->where('auth.user.role', 'admin'));
    });
});

describe('dasbor (docs/15)', function () {
    it('menampilkan simpul per rumpun, status klaim per locale, dan indikator kelengkapan', function () {
        $this->artisan('unifisika:seed-import', ['path' => 'database/seed/peta-awal.json'])->assertSuccessful();

        $this->actingAs($this->admin)->get('/admin')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->has('stats.branches', Branch::count())
                ->where('stats.experiments', 23)
                ->where('stats.problems', 2)
                ->where('stats.claims.0.locale', null)
                ->where('stats.claims.0.statuses.unverified', 1)
                ->where('stats.claims.0.statuses.verified', 0)
                ->where('completeness.verification', 0)
                ->where('completeness.criteria_recorded', null)
                ->where('pendingProposals', null)
                ->where('lastBatch', null)
                ->where('stats.branches', fn ($branches) => collect($branches)->sum('theories') === 62));
    });

    it('menghitung keterhubungan dari limit_of dan is_framework_root', function () {
        $a = makeTheory('teori-a');
        $b = makeTheory('teori-b');
        makeTheory('teori-c');
        Relation::create(['from_theory_id' => $a->id, 'to_theory_id' => $b->id, 'type' => 'limit_of']);
        $a->update(['is_framework_root' => true]);

        $this->actingAs($this->admin)->get('/admin')
            ->assertInertia(fn (Assert $page) => $page
                ->where('completeness.connectedness', round(2 / 3, 4))
                ->where('completeness.branch_coverage', round(1 / Branch::where('weight', '>', 0)->count(), 4)));
    });
});

describe('teori: daftar dan form', function () {
    it('mendaftar teori dengan cari dan saring rumpun', function () {
        makeTheory('alfa-uji');
        makeTheory('beta-uji');

        $this->actingAs($this->admin)->get('/admin/teori?cari=alfa')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Theories')
                ->has('theories.data', 1)
                ->where('theories.data.0.slug', 'alfa-uji')
                ->where('theories.data.0.review_status', 'unverified'));

        $other = Branch::orderByDesc('id')->value('id');
        $this->actingAs($this->admin)->get("/admin/teori?rumpun={$other}")
            ->assertInertia(fn (Assert $page) => $page->has('theories.data', 0));
    });

    it('membuka form ubah berisi isi tab dan relasi keluar', function () {
        $from = makeTheory('asal-uji');
        $to = makeTheory('tujuan-uji');
        Relation::create(['from_theory_id' => $from->id, 'to_theory_id' => $to->id, 'type' => 'inherits']);

        $this->actingAs($this->admin)->get("/admin/teori/{$from->id}/ubah")->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/TheoryForm')
                ->where('theory.slug', 'asal-uji')
                ->where('theory.name.id', 'Nama asal-uji')
                ->has('theory.variables', 0)
                ->where('relations.0.to.slug', 'tujuan-uji')
                ->has('branches')
                ->has('sourceOptions'));
    });
});

describe('teori: tulis lewat ReviewService', function () {
    it('membuat teori beserta tab variabel, persamaan, rezim, tokoh; klaim origin=admin dan satu revisi', function () {
        $var = makeVariable('vu');
        $person = Person::create(['slug' => 'tokoh-uji', 'name' => 'Tokoh Uji']);

        $this->actingAs($this->admin)->post('/admin/teori', theoryPayload([
            'variables' => [['variable_id' => $var->id, 'note' => ['id' => 'peran uji', 'en' => null], 'sort_order' => 0]],
            'equations' => [['name' => ['id' => 'Persamaan uji', 'en' => null], 'latex' => 'x + y', 'note' => null, 'sort_order' => 0]],
            'regimes' => [['axis' => 'length_m', 'min_exp' => -2, 'max_exp' => 5.5, 'tested' => true, 'fuzzy' => false, 'note' => null, 'review_status' => 'sourced', 'source_id' => null]],
            'people' => [['person_id' => $person->id, 'role' => 'founder', 'sort_order' => 0]],
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $theory = Theory::where('slug', 'teori-uji')->firstOrFail();
        expect($theory->year_sort)->toBe(1234)
            ->and($theory->problem)->toBeNull()
            ->and($theory->variables->pluck('slug')->all())->toBe(['vu'])
            ->and($theory->equations->pluck('latex')->all())->toBe(['x + y'])
            ->and($theory->regimes->first()->only(['axis', 'min_exp', 'max_exp', 'tested', 'fuzzy']))
            ->toBe(['axis' => 'length_m', 'min_exp' => -2.0, 'max_exp' => 5.5, 'tested' => true, 'fuzzy' => false])
            ->and($theory->people->first()->pivot->role)->toBe('founder');

        $claim = $theory->claims()->sole();
        expect($claim->only(['field', 'locale', 'origin', 'review_status', 'reviewed_by']))
            ->toBe(['field' => '*', 'locale' => null, 'origin' => 'admin', 'review_status' => 'unverified', 'reviewed_by' => $this->admin->id]);

        $revision = Revision::where('subject_type', 'theory')->where('subject_id', $theory->id)->sole();
        expect($revision->before)->toBeNull()
            ->and($revision->user_id)->toBe($this->admin->id)
            ->and($revision->after['slug'])->toBe('teori-uji')
            ->and($revision->after['equations'][0]['latex'])->toBe('x + y')
            ->and($revision->after['claim']['origin'])->toBe('admin')
            ->and($revision->after['regimes'][0]['claim'])->toEqual(['origin' => 'admin', 'review_status' => 'sourced', 'source_id' => null])
            ->and($theory->regimes->first()->claims()->sole()->only(['field', 'origin', 'review_status', 'reviewed_by']))
            ->toBe(['field' => '*', 'origin' => 'admin', 'review_status' => 'sourced', 'reviewed_by' => $this->admin->id]);
    });

    it('memperbarui teori: revisi menyimpan sebelum dan sesudah; persamaan diganti isi form; graf ikut berubah', function () {
        $this->actingAs($this->admin)->post('/admin/teori', theoryPayload([
            'equations' => [['latex' => 'a', 'name' => null, 'note' => null]],
        ]));
        $theory = Theory::where('slug', 'teori-uji')->firstOrFail();
        $this->getJson('/graf.json')->assertJsonPath('nodes.0.name', 'Teori uji');

        $this->actingAs($this->admin)->put("/admin/teori/{$theory->id}", theoryPayload([
            'name' => ['id' => 'Teori uji diubah', 'en' => null],
            'equations' => [['latex' => 'b', 'name' => null, 'note' => null], ['latex' => 'c', 'name' => null, 'note' => null]],
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $revision = Revision::where('subject_id', $theory->id)->latest('id')->first();
        expect(Revision::where('subject_id', $theory->id)->count())->toBe(2)
            ->and($revision->before['name']['id'])->toBe('Teori uji')
            ->and($revision->after['name']['id'])->toBe('Teori uji diubah')
            ->and($theory->equations()->pluck('latex')->all())->toBe(['b', 'c'])
            ->and($theory->claims()->count())->toBe(1);
        $this->getJson('/graf.json')->assertJsonPath('nodes.0.name', 'Teori uji diubah');
    });

    it('menolak kandidat yang tidak spekulatif (docs/07 aturan #3)', function () {
        $this->actingAs($this->admin)->postJson('/admin/teori', theoryPayload(['is_candidate' => true]))
            ->assertUnprocessable()->assertJsonValidationErrors('evidence_status');

        expect(Theory::count())->toBe(0);
    });

    it('menolak slug ganda dan kolom dwibahasa wajib tanpa teks id', function () {
        makeTheory('teori-uji');

        $this->actingAs($this->admin)->postJson('/admin/teori', theoryPayload(['summary' => ['id' => '', 'en' => 'only en']]))
            ->assertUnprocessable()->assertJsonValidationErrors(['slug', 'summary.id']);
    });

    it('menghapus teori secara lunak: relasi tetap ada, revisi after=null, simpul hilang dari graf', function () {
        $theory = makeTheory('hapus-uji');
        $other = makeTheory('lain-uji');
        Relation::create(['from_theory_id' => $theory->id, 'to_theory_id' => $other->id, 'type' => 'inherits']);

        $this->actingAs($this->admin)->delete("/admin/teori/{$theory->id}")->assertRedirect('/admin/teori');

        expect(Theory::withTrashed()->find($theory->id)->trashed())->toBeTrue()
            ->and(Relation::count())->toBe(1)
            ->and(Revision::where('subject_id', $theory->id)->sole()->after)->toBeNull();
        $nodes = collect($this->getJson('/graf.json')->json('nodes'))->pluck('id');
        expect($nodes)->not->toContain('t:hapus-uji')->toContain('t:lain-uji');
    });
});

describe('relasi', function () {
    beforeEach(function () {
        $this->from = makeTheory('relasi-asal');
        $this->to = makeTheory('relasi-tujuan');
    });

    it('menambah relasi dengan klaim dan revisi, lalu menghapusnya', function () {
        $this->actingAs($this->admin)->post("/admin/teori/{$this->from->id}/relasi", [
            'to_theory_id' => $this->to->id, 'type' => 'inherits', 'label' => ['id' => 'label uji', 'en' => null],
            'review_status' => 'sourced', 'source_id' => null,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $relation = Relation::sole();
        expect($relation->claims()->sole()->review_status)->toBe('sourced')
            ->and(Revision::where('subject_type', 'relation')->sole()->before)->toBeNull();

        $this->actingAs($this->admin)->delete("/admin/relasi/{$relation->id}")->assertRedirect();

        expect(Relation::count())->toBe(0)
            ->and(Claim::where('subject_type', 'relation')->count())->toBe(0)
            ->and(Revision::where('subject_type', 'relation')->latest('id')->first()->after)->toBeNull();
    });

    it('menegakkan aturan basis, relasi ke diri sendiri, dan relasi ganda', function (Closure $input, string $error) {
        Relation::create(['from_theory_id' => $this->from->id, 'to_theory_id' => $this->to->id, 'type' => 'unifies']);

        $this->actingAs($this->admin)->postJson("/admin/teori/{$this->from->id}/relasi", [
            'to_theory_id' => $this->to->id, 'type' => 'limit_of', 'basis' => null, 'review_status' => 'unverified', 'source_id' => null,
            ...$input($this->from),
        ])->assertUnprocessable()->assertJsonValidationErrors($error);

        expect(Relation::count())->toBe(1);
    })->with([
        'basis selain limit_of' => [fn () => ['type' => 'inherits', 'basis' => 'author_claim'], 'basis'],
        'basis kuat tanpa verified' => [fn () => ['basis' => 'experimental'], 'review_status'],
        'ke diri sendiri' => [fn (Theory $from) => ['to_theory_id' => $from->id], 'to_theory_id'],
        'relasi ganda' => [fn () => ['type' => 'unifies'], 'to_theory_id'],
    ]);

    it('menerima basis kuat bila klaimnya verified dan bersumber', function () {
        $source = Source::create(['title' => 'Sumber uji', 'kind' => 'other']);

        $this->actingAs($this->admin)->post("/admin/teori/{$this->from->id}/relasi", [
            'to_theory_id' => $this->to->id, 'type' => 'limit_of', 'basis' => 'independent',
            'review_status' => 'verified', 'source_id' => $source->id,
        ])->assertSessionHasNoErrors();

        expect(Relation::sole()->basis)->toBe('independent')
            ->and(Relation::sole()->claims()->sole()->only(['review_status', 'source_id']))
            ->toBe(['review_status' => 'verified', 'source_id' => $source->id]);
    });
});

describe('pengguna dan peran', function () {
    it('mengubah peran pengguna dan mencatat log tanpa email (docs/15)', function () {
        $target = User::factory()->create();
        Log::spy();

        $this->actingAs($this->admin)->patch("/admin/pengguna/{$target->id}/peran", ['role' => 'curator'])
            ->assertRedirect()->assertSessionHasNoErrors();

        expect($target->fresh()->role)->toBe('curator');
        Log::shouldHaveReceived('info')->with('role_changed', [
            'user_id' => $target->id, 'actor_id' => $this->admin->id, 'from' => 'user', 'to' => 'curator',
        ])->once();
    });

    it('menolak admin mengubah perannya sendiri dan peran tak dikenal', function () {
        $this->actingAs($this->admin)->patchJson("/admin/pengguna/{$this->admin->id}/peran", ['role' => 'user'])
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->actingAs($this->admin)->patchJson('/admin/pengguna/'.User::factory()->create()->id.'/peran', ['role' => 'owner'])
            ->assertUnprocessable()->assertJsonValidationErrors('role');

        expect($this->admin->fresh()->role)->toBe('admin');
    });

    it('mendaftar pengguna dengan penanda akun sendiri', function () {
        $this->actingAs($this->admin)->get('/admin/pengguna')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users')
                ->has('users.data', 1)
                ->where('users.data.0.is_self', true));
    });
});

describe('tokoh, variabel, eksperimen: daftar dan form', function () {
    it('mendaftar tokoh dengan cari, jumlah teori, dan status tinjauan', function () {
        $person = makePerson('alfa-tokoh');
        makePerson('beta-tokoh');
        makeTheory('teori-a')->people()->attach($person->id, ['role' => 'founder']);

        $this->actingAs($this->admin)->get('/admin/tokoh?cari=alfa')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/People')
                ->has('people.data', 1)
                ->where('people.data.0.slug', 'alfa-tokoh')
                ->where('people.data.0.theories_count', 1)
                ->where('people.data.0.review_status', 'unverified'));
    });

    it('mendaftar variabel dengan saringan jenis; slug peka huruf besar-kecil', function () {
        makeVariable('G');
        makeVariable('g');
        Variable::where('slug', 'g')->update(['kind' => 'constant']);

        $this->actingAs($this->admin)->get('/admin/variabel?jenis=constant')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Variables')
                ->has('variables.data', 1)
                ->where('variables.data.0.slug', 'g')
                ->where('filters.jenis', 'constant'));
        $this->actingAs($this->admin)->getJson('/admin/variabel?jenis=bukan-jenis')->assertUnprocessable();
    });

    it('mendaftar eksperimen dengan saringan pilar', function () {
        makeExperiment('eks-a');
        Experiment::create(['slug' => 'eks-b', 'name' => ['id' => 'Eksperimen b'], 'pillar' => 'qm']);

        $this->actingAs($this->admin)->get('/admin/eksperimen?pilar=qm')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Experiments')
                ->has('experiments.data', 1)
                ->where('experiments.data.0.slug', 'eks-b'));
    });

    it('membuka form baru dan form ubah ketiganya', function () {
        $experiment = makeExperiment('eks-ubah');
        $theory = makeTheory('teori-tertaut');
        DB::table('experiment_theory')->insert(['experiment_id' => $experiment->id, 'theory_id' => $theory->id, 'outcome' => 'tests']);
        $theory->delete();

        $this->actingAs($this->admin)->get('/admin/tokoh/buat')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/PersonForm')->where('person', null)->has('sourceOptions'));
        $this->actingAs($this->admin)->get('/admin/variabel/'.makeVariable('vx')->id.'/ubah')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/VariableForm')->where('variable.slug', 'vx'));
        $this->actingAs($this->admin)->get("/admin/eksperimen/{$experiment->id}/ubah")->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ExperimentForm')
                ->where('experiment.theories.0.theory_id', $theory->id)
                ->where('theoryOptions.0.value', $theory->id)
                ->where('theoryOptions.0.deleted', true));
    });
});

describe('tokoh, variabel, eksperimen: tulis lewat ReviewService', function () {
    it('membuat tokoh: klaim origin=admin dan satu revisi; bio en kosong disimpan', function () {
        $this->actingAs($this->admin)->post('/admin/tokoh', personPayload())
            ->assertRedirect()->assertSessionHasNoErrors();

        $person = Person::where('slug', 'tokoh-uji')->sole();
        expect($person->only(['name', 'born_year', 'died_year', 'country']))
            ->toBe(['name' => 'Tokoh Uji', 'born_year' => 1001, 'died_year' => 1002, 'country' => 'Negeri uji'])
            ->and($person->claims()->sole()->only(['field', 'origin', 'review_status', 'reviewed_by']))
            ->toBe(['field' => '*', 'origin' => 'admin', 'review_status' => 'unverified', 'reviewed_by' => $this->admin->id]);
        $revision = Revision::where('subject_type', 'person')->where('subject_id', $person->id)->sole();
        expect($revision->before)->toBeNull()->and($revision->after['slug'])->toBe('tokoh-uji')->and($revision->after['theories'])->toBe([]);
    });

    it('memperbarui tokoh tanpa menyentuh foto; revisi menyimpan sebelum dan sesudah', function () {
        $this->actingAs($this->admin)->post('/admin/tokoh', personPayload());
        $person = Person::where('slug', 'tokoh-uji')->sole();
        $mediaId = DB::table('media')->insertGetId([
            'path' => 'uji.png', 'mime' => 'image/png', 'license' => 'lisensi uji', 'attribution' => 'atribusi uji',
            'source_url' => 'https://example.org/uji.png', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $person->update(['photo_media_id' => $mediaId]);

        $this->actingAs($this->admin)->put("/admin/tokoh/{$person->id}", personPayload(['name' => 'Tokoh Uji Diubah', 'bio' => null]))
            ->assertRedirect()->assertSessionHasNoErrors();

        $person->refresh();
        $revision = Revision::where('subject_type', 'person')->latest('id')->first();
        expect($person->name)->toBe('Tokoh Uji Diubah')->and($person->bio)->toBeNull()->and($person->photo_media_id)->toBe($mediaId)
            ->and($revision->before['name'])->toBe('Tokoh Uji')->and($revision->after['name'])->toBe('Tokoh Uji Diubah')
            ->and($person->claims()->count())->toBe(1);
    });

    it('menghapus tokoh: pivot teori ikut terhapus, isinya tersimpan di revisi, teori tetap ada', function () {
        $person = makePerson('hapus-tokoh');
        $theory = makeTheory('teori-tokoh');
        $theory->people()->attach($person->id, ['role' => 'critic', 'sort_order' => 2]);

        $this->actingAs($this->admin)->delete("/admin/tokoh/{$person->id}")->assertRedirect('/admin/tokoh');

        $revision = Revision::where('subject_type', 'person')->where('subject_id', $person->id)->sole();
        expect(Person::find($person->id))->toBeNull()
            ->and(DB::table('theory_person')->count())->toBe(0)
            ->and(Theory::find($theory->id))->not->toBeNull()
            ->and($revision->after)->toBeNull()
            ->and($revision->before['theories'])->toEqual([['theory_id' => $theory->id, 'role' => 'critic', 'sort_order' => 2]]);
    });

    it('membuat variabel; nilai kosong jadi NULL; slug beda huruf besar-kecil diterima, slug sama ditolak', function () {
        makeVariable('G');

        $this->actingAs($this->admin)->post('/admin/variabel', variablePayload(['slug' => 'g']))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->postJson('/admin/variabel', variablePayload(['slug' => 'G']))
            ->assertUnprocessable()->assertJsonValidationErrors('slug');

        $variable = Variable::where('slug', 'g')->sole();
        expect($variable->value)->toBeNull()->and($variable->evolution)->toBeNull()
            ->and($variable->claims()->sole()->origin)->toBe('admin')
            ->and(Revision::where('subject_type', 'variable')->where('subject_id', $variable->id)->count())->toBe(1);
    });

    it('memperbarui variabel dan graf ikut berubah', function () {
        $variable = makeVariable('vu');
        $theory = makeTheory('teori-var');
        $theory->variables()->attach($variable->id, ['sort_order' => 0]);
        $this->getJson('/graf.json')->assertOk();

        $this->actingAs($this->admin)->put("/admin/variabel/{$variable->id}", variablePayload(['symbol' => 'w', 'kind' => 'constant', 'value' => 'nilai uji']))
            ->assertRedirect()->assertSessionHasNoErrors();

        expect($variable->fresh()->only(['symbol', 'kind', 'value']))->toBe(['symbol' => 'w', 'kind' => 'constant', 'value' => 'nilai uji']);
        $graphVariable = collect($this->getJson('/graf.json')->json('variables'))->firstWhere('slug', 'vu');
        expect($graphVariable['symbol'])->toBe('w');
    });

    it('menghapus variabel: dilepas dari teori, pemakaian tersimpan di revisi', function () {
        $variable = makeVariable('vh');
        $theory = makeTheory('teori-vh');
        $theory->variables()->attach($variable->id, ['note' => json_encode(['id' => 'peran uji']), 'sort_order' => 1]);

        $this->actingAs($this->admin)->delete("/admin/variabel/{$variable->id}")->assertRedirect('/admin/variabel');

        expect(Variable::find($variable->id))->toBeNull()
            ->and($theory->variables()->count())->toBe(0)
            ->and(Revision::where('subject_type', 'variable')->sole()->before['theories'])
            ->toEqual([['theory_id' => $theory->id, 'note' => ['id' => 'peran uji'], 'sort_order' => 1]]);
    });

    it('membuat eksperimen dengan tautan teori; tahun urut diturunkan; simpul muncul di graf', function () {
        $theory = makeTheory('teori-eks');

        $this->actingAs($this->admin)->post('/admin/eksperimen', experimentPayload([
            'theories' => [
                ['theory_id' => $theory->id, 'outcome' => 'tests', 'label' => ['id' => 'label uji', 'en' => null]],
                ['theory_id' => $theory->id, 'outcome' => 'motivates', 'label' => null],
            ],
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $experiment = Experiment::where('slug', 'eksperimen-uji')->sole();
        expect($experiment->year_sort)->toBe(1500)
            ->and($experiment->theories()->pluck('outcome')->sort()->values()->all())->toBe(['motivates', 'tests'])
            ->and(Revision::where('subject_type', 'experiment')->sole()->after['theories'])->toHaveCount(2);
        $nodes = collect($this->getJson('/graf.json')->json('nodes'))->pluck('id');
        expect($nodes)->toContain('e:eksperimen-uji');
    });

    it('memperbarui eksperimen: tautan diganti isi form', function () {
        $a = makeTheory('teori-a');
        $b = makeTheory('teori-b');
        $this->actingAs($this->admin)->post('/admin/eksperimen', experimentPayload([
            'theories' => [['theory_id' => $a->id, 'outcome' => 'tests', 'label' => null]],
        ]));
        $experiment = Experiment::where('slug', 'eksperimen-uji')->sole();

        $this->actingAs($this->admin)->put("/admin/eksperimen/{$experiment->id}", experimentPayload([
            'theories' => [['theory_id' => $b->id, 'outcome' => 'refutes', 'label' => null]],
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $revision = Revision::where('subject_type', 'experiment')->latest('id')->first();
        expect(DB::table('experiment_theory')->get(['theory_id', 'outcome'])->map(fn ($r) => (array) $r)->all())
            ->toBe([['theory_id' => $b->id, 'outcome' => 'refutes']])
            ->and($revision->before['theories'][0]['theory_id'])->toBe($a->id)
            ->and($revision->after['theories'][0]['theory_id'])->toBe($b->id);
    });

    it('menolak tautan ganda (teori + hasil sama) tanpa menulis apa pun', function () {
        $theory = makeTheory('teori-ganda');
        $link = ['theory_id' => $theory->id, 'outcome' => 'tests', 'label' => null];

        $this->actingAs($this->admin)->postJson('/admin/eksperimen', experimentPayload(['theories' => [$link, $link]]))
            ->assertUnprocessable()->assertJsonValidationErrors('theories');

        expect(Experiment::count())->toBe(0)->and(Revision::count())->toBe(0);
    });

    it('menghapus eksperimen: tautan dan klaim terhapus, simpul hilang dari graf', function () {
        $experiment = makeExperiment('eks-hapus');
        $theory = makeTheory('teori-eh');
        DB::table('experiment_theory')->insert(['experiment_id' => $experiment->id, 'theory_id' => $theory->id, 'outcome' => 'tests']);
        Claim::create(['subject_type' => 'experiment', 'subject_id' => $experiment->id, 'field' => '*', 'origin' => 'web']);

        $this->actingAs($this->admin)->delete("/admin/eksperimen/{$experiment->id}")->assertRedirect('/admin/eksperimen');

        expect(Experiment::count())->toBe(0)
            ->and(DB::table('experiment_theory')->count())->toBe(0)
            ->and(Claim::where('subject_type', 'experiment')->count())->toBe(0)
            ->and(Revision::where('subject_type', 'experiment')->sole()->before['claim']['origin'])->toBe('web');
        expect(collect($this->getJson('/graf.json')->json('nodes'))->pluck('id'))->not->toContain('e:eks-hapus');
    });

    it('menolak verified tanpa sumber dan menerima verified bersumber (docs/07 #1)', function (string $uri, Closure $payload, string $type) {
        $this->actingAs($this->admin)->postJson($uri, $payload(['review_status' => 'verified', 'source_id' => null]))
            ->assertUnprocessable()->assertJsonValidationErrors('source_id');
        expect(Revision::count())->toBe(0);

        $source = Source::create(['title' => 'Sumber uji', 'kind' => 'other']);
        $this->actingAs($this->admin)->post($uri, $payload(['review_status' => 'verified', 'source_id' => $source->id]))
            ->assertSessionHasNoErrors();
        expect(Claim::where('subject_type', $type)->sole()->only(['review_status', 'source_id']))
            ->toBe(['review_status' => 'verified', 'source_id' => $source->id]);
    })->with([
        'tokoh' => ['/admin/tokoh', fn (array $o) => personPayload($o), 'person'],
        'variabel' => ['/admin/variabel', fn (array $o) => variablePayload($o), 'variable'],
        'eksperimen' => ['/admin/eksperimen', fn (array $o) => experimentPayload($o), 'experiment'],
    ]);

    it('menolak kolom dwibahasa wajib tanpa teks id dan enum tak dikenal', function () {
        $this->actingAs($this->admin)->postJson('/admin/variabel', variablePayload(['name' => ['id' => '', 'en' => 'only en'], 'kind' => 'bukan']))
            ->assertUnprocessable()->assertJsonValidationErrors(['name.id', 'kind']);
        $this->actingAs($this->admin)->postJson('/admin/eksperimen', experimentPayload(['pillar' => 'bukan', 'theories' => [['theory_id' => 999999, 'outcome' => 'bukan']]]))
            ->assertUnprocessable()->assertJsonValidationErrors(['pillar', 'theories.0.theory_id', 'theories.0.outcome']);
        $this->actingAs($this->admin)->postJson('/admin/tokoh', personPayload(['name' => '']))
            ->assertUnprocessable()->assertJsonValidationErrors('name');
    });
});

// F-10: status tinjauan per rezim (Mode Pembaruan 2026-12-12). Bilangan sintetis, bukan wilayah berlaku teori mana pun.
describe('teori: status tinjauan per rezim di form admin', function () {
    function regimeFormRow(array $overrides = []): array
    {
        return ['axis' => 'length_m', 'min_exp' => -1, 'max_exp' => 2, 'tested' => true, 'fuzzy' => true, 'note' => null,
            'review_status' => 'unverified', 'source_id' => null, ...$overrides];
    }

    /** Rezim dengan klaim yang tidak berasal dari admin, untuk melihat apakah form menimpanya. */
    function aiRegime(Theory $theory, array $attributes): Regime
    {
        $regime = $theory->regimes()->create($attributes);
        Claim::create(['subject_type' => 'regime', 'subject_id' => $regime->id, 'field' => '*', 'locale' => null, 'origin' => 'ai']);

        return $regime;
    }

    it('mempertahankan klaim rezim yang tidak berubah, menulis ulang yang berubah, membuat yang baru, dan menghapus yang dibuang', function () {
        $theory = makeTheory('teori-rezim-uji');
        $source = Source::create(['title' => 'Sumber rezim uji', 'kind' => 'other']);
        $keep = aiRegime($theory, ['axis' => 'length_m', 'min_exp' => -1, 'max_exp' => 2, 'tested' => true]);
        $change = aiRegime($theory, ['axis' => 'energy_ev', 'min_exp' => 0, 'max_exp' => 1, 'tested' => false]);
        $drop = aiRegime($theory, ['axis' => 'speed_c', 'min_exp' => -3, 'max_exp' => 0, 'tested' => true]);
        $dropClaim = $drop->claims()->sole()->id;

        $this->actingAs($this->admin)->put("/admin/teori/{$theory->id}", theoryPayload([
            'slug' => 'teori-rezim-uji',
            'regimes' => [
                regimeFormRow(['id' => $keep->id]),
                regimeFormRow(['id' => $change->id, 'axis' => 'energy_ev', 'min_exp' => 0, 'max_exp' => 1, 'tested' => false, 'review_status' => 'verified', 'source_id' => $source->id]),
                regimeFormRow(['axis' => 'gravity_phi', 'min_exp' => -9, 'max_exp' => -5, 'review_status' => 'sourced']),
            ],
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $regimes = $theory->regimes()->with('claims')->orderBy('id')->get();
        expect($regimes->pluck('id')->take(2)->all())->toBe([$keep->id, $change->id])
            ->and($regimes)->toHaveCount(3)
            ->and($keep->claims()->sole()->only(['origin', 'review_status']))->toBe(['origin' => 'ai', 'review_status' => 'unverified'])
            ->and($change->claims()->sole()->only(['origin', 'review_status', 'source_id', 'reviewed_by']))
            ->toBe(['origin' => 'admin', 'review_status' => 'verified', 'source_id' => $source->id, 'reviewed_by' => $this->admin->id])
            ->and($regimes[2]->reviewStatus())->toBe('sourced')
            ->and(Regime::whereKey($drop->id)->exists())->toBeFalse()
            ->and(Claim::whereKey($dropClaim)->exists())->toBeFalse();
    });

    it('menulis ulang klaim rezim bila isinya diubah admin walau statusnya sama', function () {
        $theory = makeTheory('teori-rezim-uji');
        $regime = aiRegime($theory, ['axis' => 'length_m', 'min_exp' => -1, 'max_exp' => 2, 'tested' => true]);

        $this->actingAs($this->admin)->put("/admin/teori/{$theory->id}", theoryPayload([
            'slug' => 'teori-rezim-uji',
            'regimes' => [regimeFormRow(['id' => $regime->id, 'max_exp' => 3])],
        ]))->assertSessionHasNoErrors();

        expect($regime->fresh()->max_exp)->toBe(3.0)
            ->and($regime->claims()->sole()->only(['origin', 'review_status']))->toBe(['origin' => 'admin', 'review_status' => 'unverified']);
    });

    it('menolak rezim terverifikasi tanpa sumber, status kosong, dan id rezim milik teori lain', function () {
        $theory = makeTheory('teori-rezim-uji');
        $other = aiRegime(makeTheory('teori-lain-uji'), ['axis' => 'length_m', 'min_exp' => 0, 'max_exp' => 1, 'tested' => true]);
        $put = fn (array $row) => $this->actingAs($this->admin)->put("/admin/teori/{$theory->id}", theoryPayload(['slug' => 'teori-rezim-uji', 'regimes' => [$row]]));

        $put(regimeFormRow(['review_status' => 'verified']))->assertSessionHasErrors(['regimes.0.source_id' => __('admin.verified_requires_source')]);
        $put(regimeFormRow(['review_status' => null]))->assertSessionHasErrors('regimes.0.review_status');
        $put(regimeFormRow(['id' => $other->id]))->assertSessionHasErrors('regimes.0.id');

        expect($theory->regimes()->count())->toBe(0)
            ->and($other->fresh()->theory_id)->not->toBe($theory->id);
    });

    it('menolak id rezim saat membuat teori baru', function () {
        $other = aiRegime(makeTheory('teori-lain-uji'), ['axis' => 'length_m', 'min_exp' => 0, 'max_exp' => 1, 'tested' => true]);

        $this->actingAs($this->admin)->post('/admin/teori', theoryPayload(['regimes' => [regimeFormRow(['id' => $other->id])]]))
            ->assertSessionHasErrors('regimes.0.id');
        expect(Theory::where('slug', 'teori-uji')->exists())->toBeFalse();
    });

    it('form edit membawa id dan klaim tiap rezim', function () {
        $theory = makeTheory('teori-rezim-uji');
        $regime = aiRegime($theory, ['axis' => 'length_m', 'min_exp' => -1, 'max_exp' => 2, 'tested' => true]);

        $this->actingAs($this->admin)->get("/admin/teori/{$theory->id}/ubah")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/TheoryForm')
                ->where('theory.regimes.0.id', $regime->id)
                ->where('theory.regimes.0.claim.review_status', 'unverified')
                ->where('theory.regimes.0.claim.origin', 'ai'));
    });
});
