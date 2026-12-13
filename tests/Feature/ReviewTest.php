<?php

use App\Models\Branch;
use App\Models\Claim;
use App\Models\IntakeBatch;
use App\Models\Proposal;
use App\Models\Revision;
use App\Models\Source;
use App\Models\Theory;
use App\Models\User;
use App\Services\GraphService;
use Database\Seeders\BranchSeeder;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

// F-17 — usulan pengguna dan tinjauan (docs/23; alur docs/06 P2). Isi teori memakai teks uji netral,
// bukan fakta fisika (docs/20).

function rvRow(array $overrides = []): array
{
    return [
        'slug' => 'teori-usulan-uji',
        'branch' => Branch::orderBy('id')->value('slug'),
        'name' => ['id' => 'Teori usulan uji', 'en' => 'Proposed test theory'],
        'summary' => ['id' => 'Ringkasan usulan uji.', 'en' => ''],
        'category' => 'extension',
        'evidence_status' => 'speculative',
        'year_label' => '',
        ...$overrides,
    ];
}

function rvTheory(string $slug = 'teori-ada-uji'): Theory
{
    return Theory::create([
        'branch_id' => Branch::orderBy('id')->value('id'),
        'slug' => $slug,
        'name' => ['id' => 'Teori ada uji'],
        'summary' => ['id' => 'Ringkasan lama uji.'],
        'category' => 'classical',
        'evidence_status' => 'established',
    ]);
}

function rvSubmit(User $user, array $overrides = [], string $action = 'create', ?string $theory = null)
{
    return test()->actingAs($user)->post('/akun/usulan', [
        'action' => $action,
        'theory' => $theory,
        'row' => rvRow($overrides),
        'sources' => [['title' => 'Rujukan uji', 'url' => 'https://example.org/rujukan-uji']],
    ]);
}

function rvProposal(User $user, array $overrides = []): Proposal
{
    rvSubmit($user, $overrides)->assertRedirect('/akun/usulan');

    return Proposal::latest('id')->firstOrFail();
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
    $this->user = User::factory()->create();
    $this->curator = User::factory()->role('curator')->create();
    $this->admin = User::factory()->role('admin')->create();
});

