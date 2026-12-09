<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Claim;
use App\Models\Criterion;
use App\Models\Experiment;
use App\Models\OpenProblem;
use App\Models\Person;
use App\Models\Theory;
use App\Models\Variable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Kueri baca deterministik atas graf (docs/08): dipakai API baca v1 (F-23) dan, nanti, tanya graf (F-18).
 * Sumber utama adalah graf ter-cache GraphService (teori ter-soft-delete sudah tersaring); isi detail
 * diambil dari model. Teks dwibahasa dikirim pada locale yang diminta: `en` kosong jatuh ke `id` dan
 * objeknya diberi `fallback: true`.
 *
 * `review_status` objek = status terendah di antara klaimnya pada locale yang diminta (klaim ber-locale
 * NULL ikut dihitung); tanpa klaim = `unverified` (docs/08 §API baca v1, docs/20).
 */
class GraphQueryService
{
    /** Tipe relasi yang membentuk garis leluhur/keturunan di `/relasi` (sama dengan kartu teori). */
    public const LINEAGE_TYPES = ['inherits', 'math_prerequisite', 'challenges', 'unifies'];

    public const MAX_DEPTH = 3;

    /** @var array<string, array<string, array<int, string>>> status terendah per locale → subjek → id */
    private array $statuses = [];

    /** @var array<string, array<string, int>> slug → id per jenis subjek */
    private array $ids = [];

    public function __construct(
        private readonly GraphService $graph,
        private readonly ToeIndexService $toe,
    ) {}

    /**
     * `/api/v1/rumpun`: rumpun urut tampil + jumlah teori dan teori `established` (teori ter-soft-delete tidak dihitung).
     */
    public function branches(string $locale): array
    {
        $theories = collect($this->theoryNodes($locale));

        return Branch::orderBy('sort_order')->orderBy('id')->get()->map(function (Branch $b) use ($theories, $locale) {
            $name = $b->translation('name', $locale);
            $members = $theories->where('branch', $b->slug);

            return [
                'slug' => $b->slug,
                'name' => $name['text'],
                'weight' => (float) $b->weight,
                'counts' => [
                    'theories' => $members->count(),
                    'established' => $members->where('evidence_status', 'established')->count(),
                ],
                'fallback' => $name['fallback'],
            ];
        })->all();
    }

    /**
     * `/api/v1/teori` (intent `theories_by`): saringan rumpun, status bukti, pilar, kategori, dan `q` (cocok
     * kata tanpa beda huruf besar-kecil pada nama dan ringkasan di kedua locale; dicocokkan di memori atas
     * graf ter-cache, tidak pernah disisipkan ke SQL — docs/21).
     *
     * @param  array{rumpun?: ?string, status?: ?string, pilar?: ?string, kategori?: ?string, q?: ?string}  $filters
     */
    public function theoriesBy(array $filters, string $locale): array
    {
        $term = trim((string) ($filters['q'] ?? ''));
        $haystacks = $term === '' ? [] : $this->searchTexts();

        return collect($this->theoryNodes($locale))
            ->filter(fn (array $n) => blank($filters['rumpun'] ?? null) || $n['branch'] === $filters['rumpun'])
            ->filter(fn (array $n) => blank($filters['status'] ?? null) || $n['evidence_status'] === $filters['status'])
            ->filter(fn (array $n) => blank($filters['pilar'] ?? null) || $n['pillar'] === $filters['pilar'])
            ->filter(fn (array $n) => blank($filters['kategori'] ?? null) || $n['category'] === $filters['kategori'])
            ->filter(fn (array $n) => $term === '' || mb_stripos($haystacks[$n['slug']] ?? '', $term) !== false)
            ->map(fn (array $n) => $this->theoryItem($n, $locale))
            ->values()->all();
    }

