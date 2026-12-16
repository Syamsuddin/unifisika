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
    $susulan = array_column(wikiPayload('teori-susulan.import.json')['theories'], 'slug');

    expect(array_intersect($wikiSlugs, $seedSlugs))->toBe([])
        ->and(array_intersect($susulan, $seedSlugs))->toBe([])
        ->and(array_intersect($susulan, $wikiSlugs))->toBe([])
        ->and(array_unique($susulan))->toBe($susulan);
});

it('berkas susulan lolos ImportValidator tanpa galat', function () {
    $errors = app(ImportValidator::class)->validate(wikiPayload('teori-susulan.import.json'), Branch::pluck('slug')->all());

    expect($errors)->toBe([]);
});

it('setiap teori susulan membawa sumber Wikipedia, ringkasan dua bahasa, dan catatan kurasi', function () {
    foreach (wikiPayload('teori-susulan.import.json')['theories'] as $i => $row) {
        expect($row['source_url'] ?? '')->toStartWith('https://en.wikipedia.org/wiki/', "theories[{$i}]")
            ->and(trim($row['summary']['id'] ?? ''))->not->toBe('', "theories[{$i}].summary.id")
            ->and(trim($row['summary']['en'] ?? ''))->not->toBe('', "theories[{$i}].summary.en")
            ->and($row['curation']['summary'] ?? '')->toContain('Wikipedia')
            ->and($row['is_candidate'])->toBeFalse();
    }
});
