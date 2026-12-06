<?php

use App\Models\Branch;
use App\Support\ImportValidator;
use Database\Seeders\BranchSeeder;

const WIKI_DIR = 'database/seed/wikipedia-2026-12/';

function wikiPayload(string $file): array
{
    return json_decode(file_get_contents(base_path(WIKI_DIR.$file)), true, 512, JSON_THROW_ON_ERROR);
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

it('berkas teori Wikipedia lolos ImportValidator tanpa galat', function () {
    $errors = app(ImportValidator::class)->validate(wikiPayload('teori.import.json'), Branch::pluck('slug')->all());

    expect($errors)->toBe([]);
});

it('setiap teori Wikipedia membawa sumber dan tidak berstatus mapan untuk kandidat', function () {
    foreach (wikiPayload('teori.import.json')['theories'] as $i => $row) {
        expect($row['source_url'] ?? '')->toStartWith('https://en.wikipedia.org/wiki/', "theories[{$i}]")
            ->and($row['curation'] ?? null)->toBeArray()
            ->and($row['is_candidate'])->toBeFalse();
    }
});

it('slug teori Wikipedia tidak bertabrakan dengan isi awal', function () {
    $seedSlugs = array_column(wikiPayload('../peta-awal.json')['theories'], 'slug');
    $wikiSlugs = array_column(wikiPayload('teori.import.json')['theories'], 'slug');
    $pending = array_column(wikiPayload('teori-perlu-kurasi.import.json')['theories'], 'slug');

    expect(array_intersect($wikiSlugs, $seedSlugs))->toBe([])
        ->and(array_intersect($pending, $seedSlugs))->toBe([])
        ->and(array_intersect($pending, $wikiSlugs))->toBe([]);
});

it('berkas perlu-kurasi hanya berisi baris yang ringkasannya belum bersumber', function () {
    $errors = app(ImportValidator::class)->validate(wikiPayload('teori-perlu-kurasi.import.json'), Branch::pluck('slug')->all());

    expect($errors)->not->toBe([]);
    foreach ($errors as $error) {
        expect($error)->toMatch('/^theories\[\d+\]\.summary: /');
    }
});
