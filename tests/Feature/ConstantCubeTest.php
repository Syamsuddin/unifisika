<?php

use App\Models\Branch;
use App\Models\Theory;
use App\Models\Variable;
use App\Services\GraphService;
use Database\Seeders\BranchSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// F-08 — Kubus konstanta (docs/23). Slug sumbu `c`, `G`, `hbar`/`h` berasal dari kriteria terima;
// selebihnya isi uji sengaja netral (bukan fakta fisika, docs/20). Harapan pada seed resmi
// diturunkan dari basis data dengan SQL, bukan dari daftar slug yang ditulis tangan.

const CUBE_CORNERS = ['none', 'c', 'G', 'hbar', 'c+G', 'c+hbar', 'G+hbar', 'c+G+hbar'];

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

function cubeTheory(string $slug, array $extra = []): Theory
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

function cubeVariable(string $slug): Variable
{
    return Variable::create([
        'slug' => $slug, 'symbol' => "sim-{$slug}", 'name' => ['id' => "Variabel {$slug}", 'en' => "Variable {$slug}"],
        'unit' => 'u', 'dimension' => 'd', 'kind' => 'constant',
    ]);
}

function cubeUse(Theory $theory, Variable ...$variables): void
{
    foreach ($variables as $i => $variable) {
        DB::table('theory_variable')->insert([
            'theory_id' => $theory->id, 'variable_id' => $variable->id, 'note' => null, 'sort_order' => $i,
        ]);
    }
}

function cubeProps($test): array
{
    app(GraphService::class)->flush(); // tulis pivot lewat DB::table tidak memicu observer

    $props = null;
    $test->get('/konstanta')->assertOk()->assertInertia(function (Assert $page) use (&$props) {
        $page->component('Variables/ConstantCube')->has('cube');
        $props = $page->toArray()['props']['cube'];
    });

    return $props;
}

function cubeCorner(array $props, string $key): array
{
    return collect($props['corners'])->firstWhere('key', $key);
}

function cubeSlugs(array $corner): array
{
    return collect($corner['theories'])->pluck('slug')->sort()->values()->all();
}

/** Graf netral: tiap teori memakai gabungan sumbu berbeda; `h` dan `hbar` sama-sama sumbu ħ. */
function cubeFixture(): array
{
    $c = cubeVariable('c');
    $g = cubeVariable('G');
    $hbar = cubeVariable('hbar');
    $h = cubeVariable('h');
    $other = cubeVariable('var-lain');

    $t = [
        'tanpa' => cubeTheory('tanpa'),
        'hanya-c' => cubeTheory('hanya-c'),
        'hanya-h' => cubeTheory('hanya-h'),
        'c-g' => cubeTheory('c-g'),
        'dua-h' => cubeTheory('dua-h'),
        'semua' => cubeTheory('semua'),
        'spekulatif' => cubeTheory('spekulatif', ['evidence_status' => 'speculative']),
    ];
    cubeUse($t['tanpa'], $other);
    cubeUse($t['hanya-c'], $c, $other);
    cubeUse($t['hanya-h'], $h);
    cubeUse($t['c-g'], $g, $c);
    cubeUse($t['dua-h'], $hbar, $h); // dua slug ħ dihitung satu sumbu
    cubeUse($t['semua'], $c, $g, $hbar);
    cubeUse($t['spekulatif'], $g, $h);

    return $t;
}

it('halaman publik menampilkan delapan sudut c/G/ħ dalam urutan tetap', function () {
    cubeFixture();

    $props = cubeProps($this);

    expect(array_keys($props))->toBe(['axes', 'corners', 'total'])
        ->and(collect($props['corners'])->pluck('key')->all())->toBe(CUBE_CORNERS)
        ->and(cubeCorner($props, 'c+hbar')['constants'])->toBe(['c', 'hbar'])
        ->and($props['total'])->toBe(7);
});

it('teori ditempatkan menurut himpunan tepat konstanta yang dipakai (theory_variable)', function () {
    cubeFixture();

    $props = cubeProps($this);

    expect(cubeSlugs(cubeCorner($props, 'none')))->toBe(['tanpa'])
        ->and(cubeSlugs(cubeCorner($props, 'c')))->toBe(['hanya-c'])
        ->and(cubeSlugs(cubeCorner($props, 'hbar')))->toBe(['dua-h', 'hanya-h'])
        ->and(cubeSlugs(cubeCorner($props, 'c+G')))->toBe(['c-g'])
        ->and(cubeSlugs(cubeCorner($props, 'G+hbar')))->toBe(['spekulatif'])
        ->and(cubeSlugs(cubeCorner($props, 'c+G+hbar')))->toBe(['semua'])
        // Tiap teori tepat di satu sudut.
        ->and(collect($props['corners'])->sum(fn ($c) => count($c['theories'])))->toBe($props['total']);
});