describe('usulan pengguna', function () {
    it('memeriksa URL rujukan dengan aturan yang sama dengan impor: non-ASCII sah, selain http/https ditolak', function () {
        $submit = fn (string $url) => $this->actingAs($this->user)->post('/akun/usulan', [
            'action' => 'create', 'theory' => null, 'row' => rvRow(),
            'sources' => [['title' => 'Rujukan uji', 'url' => $url]],
        ]);

        foreach (['javascript:alert(1)', 'ftp://example.org/berkas-uji', 'bukan url'] as $url) {
            $submit($url)->assertSessionHasErrors('sources.0.url');
        }
        expect(Proposal::count())->toBe(0);

        $submit('https://example.org/wiki/A–B_uji')->assertRedirect('/akun/usulan')->assertSessionHasNoErrors();
        expect(Proposal::sole()->source_refs)->toEqual([['title' => 'Rujukan uji', 'url' => 'https://example.org/wiki/A–B_uji']]);
    });

    it('menyimpan usulan teori baru sebagai pending tanpa menulis entitas', function () {
        $theories = Theory::count();
        app(GraphService::class)->graph('id');

        rvSubmit($this->user)->assertRedirect('/akun/usulan')->assertSessionHas('success');

        $proposal = Proposal::sole();
        expect($proposal->status)->toBe('pending')
            ->and($proposal->action)->toBe('create')
            ->and($proposal->subject_type)->toBe('theory')
            ->and($proposal->subject_id)->toBeNull()
            ->and($proposal->user_id)->toBe($this->user->id)
            ->and($proposal->payload['schema'])->toBe('unifisika.import.v1')
            ->and($proposal->payload['theories'][0]['slug'])->toBe('teori-usulan-uji')
            // Kolom JSON MySQL mengurutkan ulang kunci objek: bandingkan isi, bukan urutan.
            ->and($proposal->payload['theories'][0]['summary'])->toEqual(['id' => 'Ringkasan usulan uji.', 'en' => null])
            ->and($proposal->payload['theories'][0])->not->toHaveKey('year_label')
            ->and($proposal->source_refs)->toEqual([['title' => 'Rujukan uji', 'url' => 'https://example.org/rujukan-uji']])
            ->and(Theory::count())->toBe($theories)
            ->and(Revision::count())->toBe(0)
            ->and(Cache::has(GraphService::cacheKey('id')))->toBeTrue();

        $this->actingAs($this->user)->get('/akun/usulan')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Account/Proposals')
                ->where('proposals.data.0.name', 'Teori usulan uji')
                ->where('proposals.data.0.status', 'pending'));
    });

    it('menolak slug yang sudah dipakai dan baris yang tidak lolos validator, tanpa membuat usulan', function () {
        rvTheory('teori-ada-uji');

        rvSubmit($this->user, ['slug' => 'teori-ada-uji'])->assertSessionHasErrors('slug');
        rvSubmit($this->user, ['name' => ['id' => '', 'en' => 'Only english']])->assertSessionHasErrors('row.name.id');
        rvSubmit($this->user, ['category' => 'bukan-kategori'])->assertSessionHasErrors('row.category');
        rvSubmit($this->user, ['slug' => 'Slug Salah'])->assertSessionHasErrors('row.slug');

        expect(Proposal::count())->toBe(0);
    });

    it('membuka form koreksi berisi isi teori saat ini dan menyimpan usulan update', function () {
        $theory = rvTheory();

        $this->actingAs($this->user)->get('/akun/usulan/buat?teori=teori-ada-uji')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Account/ProposalForm')
                ->where('theory.slug', 'teori-ada-uji')
                ->where('theory.summary.id', 'Ringkasan lama uji.'));

        rvSubmit($this->user, [
            'slug' => 'teori-ada-uji',
            'name' => ['id' => 'Teori ada uji', 'en' => ''],
            'summary' => ['id' => 'Ringkasan baru uji.', 'en' => ''],
            'category' => 'classical',
            'evidence_status' => 'established',
        ], 'update', 'teori-ada-uji')->assertRedirect('/akun/usulan');

        $proposal = Proposal::sole();
        expect($proposal->action)->toBe('update')
            ->and($proposal->subject_id)->toBe($theory->id)
            ->and($theory->refresh()->summary['id'])->toBe('Ringkasan lama uji.');
    });

    it('menolak koreksi yang tidak mengubah apa pun', function () {
        rvTheory();

        rvSubmit($this->user, [
            'slug' => 'teori-ada-uji',
            'name' => ['id' => 'Teori ada uji', 'en' => ''],
            'summary' => ['id' => 'Ringkasan lama uji.', 'en' => ''],
            'category' => 'classical',
            'evidence_status' => 'established',
        ], 'update', 'teori-ada-uji')->assertSessionHasErrors('row');

        expect(Proposal::count())->toBe(0);
    });

    it('menolak /akun/usulan/buat dan POST /akun/usulan sebelum email diverifikasi', function () {
        $unverified = User::factory()->unverified()->create();

        $this->actingAs($unverified)->get('/akun/usulan/buat')->assertRedirect(route('verification.notice'));
        rvSubmit($unverified)->assertRedirect(route('verification.notice'));

        expect(Proposal::count())->toBe(0);
    });

    it('membatasi POST /akun/usulan 20 per jam per pengguna', function () {
        foreach (range(1, 20) as $i) {
            rvSubmit($this->user, ['slug' => "teori-batas-{$i}"])->assertRedirect('/akun/usulan');
        }
        rvSubmit($this->user, ['slug' => 'teori-batas-21'])->assertStatus(429);

        expect(Proposal::count())->toBe(20);
        rvSubmit($this->curator, ['slug' => 'teori-pengguna-lain'])->assertRedirect('/akun/usulan');
    });
});

describe('antrean tinjauan', function () {
    it('hanya kurator dan admin yang bisa membuka antrean', function () {
        $this->get('/kurasi/tinjauan')->assertRedirect('/masuk');
        $this->actingAs($this->user)->get('/kurasi/tinjauan')->assertForbidden();
        $this->actingAs($this->curator)->get('/kurasi/tinjauan')->assertOk();
        $this->actingAs($this->admin)->get('/kurasi/tinjauan')->assertOk();
    });

    it('menampilkan usulan pending dan banding before/after di halaman detail', function () {
        $theory = rvTheory();
        rvSubmit($this->user, [
            'slug' => 'teori-ada-uji',
            'name' => ['id' => 'Teori ada uji', 'en' => ''],
            'summary' => ['id' => 'Ringkasan baru uji.', 'en' => ''],
            'category' => 'classical',
            'evidence_status' => 'established',
        ], 'update', 'teori-ada-uji');
        $proposal = Proposal::sole();

        $this->actingAs($this->curator)->get('/kurasi/tinjauan')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Curation/Reviews')
                ->where('status', 'pending')
                ->where('proposals.data.0.id', $proposal->id)
                ->where('counts.pending', 1));

        $this->actingAs($this->curator)->get("/kurasi/tinjauan/{$proposal->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Curation/Review')
                ->where('canReview', true)
                ->where('proposal.subject_slug', 'teori-ada-uji')
                ->where('diff', fn ($diff) => collect($diff)->firstWhere('field', 'summary') == [
                    'field' => 'summary',
                    'before' => ['id' => 'Ringkasan lama uji.', 'en' => null],
                    'after' => ['id' => 'Ringkasan baru uji.', 'en' => null],
                    'changed' => true,
                ] && collect($diff)->firstWhere('field', 'name')['changed'] === false));
    });
});

