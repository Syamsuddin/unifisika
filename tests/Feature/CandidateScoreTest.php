<?php

use App\Models\Branch;
use App\Models\CandidateScore;
use App\Models\Claim;
use App\Models\Criterion;
use App\Models\Relation;
use App\Models\Revision;
use App\Models\Source;
use App\Models\Theory;
use App\Models\User;
use App\Services\ReviewService;
use Database\Seeders\BranchSeeder;
use Database\Seeders\CriterionSeeder;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

// F-13 — Kartu skor kandidat (docs/23). Syarat S01–S13 dari seeder (docs/07 §Seed tetap); teori, sumber, dan
// skor memakai isi uji netral (bukan fakta fisika): docs/20 melarang mengarang isi fisika di tes.

function scoreTheory(string $slug, array $attributes = []): Theory
{
    return Theory::create([
        'branch_id' => Branch::orderBy('id')->value('id'),
        'slug' => $slug,
        'name' => ['id' => "Teori {$slug}"],
        'summary' => ['id' => "Ringkasan {$slug}"],
        'category' => 'extension',
        ...$attributes,
    ]);
}

function candidateTheory(string $slug): Theory
{
    return scoreTheory($slug, ['is_candidate' => true, 'evidence_status' => 'speculative']);
}

function criterionId(string $code): int
{
    return Criterion::where('code', $code)->value('id');
}

function scoreRow(string $code, array $overrides = []): array
{
    return array_replace([
        'criterion_id' => criterionId($code), 'achievement' => 1, 'basis' => 'author_claim',
        'source_id' => null, 'review_status' => 'unverified', 'note' => null,
    ], $overrides);
}

beforeEach(function () {
    $this->seed([BranchSeeder::class, CriterionSeeder::class]);
    $this->admin = User::factory()->role('admin')->create();
    $this->service = app(ReviewService::class);
    $this->source = Source::create(['title' => 'Sumber uji', 'kind' => 'paper']);
});

