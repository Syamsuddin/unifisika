<?php

use App\Models\Claim;
use App\Models\Media;
use App\Models\Person;
use App\Models\Revision;
use App\Models\Theory;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

// F-04 — tokoh dan foto. Teori diambil dari berkas seed resmi; tokoh dan media memakai nama
// placeholder netral karena seed tidak memuat tokoh (docs/20: tes tidak mengarang isi fisika).
beforeEach(function () {
    $this->seed(BranchSeeder::class);
    $this->artisan('unifisika:seed-import', ['path' => 'database/seed/peta-awal.json'])->assertSuccessful();
});

function testMedia(): Media
{
    return Media::create([
        'path' => 'media/foto-uji.webp', 'mime' => 'image/webp', 'width' => 40, 'height' => 40,
        'license' => 'Lisensi uji', 'attribution' => 'Atribusi uji', 'source_url' => 'https://example.test/foto-uji',
    ]);
}

function attachPerson(Theory $theory, Person $person, string $role, int $order = 0): void
{
    DB::table('theory_person')->insert(['theory_id' => $theory->id, 'person_id' => $person->id, 'role' => $role, 'sort_order' => $order]);
}

it('menampilkan daftar tokoh /tokoh untuk tamu dan pengguna, terurut nama, dengan status tinjauan', function () {
    Person::create(['slug' => 'tokoh-b', 'name' => 'Tokoh B']);
    Person::create(['slug' => 'tokoh-a', 'name' => 'Tokoh A']);

    $this->get('/tokoh')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Explore/People')
        ->where('people.data.0.slug', 'tokoh-a')
        ->where('people.data.1.slug', 'tokoh-b')
        ->where('people.data.0.review_status', Claim::REVIEW_STATUSES[0])
        ->where('people.data.0.photo', null));

    $this->actingAs(User::factory()->create())->get('/tokoh')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Explore/People'));
});

it('mencari tokoh menurut nama; wildcard LIKE di kata kunci dibaca harfiah', function () {
    Person::create(['slug' => 'tokoh-cari', 'name' => 'Tokoh Cari']);
    Person::create(['slug' => 'tokoh-lain', 'name' => 'Tokoh Lain']);

    $this->get('/tokoh?cari=cari')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('people.data', 1)
        ->where('people.data.0.slug', 'tokoh-cari')
        ->where('filters.cari', 'cari'));

    $this->get('/tokoh?cari=%25')->assertOk()->assertInertia(fn (Assert $page) => $page->has('people.data', 0));
});

it('menampilkan detail tokoh dengan teori terkait dikelompokkan per peran menurut urutan docs/07', function () {
    $person = Person::create(['slug' => 'tokoh-uji', 'name' => 'Tokoh Uji']);
    [$a, $b, $c] = Theory::orderBy('id')->take(3)->get()->all();
    attachPerson($a, $person, 'critic');
    attachPerson($b, $person, 'founder');
    attachPerson($c, $person, 'founder');

    $this->get('/tokoh/tokoh-uji')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Explore/Person')
        ->where('person.slug', 'tokoh-uji')
        ->has('person.roles', 2)
        ->where('person.roles.0.role', 'founder')
        ->has('person.roles.0.theories', 2)
        ->where('person.roles.1.role', 'critic')
        ->where('person.roles.1.theories.0.slug', $a->slug)
        ->where('person.review_status', Claim::REVIEW_STATUSES[0]));
});

it('tidak menampilkan teori ter-soft-delete di detail tokoh', function () {
    $person = Person::create(['slug' => 'tokoh-uji', 'name' => 'Tokoh Uji']);
    $theory = Theory::orderBy('id')->first();
    attachPerson($theory, $person, 'founder');
    $theory->delete();

    $this->get('/tokoh/tokoh-uji')->assertOk()->assertInertia(fn (Assert $page) => $page->has('person.roles', 0));
});

