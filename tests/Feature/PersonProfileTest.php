<?php

use App\Models\Claim;
use App\Models\Person;
use App\Models\Proposal;
use App\Models\Revision;
use App\Models\User;
use App\Services\IntakeService;
use Database\Seeders\BranchSeeder;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

// Profil tokoh diperluas (docs/07 people; Mode Pembaruan 2026-12-13). Nama, tanggal, dan teks di sini sintetis,
// bukan biodata siapa pun (docs/20).

function ppForm(array $overrides = []): array
{
    return array_replace([
        'slug' => 'tokoh-profil-uji', 'name' => 'Tokoh Profil Uji', 'full_name' => 'Tokoh Profil Uji Lengkap',
        'born_year' => 1901, 'died_year' => 1980, 'birth_date' => '1901-02-03', 'death_date' => '1980-04-05',
        'birth_place' => 'Kota uji', 'country' => 'Negeri uji',
        'bio' => ['id' => 'Bio uji', 'en' => 'Test bio'],
        'fields' => ['id' => 'Bidang uji', 'en' => 'Test field'],
        'contributions' => ['id' => 'Kontribusi uji', 'en' => ''],
        'affiliations' => ['Institusi uji A', ' ', 'Institusi uji B'],
        'education' => ['Gelar uji'], 'doctoral_advisors' => [], 'awards' => ['Penghargaan uji (1950)'],
        'website_url' => 'https://contoh.test/tokoh', 'wikidata_qid' => 'Q1',
        'review_status' => 'unverified', 'source_id' => null,
    ], $overrides);
}

function ppRow(array $overrides = []): array
{
    return [
        'slug' => 'tokoh-impor-uji', 'name' => 'Tokoh Impor Uji', 'born_year' => 1920, 'birth_date' => '1920-06-07',
        'country' => 'Negeri uji', 'bio' => ['id' => 'Bio impor uji', 'en' => 'Imported test bio'],
        'contributions' => ['id' => 'Kontribusi impor uji', 'en' => 'Imported test contribution'],
        'affiliations' => ['Institusi uji'], 'wikidata_qid' => 'Q2',
        'source_url' => 'https://contoh.test/sumber-tokoh',
        ...$overrides,
    ];
}

function ppImport(User $admin, array $rows)
{
    $file = UploadedFile::fake()->createWithContent('tokoh-uji.json', json_encode(['schema' => 'unifisika.import.v1', 'people' => $rows], JSON_UNESCAPED_UNICODE));

    return test()->actingAs($admin)->post('/admin/impor/konfirmasi', ['file' => $file]);
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
    $this->admin = User::factory()->role('admin')->create();
    $this->curator = User::factory()->role('curator')->create();
});

describe('form admin tokoh', function () {
    it('menyimpan kolom profil baru dengan klaim origin=admin dan satu revisi; daftar dipangkas, dwibahasa kosong menjadi NULL', function () {
        $this->actingAs($this->admin)->post('/admin/tokoh', ppForm())->assertRedirect();

        $person = Person::where('slug', 'tokoh-profil-uji')->sole();
        expect($person->only(['full_name', 'birth_date', 'death_date', 'birth_place', 'website_url', 'wikidata_qid']))->toBe([
            'full_name' => 'Tokoh Profil Uji Lengkap', 'birth_date' => '1901-02-03', 'death_date' => '1980-04-05',
            'birth_place' => 'Kota uji', 'website_url' => 'https://contoh.test/tokoh', 'wikidata_qid' => 'Q1',
        ])
            ->and($person->affiliations)->toBe(['Institusi uji A', 'Institusi uji B'])
            ->and($person->doctoral_advisors)->toBeNull()
            ->and($person->contributions)->toBe(['id' => 'Kontribusi uji', 'en' => null])
            ->and($person->fields)->toBe(['id' => 'Bidang uji', 'en' => 'Test field'])
            ->and(Claim::where('subject_type', 'person')->where('subject_id', $person->id)->value('origin'))->toBe('admin')
            ->and(Revision::where('subject_type', 'person')->where('subject_id', $person->id)->count())->toBe(1);
    });

    it('menolak tahun yang tidak sepakat dengan tanggal, wafat sebelum lahir, QID, dan URL yang tidak sah', function () {
        $this->actingAs($this->admin)->post('/admin/tokoh', ppForm(['born_year' => 1902]))->assertSessionHasErrors('born_year');
        $this->actingAs($this->admin)->post('/admin/tokoh', ppForm(['death_date' => '1900-01-01', 'died_year' => 1900]))->assertSessionHasErrors('death_date');
        $this->actingAs($this->admin)->post('/admin/tokoh', ppForm(['birth_date' => '1901-02-30']))->assertSessionHasErrors('birth_date');
        $this->actingAs($this->admin)->post('/admin/tokoh', ppForm(['wikidata_qid' => 'Q0', 'website_url' => 'javascript:alert(1)']))
            ->assertSessionHasErrors(['wikidata_qid', 'website_url']);
        $this->actingAs($this->admin)->post('/admin/tokoh', ppForm(['website_url' => 'ftp://contoh.test/tokoh']))->assertSessionHasErrors('website_url');
        expect(Person::count())->toBe(0);
    });

    it('menerima URL situs web berkarakter non-ASCII seperti URL sumber (ImportValidator::sourceUrlRule)', function () {
        $this->actingAs($this->admin)->post('/admin/tokoh', ppForm(['website_url' => 'https://contoh.test/tokoh–uji']))
            ->assertSessionHasNoErrors();

        expect(Person::sole()->website_url)->toBe('https://contoh.test/tokoh–uji');
    });

    it('membuka form ubah dengan kolom profil terisi', function () {
        $this->actingAs($this->admin)->post('/admin/tokoh', ppForm());
        $person = Person::sole();

        $this->actingAs($this->admin)->get("/admin/tokoh/{$person->id}/ubah")->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/PersonForm')
                ->where('person.birth_date', '1901-02-03')
                ->where('person.awards', ['Penghargaan uji (1950)'])
                ->where('person.contributions.id', 'Kontribusi uji'));
    });
});