describe('tabel kandidat × syarat (butir 1)', function () {
    it('menyajikan 13 syarat per lapis: S01–S07 lapis 2, S08–S13 lapis 3, dengan skala dari docs/07', function () {
        $this->get('/kandidat')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Analysis/Candidates')
            ->has('scorecard.criteria', 13)
            ->where('scorecard.criteria.0.code', 'S01')
            ->where('scorecard.criteria.6.code', 'S07')
            ->where('scorecard.criteria.6.layer', 2)
            ->where('scorecard.criteria.7.code', 'S08')
            ->where('scorecard.criteria.7.layer', 3)
            ->where('scorecard.criteria.7.scale', 'fraction')
            ->where('scorecard.criteria.12.code', 'S13')
            ->where('scorecard.criteria.12.scale', 'binary')
            ->where('scorecard.criteria.0.untranslated', []));

        // `en` syarat kosong sampai dikurasi: tampil teks `id` dengan tanda belum diterjemahkan.
        $this->post('/bahasa', ['locale' => 'en']);
        $this->get('/kandidat')->assertInertia(fn (Assert $page) => $page
            ->where('scorecard.criteria.0.name', Criterion::where('code', 'S01')->first()->name['id'])
            ->where('scorecard.criteria.0.untranslated', ['name']));

        expect(Criterion::count())->toBe(13)
            ->and(Criterion::where('layer', 2)->pluck('code')->sort()->values()->all())->toBe(['S01', 'S02', 'S03', 'S04', 'S05', 'S06', 'S07']);
    });

    it('seeder syarat tidak menimpa hasil kurasi', function () {
        Criterion::where('code', 'S01')->update(['name' => json_encode(['id' => 'Kurasi', 'en' => 'Curated'])]);
        $this->seed(CriterionSeeder::class);

        expect(Criterion::count())->toBe(13)->and(Criterion::where('code', 'S01')->first()->name['en'])->toBe('Curated');
    });

    it('hanya kandidat yang tampil; sel tanpa baris tidak dikirim (tidak diketahui)', function () {
        $a = candidateTheory('kandidat-a');
        $b = candidateTheory('kandidat-b');
        $mapan = scoreTheory('mapan-a', ['evidence_status' => 'established']);
        $gone = candidateTheory('kandidat-terhapus');
        $this->service->saveScores($a, [scoreRow('S01', ['achievement' => 1, 'basis' => 'experimental', 'source_id' => $this->source->id]), scoreRow('S08', ['achievement' => 0.5])], $this->admin);
        $this->service->saveScores($mapan, [scoreRow('S02')], $this->admin);
        $this->service->saveScores($gone, [scoreRow('S03')], $this->admin);
        $gone->delete();

        $this->get('/kandidat')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('scorecard.candidates', 2)
            ->where('scorecard.candidates.0.theory.slug', $a->slug)
            ->where('scorecard.candidates.1.theory.slug', $b->slug)
            ->where('scorecard.candidates.0.scores.S01', ['achievement' => 1, 'basis' => 'experimental', 'review_status' => 'unverified'])
            ->where('scorecard.candidates.0.scores.S08.achievement', 0.5)
            ->missing('scorecard.candidates.0.scores.S02')
            ->where('scorecard.candidates.1.scores', []));
    });

    it('status tinjauan sel mengikuti klaim baris skornya', function () {
        $a = candidateTheory('kandidat-a');
        $this->service->saveScores($a, [scoreRow('S01', ['review_status' => 'verified', 'source_id' => $this->source->id])], $this->admin);

        $this->get('/kandidat')->assertInertia(fn (Assert $page) => $page->where('scorecard.candidates.0.scores.S01.review_status', 'verified'));
    });

    it('menampilkan pesan kosong bila belum ada kandidat', function () {
        scoreTheory('bukan-kandidat');

        $this->get('/kandidat')->assertOk()->assertInertia(fn (Assert $page) => $page->where('scorecard.candidates', []));
    });

    it('detail skor membawa tiap syarat, catatan, sumber, dan reproduksi lewat relasi limit_of', function () {
        $a = candidateTheory('kandidat-a');
        $mapan = scoreTheory('mapan-a', ['evidence_status' => 'established']);
        $lain = scoreTheory('mapan-b', ['evidence_status' => 'established']);
        $this->service->saveScores($a, [scoreRow('S02', [
            'achievement' => 0, 'basis' => 'independent', 'source_id' => $this->source->id, 'note' => ['id' => 'Catatan uji', 'en' => null],
        ])], $this->admin);
        $this->service->addRelation($a, ['to_theory_id' => $mapan->id, 'type' => 'limit_of', 'label' => null, 'basis' => 'independent'],
            ['review_status' => 'verified', 'source_id' => $this->source->id], $this->admin);
        Relation::create(['from_theory_id' => $a->id, 'to_theory_id' => $lain->id, 'type' => 'challenges']);
        Relation::create(['from_theory_id' => $lain->id, 'to_theory_id' => $a->id, 'type' => 'limit_of']);

        $this->get("/kandidat/{$a->slug}")->assertOk()->assertInertia(fn (Assert $page) => $page->component('Analysis/Candidate')
            ->where('detail.theory.slug', $a->slug)
            ->where('detail.theory.is_candidate', true)
            ->has('detail.criteria', 13)
            ->where('detail.criteria.0.score', null)
            ->where('detail.criteria.1.code', 'S02')
            ->where('detail.criteria.1.score.achievement', 0)
            ->where('detail.criteria.1.score.basis', 'independent')
            ->where('detail.criteria.1.score.note', 'Catatan uji')
            ->where('detail.criteria.1.score.source.title', 'Sumber uji')
            ->has('detail.reproductions', 1)
            ->where('detail.reproductions.0.theory.slug', $mapan->slug)
            ->where('detail.reproductions.0.basis', 'independent')
            ->where('detail.reproductions.0.review_status', 'verified'));
    });

    it('detail teori ter-soft-delete atau slug tak dikenal → 404', function () {
        $gone = candidateTheory('kandidat-terhapus');
        $gone->delete();

        $this->get('/kandidat/kandidat-terhapus')->assertNotFound();
        $this->get('/kandidat/tidak-ada')->assertNotFound();
    });
});

