<?php

use App\Models\Branch;
use App\Models\CandidateScore;
use App\Models\Criterion;
use App\Models\Relation;
use App\Models\Theory;
use App\Services\ToeIndexService;
use Database\Seeders\BranchSeeder;
use Database\Seeders\CriterionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// F-22 — Indeks ToE (docs/23; rumus docs/06 P5, parameter config/toe_index.php). Teori, relasi, dan skor memakai
// isi uji netral (bukan fakta fisika, docs/20). Hanya rumpun pertama berbobot > 0 agar T dapat dikendalikan;
// bobot rumpun lain diuji tersendiri.

function ixTheory(string $slug, array $attributes = []): Theory
{
    return Theory::create([
        'branch_id' => Branch::orderBy('id')->value('id'),
        'slug' => $slug,
        'name' => ['id' => "Teori {$slug}"],
        'summary' => ['id' => "Ringkasan {$slug}"],
        'category' => 'classical',
        ...$attributes,
    ]);
}

function ixCandidate(string $slug): Theory
{
    return ixTheory($slug, ['category' => 'extension', 'is_candidate' => true, 'evidence_status' => 'speculative']);
}

function ixLimit(Theory $from, Theory $to, ?string $basis = null): void
{
    Relation::create(['from_theory_id' => $from->id, 'to_theory_id' => $to->id, 'type' => 'limit_of', 'basis' => $basis]);
}

function ixScore(Theory $theory, string $code, float $achievement = 1, string $basis = 'experimental'): void
{
    CandidateScore::create([
        'theory_id' => $theory->id,
        'criterion_id' => Criterion::where('code', $code)->value('id'),
        'achievement' => $achievement,
        'basis' => $basis,
    ]);
}

/** Instans baru tiap hitung: konteks hitung di-memo per instans. */
function ix(): ToeIndexService
{
    return app(ToeIndexService::class);
}

function ixPage(mixed $test, string $query = ''): array
{
    $props = null;
    $test->get("/kandidat{$query}")->assertOk()->assertInertia(function (Assert $page) use (&$props) {
        $page->component('Analysis/Candidates');
        $props = $page->toArray()['props']['index'];
    });

    return $props;
}

beforeEach(function () {
    $this->seed([BranchSeeder::class, CriterionSeeder::class]);
    Branch::where('id', '!=', Branch::orderBy('id')->value('id'))->update(['weight' => 0]);

    // T = {A, B}: dua teori mapan di satu-satunya rumpun berbobot.
    $this->a = ixTheory('mapan-a');
    $this->b = ixTheory('mapan-b');
});

