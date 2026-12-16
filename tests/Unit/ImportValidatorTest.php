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

it('memeriksa tautan tokoh ke teori: rujukan tokoh, peran sah, dan satu baris per (teori, tokoh)', function () {
    $people = fn (array &$p) => $p['people'] = [['slug' => 'oa', 'name' => 'Tokoh A']];

    expect(validateWith(function (array &$p) use ($people) {
        $people($p);
        $p['theory_person'] = [['theory' => 'ta', 'person' => 'oa'], ['theory' => 'tb', 'person' => 'oa', 'role' => 'critic', 'sort_order' => 2]];
    }))->toBe([]);

    $errors = validateWith(function (array &$p) use ($people) {
        $people($p);
        $p['theory_person'] = [
            ['theory' => 'ta', 'person' => 'oa'],
            ['theory' => 'ta', 'person' => 'oa', 'role' => 'contributor'],
            ['theory' => 'tb', 'person' => 'ox'],
            ['theory' => 'tb', 'person' => 'oa', 'role' => 'pendiri'],
        ];
    });
    expect($errors)->toContain('theory_person[1]: baris ganda untuk (theory, person).')
        ->toContain("theory_person[2].person: rujukan 'ox' tidak ditemukan di people.")
        ->toContain("theory_person[3].role: nilai 'pendiri' tidak sah.");
});

it('menolak kunci format yang belum punya jalur tulis agar isinya tidak hilang diam-diam', function () {
    expect(validateWith(fn (array &$p) => $p['sources'] = [['title' => 'x']]))
        ->toContain('sources: belum didukung jalur impor ini; kosongkan atau impor lewat kurasi.');
});

// Tokoh (docs/07 people): nama, tanggal, dan daftar di sini sintetis, bukan biodata siapa pun (docs/20).
function personRow(array $overrides = []): Closure
{
    return fn (array &$p) => $p['people'] = [[
        'slug' => 'tokoh-a', 'name' => 'Tokoh A', 'full_name' => 'Tokoh A Lengkap',
        'born_year' => 1901, 'birth_date' => '1901-02-03', 'died_year' => 1980, 'death_date' => '1980-04-05',
        'birth_place' => 'Kota uji', 'country' => 'Negeri uji',
        'bio' => ['id' => 'Bio uji', 'en' => 'Test bio'], 'fields' => ['id' => 'Bidang uji', 'en' => ''],
        'contributions' => ['id' => 'Kontribusi uji', 'en' => 'Test contribution'],
        'affiliations' => ['Institusi uji'], 'education' => ['Gelar uji'], 'doctoral_advisors' => ['Pembimbing uji'], 'awards' => [],
        'website_url' => 'https://contoh.test/tokoh-a', 'wikidata_qid' => 'Q1',
        ...$overrides,
    ]];
}

it('menerima baris tokoh lengkap; daftar kosong dianggap tidak diisi', function () {
    expect(validateWith(personRow()))->toBe([]);
});

it('menolak tanggal tokoh yang tidak ada atau berformat salah', function () {
    expect(validateWith(personRow(['birth_date' => '1901-02-30', 'born_year' => null])))
        ->toContain('people[0].birth_date: harus tanggal YYYY-MM-DD yang sah.')
        ->and(validateWith(personRow(['death_date' => '05/04/1980', 'died_year' => null])))
        ->toContain('people[0].death_date: harus tanggal YYYY-MM-DD yang sah.');
});

it('menolak tahun tokoh yang tidak sama dengan tahun tanggalnya, dan wafat sebelum lahir', function () {
    expect(validateWith(personRow(['born_year' => 1902])))
        ->toContain('people[0].born_year: harus sama dengan tahun birth_date (1901).')
        ->and(validateWith(personRow(['death_date' => '1900-01-01', 'died_year' => 1900])))
        ->toContain('people[0].death_date: tidak boleh sebelum kelahiran.')
        ->and(validateWith(personRow(['birth_date' => null, 'death_date' => null, 'born_year' => 1950, 'died_year' => 1940])))
        ->toContain('people[0].died_year: tidak boleh sebelum kelahiran.');
});

it('menolak daftar tokoh yang bukan daftar teks, butir kosong, atau terlalu banyak butir', function () {
    expect(validateWith(personRow(['awards' => 'Penghargaan uji'])))->toContain('people[0].awards: harus berupa daftar teks.')
        ->and(validateWith(personRow(['education' => ['Gelar uji', '  ']])))
        ->toContain('people[0].education: tiap butir harus teks tidak kosong maksimum 300 karakter.')
        ->and(validateWith(personRow(['affiliations' => array_fill(0, 31, 'Institusi uji')])))
        ->toContain('people[0].affiliations: paling banyak 30 butir.');
});

