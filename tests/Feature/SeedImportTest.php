<?php

use App\Models\Branch;
use App\Models\Claim;
use App\Models\Revision;
use App\Models\Theory;
use App\Models\Variable;
use App\Services\IntakeService;
use Database\Seeders\BranchSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

const SEED_FILE = 'database/seed/peta-awal.json';

function seedPayload(): array
{
    return json_decode(file_get_contents(base_path(SEED_FILE)), true, 512, JSON_THROW_ON_ERROR);
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

it('menyemai 13 rumpun dengan bobot docs/07 tanpa menimpa hasil kurasi', function () {
    expect(Branch::count())->toBe(13)
        ->and(Branch::where('weight', 0)->pluck('slug')->sort()->values()->all())
        ->toBe(['kandidat-penyatuan', 'matematika-penopang', 'teori-terbantah']);

    $branch = Branch::where('slug', 'zat-mampat')->first();
    expect($branch->name)->toBe(['id' => 'Zat mampat', 'en' => null]);

    $branch->update(['name' => ['id' => 'Nama hasil kurasi', 'en' => null]]);
    $this->seed(BranchSeeder::class);

    expect(Branch::count())->toBe(13)
        ->and($branch->fresh()->name['id'])->toBe('Nama hasil kurasi');
});

it('memuat isi awal sesuai jumlah kriteria F-01 setelah setup awal', function () {
    $this->artisan('unifisika:seed-import', ['path' => SEED_FILE])->assertSuccessful();

    expect([
        'theories' => DB::table('theories')->count(),
        'experiments' => DB::table('experiments')->count(),
        'open_problems' => DB::table('open_problems')->count(),
        'variables' => DB::table('variables')->count(),
        'relations' => DB::table('relations')->count(),
        'experiment_theory' => DB::table('experiment_theory')->count(),
        'problem_theory' => DB::table('problem_theory')->count(),
    ])->toBe([
        'theories' => 62,
        'experiments' => 23,
        'open_problems' => 2,
        'variables' => 80,
        'relations' => 99,
        'experiment_theory' => 31,
        'problem_theory' => 4,
    ]);
});

it('hanya mengimpor pemakaian variabel pada teori dan menyimpan teks rumus seed apa adanya', function () {
    $payload = seedPayload();
    $this->artisan('unifisika:seed-import', ['path' => SEED_FILE])->assertSuccessful();

    $theoryUses = collect($payload['theory_variables'])->where('node_kind', 'theory');
    $withEquation = collect($payload['theories'])->filter(fn (array $t) => filled($t['equation_text'] ?? null));

    expect(DB::table('theory_variable')->count())->toBe($theoryUses->count())
        ->and(DB::table('equations')->count())->toBe($withEquation->count());

    $sample = $withEquation->first();
    expect(Theory::where('slug', $sample['slug'])->first()->equations->first()->latex)->toBe($sample['equation_text']);
});

it('mencatat satu klaim ai unverified dan satu revisi pembuatan untuk tiap entitas', function () {
    $this->artisan('unifisika:seed-import', ['path' => SEED_FILE])->assertSuccessful();

    $entities = 62 + 23 + 2 + 80 + 99;

    expect(Claim::count())->toBe($entities)
        ->and(Claim::where('origin', 'ai')->where('review_status', 'unverified')->where('field', '*')->whereNull('source_id')->count())->toBe($entities)
        ->and(Claim::distinct()->pluck('subject_type')->sort()->values()->all())
        ->toBe(['experiment', 'open_problem', 'relation', 'theory', 'variable'])
        ->and(Revision::count())->toBe($entities)
        ->and(Revision::whereNull('before')->count())->toBe($entities);

    $theory = Theory::first();
    $revision = Revision::where('subject_type', 'theory')->where('subject_id', $theory->id)->first();
    expect($revision->after['slug'])->toBe($theory->slug)
        ->and($theory->claims()->count())->toBe(1);
});

it('menyimpan isi dwibahasa opsional yang kosong sebagai NULL dan en kosong sebagai null', function () {
    $payload = seedPayload();
    $this->artisan('unifisika:seed-import', ['path' => SEED_FILE])->assertSuccessful();

    $blank = collect($payload['variables'])->first(fn (array $v) => ($v['evolution']['id'] ?? '') === '');
    $variable = Variable::where('slug', $blank['slug'])->first();

    expect($variable->evolution)->toBeNull()
        ->and($variable->name)->toBe(['id' => $blank['name']['id'], 'en' => null]);
});

it('membedakan slug variabel yang hanya berbeda huruf besar-kecil', function () {
    $payload = seedPayload();
    $this->artisan('unifisika:seed-import', ['path' => SEED_FILE])->assertSuccessful();

    $pair = collect($payload['variables'])->groupBy(fn (array $v) => mb_strtolower($v['slug']))->first(fn ($g) => $g->count() > 1);

    foreach ($pair as $row) {
        expect(Variable::where('slug', $row['slug'])->get())->toHaveCount(1)
            ->and(Variable::where('slug', $row['slug'])->value('symbol'))->toBe($row['symbol']);
    }
});

it('mengisi year_sort dari year_label', function () {
    $payload = seedPayload();
    $this->artisan('unifisika:seed-import', ['path' => SEED_FILE])->assertSuccessful();

    foreach ($payload['theories'] as $row) {
        expect(Theory::where('slug', $row['slug'])->value('year_sort'))
            ->toBe(IntakeService::yearSortFrom($row['year_label'] ?? null));
    }
    expect(Theory::whereNull('year_sort')->count())->toBe(0);
});

it('menurunkan year_sort secara deterministik', function (?string $label, ?int $expected) {
    expect(IntakeService::yearSortFrom($label))->toBe($expected);
})->with([
    'tahun tunggal' => ['1999', 1999],
    'rentang' => ['1900–1910', 1900],
    'tanggal lengkap' => ['12 Mei 1999', 1999],
    'sebelum masehi' => ['~300 SM; 1600', -300],
    'akhiran kata' => ['1970–1990an', 1970],
    'sampai kini' => ['1980–kini', 1980],
    'tanpa angka' => ['terbuka', null],
    'kosong' => [null, null],
]);

it('menolak seed-import pada basis data graf yang tidak kosong', function () {
    $this->artisan('unifisika:seed-import', ['path' => SEED_FILE])->assertSuccessful();

    $this->artisan('unifisika:seed-import', ['path' => SEED_FILE])
        ->expectsOutputToContain('Basis data graf tidak kosong')
        ->assertFailed();

    expect(Theory::count())->toBe(62)->and(Claim::count())->toBe(266);
});

it('menolak seed-import bila hanya ada teori yang sudah dihapus lunak', function () {
    $this->artisan('unifisika:seed-import', ['path' => SEED_FILE])->assertSuccessful();
    DB::table('relations')->delete();
    DB::table('variables')->delete();
    DB::table('open_problems')->delete();
    DB::table('experiments')->delete();
    Theory::query()->delete();

    $this->artisan('unifisika:seed-import', ['path' => SEED_FILE])->assertFailed();
});

it('tidak menulis apa pun bila payload ditolak validator', function () {
    $payload = seedPayload();
    $payload['relations'][0]['to'] = 'slug-tidak-ada';
    $path = tempnam(sys_get_temp_dir(), 'seed').'.json';
    file_put_contents($path, json_encode($payload));

    $this->artisan('unifisika:seed-import', ['path' => $path])
        ->expectsOutputToContain("relations[0].to: rujukan 'slug-tidak-ada' tidak ditemukan di theories.")
        ->assertFailed();

    unlink($path);
    expect(Theory::count())->toBe(0)->and(Claim::count())->toBe(0)->and(Revision::count())->toBe(0);
});

it('menolak berkas yang tidak ada atau bukan JSON', function () {
    $this->artisan('unifisika:seed-import', ['path' => 'database/seed/tidak-ada.json'])->assertFailed();

    $path = tempnam(sys_get_temp_dir(), 'seed');
    file_put_contents($path, '{bukan json');
    $this->artisan('unifisika:seed-import', ['path' => $path])->expectsOutputToContain('JSON tidak sah')->assertFailed();
    unlink($path);
});

it('menolak relasi ke diri sendiri di tingkat basis data (CHECK docs/07)', function () {
    $this->artisan('unifisika:seed-import', ['path' => SEED_FILE])->assertSuccessful();
    $id = Theory::value('id');

    expect(fn () => DB::table('relations')->insert(['from_theory_id' => $id, 'to_theory_id' => $id, 'type' => 'inherits']))
        ->toThrow(QueryException::class);
});
