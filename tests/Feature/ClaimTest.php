<?php

use App\Models\Claim;
use App\Models\Experiment;
use App\Models\Person;
use App\Models\Relation;
use App\Models\Revision;
use App\Models\Source;
use App\Models\Theory;
use App\Models\User;
use App\Services\GraphService;
use App\Services\ReviewService;
use Database\Seeders\BranchSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(BranchSeeder::class);
    $this->artisan('unifisika:seed-import', ['path' => 'database/seed/peta-awal.json'])->assertSuccessful();
});

it('menampilkan seed sebagai unverified pada setiap simpul, tepi relasi, dan variabel di graf', function () {
    $graph = $this->getJson('/graf.json')->assertOk()->json();

    expect(collect($graph['nodes'])->pluck('review_status')->unique()->all())->toBe(['unverified'])
        ->and(collect($graph['edges'])->where('kind', 'relation')->pluck('review_status')->unique()->all())->toBe(['unverified'])
        ->and(collect($graph['variables'])->pluck('review_status')->unique()->all())->toBe(['unverified']);
});

it('memberi lencana status tinjauan untuk setiap isian kartu; seed tampil unverified', function () {
    $theory = Theory::orderBy('id')->first();

    $review = $this->getJson("/teori/{$theory->slug}")->assertOk()->json('review');

    expect(array_keys($review))->toBe(['*', ...GraphService::REVIEWED_FIELDS])
        ->and(array_unique(array_values($review)))->toBe(['unverified']);
});

it('memakai klaim per kolom (locale aktif lebih dulu) di atas klaim seluruh baris, beserta sumbernya', function () {
    $theory = Theory::orderBy('id')->first();
    $source = Source::create(['title' => 'Sumber uji', 'url' => 'https://example.org/uji', 'kind' => 'web']);

    $verified = new Claim(['field' => 'summary', 'locale' => 'id', 'origin' => 'admin', 'source_id' => $source->id]);
    $verified->review_status = 'verified';
    $theory->claims()->save($verified);

    $sourced = new Claim(['field' => 'idea', 'locale' => null, 'origin' => 'web']);
    $sourced->review_status = 'sourced';
    $theory->claims()->save($sourced);

    $detail = $this->getJson("/teori/{$theory->slug}")->assertOk()->json();

    expect($detail['review']['summary'])->toBe('verified')
        ->and($detail['review']['idea'])->toBe('sourced')
        ->and($detail['review']['gap'])->toBe('unverified')
        ->and($detail['review']['*'])->toBe('unverified')
        ->and($detail['sources'])->toBe([[
            'title' => 'Sumber uji', 'authors' => null, 'year' => null, 'url' => 'https://example.org/uji', 'kind' => 'web',
        ]]);

    // Klaim id tidak berlaku untuk locale en: isian itu jatuh ke klaim seluruh baris.
    $en = $this->withSession(['locale' => 'en'])->getJson("/teori/{$theory->slug}")->json('review');
    expect($en['summary'])->toBe('unverified')->and($en['idea'])->toBe('sourced');
});

it('memperbarui status tinjauan simpul di graf setelah klaim seluruh baris berubah', function () {
    $theory = Theory::orderBy('id')->first();
    $this->getJson('/graf.json')->assertOk();

    $claim = $theory->claims()->where('field', Claim::WHOLE_ROW)->first();
    $claim->review_status = 'sourced';
    $claim->save();

    $node = collect($this->getJson('/graf.json')->json('nodes'))->firstWhere('id', "t:{$theory->slug}");
    expect($node['review_status'])->toBe('sourced');
});

