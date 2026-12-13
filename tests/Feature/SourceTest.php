<?php

use App\Models\Claim;
use App\Models\Source;
use App\Models\Theory;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// Admin › Sumber (docs/23 F-21 butir 4). Isi uji netral, bukan rujukan fisika nyata (docs/20).
beforeEach(function () {
    $this->admin = User::factory()->role('admin')->create();
    $this->valid = fn (array $overrides = []) => array_replace([
        'title' => 'Judul sumber uji', 'authors' => 'Penulis Uji', 'year' => 1999, 'url' => 'https://example.org/sumber-uji', 'kind' => 'paper',
    ], $overrides);
});

it('menambah dan mengubah sumber lewat dialog', function () {
    $this->actingAs($this->admin)->from('/admin/sumber')->post('/admin/sumber', ($this->valid)())
        ->assertRedirect('/admin/sumber')->assertSessionHasNoErrors()->assertSessionHas('success');
    $source = Source::sole();
    expect($source->only(['title', 'authors', 'year', 'url', 'kind']))
        ->toBe(['title' => 'Judul sumber uji', 'authors' => 'Penulis Uji', 'year' => 1999, 'url' => 'https://example.org/sumber-uji', 'kind' => 'paper']);

    $this->actingAs($this->admin)->put("/admin/sumber/{$source->id}", ($this->valid)(['title' => 'Judul diubah', 'authors' => '', 'year' => '', 'url' => '', 'kind' => 'other']))
        ->assertSessionHasNoErrors();
    expect($source->refresh()->only(['title', 'authors', 'year', 'url', 'kind']))
        ->toBe(['title' => 'Judul diubah', 'authors' => null, 'year' => null, 'url' => null, 'kind' => 'other']);
});

it('menolak data salah dengan 422 tanpa menulis apa pun', function (array $overrides, string $field) {
    $this->actingAs($this->admin)->postJson('/admin/sumber', ($this->valid)($overrides))
        ->assertUnprocessable()->assertJsonValidationErrors($field);

    expect(Source::count())->toBe(0);
})->with([
    'judul kosong' => [['title' => ''], 'title'],
    'judul terlalu panjang' => [['title' => str_repeat('a', 301)], 'title'],
    'url javascript' => [['url' => 'javascript:alert(1)'], 'url'],
    'url ftp' => [['url' => 'ftp://example.org/berkas'], 'url'],
    'url bukan alamat' => [['url' => 'bukan alamat'], 'url'],
    'jenis di luar enum' => [['kind' => 'video'], 'kind'],
    'tahun bukan angka' => [['year' => 'dulu'], 'year'],
]);

it('menerima URL berkarakter non-ASCII seperti rujukan usulan dan baris impor', function () {
    $this->actingAs($this->admin)->post('/admin/sumber', ($this->valid)(['url' => 'https://example.org/wiki/A–B_uji']))
        ->assertSessionHasNoErrors();

    expect(Source::sole()->url)->toBe('https://example.org/wiki/A–B_uji');
});

it('menghapus sumber yang tidak dirujuk klaim', function () {
    $source = Source::create(($this->valid)());

    $this->actingAs($this->admin)->delete("/admin/sumber/{$source->id}")->assertSessionHasNoErrors()->assertSessionHas('success');

    expect(Source::find($source->id))->toBeNull();
});

it('menolak menghapus sumber yang masih dirujuk klaim verified; klaim tetap bersumber', function () {
    $this->seed(BranchSeeder::class);
    $this->artisan('unifisika:seed-import', ['path' => 'database/seed/peta-awal.json'])->assertSuccessful();
    $source = Source::create(($this->valid)());
    $theory = Theory::orderBy('id')->first();
    $claim = $theory->claims()->where('field', Claim::WHOLE_ROW)->sole();
    $claim->source_id = $source->id;
    $claim->review_status = 'verified';
    $claim->save();

    $this->actingAs($this->admin)->deleteJson("/admin/sumber/{$source->id}")
        ->assertUnprocessable()->assertJsonValidationErrors('source')
        ->assertJsonPath('errors.source.0', trans_choice('admin.source_in_use', 1, ['n' => 1]));

    expect(Source::find($source->id))->not->toBeNull()
        ->and($claim->refresh()->only(['source_id', 'review_status']))->toBe(['source_id' => $source->id, 'review_status' => 'verified']);
});

it('menampilkan daftar terurut judul dengan jumlah klaim dan pencarian', function () {
    Source::create(($this->valid)(['title' => 'Beta uji', 'authors' => 'Penulis Dua']));
    Source::create(($this->valid)(['title' => 'Alfa uji']));

    $this->actingAs($this->admin)->get('/admin/sumber')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Sources')
            ->where('sources.data.0.title', 'Alfa uji')
            ->where('sources.data.0.claims_count', 0)
            ->where('kinds', Source::KINDS));

    $this->actingAs($this->admin)->get('/admin/sumber?cari=Dua')
        ->assertInertia(fn (Assert $page) => $page->where('sources.total', 1)->where('sources.data.0.title', 'Beta uji'));
});

it('hanya admin yang mengelola sumber (docs/05)', function () {
    $source = Source::create(($this->valid)());
    foreach (['user', 'curator'] as $role) {
        $user = User::factory()->role($role)->create();
        $this->actingAs($user)->get('/admin/sumber')->assertForbidden();
        $this->actingAs($user)->post('/admin/sumber', ($this->valid)())->assertForbidden();
        $this->actingAs($user)->put("/admin/sumber/{$source->id}", ($this->valid)())->assertForbidden();
        $this->actingAs($user)->delete("/admin/sumber/{$source->id}")->assertForbidden();
    }
    auth()->logout();
    $this->get('/admin/sumber')->assertRedirect('/masuk');

    expect(Source::count())->toBe(1)->and($source->refresh()->title)->toBe('Judul sumber uji');
});