it('mengembalikan 404 untuk slug tokoh yang tidak ada', function () {
    $this->get('/tokoh/tidak-ada')->assertNotFound();
});

it('foto tokoh membawa URL, lisensi, atribusi, dan URL sumber; tanpa foto bernilai null (inisial)', function () {
    $media = testMedia();
    Person::create(['slug' => 'tokoh-foto', 'name' => 'Tokoh Foto', 'photo_media_id' => $media->id]);
    Person::create(['slug' => 'tokoh-polos', 'name' => 'Tokoh Polos']);

    $this->get('/tokoh/tokoh-foto')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('person.photo.url', Storage::disk('public')->url('media/foto-uji.webp'))
        ->where('person.photo.license', 'Lisensi uji')
        ->where('person.photo.attribution', 'Atribusi uji')
        ->where('person.photo.source_url', 'https://example.test/foto-uji'));

    $this->get('/tokoh/tokoh-polos')->assertOk()->assertInertia(fn (Assert $page) => $page->where('person.photo', null));
});

it('memuat tokoh teori beserta peran dan foto di detail kartu /teori/{slug}, urut sort_order', function () {
    $theory = Theory::orderBy('id')->first();
    $media = testMedia();
    $second = Person::create(['slug' => 'tokoh-dua', 'name' => 'Tokoh Dua']);
    $first = Person::create(['slug' => 'tokoh-satu', 'name' => 'Tokoh Satu', 'photo_media_id' => $media->id]);
    attachPerson($theory, $second, 'tester', 2);
    attachPerson($theory, $first, 'founder', 1);

    $people = $this->getJson("/teori/{$theory->slug}")->assertOk()->json('people');

    expect(collect($people)->pluck('slug')->all())->toBe(['tokoh-satu', 'tokoh-dua'])
        ->and($people[0]['role'])->toBe('founder')
        ->and($people[0]['photo'])->toMatchArray(['license' => 'Lisensi uji', 'attribution' => 'Atribusi uji', 'source_url' => 'https://example.test/foto-uji'])
        ->and($people[1]['role'])->toBe('tester')
        ->and($people[1]['photo'])->toBeNull()
        ->and($people[1]['review_status'])->toBe(Claim::REVIEW_STATUSES[0]);
});

it('membawa status tinjauan klaim seluruh baris tokoh, bukan selalu unverified', function () {
    $person = Person::create(['slug' => 'tokoh-uji', 'name' => 'Tokoh Uji']);
    // review_status sengaja tak fillable (diatur ReviewService); setup tes mengisinya langsung.
    $person->claims()->make(['field' => Claim::WHOLE_ROW, 'locale' => null, 'origin' => 'admin'])
        ->forceFill(['review_status' => 'sourced'])->save();

    $this->get('/tokoh/tokoh-uji')->assertOk()->assertInertia(fn (Assert $page) => $page->where('person.review_status', 'sourced'));
});

/**
 * UploadedFile::fake() menebak mime dari nama berkas; berkas sementara sungguhan membuat validasi membaca
 * mime dari isinya (finfo), seperti unggahan nyata.
 */
function realUpload(string $name, string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'unggah');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, null, null, true);
}