it('sudut tanpa teori established ditandai kosong', function () {
    cubeFixture();

    $props = cubeProps($this);
    $empty = collect($props['corners'])->where('empty', true)->pluck('key')->values()->all();

    // G dan c+hbar tanpa teori; G+hbar hanya berisi teori spekulatif (tetap ditampilkan).
    expect($empty)->toBe(['G', 'c+hbar', 'G+hbar'])
        ->and(cubeCorner($props, 'G+hbar')['established'])->toBe(0)
        ->and(cubeSlugs(cubeCorner($props, 'G+hbar')))->toBe(['spekulatif'])
        ->and(cubeCorner($props, 'hbar')['established'])->toBe(2);

    // Teori spekulatif menjadi mapan → sudutnya tidak lagi kosong.
    Theory::where('slug', 'spekulatif')->first()->update(['evidence_status' => 'established']);
    expect(cubeCorner(cubeProps($this), 'G+hbar')['empty'])->toBeFalse();
});

it('sumbu membawa variabel dari graf; sumbu ħ memakai hbar sebelum h', function () {
    cubeFixture();

    $axes = collect(cubeProps($this)['axes'])->keyBy('key');

    expect($axes->keys()->all())->toBe(['c', 'G', 'hbar'])
        ->and($axes['hbar']['slugs'])->toBe(['hbar', 'h'])
        ->and($axes['hbar']['variable']['slug'])->toBe('hbar')
        ->and($axes['c']['variable']['symbol'])->toBe('sim-c')
        ->and($axes['G']['variable']['review_status'])->toBe('unverified');

    Variable::where('slug', 'hbar')->delete();
    expect(collect(cubeProps($this)['axes'])->keyBy('key')['hbar']['variable']['slug'])->toBe('h');

    Variable::where('slug', 'h')->delete();
    expect(collect(cubeProps($this)['axes'])->keyBy('key')['hbar']['variable'])->toBeNull();
});

it('tanpa teori semua sudut kosong; status unverified tampil; teori ter-soft-delete keluar', function () {
    expect(collect(cubeProps($this)['corners'])->every(fn ($c) => $c['empty'] && $c['theories'] === []))->toBeTrue();

    $t = cubeFixture();
    $props = cubeProps($this);
    expect(cubeCorner($props, 'c+G+hbar')['theories'][0]['review_status'])->toBe('unverified');

    $t['semua']->delete(); // soft delete
    $props = cubeProps($this);
    expect(cubeCorner($props, 'c+G+hbar')['theories'])->toBe([])
        ->and(cubeCorner($props, 'c+G+hbar')['empty'])->toBeTrue()
        ->and($props['total'])->toBe(6);
});

it('mengikuti locale aktif', function () {
    cubeFixture();

    $this->post('/bahasa', ['locale' => 'en']);

    expect(cubeCorner(cubeProps($this), 'c')['theories'][0]['name'])->toBe('Name hanya-c');
});

it('pada seed resmi sudut sama dengan hitungan SQL atas basis data', function () {
    $this->artisan('unifisika:seed-import', ['path' => 'database/seed/peta-awal.json'])->assertSuccessful();

    $props = cubeProps($this);

    $axisSql = "CASE variables.slug WHEN 'c' THEN 'c' WHEN 'G' THEN 'G' ELSE 'hbar' END";
    $used = DB::table('theory_variable')
        ->join('variables', 'variables.id', '=', 'theory_variable.variable_id')
        ->whereIn('variables.slug', ['c', 'G', 'hbar', 'h'])
        ->selectRaw("theory_variable.theory_id, {$axisSql} as axis")
        ->get()->groupBy('theory_id')
        ->map(fn ($rows) => $rows->pluck('axis')->unique()->all());

    $expected = Theory::all(['id', 'slug', 'evidence_status'])->groupBy(function (Theory $t) use ($used) {
        $axes = array_values(array_intersect(['c', 'G', 'hbar'], $used->get($t->id, [])));

        return $axes === [] ? 'none' : implode('+', $axes);
    });

    foreach (CUBE_CORNERS as $key) {
        $members = $expected->get($key, collect());
        $corner = cubeCorner($props, $key);
        expect(cubeSlugs($corner))->toBe($members->pluck('slug')->sort()->values()->all())
            ->and($corner['empty'])->toBe($members->where('evidence_status', 'established')->isEmpty());
    }
    expect($props['total'])->toBe(Theory::count());
});