    /**
     * `/api/v1/teori/{slug}`: objek daftar + isi kartu, persamaan, variabel, tokoh, eksperimen, masalah terbuka,
     * rezim, Indeks ToE profil inti, klaim, dan sumber.
     *
     * @throws ModelNotFoundException teori tak ada atau ter-soft-delete
     */
    public function theory(string $slug, string $locale): array
    {
        $node = $this->theoryNode($slug, $locale);
        $theory = Theory::with([
            'equations', 'regimes', 'people', 'variables', 'experiments', 'problems', 'claims.source',
        ])->where('slug', $slug)->firstOrFail();

        $item = $this->theoryItem($node, $locale);
        $content = $this->texts($theory, GraphService::DETAIL_FIELDS, $locale);
        $claims = $this->localeClaims($theory->claims, $locale);

        return [
            ...$item,
            ...$content['values'],
            'fallback' => $item['fallback'] || $content['fallback'],
            'equations' => $theory->equations->map(fn ($eq) => $this->withTexts(['latex' => $eq->latex], $eq, ['name', 'note'], $locale))->all(),
            'variables' => $theory->variables->map(fn (Variable $v) => $this->withPivotText([
                'slug' => $v->slug,
                'symbol' => $v->symbol,
                ...$this->withTexts([], $v, ['name'], $locale),
                'unit' => $v->unit,
                'kind' => $v->kind,
                'review_status' => $this->status('variable', $v->id, $locale),
                'url' => route('variables.show', $v->slug),
            ], 'note', $v->pivot->note, $locale))->all(),
            'people' => $theory->people->map(fn (Person $p) => [
                'slug' => $p->slug,
                'name' => $p->name,
                'born_year' => $p->born_year,
                'died_year' => $p->died_year,
                'role' => $p->pivot->role,
                'review_status' => $this->status('person', $p->id, $locale),
                'url' => route('people.show', $p->slug),
            ])->all(),
            'experiments' => $theory->experiments->sortBy('id')->map(fn (Experiment $e) => $this->withPivotText([
                'slug' => $e->slug,
                ...$this->withTexts([], $e, ['name', 'summary', 'result'], $locale),
                'precision' => $e->precision,
                'year_label' => $e->year_label,
                'pillar' => $e->pillar,
                'outcome' => $e->pivot->outcome,
                'review_status' => $this->status('experiment', $e->id, $locale),
                'url' => route('map'),
            ], 'label', $e->pivot->label, $locale))->values()->all(),
            'open_problems' => $theory->problems->sortBy('id')->map(fn (OpenProblem $p) => $this->withPivotText([
                'slug' => $p->slug,
                ...$this->withTexts([], $p, ['name'], $locale),
                'severity' => $p->severity,
                'status' => $p->status,
                'role' => $p->pivot->role,
                'review_status' => $this->status('open_problem', $p->id, $locale),
                'url' => route('frontier.show', $p->slug),
            ], 'label', $p->pivot->label, $locale))->values()->all(),
            'regimes' => $theory->regimes->map(fn ($r) => $this->withTexts([
                'axis' => $r->axis,
                'min_exp' => (float) $r->min_exp,
                'max_exp' => (float) $r->max_exp,
                'tested' => (bool) $r->tested,
                'fuzzy' => (bool) $r->fuzzy,
            ], $r, ['note'], $locale))->all(),
            'toe_index' => $this->indexSummary($this->toe->forTheory($slug, 'inti', $locale), $locale),
            'claims' => $this->claimRows($claims),
            'sources' => $this->sourceRows($claims),
        ];
    }

    /**
     * `/api/v1/teori/{slug}/relasi`: leluhur dan keturunan sampai `$depth` langkah lewat relasi
     * {@see LINEAGE_TYPES} (tiap teori sekali, pada kedalaman terdangkal); limit dan konflik langsung;
     * teori yang berbagi variabel non-umum (`is_generic=false`).
     *
     * @throws ModelNotFoundException
     */
    public function relations(string $slug, int $depth, string $locale): array
    {
        $node = $this->theoryNode($slug, $locale);
        $graph = $this->graph->graph($locale);
        $nodes = collect($this->theoryNodes($locale))->keyBy('id');
        $relations = collect($graph['edges'])->where('kind', 'relation')->values();
        $id = $node['id'];

        $direct = fn (string $type) => $relations
            ->filter(fn (array $e) => $e['type'] === $type && ($e['source'] === $id || $e['target'] === $id))
            ->map(fn (array $e) => $this->edge($e, $nodes[$e['source'] === $id ? $e['target'] : $e['source']], $locale) + [
                'direction' => $e['source'] === $id ? 'outgoing' : 'incoming',
            ])->values()->all();

        return [
            'theory' => $this->theoryRef($node, $locale),
            'depth' => $depth,
            'ancestors' => $this->lineage($id, 'target', 'source', $relations, $nodes, $depth, $locale),
            'descendants' => $this->lineage($id, 'source', 'target', $relations, $nodes, $depth, $locale),
            'limits' => $direct('limit_of'),
            'conflicts' => $direct('conflicts_with'),
            'via_variables' => $this->viaVariables($id, $graph, $nodes, $locale),
        ];
    }

