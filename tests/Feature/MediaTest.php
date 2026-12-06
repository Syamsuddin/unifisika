<?php

use App\Models\Claim;
use App\Models\Media;
use App\Models\Person;
use App\Models\Theory;
use App\Models\User;
use Database\Seeders\BranchSeeder;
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
