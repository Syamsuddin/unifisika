<?php

use App\Models\Branch;
use App\Support\ImportValidator;
use Database\Seeders\BranchSeeder;

// Paket kurasi lima kerabat ruang-waktu diskret (database/seed/kerabat-diskret-2026-12): jalur impor F-16.
// Rujukan ke teori, masalah, dan variabel yang sudah ada diselesaikan terhadap berkas ekspor publik 2026-12-12.

const KERABAT_DIR = 'database/seed/kerabat-diskret-2026-12/';

function kerabatJson(string $path): array
{
    return json_decode(file_get_contents(base_path($path)), true, 512, JSON_THROW_ON_ERROR);
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

it('berkas kerabat lolos ImportValidator dengan rujukan ke isi ekspor', function () {
    $export = kerabatJson('database/seed/ekspor-2026-12-12/unifisika.import.json');
    $known = collect(['theories', 'experiments', 'open_problems', 'variables'])
        ->mapWithKeys(fn (string $t) => [$t => array_column($export[$t] ?? [], 'slug')])->all();

    $errors = app(ImportValidator::class)->validate(kerabatJson(KERABAT_DIR.'kerabat.import.json'), Branch::pluck('slug')->all(), $known);

    expect($errors)->toBe([]);
});

it('setiap baris kerabat menunjuk sumber yang terdaftar di sumber.json', function () {
    $payload = kerabatJson(KERABAT_DIR.'kerabat.import.json');
    $keys = array_column(kerabatJson(KERABAT_DIR.'sumber.json')['sources'], 'key');

    foreach (ImportValidator::TABLES as $table) {
        foreach ($payload[$table] ?? [] as $i => $row) {
            expect($row['source_keys'] ?? [])->not->toBeEmpty("{$table}[{$i}]");
            foreach ($row['source_keys'] as $key) {
                expect($keys)->toContain($key);
            }
        }
    }
});

it('relasi kerabat memuat limit_of dan conflicts_with, bukan hanya inherits', function () {
    $types = array_count_values(array_column(kerabatJson(KERABAT_DIR.'kerabat.import.json')['relations'], 'type'));

    expect($types['limit_of'] ?? 0)->toBeGreaterThan(0)
        ->and($types['conflicts_with'] ?? 0)->toBeGreaterThan(0);
});

it('persamaan kerabat menunjuk teori di berkas dan sumber terdaftar', function () {
    $slugs = array_column(kerabatJson(KERABAT_DIR.'kerabat.import.json')['theories'], 'slug');
    $keys = array_column(kerabatJson(KERABAT_DIR.'sumber.json')['sources'], 'key');

    foreach (kerabatJson(KERABAT_DIR.'persamaan.json')['equations'] as $i => $eq) {
        expect($slugs)->toContain($eq['theory'])
            ->and($keys)->toContain($eq['source_key'])
            ->and(trim($eq['latex']))->not->toBe('', "equations[{$i}]");
    }
});
