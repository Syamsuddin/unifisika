<?php

namespace App\Support;

use App\Models\Experiment;
use App\Models\OpenProblem;
use App\Models\Person;
use App\Models\Regime;
use App\Models\Relation;
use App\Models\Theory;
use App\Models\Variable;
use Closure;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Validator payload `unifisika.import.v1` (docs/07) yang dipakai semua jalur masuk (docs/06 P2 #1).
 * Menghasilkan daftar galat per baris berbentuk "tabel[indeks].kolom: pesan"; daftar kosong = sah.
 *
 * Kunci baris yang tidak punya kolom di docs/07 (mis. `who`, `experiments.note`) diabaikan,
 * bukan ditolak: isinya tetap utuh di berkas sumber dan dipecah lewat kurasi (docs/16 #6).
 */
class ImportValidator
{
    public const SCHEMA = 'unifisika.import.v1';

    /** Tabel yang ditulis jalur impor ini, berurutan sesuai ketergantungan rujukannya. */
    public const TABLES = [
        'theories', 'experiments', 'open_problems', 'variables', 'people',
        'relations', 'experiment_theory', 'problem_theory', 'theory_person', 'theory_variables', 'regimes',
    ];

    /** Kunci format yang belum punya jalur tulis; isinya ditolak agar tidak hilang diam-diam. */
    public const UNSUPPORTED = ['sources'];

    /** Batas URL sumber per baris impor; sama dengan batas rujukan form usulan (ProposalStoreRequest). */
    public const MAX_SOURCE_URLS = 10;

    public const NODE_KINDS = ['theory', 'experiment', 'problem'];

    /**
     * Spesifikasi kolom per tabel: [jenis, wajib, parameter]. Jenis: slug|str (parameter = panjang
     * maksimum), text, tr (dwibahasa), enum (parameter = nilai sah), ref (parameter = tabel rujukan),
     * int, num (bilangan bulat atau pecahan; parameter = batas nilai mutlak), bool, date (YYYY-MM-DD),
     * list (daftar teks; parameter = panjang maksimum tiap butir, paling banyak Person::LIST_MAX_ITEMS butir),
     * url (http/https; parameter = panjang maksimum), qid (QID Wikidata).
     */
    private const SPECS = [
        'theories' => [
            'slug' => ['slug', true, 120],
            'branch' => ['ref', true, 'branches'],
            'name' => ['tr', true],
            'summary' => ['tr', true],
            'problem' => ['tr', false],
            'idea' => ['tr', false],
            'postulates' => ['tr', false],
            'gap' => ['tr', false],
            'year_label' => ['str', false, 60],
            'category' => ['enum', true, Theory::CATEGORIES],
            'pillar' => ['enum', false, Theory::PILLARS],
            'evidence_status' => ['enum', false, Theory::EVIDENCE_STATUSES],
            'is_candidate' => ['bool', false],
            'is_framework_root' => ['bool', false],
            'map_col' => ['int', false],
            'map_row' => ['int', false],
            'equation_text' => ['text', false],
        ],
        'experiments' => [
            'slug' => ['slug', true, 120],
            'name' => ['tr', true],
            'summary' => ['tr', false],
            'result' => ['tr', false],
            'precision' => ['str', false, 120],
            'year_label' => ['str', false, 60],
            'pillar' => ['enum', false, Theory::PILLARS],
            'map_col' => ['int', false],
            'map_row' => ['int', false],
        ],
        'open_problems' => [
            'slug' => ['slug', true, 120],
            'name' => ['tr', true],
            'description' => ['tr', true],
            'severity' => ['enum', false, OpenProblem::SEVERITIES],
            'status' => ['enum', false, ['open', 'partly_resolved', 'resolved']],
            'map_col' => ['int', false],
            'map_row' => ['int', false],
        ],
        'variables' => [
            'slug' => ['slug', true, 60],
            'symbol' => ['str', true, 40],
            'name' => ['tr', true],
            'unit' => ['str', true, 80],
            'dimension' => ['str', true, 60],
            'value' => ['str', false, 120],
            'kind' => ['enum', true, Variable::KINDS],
            'is_generic' => ['bool', false],
            'evolution' => ['tr', false],
        ],
        'relations' => [
            'from' => ['ref', true, 'theories'],
            'to' => ['ref', true, 'theories'],
            'type' => ['enum', true, Relation::TYPES],
            'label' => ['tr', false],
            'basis' => ['enum', false, Relation::BASES],
        ],
        'experiment_theory' => [
            'experiment' => ['ref', true, 'experiments'],
            'theory' => ['ref', true, 'theories'],
            'outcome' => ['enum', true, Experiment::OUTCOMES],
            'label' => ['tr', false],
        ],
        'problem_theory' => [
            'problem' => ['ref', true, 'open_problems'],
            'theory' => ['ref', true, 'theories'],
            'role' => ['enum', false, OpenProblem::ROLES],
            'label' => ['tr', false],
        ],
        // Tautan tokoh ke teori (docs/07 theory_person, Mode Pembaruan 2026-12-16). Kunci baris = PK (teori, tokoh).
        'theory_person' => [
            'theory' => ['ref', true, 'theories'],
            'person' => ['ref', true, 'people'],
            'role' => ['enum', false, Person::THEORY_ROLES],
            'sort_order' => ['int', false],
        ],
        'theory_variables' => [
            'node' => ['str', true, 120],
            'node_kind' => ['enum', true, self::NODE_KINDS],
            'variable' => ['ref', true, 'variables'],
            'note' => ['tr', false],
            'sort_order' => ['int', false],
        ],
        // Tokoh (docs/07 people). Foto tidak lewat impor: dipilih di form tokoh dari berkas admin media (F-04).
        'people' => [
            'slug' => ['slug', true, 120],
            'name' => ['str', true, 160],
            'full_name' => ['str', false, 200],
            'born_year' => ['int', false],
            'died_year' => ['int', false],
            'birth_date' => ['date', false],
            'death_date' => ['date', false],
            'birth_place' => ['str', false, 160],
            'country' => ['str', false, 80],
            'bio' => ['tr', false],
            'fields' => ['tr', false],
            'contributions' => ['tr', false],
            'affiliations' => ['list', false, Person::LIST_ITEM_MAX],
            'education' => ['list', false, Person::LIST_ITEM_MAX],
            'doctoral_advisors' => ['list', false, Person::LIST_ITEM_MAX],
            'awards' => ['list', false, Person::LIST_ITEM_MAX],
            'website_url' => ['url', false, 500],
            'wikidata_qid' => ['qid', false],
        ],
        // Batas berupa log10, decimal(6,2) (docs/07 regimes). Kunci baris: (theory, axis, tested).
        'regimes' => [
            'theory' => ['ref', true, 'theories'],
            'axis' => ['enum', true, Regime::AXES],
            'min_exp' => ['num', true, 9999.99],
            'max_exp' => ['num', true, 9999.99],
            'tested' => ['bool', true],
            'fuzzy' => ['bool', false],
            'note' => ['tr', false],
        ],
    ];

    /** @var list<string> */
    private array $errors = [];

    /** @var array<string, array<string, true>> */
    private array $slugs = [];

    /**
     * @param  list<string>  $branchSlugs  rumpun yang sudah ada di basis data
     * @param  array<string, list<string>>  $knownSlugs  slug entitas yang sudah ada di basis data per tabel
     *                                                   (theories, experiments, open_problems, variables): rujukan
     *                                                   antarbaris boleh menunjuk ke sana (impor F-16, sahkan per baris)
     * @return list<string>
     */
    public function validate(mixed $payload, array $branchSlugs, array $knownSlugs = []): array
    {
        $this->errors = [];
        $this->slugs = ['branches' => array_fill_keys($branchSlugs, true)];

        if (! is_array($payload) || ($payload['schema'] ?? null) !== self::SCHEMA) {
            return ['schema: harus "'.self::SCHEMA.'".'];
        }

        foreach (self::UNSUPPORTED as $key) {
            if (! empty($payload[$key])) {
                $this->errors[] = "{$key}: belum didukung jalur impor ini; kosongkan atau impor lewat kurasi.";
            }
        }

        foreach (self::TABLES as $table) {
            if (isset($payload[$table]) && ! array_is_list($payload[$table])) {
                $this->errors[] = "{$table}: harus berupa daftar.";
            }
        }

        // Slug entitas dikumpulkan lebih dulu agar rujukan antarbaris tidak bergantung urutan tabel.
        foreach (['theories', 'experiments', 'open_problems', 'variables', 'people'] as $table) {
            $this->collectSlugs($table, $this->rows($payload, $table));
            $this->slugs[$table] += array_fill_keys($knownSlugs[$table] ?? [], true);
        }

        foreach (self::TABLES as $table) {
            foreach ($this->rows($payload, $table) as $i => $row) {
                $this->checkRow($table, $i, $row);
            }
        }

        $this->checkCrossRowRules($payload);

        return $this->errors;
    }

    /**
     * Kolom baris yang dikenal format untuk satu tabel, urutan tetap (docs/07).
     *
     * @return list<string>
     */
    public static function fields(string $table): array
    {
        return array_keys(self::SPECS[$table]);
    }

    /**
     * Spesifikasi kolom satu tabel untuk prompt dan skema keluaran batch AI (F-15): jenis, wajib, nilai enum,
     * tabel rujukan, dan panjang maksimum (untuk `num`: batas nilai mutlak). Validasi tetap lewat validate().
     *
     * @return array<string, array{type: string, required: bool, values?: list<string>, ref?: string, max?: int|float}>
     */
    public static function spec(string $table): array
    {
        $out = [];
        foreach (self::SPECS[$table] as $field => $spec) {
            [$type, $required] = $spec;
            $out[$field] = ['type' => $type, 'required' => $required] + match ($type) {
                'enum' => ['values' => array_values($spec[2])],
                'ref' => ['ref' => $spec[2]],
                'slug', 'str', 'num', 'list', 'url' => ['max' => $spec[2]],
                default => [],
            };
        }

        return $out;
    }

    /** Jenis kolom (slug|str|text|tr|enum|ref|int|num|bool|date|list|url|qid) untuk satu tabel. */
    public static function type(string $table, string $field): ?string
    {
        return self::SPECS[$table][$field][0] ?? null;
    }

    /**
     * Isi dwibahasa yang kedua teksnya kosong dianggap tidak ada (NULL), bukan pelanggaran
     * aturan #4: begitulah berkas seed menandai kolom opsional yang belum terisi.
     */
    public static function isBlankTranslation(mixed $value): bool
    {
        return is_array($value)
            && trim((string) ($value['id'] ?? '')) === ''
            && trim((string) ($value['en'] ?? '')) === '';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(array $payload, string $table): array
    {
        $rows = $payload[$table] ?? [];

        return is_array($rows) && array_is_list($rows) ? $rows : [];
    }

    private function collectSlugs(string $table, array $rows): void
    {
        $this->slugs[$table] = [];

        foreach ($rows as $i => $row) {
            $slug = is_array($row) ? ($row['slug'] ?? null) : null;
            if (! is_string($slug)) {
                continue;
            }
            if (isset($this->slugs[$table][$slug])) {
                $this->errors[] = "{$table}[{$i}].slug: '{$slug}' ganda.";
            }
            $this->slugs[$table][$slug] = true;
        }
    }

    private function checkRow(string $table, int $i, mixed $row): void
    {
        if (! is_array($row)) {
            $this->errors[] = "{$table}[{$i}]: harus berupa objek.";

            return;
        }

        foreach (self::SPECS[$table] as $field => [$type, $required]) {
            $param = self::SPECS[$table][$field][2] ?? null;
            $value = $row[$field] ?? null;
            $blank = $value === null || $value === '' || ($type === 'tr' && self::isBlankTranslation($value))
                || ($type === 'list' && $value === []);

            if ($blank) {
                if ($required) {
                    $this->errors[] = "{$table}[{$i}].{$field}: wajib diisi.";
                }

                continue;
            }

            $message = $this->checkValue($type, $param, $value);
            if ($message !== null) {
                $this->errors[] = "{$table}[{$i}].{$field}: {$message}";
            }
        }

        $this->checkSourceUrls($table, $i, $row);
    }

    /**
     * `source_url` dan `source_urls_extra` bukan kolom docs/07: tidak ditulis ke entitas, tetapi menjadi
     * `proposals.source_refs` saat konfirmasi impor (F-16). Bila ada, harus URL http/https seperti rujukan form usulan.
     */
    private function checkSourceUrls(string $table, int $i, array $row): void
    {
        $urls = [];
        if (($row['source_url'] ?? null) !== null && $row['source_url'] !== '') {
            $urls['source_url'] = $row['source_url'];
        }
        $extra = $row['source_urls_extra'] ?? null;
        if ($extra !== null) {
            if (! is_array($extra) || ! array_is_list($extra)) {
                $this->errors[] = "{$table}[{$i}].source_urls_extra: harus berupa daftar URL.";

                return;
            }
            foreach ($extra as $k => $url) {
                $urls["source_urls_extra[{$k}]"] = $url;
            }
        }
        if (count($urls) > self::MAX_SOURCE_URLS) {
            $this->errors[] = "{$table}[{$i}]: paling banyak ".self::MAX_SOURCE_URLS.' URL sumber per baris.';

            return;
        }
        foreach ($urls as $key => $url) {
            if (! self::isSourceUrl($url)) {
                $this->errors[] = "{$table}[{$i}].{$key}: harus URL http atau https maksimum 500 karakter.";
            }
        }
    }

    /**
     * Aturan URL sumber, dipakai juga form usulan, sumber, dan media (sourceUrlRule): `url:http,https` pada bentuk percent-encoded agar URL
     * berkarakter non-ASCII (mis. tanda pisah en di judul artikel) tetap sah; skema selain http/https ditolak.
     */
    /** Aturan validasi form untuk URL sumber (usulan, sumber, media): sama dengan isSourceUrl. */
    public static function sourceUrlRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! self::isSourceUrl($value)) {
                $fail('validation.url')->translate();
            }
        };
    }

    public static function isSourceUrl(mixed $url): bool
    {
        if (! is_string($url) || mb_strlen($url) > 500) {
            return false;
        }
        $encoded = preg_replace_callback('/[^\x21-\x7E]/u', fn (array $m) => rawurlencode($m[0]), $url);

        return is_string($encoded) && Str::isUrl($encoded, ['http', 'https']);
    }

    private function checkValue(string $type, mixed $param, mixed $value): ?string
    {
        return match ($type) {
            'slug' => is_string($value) && preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]*$/', $value) && mb_strlen($value) <= $param
                ? null : "slug tidak sah atau lebih dari {$param} karakter.",
            'str' => is_string($value) && mb_strlen($value) <= $param ? null : "harus teks maksimum {$param} karakter.",
            'text' => is_string($value) ? null : 'harus teks.',
            'tr' => $this->checkTranslation($value),
            'enum' => in_array($value, $param, true) ? null : "nilai '".(is_scalar($value) ? $value : '?')."' tidak sah.",
            'ref' => is_string($value) && isset($this->slugs[$param][$value]) ? null : "rujukan '".(is_scalar($value) ? $value : '?')."' tidak ditemukan di {$param}.",
            'int' => is_int($value) ? null : 'harus bilangan bulat.',
            'num' => self::isNumber($value) && abs($value) <= $param ? null : "harus bilangan antara -{$param} dan {$param}.",
            'bool' => is_bool($value) ? null : 'harus true atau false.',
            'date' => self::isDate($value) ? null : 'harus tanggal YYYY-MM-DD yang sah.',
            'list' => $this->checkList($value, $param),
            'url' => self::isSourceUrl($value) && mb_strlen($value) <= $param ? null : "harus URL http atau https maksimum {$param} karakter.",
            'qid' => is_string($value) && preg_match('/^Q[1-9][0-9]{0,11}$/', $value) ? null : "harus QID Wikidata (mis. 'Q937').",
        };
    }

    /** Tanggal kalender YYYY-MM-DD (tahun empat digit, Masehi) yang benar-benar ada. */
    public static function isDate(mixed $value): bool
    {
        return is_string($value)
            && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) === 1
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    private function checkList(mixed $value, int $max): ?string
    {
        if (! is_array($value) || ! array_is_list($value)) {
            return 'harus berupa daftar teks.';
        }
        if (count($value) > Person::LIST_MAX_ITEMS) {
            return 'paling banyak '.Person::LIST_MAX_ITEMS.' butir.';
        }
        foreach ($value as $item) {
            if (! is_string($item) || trim($item) === '' || mb_strlen($item) > $max) {
                return "tiap butir harus teks tidak kosong maksimum {$max} karakter.";
            }
        }

        return null;
    }

    /** Bilangan JSON (bulat atau pecahan); teks berisi angka bukan bilangan. */
    private static function isNumber(mixed $value): bool
    {
        return is_int($value) || (is_float($value) && is_finite($value));
    }

    private function checkTranslation(mixed $value): ?string
    {
        try {
            Translatable::normalize($value);

            return null;
        } catch (InvalidArgumentException $e) {
            return $e->getMessage();
        }
    }

    private function checkCrossRowRules(array $payload): void
    {
        foreach ($this->rows($payload, 'theories') as $i => $row) {
            // docs/07 aturan #3.
            if (($row['is_candidate'] ?? false) === true && ($row['evidence_status'] ?? 'established') !== 'speculative') {
                $this->errors[] = "theories[{$i}].evidence_status: teori kandidat wajib 'speculative'.";
            }
        }

        foreach ($this->rows($payload, 'people') as $i => $row) {
            foreach (is_array($row) ? self::personDateErrors($row) : [] as $field => $message) {
                $this->errors[] = "people[{$i}].{$field}: {$message}";
            }
        }

        $this->checkUnique('relations', ['from', 'to', 'type'], $payload);
        foreach ($this->rows($payload, 'relations') as $i => $row) {
            if (isset($row['from'], $row['to']) && $row['from'] === $row['to']) {
                $this->errors[] = "relations[{$i}]: from dan to tidak boleh sama.";
            }
            // docs/07 aturan #7.
            if (($row['basis'] ?? null) !== null && ($row['type'] ?? null) !== 'limit_of') {
                $this->errors[] = "relations[{$i}].basis: hanya boleh terisi untuk tipe 'limit_of'.";
            }
        }

        $this->checkUnique('experiment_theory', ['experiment', 'theory', 'outcome'], $payload);
        $this->checkUnique('problem_theory', ['problem', 'theory', 'role'], $payload, ['role' => 'involves']);
        $this->checkUnique('theory_person', ['theory', 'person'], $payload);
        $this->checkUnique('theory_variables', ['node_kind', 'node', 'variable'], $payload);

        $nodeTables = ['theory' => 'theories', 'experiment' => 'experiments', 'problem' => 'open_problems'];
        foreach ($this->rows($payload, 'theory_variables') as $i => $row) {
            $table = $nodeTables[$row['node_kind'] ?? ''] ?? null;
            $node = $row['node'] ?? null;
            if ($table !== null && is_string($node) && ! isset($this->slugs[$table][$node])) {
                $this->errors[] = "theory_variables[{$i}].node: rujukan '{$node}' tidak ditemukan di {$table}.";
            }
        }

        $this->checkUnique('regimes', ['theory', 'axis', 'tested'], $payload);
        foreach ($this->rows($payload, 'regimes') as $i => $row) {
            // docs/07 regimes: CHECK max_exp >= min_exp.
            if (is_array($row) && self::isNumber($row['min_exp'] ?? null) && self::isNumber($row['max_exp'] ?? null) && $row['max_exp'] < $row['min_exp']) {
                $this->errors[] = "regimes[{$i}].max_exp: tidak boleh lebih kecil dari min_exp.";
            }
        }
    }

    /**
     * Tahun dan tanggal tokoh harus sepakat (tahun = tahun tanggalnya), dan wafat tidak sebelum lahir. Dipakai
     * validator impor dan form tokoh (PersonStoreRequest) agar kedua jalur memakai aturan yang sama.
     *
     * @param  array<string, mixed>  $row  kolom tokoh (born_year, died_year, birth_date, death_date)
     * @return array<string, string> galat per kolom; kosong = sah
     */
    public static function personDateErrors(array $row): array
    {
        $errors = [];
        $year = fn (mixed $date) => self::isDate($date) ? (int) substr($date, 0, 4) : null;
        $int = fn (mixed $v) => is_int($v) ? $v : (is_string($v) && preg_match('/^-?\d+$/', $v) ? (int) $v : null);
        foreach (['birth_date' => 'born_year', 'death_date' => 'died_year'] as $dateField => $yearField) {
            $fromDate = $year($row[$dateField] ?? null);
            $given = $int($row[$yearField] ?? null);
            if ($fromDate !== null && $given !== null && $fromDate !== $given) {
                $errors[$yearField] = "harus sama dengan tahun {$dateField} ({$fromDate}).";
            }
        }
        $bothDates = self::isDate($row['birth_date'] ?? null) && self::isDate($row['death_date'] ?? null);
        $born = $year($row['birth_date'] ?? null) ?? $int($row['born_year'] ?? null);
        $died = $year($row['death_date'] ?? null) ?? $int($row['died_year'] ?? null);
        if ($bothDates ? $row['death_date'] < $row['birth_date'] : ($born !== null && $died !== null && $died < $born)) {
            $errors[self::isDate($row['death_date'] ?? null) ? 'death_date' : 'died_year'] = 'tidak boleh sebelum kelahiran.';
        }

        return $errors;
    }

    /**
     * @param  list<string>  $keys
     * @param  array<string, string>  $defaults  nilai DEFAULT kolom (docs/07) bila baris tidak mengisinya
     */
    private function checkUnique(string $table, array $keys, array $payload, array $defaults = []): void
    {
        $seen = [];
        foreach ($this->rows($payload, $table) as $i => $row) {
            $row = is_array($row) ? $row + $defaults : [];
            $key = implode('|', array_map(fn (string $k) => is_scalar($row[$k] ?? null) ? $row[$k] : '', $keys));
            if (isset($seen[$key])) {
                $this->errors[] = "{$table}[{$i}]: baris ganda untuk (".implode(', ', $keys).').';
            }
            $seen[$key] = true;
        }
    }
}
