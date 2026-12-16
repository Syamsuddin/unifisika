<?php

use App\Models\Branch;
use App\Models\Person;
use App\Support\ImportValidator;
use Database\Seeders\BranchSeeder;

// Paket kurasi tokoh dari Wikidata + Wikipedia (database/seed/tokoh-wikidata-2026-12): jalur impor F-16, kunci people[].

const TOKOH_WD_DIR = 'database/seed/';

function tokohWdSeed(string $file): array
{
    return json_decode(file_get_contents(base_path(TOKOH_WD_DIR.$file)), true, 512, JSON_THROW_ON_ERROR);
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

it('berkas tokoh Wikidata lolos ImportValidator dan hanya berisi people[]', function () {
    $payload = tokohWdSeed('tokoh-wikidata-2026-12/tokoh.import.json');

    expect(app(ImportValidator::class)->validate($payload, Branch::pluck('slug')->all()))->toBe([])
        ->and(array_keys($payload))->toBe(['schema', 'people'])
        ->and($payload['people'])->not->toBeEmpty();
});

it('setiap tokoh membawa URL sumber, QID Wikidata, catatan kurasi, dan bio dua bahasa bila bersumber Wikipedia', function () {
    foreach (tokohWdSeed('tokoh-wikidata-2026-12/tokoh.import.json')['people'] as $i => $row) {
        expect(ImportValidator::isSourceUrl($row['source_url'] ?? null))->toBeTrue("people[{$i}].source_url")
            ->and($row['wikidata_qid'] ?? '')->toMatch('/^Q[1-9]\d*$/')
            ->and($row['curation']['data'] ?? '')->not->toBe('', "people[{$i}].curation.data");

        if (str_starts_with($row['source_url'], 'https://en.wikipedia.org/wiki/')) {
            expect(trim($row['bio']['id'] ?? ''))->not->toBe('', "people[{$i}].bio.id")
                ->and(trim($row['bio']['en'] ?? ''))->not->toBe('', "people[{$i}].bio.en");
        }
    }
});

it('tokoh Wikidata tidak menggandakan tokoh paket sebelumnya (slug dan QID)', function () {
    $old = array_merge(
        tokohWdSeed('tokoh-2026-12/tokoh.import.json')['people'],
        tokohWdSeed('tokoh-2026-12/pemilik.import.json')['people'],
    );
    $new = tokohWdSeed('tokoh-wikidata-2026-12/tokoh.import.json')['people'];
    $newSlugs = array_column($new, 'slug');
    $newQids = array_column($new, 'wikidata_qid');

    expect(array_intersect($newSlugs, array_column($old, 'slug')))->toBe([])
        ->and(array_intersect($newQids, array_filter(array_column($old, 'wikidata_qid'))))->toBe([])
        ->and(count(array_unique($newSlugs)))->toBe(count($newSlugs))
        ->and(count(array_unique($newQids)))->toBe(count($newQids));
});

it('setiap usulan tautan menunjuk teori di berkas seed, tokoh yang dikenal, peran sah, dan bukti ber-URL', function () {
    $theories = [];
    foreach (glob(base_path(TOKOH_WD_DIR.'*/*.json')) ?: [] as $file) {
        $data = json_decode(file_get_contents($file), true);
        foreach (is_array($data) ? ($data['theories'] ?? []) : [] as $row) {
            $theories[$row['slug'] ?? ''] = true;
        }
    }
    foreach (tokohWdSeed('peta-awal.json')['theories'] as $row) {
        $theories[$row['slug']] = true;
    }
    $people = array_flip(array_merge(
        array_column(tokohWdSeed('tokoh-2026-12/tokoh.import.json')['people'], 'slug'),
        array_column(tokohWdSeed('tokoh-wikidata-2026-12/tokoh.import.json')['people'], 'slug'),
    ));

    $links = tokohWdSeed('tokoh-wikidata-2026-12/tautan.json')['theory_person'];
    expect($links)->not->toBeEmpty();
    foreach ($links as $i => $link) {
        expect(isset($theories[$link['theory']]))->toBeTrue("theory_person[{$i}].theory {$link['theory']}")
            ->and(isset($people[$link['person']]))->toBeTrue("theory_person[{$i}].person {$link['person']}")
            ->and(Person::THEORY_ROLES)->toContain($link['role'])
            ->and(['high', 'medium'])->toContain($link['confidence'])
            ->and($link['evidence'])->not->toBeEmpty();
        foreach ($link['evidence'] as $ev) {
            expect(ImportValidator::isSourceUrl($ev['url']))->toBeTrue("theory_person[{$i}].evidence");
        }
    }
});