describe('sifat rumus docs/06 P5 (butir 6)', function () {
    it('ToE lengkap = 1,00: menyerap seluruh T dengan bukti kuat dan memenuhi S01–S04', function () {
        $x = ixCandidate('lengkap');
        ixLimit($x, $this->a, 'experimental');
        ixLimit($x, $this->b, 'independent');
        foreach (['S01', 'S02', 'S03', 'S04'] as $code) {
            ixScore($x, $code);
        }

        $index = ix()->forTheory('lengkap');

        expect($index['value'])->toBe(1.0)
            ->and($index['components'])->toBe(['G' => 1, 'U' => 1.0, 'R' => 1.0, 'P' => 1.0])
            ->and($index['profile'])->toBe('inti')
            ->and($index['date'])->toBe(now()->toDateString())
            ->and(array_column($index['frameworks'], 'slug'))->toBe(['lengkap']);
    });

    it('anggota refuted membuat G = 0 sehingga indeks 0 meski komponen lain penuh', function () {
        $y = ixTheory('tertolak', ['category' => 'extension', 'evidence_status' => 'refuted']);
        ixLimit($y, $this->a, 'experimental');
        ixLimit($y, $this->b, 'experimental');
        foreach (['S01', 'S02', 'S03', 'S04'] as $code) {
            ixScore($y, $code);
        }

        $index = ix()->forTheory('tertolak');

        expect($index['value'])->toBe(0.0)
            ->and($index['components']['G'])->toBe(0)
            ->and($index['components']['R'])->toBe(1.0)
            ->and($index['components']['P'])->toBe(1.0);
    });

    it('syarat berbobot 0 pada profil tidak mengubah skor', function () {
        $x = ixCandidate('netral');
        ixLimit($x, $this->a);
        ixScore($x, 'S01', 1, 'independent');
        $before = ix()->forTheory('netral');

        ixScore($x, 'S05');
        ixScore($x, 'S13');
        $after = ix()->forTheory('netral');

        expect($after)->toBe($before);
    });

    it('bobot bukti R dan P: klaim penulis 0,25; independen 1 (R) dan 0,5 (P)', function () {
        $x = ixCandidate('sebagian');
        ixLimit($x, $this->a); // basis NULL = author_claim → e_A = 0,25; B tak terjangkau → 0
        ixScore($x, 'S01', 1, 'independent'); // c = 0,5 dari empat syarat inti

        $index = ix()->forTheory('sebagian');

        expect($index['components'])->toBe(['G' => 1, 'U' => 1.0, 'R' => 0.125, 'P' => 0.125])
            ->and($index['value'])->toBe(0.125);
    });

    it('e_t mengambil rantai terbaik, dan tiap rantai bernilai bobot bukti terkecilnya', function () {
        $x = ixCandidate('rantai');
        $mid = ixTheory('perantara', ['category' => 'extension', 'evidence_status' => 'partial']);
        ixLimit($x, $mid, 'experimental');
        ixLimit($mid, $this->a, 'author_claim'); // rantai X → M → A = min(1; 0,25) = 0,25
        ixLimit($mid, $this->b, 'experimental'); // rantai X → M → B = 1

        expect(ix()->forTheory('rantai')['components']['R'])->toBe(0.625);

        ixLimit($x, $this->a, 'independent'); // rantai langsung lebih baik: e_A = 1

        expect(ix()->forTheory('rantai')['components']['R'])->toBe(1.0);
    });

    it('U = k^(−β): kerangka mandiri dihitung dari rantai limit_of antaranggota', function () {
        $x = ixCandidate('penyerap');
        ixLimit($x, $this->a);

        $two = ix()->index(['t:mapan-a', 't:mapan-b']);
        $absorbed = ix()->index(['t:penyerap', 't:mapan-a']);

        expect($two['components']['U'])->toBe(round(2 ** -0.5, 4))
            ->and(array_column($two['frameworks'], 'slug'))->toBe(['mapan-a', 'mapan-b'])
            ->and($absorbed['components']['U'])->toBe(1.0)
            ->and(array_column($absorbed['frameworks'], 'slug'))->toBe(['penyerap']);
    });

    it('anggota baru yang tidak menyerap anggota lain tidak menaikkan U', function () {
        $x = ixCandidate('tambahan');
        $base = ix()->index(['t:mapan-a']);
        $grown = ix()->index(['t:mapan-a', 't:tambahan']);
        ixLimit($x, $this->b); // menyerap teori di luar himpunan, bukan anggota

        expect($grown['components']['U'])->toBeLessThanOrEqual($base['components']['U'])
            ->and(ix()->index(['t:mapan-a', 't:tambahan'])['components']['U'])->toBeLessThanOrEqual($base['components']['U']);
    });

    it('anggota yang saling menjangkau dihitung satu kerangka mandiri', function () {
        ixLimit($this->a, $this->b);
        ixLimit($this->b, $this->a);

        $index = ix()->index(['t:mapan-a', 't:mapan-b']);

        expect(array_column($index['frameworks'], 'slug'))->toBe(['mapan-a'])
            ->and($index['components']['U'])->toBe(1.0);
    });

    it('anggota berkategori math dibuang; himpunan yang kosong setelahnya tidak menghasilkan angka', function () {
        ixTheory('alat', ['category' => 'math']);

        expect(ix()->index(['t:alat']))->toBeNull()
            ->and(ix()->index(['t:alat', 't:mapan-a']))->toBe(ix()->index(['t:mapan-a']));
    });

    it('w_t = bobot rumpun ÷ jumlah teori T di rumpun itu', function () {
        $second = Branch::orderBy('id')->skip(1)->first();
        $second->update(['weight' => 2]);
        ixTheory('mapan-c', ['branch_id' => $second->id]);

        // T = {A, B} (w = 0,5 masing-masing) + {C} (w = 2): S = {C} → R = 2 / 3.
        expect(ix()->index(['t:mapan-c'])['components']['R'])->toBe(round(2 / 3, 4));
    });

    it('bobot berlaku sama untuk semua kandidat: skor identik menghasilkan angka identik', function () {
        foreach (['kembar-1', 'kembar-2'] as $slug) {
            $c = ixCandidate($slug);
            ixLimit($c, $this->a, 'independent');
            ixScore($c, 'S02', 0, 'experimental');
            ixScore($c, 'S09', 1, 'independent');
        }

        foreach (['inti', 'ketat'] as $profile) {
            $one = ix()->forTheory('kembar-1', $profile);
            $two = ix()->forTheory('kembar-2', $profile);
            expect($one['value'])->toBe($two['value'])
                ->and($one['components'])->toBe($two['components'])
                ->and($one['value'])->toBeGreaterThan(0.0);
        }
    });
});