// Slice 4b — unggah media (docs/21 §Unggah media, docs/20 #11) dan foto di form tokoh.
describe('admin media', function () {
    beforeEach(function () {
        Storage::fake('public');
        $this->admin = User::factory()->role('admin')->create();
        $this->meta = ['license' => 'Lisensi uji', 'attribution' => 'Atribusi uji', 'source_url' => 'https://example.test/sumber'];
    });

    it('menyimpan unggahan admin di disk public dengan nama acak, mime dari isi, dan ukuran piksel', function () {
        $this->actingAs($this->admin)
            ->post('/admin/media', ['file' => UploadedFile::fake()->image('foto-asli.jpg', 64, 48)] + $this->meta)
            ->assertRedirect('/admin/media')->assertSessionHas('success');

        $media = Media::sole();
        expect($media->path)->toStartWith('media/')->not->toContain('foto-asli')
            ->and($media->mime)->toBe('image/jpeg')
            ->and([$media->width, $media->height])->toBe([64, 48])
            ->and($media->only(['license', 'attribution', 'source_url']))->toBe($this->meta)
            ->and($media->uploaded_by)->toBe($this->admin->id);
        Storage::disk('public')->assertExists($media->path);
    });

    it('menolak unggahan tanpa lisensi, atribusi, atau URL sumber dengan 422 dan tidak menyimpan apa pun', function (string $field) {
        $this->actingAs($this->admin)
            ->postJson('/admin/media', ['file' => UploadedFile::fake()->image('foto.png')] + array_merge($this->meta, [$field => '']))
            ->assertStatus(422)->assertJsonValidationErrors($field);

        expect(Media::count())->toBe(0)->and(Storage::disk('public')->allFiles())->toBe([]);
    })->with(['license', 'attribution', 'source_url']);

    it('menolak SVG, berkas bukan gambar berekstensi gambar, berkas di atas 2 MB, dan URL sumber bukan http(s)', function (Closure $payload, string $field) {
        $this->actingAs($this->admin)->postJson('/admin/media', $payload($this->meta))
            ->assertStatus(422)->assertJsonValidationErrors($field);

        expect(Media::count())->toBe(0);
    })->with([
        'svg menyamar png' => [fn ($m) => ['file' => realUpload('a.png', '<svg xmlns="http://www.w3.org/2000/svg"/>')] + $m, 'file'],
        'teks menyamar png' => [fn ($m) => ['file' => realUpload('a.png', 'bukan gambar')] + $m, 'file'],
        'di atas 2 MB' => [fn ($m) => ['file' => UploadedFile::fake()->image('b.jpg')->size(2049)] + $m, 'file'],
        'url javascript' => [fn ($m) => ['file' => UploadedFile::fake()->image('c.jpg'), 'source_url' => 'javascript:alert(1)'] + $m, 'source_url'],
        'url ftp' => [fn ($m) => ['file' => UploadedFile::fake()->image('d.jpg'), 'source_url' => 'ftp://example.test/berkas'] + $m, 'source_url'],
    ]);

    it('menerima URL sumber berkarakter non-ASCII seperti rujukan usulan dan baris impor', function () {
        $this->actingAs($this->admin)
            ->post('/admin/media', ['file' => UploadedFile::fake()->image('e.jpg')] + array_merge($this->meta, ['source_url' => 'https://example.test/wiki/A–B_uji']))
            ->assertSessionHasNoErrors();

        expect(Media::sole()->source_url)->toBe('https://example.test/wiki/A–B_uji');
    });

    it('membatasi kelola media untuk admin (docs/05)', function (string $role) {
        $user = User::factory()->role($role)->create();
        $media = testMedia();

        $this->actingAs($user)->get('/admin/media')->assertForbidden();
        $this->actingAs($user)->post('/admin/media', ['file' => UploadedFile::fake()->image('d.jpg')] + $this->meta)->assertForbidden();
        $this->actingAs($user)->delete("/admin/media/{$media->id}")->assertForbidden();
        expect(Media::count())->toBe(1);
    })->with(['user', 'curator']);

    it('mengarahkan tamu ke halaman masuk', function () {
        $this->get('/admin/media')->assertRedirect('/masuk');
    });

    it('mendaftar media dengan URL, kredit, dan jumlah tokoh pemakainya', function () {
        $media = testMedia();
        Person::create(['slug' => 'tokoh-foto', 'name' => 'Tokoh Foto', 'photo_media_id' => $media->id]);

        $this->actingAs($this->admin)->get('/admin/media')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Media')
            ->where('media.data.0.id', $media->id)
            ->where('media.data.0.people_count', 1)
            ->where('media.data.0.license', 'Lisensi uji')
            ->where('media.data.0.url', Storage::disk('public')->url($media->path)));
    });

    it('menghapus media: berkas dibuang, foto tokoh dilepas dengan satu revisi per tokoh', function () {
        Storage::disk('public')->put('media/foto-uji.webp', 'isi');
        $media = testMedia();
        $person = Person::create(['slug' => 'tokoh-foto', 'name' => 'Tokoh Foto', 'photo_media_id' => $media->id]);

        $this->actingAs($this->admin)->from('/admin/media')->delete("/admin/media/{$media->id}")
            ->assertRedirect('/admin/media')->assertSessionHas('success');

        expect(Media::count())->toBe(0)->and($person->refresh()->photo_media_id)->toBeNull();
        Storage::disk('public')->assertMissing('media/foto-uji.webp');
        $revision = Revision::where('subject_type', $person->getMorphClass())->where('subject_id', $person->id)->sole();
        expect($revision->before['photo_media_id'])->toBe($media->id)
            ->and($revision->after['photo_media_id'])->toBeNull()
            ->and($revision->user_id)->toBe($this->admin->id);
    });
});