    /**
     * `/api/v1/variabel/{slug}` (slug peka huruf besar-kecil, docs/07): identitas, perubahan makna, teori pemakai
     * beserta perannya, klaim, dan sumber.
     *
     * @throws ModelNotFoundException
     */
    public function variable(string $slug, string $locale): array
    {
        $variable = Variable::where('slug', $slug)->firstOrFail();
        $detail = $this->graph->variableDetail($variable, $locale);
        $claims = $this->localeClaims($variable->claims, $locale);
        $nodes = collect($this->theoryNodes($locale))->keyBy('slug');

        return [
            'slug' => $detail['slug'],
            'symbol' => $detail['symbol'],
            'name' => $detail['name'],
            'unit' => $detail['unit'],
            'dimension' => $detail['dimension'],
            'value' => $detail['value'],
            'kind' => $detail['kind'],
            'is_generic' => (bool) $detail['is_generic'],
            'evolution' => $detail['evolution'],
            'review_status' => $this->status('variable', $variable->id, $locale),
            'url' => route('variables.show', $variable->slug),
            'fallback' => $detail['untranslated'] !== [],
            'theories' => collect($detail['theories'])
                ->filter(fn (array $t) => $nodes->has($t['slug']))
                ->map(fn (array $t) => [
                    ...$this->theoryRef($nodes[$t['slug']], $locale),
                    'note' => $t['note'],
                    'fallback' => $t['untranslated'] !== [],
                ])->values()->all(),
            'claims' => $this->claimRows($claims),
            'sources' => $this->sourceRows($claims),
        ];
    }

    /**
     * `/api/v1/masalah`: masalah terbuka urut graf + teori terkait (involves/addresses) + syarat ToE yang
     * tertaut (`criteria.open_problem_id`, urutan syarat terkecil). `rumpun` = masalah yang terkait sedikitnya
     * satu teori di rumpun itu.
     */
    public function problems(?string $branch, string $locale): array
    {
        $graph = $this->graph->graph($locale);
        $theories = collect($this->theoryNodes($locale))->keyBy('id');
        $links = collect($graph['edges'])->where('kind', 'problem')->groupBy('source');
        $problemIds = OpenProblem::pluck('id', 'slug');
        $criteria = Criterion::whereNotNull('open_problem_id')->orderBy('sort_order')->orderBy('id')->get()
            ->unique('open_problem_id')->keyBy('open_problem_id');

        return collect($graph['nodes'])->where('kind', 'problem')
            ->map(function (array $p) use ($links, $theories, $problemIds, $criteria, $locale) {
                $id = $problemIds[$p['slug']] ?? null;
                $criterion = $id !== null ? $criteria->get($id) : null;
                $related = collect($links->get($p['id'], []))->filter(fn (array $e) => $theories->has($e['target']));

                return [
                    'slug' => $p['slug'],
                    'name' => $p['name'],
                    'description' => $p['description'],
                    'severity' => $p['severity'],
                    'status' => $p['status'],
                    'criterion' => $criterion ? [
                        'code' => $criterion->code,
                        'name' => $criterion->t('name', $locale),
                    ] : null,
                    'theories' => $related->map(fn (array $e) => [
                        ...$this->theoryRef($theories[$e['target']], $locale),
                        'role' => $e['type'],
                        'label' => $e['label'],
                        'branch' => $theories[$e['target']]['branch'],
                    ])->values()->all(),
                    'review_status' => $id !== null ? $this->status('open_problem', $id, $locale) : Claim::REVIEW_STATUSES[0],
                    'url' => route('frontier.show', $p['slug']),
                    'fallback' => $p['untranslated'] !== [],
                ];
            })
            ->filter(fn (array $p) => blank($branch) || collect($p['theories'])->contains('branch', $branch))
            ->map(function (array $p) {
                $p['theories'] = array_map(fn (array $t) => array_diff_key($t, ['branch' => true]), $p['theories']);

                return $p;
            })
            ->values()->all();
    }