describe('aturan integritas skor (butir 2)', function () {
    it('basis independent/experimental tanpa sumber → 422', function (string $basis) {
        $theory = candidateTheory('kandidat-a');

        $this->actingAs($this->admin)->postJson('/admin/kandidat', ['theory_id' => $theory->id, 'scores' => [scoreRow('S01', ['basis' => $basis])]])
            ->assertStatus(422)->assertJsonValidationErrors('scores.0.source_id');
        $this->actingAs($this->admin)->putJson("/admin/kandidat/{$theory->id}", ['scores' => [scoreRow('S01', ['basis' => $basis])]])
            ->assertStatus(422)->assertJsonValidationErrors('scores.0.source_id');

        expect(CandidateScore::count())->toBe(0)->and(Revision::count())->toBe(0);
    })->with(['independent', 'experimental']);

    it('basis bersumber diterima dan tingkat buktinya dibedakan per sel', function () {
        $theory = candidateTheory('kandidat-a');
        $this->actingAs($this->admin)->post('/admin/kandidat', ['theory_id' => $theory->id, 'scores' => [
            scoreRow('S01', ['basis' => 'experimental', 'source_id' => $this->source->id]),
            scoreRow('S02', ['basis' => 'independent', 'source_id' => $this->source->id]),
            scoreRow('S03'),
        ]])->assertSessionHasNoErrors();

        $this->get('/kandidat')->assertInertia(fn (Assert $page) => $page
            ->where('scorecard.candidates.0.scores.S01.basis', 'experimental')
            ->where('scorecard.candidates.0.scores.S02.basis', 'independent')
            ->where('scorecard.candidates.0.scores.S03.basis', 'author_claim'));
    });

    it('Service menolak basis kuat tanpa sumber meski FormRequest dilewati', function () {
        $theory = candidateTheory('kandidat-a');

        expect(fn () => $this->service->saveScores($theory, [scoreRow('S01', ['basis' => 'experimental'])], $this->admin))
            ->toThrow(ValidationException::class);
        expect(CandidateScore::count())->toBe(0);
    });

    it('capaian pecahan hanya pada skala fraction (docs/07 #8)', function () {
        $theory = candidateTheory('kandidat-a');

        $this->actingAs($this->admin)->putJson("/admin/kandidat/{$theory->id}", ['scores' => [scoreRow('S01', ['achievement' => 0.5])]])
            ->assertStatus(422)->assertJsonValidationErrors('scores.0.achievement');
        $this->actingAs($this->admin)->putJson("/admin/kandidat/{$theory->id}", ['scores' => [scoreRow('S13', ['achievement' => 0.5])]])
            ->assertStatus(422)->assertJsonValidationErrors('scores.0.achievement');
        $this->actingAs($this->admin)->putJson("/admin/kandidat/{$theory->id}", ['scores' => [scoreRow('S01', ['achievement' => 1.5])]])
            ->assertStatus(422)->assertJsonValidationErrors('scores.0.achievement');
        $this->actingAs($this->admin)->putJson("/admin/kandidat/{$theory->id}", ['scores' => [scoreRow('S08', ['achievement' => 0.25])]])
            ->assertRedirect();

        expect(CandidateScore::sole()->achievement)->toBe(0.25);
    });

    it('verified tanpa sumber → 422 (docs/07 #1)', function () {
        $theory = candidateTheory('kandidat-a');

        $this->actingAs($this->admin)->putJson("/admin/kandidat/{$theory->id}", ['scores' => [scoreRow('S01', ['review_status' => 'verified'])]])
            ->assertStatus(422)->assertJsonValidationErrors('scores.0.source_id');
    });

    it('syarat ganda dalam satu kartu ditolak', function () {
        $theory = candidateTheory('kandidat-a');

        $this->actingAs($this->admin)->putJson("/admin/kandidat/{$theory->id}", ['scores' => [scoreRow('S01'), scoreRow('S01')]])
            ->assertStatus(422)->assertJsonValidationErrors('scores.1.criterion_id');
    });
});

