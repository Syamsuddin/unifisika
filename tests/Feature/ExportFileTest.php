<?php

use App\Models\Branch;
use App\Support\ImportValidator;
use Database\Seeders\BranchSeeder;

// Berkas ekspor publik (database/seed/ekspor-*) harus tetap sah sebagai unifisika.import.v1.

const EXPORT_FILES = ['ekspor-2026-12-12', 'ekspor-2026-12-16'];

function exportFilePayload(string $dir): array
{
    return json_decode(file_get_contents(base_path("database/seed/{$dir}/unifisika.import.json")), true, 512, JSON_THROW_ON_ERROR);
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

it('berkas ekspor publik lolos ImportValidator tanpa galat', function (string $dir) {
    expect(app(ImportValidator::class)->validate(exportFilePayload($dir), Branch::pluck('slug')->all()))->toBe([]);
})->with(EXPORT_FILES);

it('berkas ekspor publik hanya memuat kunci format unifisika.import.v1, tanpa data pengguna', function (string $dir) {
    $payload = exportFilePayload($dir);

    expect(array_diff(array_keys($payload), ['schema', ...ImportValidator::TABLES]))->toBe([])
        ->and(json_encode($payload))->not->toMatch('/[\w.+-]+@[\w-]+\.[\w.]+/');
})->with(EXPORT_FILES);

it('ekspor 2026-12-16 memuat ke-17 tokoh tanpa foto', function () {
    $people = exportFilePayload('ekspor-2026-12-16')['people'];

    expect($people)->toHaveCount(17)
        ->and(array_filter($people, fn (array $p) => array_key_exists('photo_media_id', $p)))->toBe([]);
});