describe('sahkan dan tolak', function () {
    it('sahkan teori baru menulis entitas + claim + revision dan membuang cache graf', function () {
        $proposal = rvProposal($this->user);
        app(GraphService::class)->graph('id');
        expect(Cache::has(GraphService::cacheKey('id')))->toBeTrue();

        $this->actingAs($this->curator)->post("/kurasi/tinjauan/{$proposal->id}/sahkan", ['review_status' => 'unverified'])
            ->assertRedirect('/kurasi/tinjauan')->assertSessionHas('success');

        $theory = Theory::where('slug', 'teori-usulan-uji')->sole();
        $claim = Claim::where('subject_type', 'theory')->where('subject_id', $theory->id)->where('field', Claim::WHOLE_ROW)->sole();
        $revision = Revision::where('subject_type', 'theory')->where('subject_id', $theory->id)->sole();

        expect($theory->name['id'])->toBe('Teori usulan uji')
            ->and($theory->evidence_status)->toBe('speculative')
            ->and($claim->origin)->toBe('user')
            ->and($claim->review_status)->toBe('unverified')
            ->and($claim->reviewed_by)->toBe($this->curator->id)
            ->and($revision->proposal_id)->toBe($proposal->id)
            ->and($revision->before)->toBeNull()
            ->and($revision->user_id)->toBe($this->curator->id)
            ->and($proposal->refresh()->status)->toBe('approved')
            ->and($proposal->reviewer_id)->toBe($this->curator->id)
            ->and($proposal->reviewed_at)->not->toBeNull()
            ->and(Cache::has(GraphService::cacheKey('id')))->toBeFalse();

        expect(collect($this->getJson('/graf.json')->json('nodes'))->pluck('id'))->toContain('t:teori-usulan-uji');
    });

    it('sahkan koreksi hanya mengubah kolom yang diusulkan; persamaan teori tetap', function () {
        $theory = rvTheory();
        $theory->equations()->create(['latex' => 'a = b', 'sort_order' => 0]);
        rvSubmit($this->user, [
            'slug' => 'teori-ada-uji',
            'name' => ['id' => 'Teori ada uji', 'en' => ''],
            'summary' => ['id' => 'Ringkasan baru uji.', 'en' => ''],
            'category' => 'classical',
            'evidence_status' => 'established',
        ], 'update', 'teori-ada-uji');
        $proposal = Proposal::sole();

        $this->actingAs($this->curator)->post("/kurasi/tinjauan/{$proposal->id}/sahkan", ['review_status' => 'unverified'])->assertRedirect();

        $theory->refresh();
        expect($theory->summary['id'])->toBe('Ringkasan baru uji.')
            ->and($theory->equations()->count())->toBe(1)
            ->and(Revision::where('proposal_id', $proposal->id)->sole()->before['summary']['id'])->toBe('Ringkasan lama uji.');
    });

    it('terverifikasi wajib bersumber', function () {
        $proposal = rvProposal($this->user);
        $source = Source::create(['title' => 'Sumber uji', 'kind' => 'web']);

        $this->actingAs($this->curator)->post("/kurasi/tinjauan/{$proposal->id}/sahkan", ['review_status' => 'verified'])
            ->assertSessionHasErrors('source_id');
        expect($proposal->refresh()->status)->toBe('pending')->and(Theory::where('slug', 'teori-usulan-uji')->exists())->toBeFalse();

        $this->actingAs($this->curator)->post("/kurasi/tinjauan/{$proposal->id}/sahkan", ['review_status' => 'verified', 'source_id' => $source->id])
            ->assertRedirect('/kurasi/tinjauan');
        $theory = Theory::where('slug', 'teori-usulan-uji')->sole();
        $claim = Claim::where('subject_type', 'theory')->where('subject_id', $theory->id)->sole();
        expect($claim->review_status)->toBe('verified')->and($claim->source_id)->toBe($source->id);
    });

    it('pengusul = peninjau (non-admin) → 403 untuk sahkan dan tolak, sebelum validasi catatan', function () {
        $proposal = rvProposal($this->curator);

        $this->actingAs($this->curator)->post("/kurasi/tinjauan/{$proposal->id}/sahkan", ['review_status' => 'unverified'])->assertForbidden();
        $this->actingAs($this->curator)->post("/kurasi/tinjauan/{$proposal->id}/tolak", ['review_note' => ''])->assertForbidden();
        $this->actingAs($this->curator)->get("/kurasi/tinjauan/{$proposal->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('canReview', false)->where('proposal.own', true));

        expect($proposal->refresh()->status)->toBe('pending');
    });

    it('admin boleh mengesahkan usulannya sendiri', function () {
        $proposal = rvProposal($this->admin);

        $this->actingAs($this->admin)->post("/kurasi/tinjauan/{$proposal->id}/sahkan", ['review_status' => 'unverified'])->assertRedirect('/kurasi/tinjauan');

        expect($proposal->refresh()->status)->toBe('approved');
    });

    it('pengguna biasa tidak bisa mengesahkan atau menolak', function () {
        $proposal = rvProposal($this->curator);

        $this->actingAs($this->user)->post("/kurasi/tinjauan/{$proposal->id}/sahkan", ['review_status' => 'unverified'])->assertForbidden();
        $this->actingAs($this->user)->post("/kurasi/tinjauan/{$proposal->id}/tolak", ['review_note' => 'Catatan uji'])->assertForbidden();
    });

    it('tolak tanpa catatan → 422; dengan catatan → rejected tanpa menulis entitas', function () {
        $proposal = rvProposal($this->user);

        $this->actingAs($this->curator)->postJson("/kurasi/tinjauan/{$proposal->id}/tolak", ['review_note' => ''])
            ->assertStatus(422)->assertJsonValidationErrors('review_note');
        $this->actingAs($this->curator)->postJson("/kurasi/tinjauan/{$proposal->id}/tolak", ['review_note' => '   '])
            ->assertStatus(422);
        expect($proposal->refresh()->status)->toBe('pending');

        $this->actingAs($this->curator)->post("/kurasi/tinjauan/{$proposal->id}/tolak", ['review_note' => 'Tidak bersumber.'])
            ->assertRedirect('/kurasi/tinjauan');

        expect($proposal->refresh()->status)->toBe('rejected')
            ->and($proposal->review_note)->toBe('Tidak bersumber.')
            ->and($proposal->reviewer_id)->toBe($this->curator->id)
            ->and(Theory::where('slug', 'teori-usulan-uji')->exists())->toBeFalse();

        $this->actingAs($this->user)->get('/akun/usulan')
            ->assertInertia(fn (Assert $page) => $page->where('proposals.data.0.review_note', 'Tidak bersumber.'));
    });

    it('usulan yang sudah ditinjau tidak bisa disahkan atau ditolak lagi', function () {
        $proposal = rvProposal($this->user);
        $this->actingAs($this->curator)->post("/kurasi/tinjauan/{$proposal->id}/sahkan", ['review_status' => 'unverified']);

        $this->actingAs($this->admin)->post("/kurasi/tinjauan/{$proposal->id}/sahkan", ['review_status' => 'unverified'])->assertSessionHasErrors('proposal');
        $this->actingAs($this->admin)->post("/kurasi/tinjauan/{$proposal->id}/tolak", ['review_note' => 'Catatan uji'])->assertSessionHasErrors('proposal');

        expect(Theory::where('slug', 'teori-usulan-uji')->count())->toBe(1)->and($proposal->refresh()->status)->toBe('approved');
    });

    it('memeriksa ulang usulan saat disahkan: slug yang kini terpakai menahan usulan tetap pending', function () {
        $proposal = rvProposal($this->user);
        rvTheory('teori-usulan-uji');

        $this->actingAs($this->curator)->post("/kurasi/tinjauan/{$proposal->id}/sahkan", ['review_status' => 'unverified'])
            ->assertSessionHasErrors('slug');

        expect($proposal->refresh()->status)->toBe('pending')->and(Revision::count())->toBe(0);
    });

    it('klaim usulan dari jalur impor JSON ber-origin web', function () {
        $proposal = rvProposal($this->user);
        $batch = IntakeBatch::create(['type' => 'json', 'user_id' => $this->admin->id, 'status' => 'done']);
        $proposal->update(['batch_id' => $batch->id, 'user_id' => null]);

        $this->actingAs($this->curator)->post("/kurasi/tinjauan/{$proposal->id}/sahkan", ['review_status' => 'unverified'])->assertRedirect();

        $theory = Theory::where('slug', 'teori-usulan-uji')->sole();
        expect(Claim::where('subject_type', 'theory')->where('subject_id', $theory->id)->value('origin'))->toBe('web');
    });
});

it('menampilkan aksi usulkan koreksi menuju form koreksi teori', function () {
    rvTheory();

    $this->actingAs($this->user)->get('/akun/usulan/buat?teori=teori-ada-uji')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('theory.display_name', 'Teori ada uji'));
});