describe('foto di form tokoh', function () {
    beforeEach(function () {
        $this->admin = User::factory()->role('admin')->create();
        $this->person = Person::create(['slug' => 'tokoh-uji', 'name' => 'Tokoh Uji']);
        $this->payload = fn (array $extra = []) => ['slug' => 'tokoh-uji', 'name' => 'Tokoh Uji', 'review_status' => 'unverified'] + $extra;
    });

    it('menawarkan pilihan media beserta kreditnya di form tokoh', function () {
        $media = testMedia();

        $this->actingAs($this->admin)->get("/admin/tokoh/{$this->person->id}/ubah")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/PersonForm')
            ->where('mediaOptions.0.value', $media->id)
            ->where('mediaOptions.0.photo.attribution', 'Atribusi uji')
            ->where('mediaOptions.0.photo.source_url', 'https://example.test/foto-uji'));
    });

    it('memasang dan melepas foto lewat ReviewService dengan revisi; foto tampil di /tokoh', function () {
        $media = testMedia();

        $this->actingAs($this->admin)->put("/admin/tokoh/{$this->person->id}", ($this->payload)(['photo_media_id' => $media->id]))
            ->assertSessionHasNoErrors();
        expect($this->person->refresh()->photo_media_id)->toBe($media->id);
        $this->get('/tokoh/tokoh-uji')->assertInertia(fn (Assert $page) => $page->where('person.photo.license', 'Lisensi uji'));

        $this->actingAs($this->admin)->put("/admin/tokoh/{$this->person->id}", ($this->payload)(['photo_media_id' => null]))
            ->assertSessionHasNoErrors();
        expect($this->person->refresh()->photo_media_id)->toBeNull();

        $revisions = Revision::where('subject_type', $this->person->getMorphClass())->where('subject_id', $this->person->id)->orderBy('id')->get();
        expect($revisions)->toHaveCount(2)
            ->and($revisions[0]->after['photo_media_id'])->toBe($media->id)
            ->and($revisions[1]->after['photo_media_id'])->toBeNull();
    });

    it('membiarkan foto tetap bila photo_media_id tidak dikirim', function () {
        $media = testMedia();
        $this->person->forceFill(['photo_media_id' => $media->id])->save();

        $this->actingAs($this->admin)->put("/admin/tokoh/{$this->person->id}", ($this->payload)())->assertSessionHasNoErrors();

        expect($this->person->refresh()->photo_media_id)->toBe($media->id);
    });

    it('menolak photo_media_id yang tidak ada dengan 422', function () {
        $this->actingAs($this->admin)->putJson("/admin/tokoh/{$this->person->id}", ($this->payload)(['photo_media_id' => 999999]))
            ->assertStatus(422)->assertJsonValidationErrors('photo_media_id');

        expect($this->person->refresh()->photo_media_id)->toBeNull();
    });
});