describe('admin kandidat (butir 3)', function () {
    $routes = [
        'daftar' => ['get', fn () => '/admin/kandidat'],
        'form baru' => ['get', fn () => '/admin/kandidat/buat'],
        'simpan' => ['post', fn () => '/admin/kandidat'],
        'form ubah' => ['get', fn () => '/admin/kandidat/'.candidateTheory('akses-a')->id.'/ubah'],
        'perbarui' => ['put', fn () => '/admin/kandidat/'.candidateTheory('akses-b')->id],
        'hapus' => ['delete', fn () => '/admin/kandidat/'.candidateTheory('akses-c')->id],
    ];

    it('menolak kurator dan pengguna dengan 403', function (string $role, string $method, Closure $uri) {
        $this->actingAs(User::factory()->role($role)->create())->{$method}($uri(), ['scores' => []])->assertForbidden();

        expect(Revision::count())->toBe(0);
    })->with(['user', 'curator'])->with($routes);

    it('mengarahkan tamu ke halaman masuk', function (string $method, Closure $uri) {
        $this->{$method}($uri())->assertRedirect('/masuk');
    })->with($routes);

    it('simpan baru menulis skor, klaim origin=admin, dan revisi per baris', function () {
        $theory = candidateTheory('kandidat-a');

        $this->actingAs($this->admin)->post('/admin/kandidat', ['theory_id' => $theory->id, 'scores' => [
            scoreRow('S01', ['basis' => 'independent', 'source_id' => $this->source->id, 'review_status' => 'verified']),
            scoreRow('S08', ['achievement' => 0.4, 'note' => ['id' => 'Catatan uji', 'en' => 'Test note']]),
        ]])->assertRedirect("/admin/kandidat/{$theory->id}/ubah")->assertSessionHasNoErrors();

        $scores = CandidateScore::orderBy('criterion_id')->get();
        expect($scores)->toHaveCount(2)
            ->and($scores[0]->only(['theory_id', 'basis', 'source_id']))->toBe(['theory_id' => $theory->id, 'basis' => 'independent', 'source_id' => $this->source->id])
            ->and($scores[1]->achievement)->toBe(0.4)
            ->and($scores[1]->note)->toEqual(['id' => 'Catatan uji', 'en' => 'Test note']);

        $claims = Claim::where('subject_type', 'candidate_score')->orderBy('subject_id')->get();
        expect($claims)->toHaveCount(2)
            ->and($claims->pluck('origin')->unique()->all())->toBe(['admin'])
            ->and($claims[0]->only(['review_status', 'source_id', 'field']))->toBe(['review_status' => 'verified', 'source_id' => $this->source->id, 'field' => '*'])
            ->and($claims[1]->review_status)->toBe('unverified');

        $revisions = Revision::where('subject_type', 'candidate_score')->get();
        expect($revisions)->toHaveCount(2)
            ->and($revisions->every(fn (Revision $r) => $r->before === null && $r->user_id === $this->admin->id))->toBeTrue()
            ->and($revisions[0]->after['claim']['review_status'])->toBe('verified');
    });

    it('simpan baru menolak teori yang sudah punya kartu atau ter-soft-delete', function () {
        $theory = candidateTheory('kandidat-a');
        $this->service->saveScores($theory, [scoreRow('S01')], $this->admin);
        $gone = candidateTheory('kandidat-terhapus');
        $gone->delete();

        $this->actingAs($this->admin)->postJson('/admin/kandidat', ['theory_id' => $theory->id, 'scores' => [scoreRow('S02')]])
            ->assertStatus(422)->assertJsonValidationErrors('theory_id');
        $this->actingAs($this->admin)->postJson('/admin/kandidat', ['theory_id' => $gone->id, 'scores' => [scoreRow('S02')]])
            ->assertStatus(422)->assertJsonValidationErrors('theory_id');
        $this->actingAs($this->admin)->postJson('/admin/kandidat', ['theory_id' => candidateTheory('kandidat-b')->id, 'scores' => []])
            ->assertStatus(422)->assertJsonValidationErrors('scores');
    });

    it('perbarui menyinkronkan kartu: ubah, tambah, buang; baris yang sama tidak menulis revisi', function () {
        $theory = candidateTheory('kandidat-a');
        $this->service->saveScores($theory, [scoreRow('S01'), scoreRow('S02'), scoreRow('S03')], $this->admin);
        $kept = CandidateScore::where('criterion_id', criterionId('S01'))->sole();
        $dropped = CandidateScore::where('criterion_id', criterionId('S03'))->sole();
        $before = Revision::count();

        $this->actingAs($this->admin)->put("/admin/kandidat/{$theory->id}", ['scores' => [
            scoreRow('S01'),
            scoreRow('S02', ['achievement' => 0]),
            scoreRow('S04'),
        ]])->assertSessionHasNoErrors();

        expect(CandidateScore::where('theory_id', $theory->id)->with('criterion')->get()->pluck('criterion.code')->sort()->values()->all())
            ->toBe(['S01', 'S02', 'S04'])
            ->and(CandidateScore::where('criterion_id', criterionId('S02'))->sole()->achievement)->toBe(0.0)
            ->and(Claim::where('subject_type', 'candidate_score')->where('subject_id', $dropped->id)->exists())->toBeFalse();

        $new = Revision::where('id', '>', Revision::orderBy('id')->skip($before - 1)->value('id'))->get();
        expect($new)->toHaveCount(3)
            ->and($new->where('subject_id', $kept->id))->toHaveCount(0)
            ->and($new->firstWhere('subject_id', $dropped->id)->after)->toBeNull()
            ->and($new->firstWhere('subject_id', $dropped->id)->before['achievement'])->toEqual(1)
            ->and($new->whereNull('before'))->toHaveCount(1);
    });

    it('perubahan status tinjauan saja tetap memperbarui klaim dan tercatat di revisi', function () {
        $theory = candidateTheory('kandidat-a');
        $this->service->saveScores($theory, [scoreRow('S01')], $this->admin);

        $this->actingAs($this->admin)->put("/admin/kandidat/{$theory->id}", ['scores' => [
            scoreRow('S01', ['review_status' => 'sourced', 'source_id' => $this->source->id, 'basis' => 'experimental']),
        ]])->assertSessionHasNoErrors();

        $score = CandidateScore::sole();
        $revision = Revision::where('subject_type', 'candidate_score')->latest('id')->first();
        expect(Claim::where('subject_type', 'candidate_score')->where('subject_id', $score->id)->sole()->review_status)->toBe('sourced')
            ->and($revision->before['claim']['review_status'])->toBe('unverified')
            ->and($revision->after['claim']['review_status'])->toBe('sourced');
    });

    it('kartu kosong boleh disimpan lewat perbarui; hapus mengosongkan kartu tanpa menghapus teori', function () {
        $theory = candidateTheory('kandidat-a');
        $this->service->saveScores($theory, [scoreRow('S01'), scoreRow('S02')], $this->admin);

        $this->actingAs($this->admin)->delete("/admin/kandidat/{$theory->id}")->assertRedirect('/admin/kandidat');

        expect(CandidateScore::count())->toBe(0)
            ->and(Theory::find($theory->id))->not->toBeNull()
            ->and(Claim::where('subject_type', 'candidate_score')->count())->toBe(0)
            ->and(Revision::where('subject_type', 'candidate_score')->whereNull('after')->count())->toBe(2);

        $this->actingAs($this->admin)->put("/admin/kandidat/{$theory->id}", ['scores' => [scoreRow('S05')]])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->put("/admin/kandidat/{$theory->id}", ['scores' => []])->assertSessionHasNoErrors();
        expect(CandidateScore::count())->toBe(0);
    });

    it('daftar memuat kandidat dan teori lain yang punya kartu; form baru hanya menawarkan teori tanpa kartu', function () {
        $a = candidateTheory('kandidat-a');
        $mapan = scoreTheory('mapan-a', ['evidence_status' => 'established']);
        $free = scoreTheory('mapan-b');
        $this->service->saveScores($mapan, [scoreRow('S01'), scoreRow('S02')], $this->admin);

        $this->actingAs($this->admin)->get('/admin/kandidat')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Admin/Candidates')
            ->where('theories.total', 2)
            ->where('criteriaCount', 13)
            ->where('theories.data.0.slug', $a->slug)
            ->where('theories.data.0.scores_count', 0)
            ->where('theories.data.1.slug', $mapan->slug)
            ->where('theories.data.1.scores_count', 2));

        $this->actingAs($this->admin)->get("/admin/kandidat/buat?teori={$free->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/CandidateForm')
            ->where('preset', $free->id)
            ->has('criteria', 13)
            ->where('theoryOptions', fn ($options) => collect($options)->pluck('value')->sort()->values()->all() === collect([$a->id, $free->id])->sort()->values()->all()));
    });

    it('form ubah membawa skor tersimpan beserta status tinjauannya', function () {
        $theory = candidateTheory('kandidat-a');
        $this->service->saveScores($theory, [scoreRow('S08', ['achievement' => 0.75, 'basis' => 'independent', 'source_id' => $this->source->id])], $this->admin);

        $this->actingAs($this->admin)->get("/admin/kandidat/{$theory->id}/ubah")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/CandidateForm')
            ->where('theory.slug', $theory->slug)
            ->where('scores.0', [
                'criterion_id' => criterionId('S08'), 'achievement' => 0.75, 'basis' => 'independent',
                'source_id' => $this->source->id, 'note' => null, 'review_status' => 'unverified',
            ]));
    });

    it('reproduksi teori mapan diisi sebagai relasi limit_of ber-basis, bukan baris syarat', function () {
        $a = candidateTheory('kandidat-a');
        $mapan = scoreTheory('mapan-a', ['evidence_status' => 'established']);

        $this->actingAs($this->admin)->post("/admin/teori/{$a->id}/relasi", [
            'to_theory_id' => $mapan->id, 'type' => 'limit_of', 'basis' => 'experimental',
            'label' => null, 'review_status' => 'verified', 'source_id' => $this->source->id,
        ])->assertSessionHasNoErrors();

        expect(Relation::sole()->only(['type', 'basis']))->toBe(['type' => 'limit_of', 'basis' => 'experimental'])
            ->and(CandidateScore::count())->toBe(0)
            ->and(Criterion::count())->toBe(13);
        $this->get("/kandidat/{$a->slug}")->assertInertia(fn (Assert $page) => $page->where('detail.reproductions.0.basis', 'experimental'));
    });
});