describe('profil publik', function () {
    it('menampilkan biodata, kontribusi dan bidang menurut locale, daftar, dan tautan; teks tanpa terjemahan ditandai', function () {
        $this->actingAs($this->admin)->post('/admin/tokoh', ppForm());
        auth()->logout();

        $this->withSession(['locale' => 'en'])->get('/tokoh/tokoh-profil-uji')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Explore/Person')
                ->where('person.full_name', 'Tokoh Profil Uji Lengkap')
                ->where('person.birth_date', '1901-02-03')
                ->where('person.birth_place', 'Kota uji')
                ->where('person.fields', 'Test field')
                ->where('person.contributions', 'Kontribusi uji')
                ->where('person.untranslated', ['contributions'])
                ->where('person.affiliations', ['Institusi uji A', 'Institusi uji B'])
                ->where('person.doctoral_advisors', [])
                ->where('person.wikidata_qid', 'Q1')
                ->where('person.review_status', 'unverified'));
    });
});

describe('impor tokoh (people[])', function () {
    it('membuat usulan tokoh berstatus pending tanpa menulis tokoh; sahkan menulis tokoh dengan klaim origin web dan revisi', function () {
        ppImport($this->admin, [ppRow()])->assertRedirect();

        $proposal = Proposal::sole();
        expect($proposal->subject_type)->toBe('person')
            ->and($proposal->status)->toBe('pending')
            ->and($proposal->source_refs)->toEqual([['title' => 'contoh.test', 'url' => 'https://contoh.test/sumber-tokoh']])
            ->and(Person::count())->toBe(0);

        $this->actingAs($this->curator)->get("/kurasi/tinjauan/{$proposal->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('proposal.kind', 'person')->where('proposal.name', 'Tokoh Impor Uji'));

        $this->actingAs($this->curator)->post("/kurasi/tinjauan/{$proposal->id}/sahkan", ['review_status' => 'unverified'])
            ->assertRedirect('/kurasi/tinjauan');

        $person = Person::where('slug', 'tokoh-impor-uji')->sole();
        $claim = Claim::where('subject_type', 'person')->where('subject_id', $person->id)->sole();
        expect($person->birth_date)->toBe('1920-06-07')
            ->and($person->affiliations)->toBe(['Institusi uji'])
            ->and($person->photo_media_id)->toBeNull()
            ->and($claim->origin)->toBe('web')
            ->and($claim->review_status)->toBe('unverified')
            ->and(Revision::where('subject_type', 'person')->where('subject_id', $person->id)->value('proposal_id'))->toBe($proposal->id)
            ->and($proposal->fresh()->status)->toBe('approved');
    });

    it('mengoreksi tokoh yang ada hanya pada kolom yang berubah; kolom lain dan foto tetap', function () {
        $person = Person::create(['slug' => 'tokoh-impor-uji', 'name' => 'Tokoh Impor Uji', 'country' => 'Negeri lama', 'born_year' => 1920]);
        $preview = app(IntakeService::class)->preview(['schema' => 'unifisika.import.v1', 'people' => [
            ['slug' => 'tokoh-impor-uji', 'name' => 'Tokoh Impor Uji', 'born_year' => 1920, 'awards' => ['Penghargaan uji']],
        ]]);
        expect($preview['errors'])->toBe([])
            ->and($preview['rows'][0])->toMatchArray(['table' => 'people', 'action' => 'update', 'changed' => ['awards']]);

        ppImport($this->admin, [['slug' => 'tokoh-impor-uji', 'name' => 'Tokoh Impor Uji', 'awards' => ['Penghargaan uji']]]);
        $this->actingAs($this->curator)->post('/kurasi/tinjauan/'.Proposal::sole()->id.'/sahkan', ['review_status' => 'unverified']);

        expect($person->fresh()->awards)->toBe(['Penghargaan uji'])
            ->and($person->fresh()->country)->toBe('Negeri lama');
    });

    it('tidak membuat usulan untuk baris tokoh yang sama dengan isi basis data', function () {
        Person::create(['slug' => 'tokoh-impor-uji', 'name' => 'Tokoh Impor Uji', 'affiliations' => ['Institusi uji']]);

        ppImport($this->admin, [['slug' => 'tokoh-impor-uji', 'name' => 'Tokoh Impor Uji', 'affiliations' => [' Institusi uji ']]])
            ->assertSessionHasErrors('file');
        expect(Proposal::count())->toBe(0);
    });

    it('mengekspor tokoh tanpa foto, dan berkas ekspor lolos pratinjau tanpa perubahan', function () {
        $this->actingAs($this->admin)->post('/admin/tokoh', ppForm());

        $export = app(IntakeService::class)->export();
        expect($export['people'][0])->toMatchArray(['slug' => 'tokoh-profil-uji', 'birth_date' => '1901-02-03', 'awards' => ['Penghargaan uji (1950)']])
            ->and($export['people'][0])->not->toHaveKey('photo_media_id');

        $preview = app(IntakeService::class)->preview(json_decode(json_encode($export), true));
        expect($preview['errors'])->toBe([])
            ->and($preview['counts']['people'])->toBe(['unchanged' => 1]);
    });
});