it('menolak QID dan URL tokoh yang tidak sah, serta slug tokoh ganda', function () {
    expect(validateWith(personRow(['wikidata_qid' => 'Q0'])))->toContain("people[0].wikidata_qid: harus QID Wikidata (mis. 'Q937').")
        ->and(validateWith(personRow(['website_url' => 'ftp://contoh.test'])))
        ->toContain('people[0].website_url: harus URL http atau https maksimum 500 karakter.')
        ->and(validateWith(function (array &$p) {
            personRow()($p);
            $p['people'][] = ['slug' => 'tokoh-a', 'name' => 'Tokoh A lagi'];
        }))->toContain("people[1].slug: 'tokoh-a' ganda.");
});

// Rezim (F-10, docs/07 regimes): bilangan di sini sintetis, bukan wilayah berlaku teori mana pun.
function regimeRows(array ...$rows): Closure
{
    return fn (array &$p) => $p['regimes'] = $rows;
}

it('menerima rezim sah: batas bulat atau pecahan, satu wilayah teruji dan satu ekstrapolasi per teori per sumbu', function () {
    expect(validateWith(regimeRows(
        ['theory' => 'ta', 'axis' => 'length_m', 'min_exp' => -3, 'max_exp' => 2.5, 'tested' => true],
        ['theory' => 'ta', 'axis' => 'length_m', 'min_exp' => 2.5, 'max_exp' => 2.5, 'tested' => false, 'fuzzy' => false,
            'note' => ['id' => 'Catatan uji', 'en' => '']],
        ['theory' => 'tb', 'axis' => 'energy_ev', 'min_exp' => 0, 'max_exp' => 1, 'tested' => true],
    )))->toBe([]);
});

it('melaporkan galat rezim per baris', function (callable $mutate, string $expected) {
    expect(validateWith($mutate))->toContain($expected);
})->with([
    'teori tak dikenal' => [regimeRows(['theory' => 'tx', 'axis' => 'length_m', 'min_exp' => 0, 'max_exp' => 1, 'tested' => true]),
        "regimes[0].theory: rujukan 'tx' tidak ditemukan di theories."],
    'sumbu tidak sah' => [regimeRows(['theory' => 'ta', 'axis' => 'waktu_s', 'min_exp' => 0, 'max_exp' => 1, 'tested' => true]),
        "regimes[0].axis: nilai 'waktu_s' tidak sah."],
    'batas berupa teks' => [regimeRows(['theory' => 'ta', 'axis' => 'length_m', 'min_exp' => '0', 'max_exp' => 1, 'tested' => true]),
        'regimes[0].min_exp: harus bilangan antara -9999.99 dan 9999.99.'],
    'batas di luar decimal(6,2)' => [regimeRows(['theory' => 'ta', 'axis' => 'length_m', 'min_exp' => 0, 'max_exp' => 10000, 'tested' => true]),
        'regimes[0].max_exp: harus bilangan antara -9999.99 dan 9999.99.'],
    'batas atas di bawah batas bawah' => [regimeRows(['theory' => 'ta', 'axis' => 'length_m', 'min_exp' => 2, 'max_exp' => 1.99, 'tested' => true]),
        'regimes[0].max_exp: tidak boleh lebih kecil dari min_exp.'],
    'batas kosong' => [regimeRows(['theory' => 'ta', 'axis' => 'length_m', 'max_exp' => 1, 'tested' => true]),
        'regimes[0].min_exp: wajib diisi.'],
    'tested kosong' => [regimeRows(['theory' => 'ta', 'axis' => 'length_m', 'min_exp' => 0, 'max_exp' => 1]),
        'regimes[0].tested: wajib diisi.'],
    'tested bukan boolean' => [regimeRows(['theory' => 'ta', 'axis' => 'length_m', 'min_exp' => 0, 'max_exp' => 1, 'tested' => 1]),
        'regimes[0].tested: harus true atau false.'],
    'kunci ganda' => [regimeRows(
        ['theory' => 'ta', 'axis' => 'length_m', 'min_exp' => 0, 'max_exp' => 1, 'tested' => true],
        ['theory' => 'ta', 'axis' => 'length_m', 'min_exp' => 3, 'max_exp' => 4, 'tested' => true],
    ), 'regimes[1]: baris ganda untuk (theory, axis, tested).'],
    'bukan daftar' => [fn (array &$p) => $p['regimes'] = ['theory' => 'ta'], 'regimes: harus berupa daftar.'],
]);

it('menerima rezim yang merujuk teori di basis data lewat slug yang dikenal', function () {
    $payload = ['schema' => 'unifisika.import.v1', 'regimes' => [
        ['theory' => 'teori-di-db', 'axis' => 'speed_c', 'min_exp' => -8, 'max_exp' => 0, 'tested' => false],
    ]];

    expect((new ImportValidator)->validate($payload, TEST_BRANCHES, ['theories' => ['teori-di-db']]))->toBe([])
        ->and((new ImportValidator)->validate($payload, TEST_BRANCHES))
        ->toBe(["regimes[0].theory: rujukan 'teori-di-db' tidak ditemukan di theories."]);
});
