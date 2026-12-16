<?php

use App\Models\Branch;
use App\Support\ImportValidator;
use Database\Seeders\BranchSeeder;

const WIKIDATA_DIR = 'database/seed/';

function wikidataSeed(string $file): array
{
    return json_decode(file_get_contents(base_path(WIKIDATA_DIR.$file)), true, 512, JSON_THROW_ON_ERROR);
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

it('berkas panen Wikidata lolos ImportValidator tanpa galat', function () {
    $errors = app(ImportValidator::class)->validate(wikidataSeed('wikidata-2026-12/teori.import.json'), Branch::pluck('slug')->all());

    expect($errors)->toBe([]);
});

it('setiap teori panen Wikidata membawa sumber Wikipedia, item Wikidata, ringkasan dua bahasa, dan catatan kurasi', function () {
    foreach (wikidataSeed('wikidata-2026-12/teori.import.json')['theories'] as $i => $row) {
        expect($row['source_url'] ?? '')->toStartWith('https://en.wikipedia.org/wiki/', "theories[{$i}]")
            ->and($row['wikidata'] ?? '')->toMatch('#^https://www\.wikidata\.org/wiki/Q\d+$#')
            ->and(trim($row['summary']['id'] ?? ''))->not->toBe('', "theories[{$i}].summary.id")
            ->and(trim($row['summary']['en'] ?? ''))->not->toBe('', "theories[{$i}].summary.en")
            ->and($row['curation']['evidence_status'] ?? '')->not->toBe('', "theories[{$i}].curation.evidence_status")
            ->and($row['is_candidate'])->toBeFalse();
    }
});

it('panen Wikidata tidak bertabrakan dengan isi awal dan batch Wikipedia', function () {
    $taken = array_merge(
        array_column(wikidataSeed('peta-awal.json')['theories'], 'slug'),
        array_column(wikidataSeed('wikipedia-2026-12/teori.import.json')['theories'], 'slug'),
        array_column(wikidataSeed('wikipedia-2026-12/teori-susulan.import.json')['theories'], 'slug'),
    );
    $rows = wikidataSeed('wikidata-2026-12/teori.import.json')['theories'];
    $slugs = array_column($rows, 'slug');
    $takenQids = array_filter(array_merge(
        array_column(wikidataSeed('wikipedia-2026-12/teori.import.json')['theories'], 'wikidata'),
        array_column(wikidataSeed('wikipedia-2026-12/teori-susulan.import.json')['theories'], 'wikidata'),
    ));

    expect(array_intersect($slugs, $taken))->toBe([])
        ->and(array_unique($slugs))->toBe($slugs)
        ->and(array_intersect(array_column($rows, 'wikidata'), $takenQids))->toBe([]);
});