describe('halaman /kandidat (butir 1–4)', function () {
    beforeEach(function () {
        $this->c1 = ixCandidate('calon-satu');
        $this->c2 = ixCandidate('calon-dua');
        ixScore($this->c1, 'S01'); // inti: P = 1/4; ketat: 1/9
        foreach (['S08', 'S09', 'S10', 'S11', 'S12'] as $code) {
            ixScore($this->c2, $code); // inti: P = 0; ketat: 5/9
        }
    });

    it('menampilkan indeks tiap kandidat, garis dasar, empat indikator kelengkapan, dan tabel kepekaan', function () {
        $index = ixPage($this);

        expect($index['profile'])->toBe('inti')
            ->and($index['profiles'])->toBe(['inti', 'ketat'])
            ->and(array_keys($index['candidates']))->toBe(['calon-dua', 'calon-satu'])
            ->and($index['candidates']['calon-satu']['inti']['value'])->toBe(0.125)
            ->and($index['candidates']['calon-satu']['selected'])->toBeNull()
            ->and($index['baseline']['inti']['value'])->toBe(round(2 ** -0.5 * 0.5, 4))
            ->and(array_column($index['baseline']['inti']['frameworks'], 'slug'))->toBe(['mapan-a', 'mapan-b'])
            ->and(array_keys($index['completeness']))->toBe(['branch_coverage', 'connectedness', 'verification', 'criteria_recorded'])
            ->and($index['completeness']['criteria_recorded'])->toBe(round(4 / 13, 4))
            ->and($index['sensitivity']['profiles'])->toBe(['inti', 'ketat']);

        $ranks = collect($index['sensitivity']['rows'])->mapWithKeys(fn ($row) => [$row['theory']['slug'] => $row['ranks']]);
        expect($ranks['calon-satu']['inti'])->toBe(['value' => 0.125, 'rank' => 1])
            ->and($ranks['calon-dua']['inti'])->toEqual(['value' => 0.0, 'rank' => 2]) // JSON: 0.0 tiba sebagai 0
            ->and($ranks['calon-dua']['ketat']['rank'])->toBe(1)
            ->and($ranks['calon-satu']['ketat']['rank'])->toBe(2);
    });

    it('setiap angka membawa profil, tanggal, komponen G U R P, dan kerangka mandiri; profil selain inti membawa dua angka', function () {
        $index = ixPage($this, '?profil=ketat');
        $pair = $index['candidates']['calon-dua'];

        expect($index['profile'])->toBe('ketat')
            ->and($pair['inti']['profile'])->toBe('inti')
            ->and($pair['selected']['profile'])->toBe('ketat')
            ->and($pair['inti']['value'])->toEqual(0.0)
            ->and($pair['selected']['value'])->toBe(round(0.5 * 5 / 9, 4))
            ->and($index['baseline']['selected']['profile'])->toBe('ketat')
            ->and($index['completeness']['criteria_recorded'])->toBe(round(9 / 13, 4));

        foreach ([$pair['inti'], $pair['selected'], $index['baseline']['inti']] as $number) {
            expect($number)->toHaveKeys(['value', 'profile', 'date', 'components', 'frameworks'])
                ->and(array_keys($number['components']))->toBe(['G', 'U', 'R', 'P']);
        }
    });

    it('?profil= tak dikenal jatuh ke inti', function () {
        $index = ixPage($this, '?profil=bebas');

        expect($index['profile'])->toBe('inti')
            ->and($index['candidates']['calon-satu']['selected'])->toBeNull();
    });

    it('?himpunan= menghitung himpunan pilihan; slug tak dikenal dan anggota math dilaporkan', function () {
        ixTheory('alat', ['category' => 'math']);

        $selection = ixPage($this, '?himpunan=mapan-a,calon-satu,alat,tidak-ada')['selection'];

        expect($selection['error'])->toBeNull()
            ->and($selection['unknown'])->toBe(['tidak-ada'])
            ->and($selection['excluded'])->toBe(['alat'])
            ->and($selection['inti'])->toBe(ix()->index(['t:mapan-a', 't:calon-satu']))
            ->and($selection['selected'])->toBeNull();
    });

    it('himpunan lebih dari 12 teori ditolak tanpa angka; himpunan kosong memberi pesan, bukan angka', function () {
        $slugs = collect(range(1, 13))->map(fn ($i) => "s{$i}")->implode(',');
        $tooMany = ixPage($this, "?himpunan={$slugs}")['selection'];
        $empty = ixPage($this, '?himpunan=tidak-ada')['selection'];

        expect($tooMany['error'])->toBe('too_many')
            ->and($tooMany['max'])->toBe(12)
            ->and($tooMany['inti'])->toBeNull()
            ->and($empty['error'])->toBe('empty')
            ->and($empty['inti'])->toBeNull()
            ->and(ixPage($this)['selection'])->toBeNull();
    });

    it('detail /kandidat/{slug} memuat rincian indeks teori itu sendirian', function () {
        $this->get('/kandidat/calon-satu?profil=ketat')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Analysis/Candidate')
            ->where('index.profile', 'ketat')
            ->where('index.inti.value', 0.125)
            ->where('index.selected.profile', 'ketat')
            ->where('index.inti.frameworks.0.slug', 'calon-satu'));
    });
});

