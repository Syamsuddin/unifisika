<?php

use App\Models\Branch;
use App\Models\Person;
use App\Models\Theory;
use App\Services\IntakeService;
use App\Support\ImportValidator;
use Database\Seeders\BranchSeeder;

// Paket kurasi tokoh dari Wikidata + Wikipedia (database/seed/tokoh-wikidata-2026-12): jalur impor F-16, kunci people[].

const TOKOH_WD_DIR = 'database/seed/';

function tokohWdSeed(string $file): array
{
    return json_decode(file_get_contents(base_path(TOKOH_WD_DIR.$file)), true, 512, JSON_THROW_ON_ERROR);
}

/**
 * Slug yang sudah ada di basis data tujuan: teori dari berkas seed (paket ini disusun terhadap produksi 2026-12-16,
 * yang sudah memuat kandidat panen Wikidata/Wikipedia) dan tokoh paket sebelumnya.
 *
 * @return array{theories: list<string>, people: list<string>}
 */
function tokohWdKnown(): array
{
    $theories = [];
    foreach (glob(base_path(TOKOH_WD_DIR.'*/*.json')) ?: [] as $file) {
        $data = json_decode(file_get_contents($file), true);
        foreach (is_array($data) ? ($data['theories'] ?? []) : [] as $row) {
            $theories[] = $row['slug'] ?? '';
        }
    }
    $theories = array_merge($theories, array_column(tokohWdSeed('peta-awal.json')['theories'], 'slug'));

    return [
        'theories' => array_values(array_unique($theories)),
        'people' => array_merge(
            array_column(tokohWdSeed('tokoh-2026-12/tokoh.import.json')['people'], 'slug'),
            array_column(tokohWdSeed('tokoh-2026-12/pemilik.import.json')['people'], 'slug'),
        ),
    ];
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

it('berkas tokoh Wikidata lolos ImportValidator dan hanya berisi people[] dan theory_person[]', function () {
    $payload = tokohWdSeed('tokoh-wikidata-2026-12/tokoh.import.json');

    expect(app(ImportValidator::class)->validate($payload, Branch::pluck('slug')->all(), tokohWdKnown()))->toBe([])
        ->and(array_keys($payload))->toBe(['schema', 'people', 'theory_person'])
        ->and($payload['people'])->not->toBeEmpty()
        ->and($payload['theory_person'])->not->toBeEmpty();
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

it('setiap tautan membawa peran sah, URL sumber, keyakinan high/medium, dan bukti ber-URL', function () {
    foreach (tokohWdSeed('tokoh-wikidata-2026-12/tokoh.import.json')['theory_person'] as $i => $link) {
        expect(Person::THEORY_ROLES)->toContain($link['role'])
            ->and(ImportValidator::isSourceUrl($link['source_url'] ?? null))->toBeTrue("theory_person[{$i}].source_url")
            ->and(['high', 'medium'])->toContain($link['curation']['confidence'] ?? null)
            ->and($link['curation']['evidence'] ?? [])->not->toBeEmpty();
        foreach ($link['curation']['evidence'] as $ev) {
            expect(ImportValidator::isSourceUrl($ev['url']))->toBeTrue("theory_person[{$i}].evidence");
        }
    }
});

it('tidak mengusulkan ulang tautan yang sudah ada di paket tokoh sebelumnya (peran hasil kurasi tidak ditimpa)', function () {
    $proposed = array_map(fn (array $l) => $l['theory'].'|'.$l['person'], tokohWdSeed('tokoh-wikidata-2026-12/tokoh.import.json')['theory_person']);
    $skipped = array_map(fn (array $l) => $l['theory'].'|'.$l['person'], tokohWdSeed('tokoh-wikidata-2026-12/tautan.json')['skipped_existing']);

    expect(array_intersect($proposed, $skipped))->toBe([])
        ->and($skipped)->toContain('causal-dynamical-triangulation|jan-ambjorn', 'causal-dynamical-triangulation|renate-loll');
});

it('tidak mengusulkan lagi tautan yang ditolak pemilik; tiap penolakan membawa alasan dan tanggal', function () {
    $proposed = array_map(fn (array $l) => $l['theory'].'|'.$l['person'], tokohWdSeed('tokoh-wikidata-2026-12/tokoh.import.json')['theory_person']);
    $rejected = tokohWdSeed('tokoh-wikidata-2026-12/tautan.json')['rejected'];

    expect($rejected)->toHaveCount(7)
        ->and(array_intersect($proposed, array_map(fn (array $l) => $l['theory'].'|'.$l['person'], $rejected)))->toBe([]);
    foreach ($rejected as $i => $row) {
        expect(trim($row['reason'] ?? ''))->not->toBe('', "rejected[{$i}].reason")
            ->and($row['decided'] ?? '')->toMatch('/^\d{4}-\d{2}-\d{2}$/');
    }
});

it('pratinjau impor berkas ini di basis data berisi teori dan tokoh lama: semua baris baru, tanpa galat', function () {
    $branch = Branch::orderBy('id')->value('id');
    foreach (tokohWdKnown()['theories'] as $slug) {
        Theory::create(['branch_id' => $branch, 'slug' => $slug, 'name' => ['id' => $slug], 'summary' => ['id' => $slug], 'category' => 'extension']);
    }
    foreach (tokohWdKnown()['people'] as $slug) {
        Person::create(['slug' => $slug, 'name' => $slug]);
    }

    $preview = app(IntakeService::class)->preview(tokohWdSeed('tokoh-wikidata-2026-12/tokoh.import.json'));

    expect($preview['errors'])->toBe([])
        ->and(array_keys($preview['counts']))->toBe(['people', 'theory_person'])
        ->and($preview['counts']['people'])->toBe(['create' => count(tokohWdSeed('tokoh-wikidata-2026-12/tokoh.import.json')['people'])])
        ->and($preview['counts']['theory_person'])->toBe(['create' => count(tokohWdSeed('tokoh-wikidata-2026-12/tokoh.import.json')['theory_person'])]);
});
