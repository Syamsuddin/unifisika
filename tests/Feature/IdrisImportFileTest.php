<?php

use App\Models\Branch;
use App\Support\ImportValidator;
use Database\Seeders\BranchSeeder;

// Paket kurasi Teori Idris I (database/seed/teori-idris-2026-12): jalur impor F-16. Berkas ini merujuk isi ekspor
// publik 2026-12-12 dan paket kerabat-diskret-2026-12 (quantum-cellular-automata, dspec), yang diimpor lebih dulu.

const IDRIS_DIR = 'database/seed/teori-idris-2026-12/';

function idrisJson(string $path): array
{
    return json_decode(file_get_contents(base_path($path)), true, 512, JSON_THROW_ON_ERROR);
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

it('berkas Idris lolos ImportValidator dengan rujukan ke ekspor dan paket kerabat', function () {
    $known = [];
    foreach (['database/seed/ekspor-2026-12-12/unifisika.import.json', 'database/seed/kerabat-diskret-2026-12/kerabat.import.json'] as $file) {
        $payload = idrisJson($file);
        foreach (['theories', 'experiments', 'open_problems', 'variables'] as $table) {
            $known[$table] = array_merge($known[$table] ?? [], array_column($payload[$table] ?? [], 'slug'));
        }
    }

    $errors = app(ImportValidator::class)->validate(idrisJson(IDRIS_DIR.'idris.import.json'), Branch::pluck('slug')->all(), $known);

    expect($errors)->toBe([]);
});

it('Teori Idris kandidat spekulatif dan klaim gugurnya di rumpun teori-terbantah', function () {
    $theories = collect(idrisJson(IDRIS_DIR.'idris.import.json')['theories'])->keyBy('slug');

    expect($theories['teori-idris-i'])->toMatchArray(['is_candidate' => true, 'evidence_status' => 'speculative', 'branch' => 'kandidat-penyatuan']);
    foreach (['konstanta-idris-d', 'idris-dimensi-4-dari-grup-penutup', 'idris-energi-gelap-w-d', 'idris-panah-waktu-pertumbuhan'] as $slug) {
        expect($theories[$slug])->toMatchArray(['branch' => 'teori-terbantah', 'evidence_status' => 'refuted', 'is_candidate' => false]);
    }
});

it('setiap baris dan persamaan Idris menunjuk sumber terdaftar', function () {
    $keys = array_merge(
        array_column(idrisJson(IDRIS_DIR.'sumber.json')['sources'], 'key'),
        array_column(idrisJson('database/seed/kerabat-diskret-2026-12/sumber.json')['sources'], 'key'),
    );
    $payload = idrisJson(IDRIS_DIR.'idris.import.json');

    foreach (ImportValidator::TABLES as $table) {
        foreach ($payload[$table] ?? [] as $i => $row) {
            expect($row['source_keys'] ?? [])->not->toBeEmpty("{$table}[{$i}]");
            foreach ($row['source_keys'] as $key) {
                expect($keys)->toContain($key);
            }
        }
    }
    foreach (idrisJson(IDRIS_DIR.'persamaan.json')['equations'] as $eq) {
        foreach ($eq['source_keys'] as $key) {
            expect($keys)->toContain($key);
        }
    }
});
