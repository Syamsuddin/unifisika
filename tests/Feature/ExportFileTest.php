<?php

use App\Models\Branch;
use App\Support\ImportValidator;
use Database\Seeders\BranchSeeder;

// Berkas ekspor publik (database/seed/ekspor-2026-12-12) harus tetap sah sebagai unifisika.import.v1.

function exportFilePayload(): array
{
    return json_decode(file_get_contents(base_path('database/seed/ekspor-2026-12-12/unifisika.import.json')), true, 512, JSON_THROW_ON_ERROR);
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

it('berkas ekspor publik lolos ImportValidator tanpa galat', function () {
    expect(app(ImportValidator::class)->validate(exportFilePayload(), Branch::pluck('slug')->all()))->toBe([]);
});

it('berkas ekspor publik hanya memuat kunci format unifisika.import.v1, tanpa data pengguna', function () {
    $payload = exportFilePayload();

    expect(array_diff(array_keys($payload), ['schema', ...ImportValidator::TABLES]))->toBe([])
        ->and(json_encode($payload))->not->toMatch('/[\w.+-]+@[\w-]+\.[\w.]+/');
});
