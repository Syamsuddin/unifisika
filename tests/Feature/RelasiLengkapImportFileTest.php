<?php

use App\Models\Branch;
use App\Support\ImportValidator;
use Database\Seeders\BranchSeeder;

// Paket pelengkap relasi graf (database/seed/relasi-lengkap-2026-12): jalur impor F-16.
// Rujukan slug diselesaikan terhadap ekspor publik 2026-12-16, salinan isi graf produksi saat paket disusun.

function relasiLengkapJson(string $path): array
{
    return json_decode(file_get_contents(base_path($path)), true, 512, JSON_THROW_ON_ERROR);
}

function relasiLengkapExport(): array
{
    return relasiLengkapJson('database/seed/ekspor-2026-12-16/unifisika.import.json');
}

function relasiLengkapRows(): array
{
    return [
        ...relasiLengkapJson('database/seed/relasi-lengkap-2026-12/relasi.import.json')['relations'],
        ...relasiLengkapJson('database/seed/relasi-lengkap-2026-12/susulan.import.json')['relations'],
    ];
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

it('kedua berkas lolos ImportValidator dengan rujukan ke isi graf yang sudah ada', function (string $file) {
    $export = relasiLengkapExport();
    $errors = app(ImportValidator::class)->validate(
        relasiLengkapJson("database/seed/relasi-lengkap-2026-12/{$file}"),
        Branch::pluck('slug')->all(),
        collect(['theories', 'experiments', 'open_problems'])
            ->mapWithKeys(fn (string $t) => [$t => array_column($export[$t], 'slug')])->all(),
    );

    expect($errors)->toBe([]);
})->with(['relasi.import.json', 'tautan.import.json', 'susulan.import.json']);

it('setiap baris membawa kalimat sumber, revisi artikel, label dwibahasa, dan keyakinan kurator', function () {
    $links = relasiLengkapJson('database/seed/relasi-lengkap-2026-12/tautan.import.json');
    $susulan = relasiLengkapJson('database/seed/relasi-lengkap-2026-12/susulan.import.json');
    $rows = [...relasiLengkapRows(), ...$links['experiment_theory'], ...$links['problem_theory'], ...$susulan['problem_theory']];

    expect($rows)->not->toBeEmpty();
    foreach ($rows as $i => $row) {
        expect($row['source_url'] ?? '')->toStartWith('https://en.wikipedia.org/wiki/', "baris {$i}")
            ->and($row['source_revision'] ?? 0)->toBeGreaterThan(0, "baris {$i}")
            ->and(trim($row['quote'] ?? ''))->not->toBe('', "baris {$i}.quote")
            ->and(trim($row['label']['id'] ?? ''))->not->toBe('', "baris {$i}.label.id")
            ->and(trim($row['label']['en'] ?? ''))->not->toBe('', "baris {$i}.label.en")
            ->and($row['curation']['confidence'] ?? '')->toBeIn(['high', 'medium'], "baris {$i}");
    }
});

it('basis hanya terisi pada limit_of dan selalu author_claim', function () {
    foreach (relasiLengkapRows() as $i => $row) {
        expect($row['basis'] ?? null)->toBe($row['type'] === 'limit_of' ? 'author_claim' : null, "relations[{$i}]");
    }
});

it('tidak mengulang relasi yang sudah ada, termasuk pasangan bertipe sama yang arahnya terbalik', function () {
    $key = fn (array $r) => $r['type'].':'.collect([$r['from'], $r['to']])->sort()->implode('~');
    $existing = array_map($key, relasiLengkapExport()['relations']);
    $new = array_map($key, relasiLengkapRows());

    expect(array_values(array_intersect($new, $existing)))->toBe([])
        ->and(array_values(array_unique($new)))->toBe($new);
});

it('silsilah inherits dan rantai limit_of tetap bebas siklus setelah digabung', function (string $type) {
    $children = [];
    foreach ([...relasiLengkapExport()['relations'], ...relasiLengkapRows()] as $r) {
        if ($r['type'] === $type) {
            $children[$r['from']][] = $r['to'];
        }
    }
    $state = [];
    $cycle = null;
    $visit = function (string $node) use (&$visit, &$state, &$cycle, $children): void {
        $state[$node] = 'buka';
        foreach ($children[$node] ?? [] as $next) {
            if (($state[$next] ?? null) === 'buka') {
                $cycle ??= "{$node} > {$next}";
            } elseif (! isset($state[$next])) {
                $visit($next);
            }
        }
        $state[$node] = 'tutup';
    };
    foreach (array_keys($children) as $node) {
        if (! isset($state[$node])) {
            $visit((string) $node);
        }
    }

    expect($cycle)->toBeNull();
})->with(['inherits', 'limit_of']);
