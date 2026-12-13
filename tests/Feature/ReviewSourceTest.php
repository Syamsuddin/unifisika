<?php

use App\Models\Proposal;
use App\Models\Source;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// F-17 Mode Pembaruan 2026-12-13: jadikan sumber dari rujukan usulan (docs/23). Isi uji netral (docs/20).

function rsProposal(?User $proposer = null, string $status = 'pending'): Proposal
{
    return Proposal::create([
        'user_id' => $proposer?->id,
        'action' => 'create',
        'subject_type' => 'experiment',
        'payload' => ['schema' => 'unifisika.import.v1', 'experiments' => [['slug' => 'eksperimen-rujukan-uji', 'name' => ['id' => 'Eksperimen rujukan uji', 'en' => null]]]],
        'source_refs' => [
            ['title' => 'example.org', 'url' => 'https://example.org/rujukan-uji'],
            ['title' => 'example.net', 'url' => 'https://example.net/wiki/A–B_uji'],
        ],
        'status' => $status,
    ]);
}

function rsStore(User $user, Proposal $proposal, array $data = [])
{
    return test()->actingAs($user)->from("/kurasi/tinjauan/{$proposal->id}")
        ->post("/kurasi/tinjauan/{$proposal->id}/sumber", ['ref' => 0, 'title' => 'Judul sumber uji', 'kind' => 'web', ...$data]);
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
    $this->user = User::factory()->create();
    $this->curator = User::factory()->role('curator')->create();
    $this->admin = User::factory()->role('admin')->create();
});

it('mencatat sumber dari rujukan usulan dengan URL dari rujukan, lalu menandainya tercatat di layar tinjauan', function () {
    $proposal = rsProposal($this->user);

    rsStore($this->curator, $proposal, ['ref' => 1, 'title' => 'Artikel uji', 'authors' => 'Penulis Uji', 'year' => 2001, 'kind' => 'paper', 'url' => 'https://penyusup.example/diabaikan'])
        ->assertRedirect("/kurasi/tinjauan/{$proposal->id}")->assertSessionHasNoErrors()->assertSessionHas('success', __('admin.source_from_ref_saved'));

    $source = Source::sole();
    expect($source->only(['title', 'authors', 'year', 'url', 'kind']))
        ->toBe(['title' => 'Artikel uji', 'authors' => 'Penulis Uji', 'year' => 2001, 'url' => 'https://example.net/wiki/A–B_uji', 'kind' => 'paper'])
        ->and($proposal->refresh()->status)->toBe('pending');

    $this->actingAs($this->curator)->get("/kurasi/tinjauan/{$proposal->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('proposal.source_refs.0.source_id', null)
            ->where('proposal.source_refs.1.source_id', $source->id)
            ->where('sourceKinds', Source::KINDS));
});

it('tidak mencatat URL yang sama dua kali', function () {
    $existing = Source::create(['title' => 'Sudah ada uji', 'url' => 'https://example.org/rujukan-uji', 'kind' => 'web']);
    $proposal = rsProposal($this->user);

    rsStore($this->curator, $proposal)->assertSessionHasNoErrors()->assertSessionHas('success', __('admin.source_from_ref_exists'));

    expect(Source::count())->toBe(1)->and(Source::sole()->title)->toBe($existing->title);
});

it('menolak indeks rujukan yang tidak ada, usulan yang bukan pending, dan isian salah tanpa menulis', function (Closure $make, array $data, string $field) {
    rsStore($this->curator, $make($this->user), $data)->assertSessionHasErrors($field);

    expect(Source::count())->toBe(0);
})->with([
    'indeks di luar daftar' => [fn ($u) => rsProposal($u), ['ref' => 2], 'ref'],
    'indeks bukan bilangan' => [fn ($u) => rsProposal($u), ['ref' => 'satu'], 'ref'],
    'usulan sudah disahkan' => [fn ($u) => rsProposal($u, 'approved'), [], 'proposal'],
    'judul kosong' => [fn ($u) => rsProposal($u), ['title' => ''], 'title'],
    'judul terlalu panjang' => [fn ($u) => rsProposal($u), ['title' => str_repeat('a', 301)], 'title'],
    'jenis di luar enum' => [fn ($u) => rsProposal($u), ['kind' => 'video'], 'kind'],
    'tahun bukan angka' => [fn ($u) => rsProposal($u), ['year' => 'dulu'], 'year'],
]);

it('menolak usulan tanpa rujukan pada indeks berapa pun', function () {
    $proposal = rsProposal($this->user);
    $proposal->update(['source_refs' => null]);

    rsStore($this->curator, $proposal)->assertSessionHasErrors('ref');
    expect(Source::count())->toBe(0);
});

it('hanya peninjau yang berhak: pengguna biasa dan kurator pengusul ditolak, admin pengusul boleh, tamu ke halaman masuk', function () {
    rsStore($this->user, rsProposal($this->curator))->assertForbidden();
    rsStore($this->curator, rsProposal($this->curator))->assertForbidden();
    expect(Source::count())->toBe(0);

    rsStore($this->admin, rsProposal($this->admin))->assertSessionHasNoErrors();
    expect(Source::count())->toBe(1);

    $this->app['auth']->forgetGuards();
    $this->post('/kurasi/tinjauan/'.rsProposal()->id.'/sumber', ['ref' => 0, 'title' => 'Judul uji', 'kind' => 'web'])->assertRedirect('/masuk');
});
