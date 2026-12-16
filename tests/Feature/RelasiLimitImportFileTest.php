<?php

use App\Models\Branch;
use App\Support\ImportValidator;
use Database\Seeders\BranchSeeder;

// Paket relasi limit_of bersumber (database/seed/relasi-limit-2026-12): jalur impor F-16.
// Rujukan slug diselesaikan terhadap berkas seed yang memuat teori yang sudah tayang.

function relasiLimitJson(string $path): array
{
    return json_decode(file_get_contents(base_path($path)), true, 512, JSON_THROW_ON_ERROR);
}

function relasiLimitKnownTheories(): array
{
    return collect([
        'database/seed/ekspor-2026-12-12/unifisika.import.json',
        'database/seed/peta-awal.json',
        'database/seed/wikipedia-2026-12/teori.import.json',
        'database/seed/kerabat-diskret-2026-12/kerabat.import.json',
    ])->flatMap(fn (string $f) => array_column(relasiLimitJson($f)['theories'] ?? [], 'slug'))->unique()->values()->all();
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

it('berkas relasi limit lolos ImportValidator dengan rujukan ke teori yang sudah ada', function () {
    $errors = app(ImportValidator::class)->validate(
        relasiLimitJson('database/seed/relasi-limit-2026-12/relasi.import.json'),
        Branch::pluck('slug')->all(),
        ['theories' => relasiLimitKnownTheories()],
    );

    expect($errors)->toBe([]);
});

it('setiap relasi limit bertipe limit_of, berbasis author_claim, dan membawa kutipan bersumber', function () {
    $rows = relasiLimitJson('database/seed/relasi-limit-2026-12/relasi.import.json')['relations'];

    expect($rows)->not->toBeEmpty();
    foreach ($rows as $i => $row) {
        expect($row['type'])->toBe('limit_of', "relations[{$i}]")
            ->and($row['basis'])->toBe('author_claim', "relations[{$i}]")
            ->and($row['from'])->not->toBe($row['to'], "relations[{$i}]")
            ->and($row['source_url'] ?? '')->toStartWith('https://en.wikipedia.org/wiki/', "relations[{$i}]")
            ->and(trim($row['quote'] ?? ''))->not->toBe('', "relations[{$i}].quote")
            ->and(trim($row['label']['id'] ?? ''))->not->toBe('', "relations[{$i}].label.id");
    }
});

it('relasi limit tidak berulang untuk pasangan dan arah yang sama', function () {
    $keys = array_map(fn (array $r) => $r['from'].'>'.$r['to'], relasiLimitJson('database/seed/relasi-limit-2026-12/relasi.import.json')['relations']);

    expect(array_unique($keys))->toBe($keys);
});
