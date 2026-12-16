<?php

use App\Models\Branch;
use App\Models\Claim;
use App\Models\Person;
use App\Models\Source;
use App\Models\Theory;
use Database\Seeders\BranchSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// F-25 — beranda bola graf (docs/23, Mode Pembaruan 2026-12-16). Nama dan isi di sini sintetis (docs/20);
// bola dan kartu sorotan digambar klien dari /graf.json, server hanya mengirim hitungan dan tokoh berteori.

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

function landingTheory(string $slug, array $extra = []): Theory
{
    return Theory::create([
        'branch_id' => Branch::orderBy('id')->value('id'),
        'slug' => $slug,
        'name' => ['id' => "Nama {$slug}", 'en' => "Name {$slug}"],
        'summary' => ['id' => "Ringkasan {$slug}"],
        'category' => 'core',
        ...$extra,
    ]);
}

function landingProps($test): array
{
    $props = null;
    $test->get('/')->assertOk()->assertInertia(function (Assert $page) use (&$props) {
        $page->component('Home/Landing')->has('landing.counts')->has('landing.people');
        $props = $page->toArray()['props']['landing'];
    });

    return $props;
}

it('merender beranda dengan hitungan tokoh, persamaan, sumber, dan klaim dari basis data', function () {
    $live = landingTheory('teori-hidup-uji', ['year_sort' => 1900]);
    $gone = landingTheory('teori-terhapus-uji');
    $live->equations()->create(['latex' => 'a = b', 'sort_order' => 0]);
    $gone->equations()->create(['latex' => 'c = d', 'sort_order' => 0]);
    $gone->delete();
    Person::create(['slug' => 'tokoh-a-uji', 'name' => 'Tokoh A Uji']);
    Source::create(['title' => 'Sumber uji', 'kind' => 'other']);
    Claim::create(['subject_type' => 'theory', 'subject_id' => $live->id, 'field' => '*', 'origin' => 'web']);

    $counts = landingProps($this)['counts'];

    expect($counts)->toBe([
        'people' => Person::count(),
        'equations' => 1, // persamaan teori ter-soft-delete tidak dihitung
        'sources' => Source::count(),
        'claims' => Claim::count(),
    ]);
});

it('mengirim hanya tokoh yang punya teori hidup, dengan status tinjauan dan slug teori urut tahun', function () {
    $early = landingTheory('teori-awal-uji', ['year_sort' => 1800]);
    $late = landingTheory('teori-akhir-uji', ['year_sort' => 1950]);
    $gone = landingTheory('teori-hilang-uji');

    $both = Person::create(['slug' => 'tokoh-dua-uji', 'name' => 'Tokoh Dua Uji']);
    $both->theories()->attach([$late->id => ['role' => 'contributor'], $early->id => ['role' => 'founder']]);
    Person::create(['slug' => 'tokoh-yatim-uji', 'name' => 'Tokoh Yatim Uji']);
    $onlyGone = Person::create(['slug' => 'tokoh-hilang-uji', 'name' => 'Tokoh Hilang Uji']);
    $onlyGone->theories()->attach($gone->id, ['role' => 'founder']);
    $gone->delete();

    $people = collect(landingProps($this)['people'])->keyBy('slug');

    expect($people->keys()->all())->toBe(['tokoh-dua-uji'])
        ->and($people['tokoh-dua-uji'])->toMatchArray([
            'name' => 'Tokoh Dua Uji',
            'review_status' => 'unverified', // tanpa klaim baris = status terendah, tidak disembunyikan
            'theories' => ['teori-awal-uji', 'teori-akhir-uji'],
        ]);
});

it('tetap merender beranda pada graf kosong', function () {
    $props = landingProps($this);

    expect($props['people'])->toBe([])
        ->and($props['counts'])->toBe(['people' => 0, 'equations' => 0, 'sources' => 0, 'claims' => 0]);
});

it('memindahkan head to head ke /head-to-head', function () {
    $this->get('/head-to-head')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Analysis/HeadToHead')->has('headToHead'));
    $this->get('/')->assertInertia(fn (Assert $page) => $page->component('Home/Landing')->missing('headToHead'));
});
