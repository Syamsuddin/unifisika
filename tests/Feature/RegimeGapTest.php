<?php

use App\Models\Branch;
use App\Models\Claim;
use App\Models\Regime;
use App\Models\Source;
use App\Models\Theory;
use Database\Seeders\BranchSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// F-10 — Peta rezim (docs/23). Angka batas di sini sengaja netral (bukan fakta fisika, docs/20); harapan
// pada seed resmi diturunkan dari basis data, bukan dari daftar yang ditulis tangan. Angka dibanding dengan
// toEqual karena JSON Inertia tidak membedakan 5.0 dan 5.

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

function regTheory(string $slug, string $evidence = 'established', array $extra = []): Theory
{
    return Theory::create([
        'branch_id' => Branch::orderBy('id')->value('id'),
        'slug' => $slug,
        'name' => ['id' => "Nama {$slug}", 'en' => "Name {$slug}"],
        'summary' => ['id' => "Ringkasan {$slug}"],
        'category' => 'core',
        'pillar' => 'gr',
        'evidence_status' => $evidence,
        ...$extra,
    ]);
}

function regRow(Theory $theory, float $min, float $max, bool $tested = true, array $extra = []): Regime
{
    return $theory->regimes()->create([
        'axis' => 'length_m', 'min_exp' => $min, 'max_exp' => $max, 'tested' => $tested, ...$extra,
    ]);
}

function regProps($test, string $query = ''): array
{
    $props = null;
    $test->get('/rezim'.$query)->assertOk()->assertInertia(function (Assert $page) use (&$props) {
        $page->component('Analysis/Regimes')->has('regimes');
        $props = $page->toArray()['props']['regimes'];
    });

    return $props;
}

function regBands(array $props): array
{
    return collect($props['bands'])->map(fn ($b) => $b['theory']['slug'])->all();
}

it('halaman publik kosong bila belum ada wilayah berlaku', function () {
    regTheory('teori-a');

    $props = regProps($this);

    expect($props['axis'])->toBe('length_m')
        ->and($props['axes'])->toBe(Regime::AXES)
        ->and($props['bands'])->toBe([])
        ->and($props['gaps'])->toBe([])
        ->and($props['domain'])->toBeNull();
});

it('menumpuk pita per teori pada sumbu terpilih dengan tanda tested dan fuzzy', function () {
    $a = regTheory('teori-a');
    $b = regTheory('teori-b', 'partial');
    regRow($a, 3, 5, false, ['fuzzy' => false, 'note' => ['id' => 'catatan dua']]);
    regRow($a, -1, 2, true);
    regRow($b, -4, 0, true);
    regRow($b, 10, 20, true, ['axis' => 'energy_ev']); // sumbu lain

    $props = regProps($this);
    $regimesA = $props['bands'][1]['regimes'];

    expect(regBands($props))->toBe(['teori-b', 'teori-a']) // urut batas bawah pertama
        ->and($props['bands'][0]['regimes'])->toHaveCount(1)
        ->and(collect($regimesA)->pluck('min_exp')->all())->toEqual([-1, 3])
        ->and($regimesA[0]['tested'])->toBeTrue()
        ->and($regimesA[0]['fuzzy'])->toBeTrue() // bawaan docs/07
        ->and($regimesA[1]['tested'])->toBeFalse()
        ->and($regimesA[1]['fuzzy'])->toBeFalse()
        ->and($regimesA[1]['note'])->toBe('catatan dua')
        ->and($props['domain'])->toEqual(['min' => -4, 'max' => 5]);
});

it('hanya teori established/partial; speculative, refuted, dan yang terhapus keluar', function () {
    $a = regTheory('teori-a');
    $b = regTheory('teori-b', 'partial');
    $c = regTheory('teori-c', 'speculative');
    $d = regTheory('teori-d', 'refuted');
    $e = regTheory('teori-e');
    foreach ([$a, $b, $c, $d, $e] as $i => $theory) {
        regRow($theory, $i, $i + 1);
    }
    $e->delete(); // soft delete

    expect(regBands(regProps($this)))->toBe(['teori-a', 'teori-b']);
});

