<?php

use App\Models\Branch;
use App\Models\Claim;
use App\Models\Person;
use App\Models\Relation;
use App\Models\Revision;
use App\Models\Source;
use App\Models\Theory;
use App\Models\User;
use App\Models\Variable;
use Database\Seeders\BranchSeeder;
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
            'regimes' => [['axis' => 'length_m', 'min_exp' => -2, 'max_exp' => 5.5, 'tested' => true, 'fuzzy' => false, 'note' => null]],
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
            ->and($revision->after['claim']['origin'])->toBe('admin');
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
