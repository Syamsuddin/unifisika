<?php

use App\Support\ImportValidator;

// Isi baris di sini sengaja sintetis ("Teori A"): tes menguji aturan, bukan isi fisika.

const TEST_BRANCHES = ['rumpun-a'];

function validPayload(): array
{
    $tr = fn (string $text) => ['id' => $text, 'en' => ''];

    return [
        'schema' => 'unifisika.import.v1',
        'theories' => [
            ['slug' => 'ta', 'branch' => 'rumpun-a', 'name' => $tr('Teori A'), 'summary' => $tr('Ringkasan A'), 'category' => 'core'],
            ['slug' => 'tb', 'branch' => 'rumpun-a', 'name' => $tr('Teori B'), 'summary' => $tr('Ringkasan B'), 'category' => 'extension',
                'problem' => ['id' => '', 'en' => '']],
        ],
        'experiments' => [['slug' => 'ea', 'name' => $tr('Eksperimen A')]],
        'open_problems' => [['slug' => 'pa', 'name' => $tr('Masalah A'), 'description' => $tr('Uraian A')]],
        'variables' => [['slug' => 'va', 'symbol' => 'a', 'name' => $tr('Variabel A'), 'unit' => 'm', 'dimension' => 'L', 'kind' => 'quantity']],
        'relations' => [['from' => 'ta', 'to' => 'tb', 'type' => 'inherits']],
        'experiment_theory' => [['experiment' => 'ea', 'theory' => 'ta', 'outcome' => 'tests']],
        'problem_theory' => [['problem' => 'pa', 'theory' => 'tb']],
        'theory_variables' => [
            ['node' => 'ta', 'node_kind' => 'theory', 'variable' => 'va'],
            ['node' => 'ea', 'node_kind' => 'experiment', 'variable' => 'va'],
        ],
    ];
}

function validateWith(callable $mutate): array
{
    $payload = validPayload();
    $mutate($payload);

    return (new ImportValidator)->validate($payload, TEST_BRANCHES);
}

it('menerima payload sah, termasuk kolom dwibahasa opsional yang kosong dan kunci tanpa kolom', function () {
    expect(validateWith(function (array &$p) {
        $p['theories'][0]['who'] = 'teks gabungan';
    }))->toBe([]);
});

it('menolak schema yang salah atau payload bukan objek', function (mixed $payload) {
    expect((new ImportValidator)->validate($payload, TEST_BRANCHES))->toHaveCount(1);
})->with([
    'schema lain' => [['schema' => 'lain.v2']],
    'tanpa schema' => [['theories' => []]],
    'bukan objek' => ['teks'],
]);

it('melaporkan galat per baris dengan alamat tabel, indeks, dan kolom', function (callable $mutate, string $expected) {
    expect(validateWith($mutate))->toContain($expected);
})->with([
    'kolom wajib kosong' => [fn (array &$p) => $p['theories'][1]['summary'] = ['id' => '', 'en' => ''], 'theories[1].summary: wajib diisi.'],
    'enum tidak sah' => [fn (array &$p) => $p['theories'][0]['category'] = 'lain', "theories[0].category: nilai 'lain' tidak sah."],
    'rumpun tak dikenal' => [fn (array &$p) => $p['theories'][0]['branch'] = 'rumpun-x', "theories[0].branch: rujukan 'rumpun-x' tidak ditemukan di branches."],
    'rujukan relasi' => [fn (array &$p) => $p['relations'][0]['to'] = 'tx', "relations[0].to: rujukan 'tx' tidak ditemukan di theories."],
    'rujukan pivot eksperimen' => [fn (array &$p) => $p['experiment_theory'][0]['experiment'] = 'ex', "experiment_theory[0].experiment: rujukan 'ex' tidak ditemukan di experiments."],
    'simpul variabel' => [fn (array &$p) => $p['theory_variables'][1]['node'] = 'ex', "theory_variables[1].node: rujukan 'ex' tidak ditemukan di experiments."],
    'slug ganda' => [fn (array &$p) => $p['theories'][1]['slug'] = 'ta', "theories[1].slug: 'ta' ganda."],
    'teks terlalu panjang' => [fn (array &$p) => $p['variables'][0]['symbol'] = str_repeat('x', 41), 'variables[0].symbol: harus teks maksimum 40 karakter.'],
    'boolean' => [fn (array &$p) => $p['theories'][0]['is_candidate'] = 'ya', 'theories[0].is_candidate: harus true atau false.'],
]);

it('menegakkan aturan #4: kunci id wajib dan kunci asing ditolak', function (callable $mutate) {
    expect(validateWith($mutate))->not->toBe([]);
})->with([
    'en tanpa id' => [fn (array &$p) => $p['theories'][0]['idea'] = ['id' => '', 'en' => 'Only en']],
    'kunci asing' => [fn (array &$p) => $p['theories'][0]['name'] = ['id' => 'Teori A', 'fr' => 'x']],
    'bukan objek' => [fn (array &$p) => $p['theories'][0]['name'] = 'Teori A'],
]);

it('menegakkan aturan #3: kandidat wajib speculative', function () {
    expect(validateWith(fn (array &$p) => $p['theories'][0]['is_candidate'] = true))
        ->toContain("theories[0].evidence_status: teori kandidat wajib 'speculative'.");

    expect(validateWith(function (array &$p) {
        $p['theories'][0]['is_candidate'] = true;
        $p['theories'][0]['evidence_status'] = 'speculative';
    }))->toBe([]);
});

it('menegakkan aturan #7: basis hanya untuk limit_of', function () {
    expect(validateWith(fn (array &$p) => $p['relations'][0]['basis'] = 'independent'))
        ->toContain("relations[0].basis: hanya boleh terisi untuk tipe 'limit_of'.");

    expect(validateWith(function (array &$p) {
        $p['relations'][0]['type'] = 'limit_of';
        $p['relations'][0]['basis'] = 'independent';
    }))->toBe([]);
});

it('menolak relasi ke diri sendiri dan relasi ganda', function () {
    expect(validateWith(fn (array &$p) => $p['relations'][0]['to'] = 'ta'))
        ->toContain('relations[0]: from dan to tidak boleh sama.');

    expect(validateWith(fn (array &$p) => $p['relations'][] = ['from' => 'ta', 'to' => 'tb', 'type' => 'inherits']))
        ->toContain('relations[1]: baris ganda untuk (from, to, type).');
});

it('memakai DEFAULT role saat memeriksa problem_theory ganda', function () {
    expect(validateWith(fn (array &$p) => $p['problem_theory'][] = ['problem' => 'pa', 'theory' => 'tb', 'role' => 'involves']))
        ->toContain('problem_theory[1]: baris ganda untuk (problem, theory, role).');
});

it('menolak kunci format yang belum punya jalur tulis agar isinya tidak hilang diam-diam', function () {
    expect(validateWith(fn (array &$p) => $p['people'] = [['slug' => 'x']]))
        ->toContain('people: belum didukung jalur impor ini; kosongkan atau impor lewat kurasi.');
});