it('gap = selang domain tanpa cakupan teruji; tumpang tindih dan bersentuhan digabung', function () {
    $a = regTheory('teori-a');
    $b = regTheory('teori-b');
    $c = regTheory('teori-c', 'partial');
    regRow($a, -3, 0, false); // ekstrapolasi tidak menutup gap
    regRow($a, 0, 2);
    regRow($b, 1, 4);         // bertumpuk dengan 0..2
    regRow($b, 4, 5);         // bersentuhan dengan 1..4
    regRow($c, 7, 8);
    regRow($c, 8, 10, false);

    $props = regProps($this);

    expect($props['domain'])->toEqual(['min' => -3, 'max' => 10])
        ->and($props['gaps'])->toEqual([
            ['min' => -3, 'max' => 0],
            ['min' => 5, 'max' => 7],
            ['min' => 8, 'max' => 10],
        ]);
});

it('tanpa rezim teruji seluruh domain adalah gap; cakupan penuh tidak menyisakan gap', function () {
    $a = regTheory('teori-a');
    regRow($a, -2, 1, false);
    regRow($a, 0, 3, false);

    expect(regProps($this)['gaps'])->toEqual([['min' => -2, 'max' => 3]]);

    regRow($a, -2, 3);
    expect(regProps($this)['gaps'])->toBe([]);
});

it('?sumbu= memilih sumbu; nilai tak dikenal atau bukan teks jatuh ke length_m', function () {
    $a = regTheory('teori-a');
    regRow($a, 0, 1);
    regRow($a, 5, 6, true, ['axis' => 'energy_ev']);

    $energy = regProps($this, '?sumbu=energy_ev');
    expect($energy['axis'])->toBe('energy_ev')
        ->and($energy['bands'][0]['regimes'][0]['min_exp'])->toEqual(5);

    expect(regProps($this, '?sumbu=tidak-ada')['axis'])->toBe('length_m')
        ->and(regProps($this, '?sumbu[]=energy_ev')['axis'])->toBe('length_m')
        ->and(regProps($this, '?sumbu=speed_c')['bands'])->toBe([]);
});

it('status tinjauan teori ikut tampil dan locale aktif dipakai dengan tanda belum diterjemahkan', function () {
    $a = regTheory('teori-a');
    regRow($a, 0, 1, true, ['note' => ['id' => 'catatan satu']]);
    regRow($a, 2, 3, true, ['note' => ['id' => 'catatan dua', 'en' => 'note two']]);

    $id = regProps($this);
    expect($id['bands'][0]['theory']['review_status'])->toBe('unverified')
        ->and($id['bands'][0]['regimes'][0]['untranslated'])->toBe([]);

    $this->post('/bahasa', ['locale' => 'en']);
    $band = regProps($this)['bands'][0];

    expect($band['theory']['name'])->toBe('Name teori-a')
        ->and($band['regimes'][0]['note'])->toBe('catatan satu')
        ->and($band['regimes'][0]['untranslated'])->toBe(['note'])
        ->and($band['regimes'][1]['note'])->toBe('note two')
        ->and($band['regimes'][1]['untranslated'])->toBe([]);
});

it('pada seed resmi pita sama dengan rezim teori established/partial di basis data', function () {
    $this->artisan('unifisika:seed-import', ['path' => 'database/seed/peta-awal.json'])->assertSuccessful();

    foreach (Regime::AXES as $axis) {
        $props = regProps($this, "?sumbu={$axis}");
        $expected = Regime::query()->where('axis', $axis)
            ->whereHas('theory', fn ($q) => $q->whereIn('evidence_status', ['established', 'partial']))
            ->pluck('id')->sort()->values()->all();

        expect(collect($props['bands'])->flatMap(fn ($b) => collect($b['regimes'])->pluck('id'))->sort()->values()->all())
            ->toBe($expected);
        if ($expected === []) {
            expect($props['gaps'])->toBe([])->and($props['domain'])->toBeNull();
        }
    }
});

it('membawa status tinjauan tiap rezim dari klaimnya sendiri; rezim tanpa klaim dibaca belum diverifikasi', function () {
    $a = regTheory('teori-a');
    $plain = regRow($a, -1, 2, true);
    $sourced = regRow($a, 3, 5, false);
    Claim::create(['subject_type' => 'regime', 'subject_id' => $sourced->id, 'field' => '*', 'locale' => null, 'origin' => 'admin',
        'source_id' => Source::create(['title' => 'Sumber uji', 'kind' => 'other'])->id])->forceFill(['review_status' => 'sourced'])->save();

    $regimes = regProps($this)['bands'][0]['regimes'];

    expect(collect($regimes)->pluck('review_status', 'id')->all())->toBe([$plain->id => 'unverified', $sourced->id => 'sourced']);
});