describe('klaim verified wajib bersumber (docs/07 aturan #1; docs/23 F-21 butir 2)', function () {
    beforeEach(function () {
        $this->admin = User::factory()->role('admin')->create();
        $this->theory = Theory::orderBy('id')->first();
        $this->payload = fn (array $review) => [
            ...collect($this->theory->only(ReviewService::THEORY_FIELDS))->except('year_sort')->all(),
            ...$review,
        ];
    });

    it('menolak menyimpan klaim verified tanpa sumber dengan 422 dan tidak menulis apa pun', function () {
        $revisions = Revision::count();

        $this->actingAs($this->admin)
            ->putJson("/admin/teori/{$this->theory->id}", ($this->payload)(['review_status' => 'verified', 'source_id' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('source_id');

        expect($this->theory->claims()->where('field', Claim::WHOLE_ROW)->sole()->review_status)->toBe('unverified')
            ->and(Revision::count())->toBe($revisions);
    });

    it('menolak verified tanpa sumber juga di lapis Service, bukan hanya di FormRequest', function () {
        expect(fn () => app(ReviewService::class)->saveTheory(
            $this->theory, $this->theory->only(ReviewService::THEORY_FIELDS), ['review_status' => 'verified', 'source_id' => null], $this->admin,
        ))->toThrow(ValidationException::class);
    });

    it('menyimpan klaim verified bila bersumber; kartu menampilkan status dan sumbernya', function () {
        $source = Source::create(['title' => 'Sumber verifikasi uji', 'kind' => 'other']);

        $this->actingAs($this->admin)
            ->put("/admin/teori/{$this->theory->id}", ($this->payload)(['review_status' => 'verified', 'source_id' => $source->id]))
            ->assertSessionHasNoErrors();

        $detail = $this->getJson("/teori/{$this->theory->slug}")->json();
        expect($detail['review']['*'])->toBe('verified')
            ->and(collect($detail['sources'])->pluck('title')->all())->toBe(['Sumber verifikasi uji']);
    });
});

describe('riwayat dan kembalikan revisi (docs/23 F-21 butir 3)', function () {
    beforeEach(function () {
        $this->admin = User::factory()->role('admin')->create();
        $this->service = app(ReviewService::class);
        $this->theory = Theory::orderBy('id')->first();
        $this->unverified = ['review_status' => 'unverified', 'source_id' => null];
        // Isi uji netral (bukan fakta fisika): docs/20.
        $this->theoryData = fn (array $overrides = []) => [
            ...$this->theory->only(ReviewService::THEORY_FIELDS),
            'variables' => [], 'people' => [], 'equations' => [], 'regimes' => [],
            ...$overrides,
        ];
        $this->latest = fn () => Revision::latest('id')->first();
    });

    it('setiap tulis entitas lewat Service menambah tepat satu baris revisions', function () {
        $count = fn () => Revision::count();
        $steps = [
            fn () => $this->service->saveTheory($this->theory, ($this->theoryData)(['gap' => ['id' => 'Lubang uji', 'en' => null]]), $this->unverified, $this->admin),
            fn () => $this->person = $this->service->savePerson(null, ['slug' => 'tokoh-riwayat', 'name' => 'Tokoh Riwayat'], $this->unverified, $this->admin),
            fn () => $this->service->savePerson($this->person, ['slug' => 'tokoh-riwayat', 'name' => 'Tokoh Riwayat Dua'], $this->unverified, $this->admin),
            fn () => $this->variable = $this->service->saveVariable(null, ['slug' => 'var-riwayat', 'symbol' => 'q', 'name' => ['id' => 'Variabel riwayat', 'en' => null], 'unit' => 'satuan uji', 'dimension' => 'dimensi uji', 'kind' => 'quantity', 'is_generic' => false], $this->unverified, $this->admin),
            fn () => $this->experiment = $this->service->saveExperiment(null, ['slug' => 'eks-riwayat', 'name' => ['id' => 'Eksperimen riwayat', 'en' => null], 'pillar' => 'shared', 'theories' => []], $this->unverified, $this->admin),
            fn () => $this->relation = $this->service->addRelation($this->theory, ['to_theory_id' => Theory::orderByDesc('id')->value('id'), 'type' => 'challenges'], $this->unverified, $this->admin),
            fn () => $this->service->deleteRelation($this->relation, $this->admin),
            fn () => $this->service->deleteEntity($this->variable, $this->admin),
            fn () => $this->service->deleteEntity($this->experiment, $this->admin),
            fn () => $this->service->deleteEntity($this->person, $this->admin),
            fn () => $this->service->deleteTheory($this->theory, $this->admin),
        ];

        foreach ($steps as $i => $step) {
            $before = $count();
            $step();
            expect($count())->toBe($before + 1, "langkah #{$i}");
        }
    });

    it('mengembalikan revisi ubah: nilai, isi tab, dan klaim pulih; satu revisi baru tercatat', function () {
        $source = Source::create(['title' => 'Sumber riwayat uji', 'kind' => 'other']);
        $person = $this->service->savePerson(null, ['slug' => 'tokoh-tab', 'name' => 'Tokoh Tab'], $this->unverified, $this->admin);
        $this->service->saveTheory($this->theory, ($this->theoryData)([
            'name' => ['id' => 'Nama awal uji', 'en' => null],
            'equations' => [['latex' => 'a + b', 'name' => ['id' => 'Persamaan uji', 'en' => null]]],
            'people' => [['person_id' => $person->id, 'role' => 'founder']],
        ]), ['review_status' => 'verified', 'source_id' => $source->id], $this->admin);
        $this->service->saveTheory($this->theory->refresh(), ($this->theoryData)([
            'name' => ['id' => 'Nama sesudah uji', 'en' => null],
            'equations' => [['latex' => 'c']],
        ]), $this->unverified, $this->admin);
        $edit = ($this->latest)();
        $revisions = Revision::count();

        $this->actingAs($this->admin)->post("/admin/riwayat/{$edit->id}/kembalikan")
            ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');

        $theory = $this->theory->refresh();
        $claim = $theory->claims()->where('field', Claim::WHOLE_ROW)->sole();
        $revert = ($this->latest)();
        expect($theory->name['id'])->toBe('Nama awal uji')
            ->and($theory->equations()->get()->map->only(['latex', 'name'])->all())->toBe([['latex' => 'a + b', 'name' => ['id' => 'Persamaan uji', 'en' => null]]])
            ->and($theory->people()->pluck('people.id')->all())->toBe([$person->id])
            ->and($claim->only(['review_status', 'source_id', 'reviewed_by']))->toBe(['review_status' => 'verified', 'source_id' => $source->id, 'reviewed_by' => $this->admin->id])
            ->and(Revision::count())->toBe($revisions + 1)
            ->and($revert->user_id)->toBe($this->admin->id)
            ->and($revert->before['name']['id'])->toBe('Nama sesudah uji')
            ->and($revert->after)->toBe($edit->before);
        expect($this->getJson("/teori/{$theory->slug}")->json('review')['*'])->toBe('verified');

        // Pemulihan juga revisi: mengembalikannya membawa isi sesudah-ubah kembali.
        $this->actingAs($this->admin)->post("/admin/riwayat/{$revert->id}/kembalikan")->assertSessionHasNoErrors();
        expect($theory->refresh()->name['id'])->toBe('Nama sesudah uji')
            ->and($theory->claims()->where('field', Claim::WHOLE_ROW)->sole()->review_status)->toBe('unverified');
    });

    it('mengembalikan revisi teori memulihkan rezim beserta id dan klaim masing-masing', function () {
        // Bilangan sintetis, bukan wilayah berlaku teori mana pun (docs/20).
        $source = Source::create(['title' => 'Sumber rezim riwayat uji', 'kind' => 'other']);
        $row = fn (array $o = []) => ['axis' => 'length_m', 'min_exp' => -1, 'max_exp' => 2, 'tested' => true, 'fuzzy' => true, 'note' => null,
            'review_status' => 'unverified', 'source_id' => null, ...$o];
        $this->service->saveTheory($this->theory, ($this->theoryData)(['regimes' => [
            $row(['review_status' => 'verified', 'source_id' => $source->id]),
            $row(['axis' => 'energy_ev', 'tested' => false]),
        ]]), $this->unverified, $this->admin);
        [$kept, $dropped] = $this->theory->regimes()->orderBy('id')->get()->all();
        $this->service->saveTheory($this->theory->refresh(), ($this->theoryData)(['regimes' => [$row(['id' => $kept->id, 'max_exp' => 9])]]), $this->unverified, $this->admin);
        $edit = ($this->latest)();
        expect(Claim::where('subject_type', 'regime')->where('subject_id', $dropped->id)->exists())->toBeFalse();

        $this->actingAs($this->admin)->post("/admin/riwayat/{$edit->id}/kembalikan")->assertSessionHasNoErrors();

        $regimes = $this->theory->regimes()->with('claims')->orderBy('id')->get();
        expect($regimes->pluck('id')->all())->toBe([$kept->id, $dropped->id])
            ->and($regimes[0]->max_exp)->toBe(2.0)
            ->and($regimes[0]->claims->sole()->only(['review_status', 'source_id']))->toBe(['review_status' => 'verified', 'source_id' => $source->id])
            ->and($regimes[1]->claims->sole()->only(['origin', 'review_status']))->toBe(['origin' => 'admin', 'review_status' => 'unverified'])
            ->and(Claim::where('subject_type', 'regime')->count())->toBe(2)
            ->and(($this->latest)()->after['regimes'])->toBe($edit->before['regimes']);
    });

    it('mengembalikan revisi hapus: entitas dibuat ulang dengan id, pivot teori, dan klaim yang sama', function () {
        $person = $this->service->savePerson(null, ['slug' => 'tokoh-hapus', 'name' => 'Tokoh Hapus'], ['review_status' => 'sourced', 'source_id' => null], $this->admin);
        $this->theory->people()->attach($person->id, ['role' => 'critic', 'sort_order' => 3]);
        $this->service->deleteEntity($person, $this->admin);
        $delete = ($this->latest)();

        $this->actingAs($this->admin)->post("/admin/riwayat/{$delete->id}/kembalikan")->assertSessionHasNoErrors();

        $restored = Person::findOrFail($person->id);
        expect($restored->only(['slug', 'name']))->toBe(['slug' => 'tokoh-hapus', 'name' => 'Tokoh Hapus'])
            ->and(DB::table('theory_person')->where('person_id', $person->id)->get(['theory_id', 'role', 'sort_order'])->map(fn ($r) => (array) $r)->all())
            ->toEqual([['theory_id' => $this->theory->id, 'role' => 'critic', 'sort_order' => 3]])
            ->and($restored->claims()->sole()->only(['origin', 'review_status']))->toBe(['origin' => 'admin', 'review_status' => 'sourced'])
            ->and(($this->latest)()->before)->toBeNull();
    });

    it('mengembalikan revisi pembuatan menghapus entitasnya; teori hasil impor awal dihapus lunak', function () {
        $create = Revision::where('subject_type', 'theory')->where('subject_id', $this->theory->id)->whereNull('before')->sole();

        $this->actingAs($this->admin)->post("/admin/riwayat/{$create->id}/kembalikan")->assertSessionHasNoErrors();

        expect(Theory::find($this->theory->id))->toBeNull()
            ->and(Theory::withTrashed()->find($this->theory->id))->not->toBeNull()
            ->and(($this->latest)()->after)->toBeNull();

        // Kedua kalinya tidak ada yang dihapus: ditolak tanpa revisi baru.
        $revisions = Revision::count();
        $this->actingAs($this->admin)->post("/admin/riwayat/{$create->id}/kembalikan")->assertSessionHasErrors('revision');
        expect(Revision::count())->toBe($revisions);
    });

    it('memulihkan teori yang dihapus lunak dari revisi hapusnya', function () {
        $this->service->deleteTheory($this->theory, $this->admin);

        $this->actingAs($this->admin)->post('/admin/riwayat/'.($this->latest)()->id.'/kembalikan')->assertSessionHasNoErrors();

        expect(Theory::find($this->theory->id)?->slug)->toBe($this->theory->slug);
        $this->getJson('/graf.json')->assertOk();
        expect(collect($this->getJson('/graf.json')->json('nodes'))->pluck('id'))->toContain("t:{$this->theory->slug}");
    });

    it('menolak pemulihan verified yang sumbernya sudah dihapus, dan slug yang kini dipakai entitas lain', function () {
        $source = Source::create(['title' => 'Sumber sementara uji', 'kind' => 'other']);
        $this->service->saveTheory($this->theory, ($this->theoryData)(), ['review_status' => 'verified', 'source_id' => $source->id], $this->admin);
        $this->service->saveTheory($this->theory->refresh(), ($this->theoryData)(), $this->unverified, $this->admin);
        $edit = ($this->latest)();
        $source->delete();
        $revisions = Revision::count();

        $this->actingAs($this->admin)->post("/admin/riwayat/{$edit->id}/kembalikan")->assertSessionHasErrors('revision');
        expect($this->theory->claims()->where('field', Claim::WHOLE_ROW)->sole()->review_status)->toBe('unverified')
            ->and(Revision::count())->toBe($revisions);

        $person = $this->service->savePerson(null, ['slug' => 'slug-lama', 'name' => 'Tokoh Slug'], $this->unverified, $this->admin);
        $this->service->savePerson($person, ['slug' => 'slug-baru', 'name' => 'Tokoh Slug'], $this->unverified, $this->admin);
        $rename = ($this->latest)();
        $this->service->savePerson(null, ['slug' => 'slug-lama', 'name' => 'Tokoh Lain'], $this->unverified, $this->admin);

        $this->actingAs($this->admin)->post("/admin/riwayat/{$rename->id}/kembalikan")->assertSessionHasErrors('revision');
        expect($person->refresh()->slug)->toBe('slug-baru');
    });

    it('membuat ulang relasi, variabel (catatan pivot dwibahasa), dan eksperimen (tautan hasil) dari revisi hapusnya', function () {
        $other = Theory::orderByDesc('id')->first();
        $relation = $this->service->addRelation($this->theory, ['to_theory_id' => $other->id, 'type' => 'challenges', 'label' => ['id' => 'Label uji', 'en' => null]], $this->unverified, $this->admin);
        $variable = $this->service->saveVariable(null, ['slug' => 'var-pivot', 'symbol' => 'q', 'name' => ['id' => 'Variabel pivot', 'en' => null], 'unit' => 'satuan uji', 'dimension' => 'dimensi uji', 'kind' => 'quantity', 'is_generic' => false], $this->unverified, $this->admin);
        $this->theory->variables()->attach($variable->id, ['note' => json_encode(['id' => 'Catatan uji', 'en' => 'Test note']), 'sort_order' => 1]);
        $experiment = $this->service->saveExperiment(null, ['slug' => 'eks-pivot', 'name' => ['id' => 'Eksperimen pivot', 'en' => null], 'pillar' => 'shared',
            'theories' => [['theory_id' => $this->theory->id, 'outcome' => 'tests', 'label' => ['id' => 'Tautan uji', 'en' => null]]]], $this->unverified, $this->admin);
        $links = $this->service->experimentLinks($experiment);

        $deletions = [];
        foreach ([fn () => $this->service->deleteRelation($relation, $this->admin), fn () => $this->service->deleteEntity($variable, $this->admin), fn () => $this->service->deleteEntity($experiment, $this->admin)] as $delete) {
            $delete();
            $deletions[] = ($this->latest)();
        }
        foreach ($deletions as $revision) {
            $this->actingAs($this->admin)->post("/admin/riwayat/{$revision->id}/kembalikan")->assertSessionHasNoErrors();
        }

        expect(Relation::findOrFail($relation->id)->only(['from_theory_id', 'to_theory_id', 'type']))
            ->toBe(['from_theory_id' => $this->theory->id, 'to_theory_id' => $other->id, 'type' => 'challenges'])
            ->and(Relation::find($relation->id)->label['id'])->toBe('Label uji')
            ->and(json_decode($this->theory->variables()->whereKey($variable->id)->sole()->pivot->note, true))->toEqual(['id' => 'Catatan uji', 'en' => 'Test note'])
            ->and($this->service->experimentLinks(Experiment::findOrFail($experiment->id)))->toBe($links);
    });

    it('menolak jenis subjek yang belum punya jalur tulis admin', function () {
        // candidate_score (docs/07 morph, F-13) belum punya jalur tulis admin; open_problem sudah sejak F-11.
        $revision = Revision::create(['subject_type' => 'candidate_score', 'subject_id' => 1, 'before' => null, 'after' => ['slug' => 'uji']]);

        $this->actingAs($this->admin)->post("/admin/riwayat/{$revision->id}/kembalikan")->assertSessionHasErrors('revision');
    });

    it('menampilkan riwayat terbaru lebih dulu dengan saringan jenis dan cari slug', function () {
        $this->service->saveTheory($this->theory, ($this->theoryData)(), $this->unverified, $this->admin);
        $this->service->saveTheory($this->theory->refresh(), ($this->theoryData)(['gap' => ['id' => 'Lubang uji', 'en' => null]]), $this->unverified, $this->admin);

        $this->actingAs($this->admin)->get('/admin/riwayat')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Revisions')
                ->where('revisions.data.0.subject_type', 'theory')
                ->where('revisions.data.0.action', 'update')
                ->where('revisions.data.0.user', $this->admin->name)
                ->where('revisions.data.0.changed', ['gap'])
                ->where('revisions.data.0.revertible', true)
                ->where('revisions.data.0.label', $this->theory->t('name')));

        $this->actingAs($this->admin)->get('/admin/riwayat?jenis=person')
            ->assertInertia(fn (Assert $page) => $page->where('revisions.total', Revision::where('subject_type', 'person')->count()));
        $this->actingAs($this->admin)->get("/admin/riwayat?cari={$this->theory->slug}")
            ->assertInertia(fn (Assert $page) => $page->where('revisions.data.0.subject_id', $this->theory->id));
    });

    it('hanya admin yang melihat riwayat dan mengembalikan revisi (docs/05)', function () {
        $revision = Revision::first();
        foreach (['user', 'curator'] as $role) {
            $user = User::factory()->role($role)->create();
            $this->actingAs($user)->get('/admin/riwayat')->assertForbidden();
            $this->actingAs($user)->post("/admin/riwayat/{$revision->id}/kembalikan")->assertForbidden();
        }
        auth()->logout();
        $this->post("/admin/riwayat/{$revision->id}/kembalikan")->assertRedirect('/masuk');
    });
});