    /**
     * `/api/v1/jalur` (intent `path_between`): jalur terpendek GraphService::path(), dengan teori sebagai objek
     * teori dan tepi bertanda slug.
     *
     * @throws ModelNotFoundException salah satu teori tak ada atau ter-soft-delete
     */
    public function pathBetween(string $from, string $to, string $locale): array
    {
        $this->theoryNode($from, $locale);
        $this->theoryNode($to, $locale);
        $nodes = collect($this->theoryNodes($locale))->keyBy('id');
        $path = $this->graph->path($from, $to, $locale);

        return [
            'found' => $path['found'],
            'nodes' => array_map(fn (array $n) => $this->theoryItem($nodes[$n['id']], $locale), $path['nodes']),
            'edges' => array_map(fn (array $e) => [
                'type' => $e['type'],
                'label' => $e['label'],
                'basis' => $e['basis'],
                'source' => $nodes[$e['source']]['slug'],
                'target' => $nodes[$e['target']]['slug'],
                'review_status' => $e['review_status'],
                'fallback' => $e['untranslated'] !== [],
            ], $path['edges']),
        ];
    }

    /**
     * `/api/v1/indeks`: angka yang sama dengan `/kandidat` (ToeIndexService::index untuk himpunan pilihan,
     * ToeIndexService::baseline untuk garis dasar). Himpunan sudah divalidasi pemanggil (≤ 12 slug dikenal,
     * sedikitnya satu bukan `math`).
     *
     * @param  list<string>  $slugs  kosong = garis dasar (S = T)
     */
    public function toeIndex(array $slugs, string $profile, string $locale): array
    {
        $compute = function (string $p) use ($slugs, $locale): array {
            if ($slugs === []) {
                $baseline = $this->toe->baseline($p, $locale);

                return [$baseline['index'], $baseline['insufficient']];
            }

            return [$this->toe->index(array_map(fn (string $s) => "t:{$s}", $slugs), $p, $locale), false];
        };

        [$index, $insufficient] = $compute($profile);
        $frameworks = $index['frameworks'] ?? [];
        $math = $slugs === [] ? [] : collect($this->theoryNodes($locale))
            ->whereIn('slug', $slugs)->where('category', 'math')->pluck('slug')->values()->all();

        $flags = array_values(array_filter([
            $insufficient ? 'curation_insufficient' : null,
            collect($frameworks)->contains('is_framework_root', false) ? 'framework_uncurated' : null,
            $math !== [] ? 'math_excluded' : null,
            $index === null ? 'no_theories' : null,
        ]));

        $data = [
            'profile' => $profile,
            'computed_at' => now()->toIso8601String(),
            'set' => $slugs === [] ? 'baseline' : $slugs,
            'index' => $index['value'] ?? null,
            'components' => $index['components'] ?? null,
            'k' => count($frameworks),
            'frameworks' => array_map(fn (array $f) => $this->frameworkRef($f, $locale), $frameworks),
            'completeness' => $this->toe->completeness($profile),
            'flags' => $flags,
            'excluded' => $math,
        ];

        if ($profile !== 'inti') {
            $data['index_inti'] = $compute('inti')[0]['value'] ?? null;
        }

        return $data;
    }

    /** Profil Indeks ToE: nama di config/toe_index.php, selain itu `inti` (docs/21 §Validasi). */
    public function resolveProfile(mixed $profile): string
    {
        return $this->toe->resolveProfile($profile);
    }

    /** @return list<array> simpul teori graf (teori ter-soft-delete sudah tersaring) */
    private function theoryNodes(string $locale): array
    {
        return array_values(array_filter($this->graph->graph($locale)['nodes'], fn (array $n) => $n['kind'] === 'theory'));
    }

    /** @throws ModelNotFoundException */
    private function theoryNode(string $slug, string $locale): array
    {
        foreach ($this->theoryNodes($locale) as $node) {
            if ($node['slug'] === $slug) {
                return $node;
            }
        }

        throw (new ModelNotFoundException)->setModel(Theory::class, [$slug]);
    }