it('garis dasar di bawah ambang kelengkapan bertanda "kurasi belum cukup"; di atas ambang tidak', function () {
    // Satu rumpun berbobot dengan teori T → cakupan 1; keterhubungan 0 (tidak ada akar atau limit_of).
    expect(ix()->baseline()['insufficient'])->toBeTrue();

    $this->a->update(['is_framework_root' => true]);
    ixLimit($this->a, $this->b, 'independent');

    expect(ix()->baseline()['insufficient'])->toBeFalse()
        ->and(ix()->baseline()['index']['frameworks'][0]['is_framework_root'])->toBeTrue();
});

it('pada seed resmi garis dasar bertanda "kurasi belum cukup" (butir 4)', function () {
    // Kembalikan rumpun ke bobot seed tetap (beforeEach menolkan rumpun selain yang pertama), tanpa teori uji.
    Theory::query()->forceDelete();
    Branch::query()->delete();
    $this->seed(BranchSeeder::class);
    $this->artisan('unifisika:seed-import', ['path' => 'database/seed/peta-awal.json'])->assertSuccessful();

    $index = ixPage($this);

    expect($index['baseline']['insufficient'])->toBeTrue()
        ->and($index['baseline']['inti'])->toHaveKeys(['value', 'profile', 'date', 'components', 'frameworks']);
});
