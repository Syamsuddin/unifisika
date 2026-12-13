<?php

use App\Models\Branch;
use App\Support\ImportValidator;
use Database\Seeders\BranchSeeder;

// Paket kurasi biodata tokoh (database/seed/tokoh-2026-12): jalur impor F-16, kunci people[].

const TOKOH_DIR = 'database/seed/tokoh-2026-12/';

function tokohJson(string $file): array
{
    return json_decode(file_get_contents(base_path(TOKOH_DIR.$file)), true, 512, JSON_THROW_ON_ERROR);
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

it('berkas tokoh lolos ImportValidator dan hanya berisi people[]', function () {
    $payload = tokohJson('tokoh.import.json');

    expect(app(ImportValidator::class)->validate($payload, Branch::pluck('slug')->all()))->toBe([])
        ->and(array_keys($payload))->toBe(['schema', 'people'])
        ->and($payload['people'])->not->toBeEmpty();
});

it('berkas biodata pemilik lolos ImportValidator dan hanya berisi tokoh syamsuddin', function () {
    $payload = tokohJson('pemilik.import.json');

    expect(app(ImportValidator::class)->validate($payload, Branch::pluck('slug')->all()))->toBe([])
        ->and(array_column($payload['people'], 'slug'))->toBe(['syamsuddin']);
});

it('setiap baris tokoh membawa URL sumber agar tampil di layar tinjauan', function () {
    foreach (tokohJson('tokoh.import.json')['people'] as $i => $row) {
        expect(ImportValidator::isSourceUrl($row['source_url'] ?? null))->toBeTrue("people[{$i}]");
    }
});

it('setiap foto paket ada berkasnya, berlisensi, beratribusi, bersumber, dan menunjuk tokoh di paket', function () {
    $slugs = array_merge(
        array_column(tokohJson('tokoh.import.json')['people'], 'slug'),
        array_column(tokohJson('pemilik.import.json')['people'], 'slug'),
    );

    foreach (tokohJson('foto.json')['photos'] as $i => $photo) {
        expect(is_file(base_path(TOKOH_DIR.$photo['file'])))->toBeTrue("photos[{$i}].file")
            ->and(mime_content_type(base_path(TOKOH_DIR.$photo['file'])))->toBe('image/jpeg')
            ->and($photo['license'])->not->toBeEmpty()
            ->and($photo['attribution'])->not->toBeEmpty()
            ->and(ImportValidator::isSourceUrl($photo['source_url']))->toBeTrue()
            ->and($slugs)->toContain($photo['person']);
    }
});