    /** Objek teori bentuk daftar (docs/08 `/api/v1/teori`). */
    private function theoryItem(array $node, string $locale): array
    {
        return [
            'slug' => $node['slug'],
            'name' => $node['name'],
            'branch' => $node['branch'],
            'category' => $node['category'],
            'pillar' => $node['pillar'],
            'evidence_status' => $node['evidence_status'],
            'is_candidate' => (bool) $node['is_candidate'],
            'year_label' => $node['year_label'],
            'summary' => $node['summary'],
            'review_status' => $this->status('theory', $this->id('theory', $node['slug']), $locale),
            'url' => route('theory.show', $node['slug']),
            'fallback' => $node['untranslated'] !== [],
        ];
    }

    /** Rujukan teori di dalam objek lain: tetap membawa `review_status` dan `url`. */
    private function theoryRef(array $node, string $locale): array
    {
        return [
            'slug' => $node['slug'],
            'name' => $node['name'],
            'review_status' => $this->status('theory', $this->id('theory', $node['slug']), $locale),
            'url' => route('theory.show', $node['slug']),
            'fallback' => in_array('name', $node['untranslated'], true),
        ];
    }

    private function edge(array $e, array $other, string $locale): array
    {
        return [
            'type' => $e['type'],
            'label' => $e['label'],
            'basis' => $e['basis'],
            'review_status' => $e['review_status'],
            'fallback' => $e['untranslated'] !== [],
            'theory' => $this->theoryRef($other, $locale),
        ];
    }

    /**
     * BFS berlapis dari `$id` lewat tepi {@see LINEAGE_TYPES}: `$near` = sisi tepi tempat teori sekarang berada,
     * `$far` = sisi yang dikunjungi. Leluhur: teori ada di `target`, leluhur di `source` (from = induk).
     */
    private function lineage(string $id, string $near, string $far, $relations, $nodes, int $depth, string $locale): array
    {
        $lineage = $relations->filter(fn (array $e) => in_array($e['type'], self::LINEAGE_TYPES, true));
        $seen = [$id => true];
        $frontier = [$id];
        $out = [];

        for ($level = 1; $level <= $depth && $frontier !== []; $level++) {
            $next = [];
            foreach ($frontier as $current) {
                foreach ($lineage->where($near, $current) as $e) {
                    $other = $e[$far];
                    if (isset($seen[$other]) || ! $nodes->has($other)) {
                        continue;
                    }
                    $seen[$other] = true;
                    $next[] = $other;
                    $out[] = $this->edge($e, $nodes[$other], $locale) + [
                        'depth' => $level,
                        'via' => $nodes[$current]['slug'],
                    ];
                }
            }
            $frontier = $next;
        }

        return $out;
    }

    /** Teori lain yang memakai variabel non-umum yang sama; urut jumlah variabel bersama lalu nama. */
    private function viaVariables(string $id, array $graph, $nodes, string $locale): array
    {
        $specific = collect($graph['variables'])->where('is_generic', false)->pluck('slug')->flip();
        $mine = collect($graph['usages'])->where('theory', $id)->pluck('variable')
            ->filter(fn (string $v) => $specific->has($v))->flip();

        return collect($graph['usages'])
            ->filter(fn (array $u) => $u['theory'] !== $id && $mine->has($u['variable']) && $nodes->has($u['theory']))
            ->groupBy('theory')
            ->map(fn ($usages, string $theory) => [
                'type' => 'shares_variable',
                'label' => null,
                'basis' => null,
                'variables' => $usages->pluck('variable')->unique()->values()->all(),
                'theory' => $this->theoryRef($nodes[$theory], $locale),
            ])
            ->sort(fn (array $a, array $b) => count($b['variables']) <=> count($a['variables'])
                ?: strcmp(mb_strtolower($a['theory']['name']), mb_strtolower($b['theory']['name'])))
            ->values()->all();
    }

    private function indexSummary(?array $index, string $locale): ?array
    {
        if ($index === null) {
            return null;
        }

        return [
            'profile' => $index['profile'],
            'index' => $index['value'],
            'components' => $index['components'],
            'k' => count($index['frameworks']),
            'frameworks' => array_map(fn (array $f) => $this->frameworkRef($f, $locale), $index['frameworks']),
        ];
    }

    private function frameworkRef(array $f, string $locale): array
    {
        return [
            'slug' => $f['slug'],
            'name' => $f['name'],
            'is_framework_root' => $f['is_framework_root'],
            'review_status' => $this->status('theory', $this->id('theory', $f['slug']), $locale),
            'url' => route('theory.show', $f['slug']),
            'fallback' => $f['untranslated'] !== [],
        ];
    }

