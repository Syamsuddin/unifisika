<?php

use App\Models\Branch;
use App\Support\ImportValidator;
use Database\Seeders\BranchSeeder;

const WEB_DIR = 'database/seed/web-2026-12/';

const WEB_FILES = [
    'eksperimen.import.json',
    'eksperimen-en.import.json',
    'masalah-terbuka.import.json',
    'konstanta-codata.import.json',
    'ringkasan-sep.import.json',
];

/** Domain sumber yang dipakai kurasi web 2026-12 (README berkas ini). */
const WEB_SOURCES = [
    'https://www.nobelprize.org/',
    'https://www.aps.org/',
    'https://physics.aps.org/',
    'https://home.cern/',
    'https://physics.nist.gov/',
    'https://plato.stanford.edu/',
];

function webPayload(string $file): array
{
    return json_decode(file_get_contents(base_path(WEB_DIR.$file)), true, 512, JSON_THROW_ON_ERROR);
}

/** Slug yang sudah ada di basis data per 2026-12-12 (ekspor publik), sebagai rujukan impor F-16. */
function webKnownSlugs(): array
{
    $export = webPayload('../ekspor-2026-12-12/unifisika.import.json');

    return collect(['theories', 'experiments', 'open_problems', 'variables'])
        ->mapWithKeys(fn (string $table) => [$table => array_column($export[$table], 'slug')])
        ->all();
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

it('berkas kandidat web lolos ImportValidator tanpa galat', function (string $file) {
    $errors = app(ImportValidator::class)->validate(webPayload($file), Branch::pluck('slug')->all(), webKnownSlugs());

    expect($errors)->toBe([]);
})->with(WEB_FILES);

it('setiap baris bersumber dari domain kurasi web, kecuali terjemahan en eksperimen lama', function (string $file) {
    foreach (webPayload($file) as $table => $rows) {
        if (! is_array($rows)) {
            continue;
        }
        foreach ($rows as $i => $row) {
            expect($row['curation'] ?? null)->not->toBeNull("{$file} {$table}[{$i}]");
            if ($file === 'eksperimen-en.import.json') {
                expect($row)->not->toHaveKey('source_url');

                continue;
            }
            expect(collect(WEB_SOURCES)->contains(fn ($p) => str_starts_with($row['source_url'] ?? '', $p)))
                ->toBeTrue("{$file} {$table}[{$i}]: {$row['source_url']}");
        }
    }
})->with(WEB_FILES);

it('entitas baru tidak bertabrakan dengan slug yang sudah ada', function () {
    $known = webKnownSlugs();

    expect(array_intersect(array_column(webPayload('eksperimen.import.json')['experiments'], 'slug'), $known['experiments']))->toBe([])
        ->and(array_intersect(array_column(webPayload('masalah-terbuka.import.json')['open_problems'], 'slug'), $known['open_problems']))->toBe([])
        ->and(array_intersect(
            array_map('strtolower', array_column(webPayload('konstanta-codata.import.json')['variables'], 'slug')),
            array_map('strtolower', $known['variables']),
        ))->toBe([]);
});

it('berkas pembaruan hanya menyentuh entitas yang sudah ada dan tidak mengubah isi id', function () {
    $export = webPayload('../ekspor-2026-12-12/unifisika.import.json');
    $theories = collect($export['theories'])->keyBy('slug');
    $experiments = collect($export['experiments'])->keyBy('slug');

    foreach (webPayload('ringkasan-sep.import.json')['theories'] as $row) {
        expect($theories)->toHaveKey($row['slug'])
            ->and($row['name'])->toBe($theories[$row['slug']]['name'])
            ->and($row['summary_before'])->toBe($theories[$row['slug']]['summary']);
    }
    foreach (webPayload('eksperimen-en.import.json')['experiments'] as $row) {
        $before = $experiments[$row['slug']];
        foreach (['name', 'summary', 'result'] as $field) {
            expect($row[$field]['id'])->toBe($before[$field]['id'])
                ->and($row[$field]['en'])->not->toBeEmpty();
        }
    }
});