    /** Klaim yang berlaku untuk locale yang diminta: ber-locale itu atau ber-locale NULL. */
    private function localeClaims(Collection $claims, string $locale): Collection
    {
        return $claims->filter(fn (Claim $c) => $c->locale === null || $c->locale === $locale)->sortBy('id')->values();
    }

    /** Klaim publik tanpa kolom peninjau (docs/08: tidak ada data pengguna di respons). */
    private function claimRows(Collection $claims): array
    {
        return $claims->map(fn (Claim $c) => [
            'field' => $c->field,
            'locale' => $c->locale,
            'origin' => $c->origin,
            'confidence' => $c->confidence,
            'review_status' => $c->review_status,
            'source_id' => $c->source_id,
        ])->all();
    }

    private function sourceRows(Collection $claims): array
    {
        return $claims->pluck('source')->filter()->unique('id')->sortBy('id')->values()
            ->map(fn ($s) => $s->only(['id', 'title', 'authors', 'year', 'url', 'kind']))->all();
    }

    /** Status terendah klaim subjek pada locale (NULL ikut); tanpa klaim = unverified. */
    private function status(string $type, ?int $id, string $locale): string
    {
        if (! isset($this->statuses[$locale])) {
            $rank = array_flip(Claim::REVIEW_STATUSES);
            $map = [];
            Claim::where(fn ($q) => $q->whereNull('locale')->orWhere('locale', $locale))
                ->whereIn('subject_type', ['theory', 'experiment', 'open_problem', 'variable', 'person'])
                ->get(['subject_type', 'subject_id', 'review_status'])
                ->each(function (Claim $c) use (&$map, $rank) {
                    $current = $map[$c->subject_type][$c->subject_id] ?? null;
                    if ($current === null || $rank[$c->review_status] < $rank[$current]) {
                        $map[$c->subject_type][$c->subject_id] = $c->review_status;
                    }
                });
            $this->statuses[$locale] = $map;
        }

        return ($id !== null ? $this->statuses[$locale][$type][$id] ?? null : null) ?? Claim::REVIEW_STATUSES[0];
    }

    private function id(string $type, string $slug): ?int
    {
        $this->ids[$type] ??= match ($type) {
            'theory' => Theory::pluck('id', 'slug')->all(),
        };

        return $this->ids[$type][$slug] ?? null;
    }

    /**
     * @param  list<string>  $fields
     * @return array{values: array<string, ?string>, fallback: bool}
     */
    private function texts(Model $model, array $fields, string $locale): array
    {
        $values = [];
        $fallback = false;
        foreach ($fields as $field) {
            if ($model->getAttribute($field) === null) {
                $values[$field] = null;

                continue;
            }
            $t = $model->translation($field, $locale);
            $values[$field] = $t['text'];
            $fallback = $fallback || $t['fallback'];
        }

        return ['values' => $values, 'fallback' => $fallback];
    }

    /** Gabungkan teks model ke `$base`; `fallback` digabung dengan yang sudah ada. */
    private function withTexts(array $base, Model $model, array $fields, string $locale): array
    {
        $texts = $this->texts($model, $fields, $locale);

        return [...$base, ...$texts['values'], 'fallback' => ($base['fallback'] ?? false) || $texts['fallback']];
    }

    /** Kolom pivot dwibahasa (dibaca mentah sebagai JSON) dengan aturan jatuh-ke-`id` yang sama. */
    private function withPivotText(array $base, string $key, mixed $raw, string $locale): array
    {
        $value = is_string($raw) ? json_decode($raw, true) : $raw;
        if (! is_array($value)) {
            return [...$base, $key => null];
        }
        $own = $locale !== 'id' && filled($value[$locale] ?? null);

        return [
            ...$base,
            $key => $own ? $value[$locale] : ($value['id'] ?? ''),
            'fallback' => ($base['fallback'] ?? false) || ($locale !== 'id' && ! $own),
        ];
    }

    /** @return array<string, string> slug → teks gabungan nama + ringkasan di kedua locale */
    private function searchTexts(): array
    {
        $texts = [];
        foreach (GraphService::LOCALES as $loc) {
            foreach ($this->theoryNodes($loc) as $n) {
                $texts[$n['slug']] = ($texts[$n['slug']] ?? '')."\n".$n['name']."\n".$n['summary'];
            }
        }

        return $texts;
    }
}
