<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Claim;
use App\Models\Equation;
use App\Models\Experiment;
use App\Models\Media;
use App\Models\OpenProblem;
use App\Models\Person;
use App\Models\Regime;
use App\Models\Relation;
use App\Models\Source;
use App\Models\Theory;
use App\Models\Variable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Satu graf, banyak view (docs/08): membangun isi `/graf.json` per locale dan menyimpannya di cache
 * `graf:{locale}`; cache dibuang utuh setiap ada tulis ke entitas graf (GraphCacheObserver).
 *
 * Teks dwibahasa sudah diselesaikan ke locale aktif (jatuh ke `id`); nama kolom yang jatuh ke `id`
 * dicatat di `untranslated` agar kartu dan view menampilkan lencana "belum diterjemahkan".
 */
class GraphService
{
    public const LOCALES = ['id', 'en'];

    /** Kolom isi kartu yang diambil dari `/teori/{slug}`, bukan dari graf (docs/06 P1.3). */
    public const DETAIL_FIELDS = ['problem', 'idea', 'postulates', 'gap'];

    /** Isian kartu yang diberi lencana status tinjauan (docs/26 bagian 7; docs/23 F-21). */
    public const REVIEWED_FIELDS = ['name', 'summary', 'year_label', 'problem', 'idea', 'postulates', 'gap', 'equations'];

    public static function cacheKey(string $locale): string
    {
        return "graf:{$locale}";
    }

    public function graph(?string $locale = null): array
    {
        $locale ??= App::getLocale();

        return Cache::rememberForever(self::cacheKey($locale), fn () => $this->build($locale));
    }

    /**
     * Buang cache graf setelah transaksi terluar di-commit (seketika bila tidak ada transaksi). Bila dibuang di
     * tengah transaksi, pembaca bersamaan bisa membangun ulang cache dari isi lama yang belum di-commit dan
     * menyimpannya selamanya (rememberForever); tulis pivot lewat DB::table tidak punya flush susulan dari
     * observer. Transaksi yang di-rollback tidak membuang cache.
     */
    public function flush(): void
    {
        DB::afterCommit(function () {
            foreach (self::LOCALES as $locale) {
                Cache::forget(self::cacheKey($locale));
            }
        });
    }

    public function build(string $locale): array
    {
        $status = $this->wholeRowStatuses();

        $theories = Theory::with('branch:id,slug')->orderBy('id')->get();
        $theoryKeys = $theories->mapWithKeys(fn (Theory $t) => [$t->id => "t:{$t->slug}"])->all();

        $experiments = Experiment::orderBy('id')->get();
        $experimentKeys = $experiments->mapWithKeys(fn (Experiment $e) => [$e->id => "e:{$e->slug}"])->all();

        $problems = OpenProblem::orderBy('id')->get();
        $problemKeys = $problems->mapWithKeys(fn (OpenProblem $p) => [$p->id => "p:{$p->slug}"])->all();

        $variables = Variable::orderBy('id')->get();
        $variableSlugs = $variables->pluck('slug', 'id')->all();

        $nodes = [
            ...$theories->map(fn (Theory $t) => $this->theoryNode($t, $locale, $status['theory'][$t->id] ?? null)),
            ...$experiments->map(fn (Experiment $e) => $this->experimentNode($e, $locale, $status['experiment'][$e->id] ?? null)),
            ...$problems->map(fn (OpenProblem $p) => $this->problemNode($p, $locale, $status['open_problem'][$p->id] ?? null)),
        ];

        return [
            'locale' => $locale,
            'branches' => Branch::orderBy('sort_order')->orderBy('id')->get()
                ->map(fn (Branch $b) => ['slug' => $b->slug, ...$this->texts($b, ['name'], $locale)])->all(),
            'nodes' => $nodes,
            'edges' => [
                ...$this->relationEdges($theoryKeys, $locale, $status['relation'] ?? []),
                ...$this->pivotEdges('experiment_theory', 'experiment_id', 'outcome', 'experiment', $experimentKeys, $theoryKeys, $locale),
                ...$this->pivotEdges('problem_theory', 'problem_id', 'role', 'problem', $problemKeys, $theoryKeys, $locale),
            ],
            'variables' => $variables->map(fn (Variable $v) => [
                'slug' => $v->slug,
                'symbol' => $v->symbol,
                'unit' => $v->unit,
                'dimension' => $v->dimension,
                'value' => $v->value,
                'kind' => $v->kind,
                'is_generic' => $v->is_generic,
                'review_status' => $status['variable'][$v->id] ?? Claim::REVIEW_STATUSES[0],
                ...$this->texts($v, ['name'], $locale),
            ])->all(),
            'usages' => $this->usages($theoryKeys, $variableSlugs, $locale),
        ];
    }

    /**
     * Metrik dasbor admin yang dihitung dari DB (docs/15): simpul per rumpun dan sebaran status
     * tinjauan klaim per locale (`null` = klaim tak-terjemah atau seluruh baris).
     *
     * @return array{branches: list<array>, experiments: int, problems: int, claims: list<array>}
     */
    public function stats(?string $locale = null): array
    {
        $locale ??= App::getLocale();
        $counts = Theory::query()->selectRaw('branch_id, count(*) as total')->groupBy('branch_id')->pluck('total', 'branch_id');

        $claims = Claim::query()->selectRaw('locale, review_status, count(*) as total')
            ->groupBy('locale', 'review_status')->get()->groupBy(fn ($row) => $row->locale ?? '');

        return [
            'branches' => Branch::orderBy('sort_order')->orderBy('id')->get()->map(fn (Branch $b) => [
                'slug' => $b->slug,
                'name' => $b->t('name', $locale),
                'theories' => (int) ($counts[$b->id] ?? 0),
            ])->all(),
            'experiments' => Experiment::count(),
            'problems' => OpenProblem::count(),
            'claims' => $claims->map(function ($rows, $key) {
                $total = $rows->sum('total');

                return [
                    'locale' => $key === '' ? null : $key,
                    'total' => (int) $total,
                    'statuses' => collect(Claim::REVIEW_STATUSES)->mapWithKeys(fn ($status) => [
                        $status => round((int) ($rows->firstWhere('review_status', $status)->total ?? 0) / $total, 4),
                    ])->all(),
                ];
            })->values()->all(),
        ];
    }

    /**
     * Bagian berat kartu teori: isi panjang, persamaan, status tinjauan per isian, sumber, dan wilayah berlaku
     * (rezim tidak ada di /graf.json, docs/08). Rezim diurut menurut sumbu (docs/07) lalu batas bawahnya; tiap rezim
     * membawa status tinjauan dari klaimnya sendiri.
     */
    public function theoryDetail(Theory $theory, ?string $locale = null): array
    {
        $locale ??= App::getLocale();
        $claims = $theory->claims()->with('source')->get();
        $content = $this->texts($theory, ['name', ...self::DETAIL_FIELDS], $locale);

        return [
            'slug' => $theory->slug,
            'name' => $content['name'],
            'image' => $theory->image ? $this->photo($theory->image) : null,
            'content' => collect(self::DETAIL_FIELDS)->mapWithKeys(fn ($f) => [$f => $content[$f]])->all(),
            'untranslated' => $content['untranslated'],
            'equations' => $theory->equations->map(fn ($eq) => [
                'latex' => $eq->latex,
                ...$this->texts($eq, ['name', 'note'], $locale),
            ])->all(),
            'review' => $this->reviewByField($claims, $locale),
            'sources' => $claims->pluck('source')->filter()->unique('id')->values()
                ->map(fn ($s) => $s->only(['title', 'authors', 'year', 'url', 'kind']))->all(),
            'people' => $theory->people()->with(['photo', 'claims' => self::wholeRowClaim(...)])->get()
                ->map(fn (Person $p) => [...$this->personRef($p), 'role' => $p->pivot->role])->all(),
            'regimes' => $theory->regimes()->with('claims')->get()
                ->sortBy([
                    fn (Regime $a, Regime $b) => array_search($a->axis, Regime::AXES, true) <=> array_search($b->axis, Regime::AXES, true),
                    fn (Regime $a, Regime $b) => $a->min_exp <=> $b->min_exp,
                    fn (Regime $a, Regime $b) => $a->id <=> $b->id,
                ])
                ->map(fn (Regime $r) => [
                    'id' => $r->id,
                    'axis' => $r->axis,
                    'min_exp' => (float) $r->min_exp,
                    'max_exp' => (float) $r->max_exp,
                    'tested' => (bool) $r->tested,
                    'fuzzy' => (bool) $r->fuzzy,
                    ...$this->texts($r, ['note'], $locale),
                    'review_status' => $r->reviewStatus(),
                ])->values()->all(),
        ];
    }

    /**
     * Daftar tokoh publik (docs/08 `/tokoh`): cari menurut nama, 25 per halaman, dengan foto dan
     * status tinjauan seluruh baris.
     */
    /**
     * Beranda (docs/06 P1, F-25): hitungan yang tidak ada di `/graf.json` (tokoh, persamaan, sumber, klaim) dan
     * tokoh yang punya teori untuk kartu sorotan tokoh. Persamaan dan teori milik teori ter-soft-delete tidak ikut.
     *
     * @return array{counts: array{people: int, equations: int, sources: int, claims: int}, people: list<array>}
     */
    public function landing(): array
    {
        $people = Person::with(['claims' => self::wholeRowClaim(...), 'photo', 'theories'])
            ->whereHas('theories')->orderBy('name')->get();

        return [
            'counts' => [
                'people' => Person::count(),
                'equations' => Equation::whereHas('theory')->count(),
                'sources' => Source::count(),
                'claims' => Claim::count(),
            ],
            'people' => $people->map(fn (Person $p) => [
                ...$this->personRef($p),
                'theories' => $p->theories->sortBy('year_sort')->pluck('slug')->values()->all(),
            ])->all(),
        ];
    }

    public function peoplePage(?string $term): LengthAwarePaginator
    {
        return Person::with(['photo', 'claims' => self::wholeRowClaim(...)])->withCount('theories')
            ->when($term, fn ($q, $term) => $q->where('name', 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->orderBy('name')->paginate(25)->withQueryString()
            ->through(fn (Person $p) => ['id' => $p->id, ...$this->personRef($p), 'country' => $p->country, 'theories_count' => $p->theories_count]);
    }

    /**
     * Profil tokoh (docs/08 `/tokoh/{slug}`): biodata, bio/bidang/kontribusi dwibahasa, riwayat akademik,
     * penghargaan, tautan identitas, dan teori terkait dikelompokkan per peran (urutan docs/07
     * theory_person.role); teori ter-soft-delete tidak ikut.
     */
    public function personDetail(Person $person, ?string $locale = null): array
    {
        $locale ??= App::getLocale();
        $person->load(['photo', 'claims' => self::wholeRowClaim(...), 'theories']);
        $texts = $this->texts($person, Person::TRANSLATED_FIELDS, $locale);

        $theories = $person->theories
            ->map(fn (Theory $t) => [
                'slug' => $t->slug,
                'year_label' => $t->year_label,
                'year_sort' => $t->year_sort,
                'role' => $t->pivot->role,
                ...$this->texts($t, ['name'], $locale),
            ])
            ->sortBy([fn ($a, $b) => ($a['year_sort'] ?? PHP_INT_MAX) <=> ($b['year_sort'] ?? PHP_INT_MAX), ['name', 'asc']]);

        return [
            ...$this->personRef($person),
            'full_name' => $person->full_name,
            'birth_date' => $person->birth_date,
            'death_date' => $person->death_date,
            'birth_place' => $person->birth_place,
            'country' => $person->country,
            'bio' => $texts['bio'],
            'fields' => $texts['fields'],
            'contributions' => $texts['contributions'],
            'untranslated' => $texts['untranslated'],
            'affiliations' => $person->affiliations ?? [],
            'education' => $person->education ?? [],
            'doctoral_advisors' => $person->doctoral_advisors ?? [],
            'awards' => $person->awards ?? [],
            'website_url' => $person->website_url,
            'wikidata_qid' => $person->wikidata_qid,
            'roles' => collect(Person::THEORY_ROLES)
                ->map(fn ($role) => ['role' => $role, 'theories' => $theories->where('role', $role)->values()->all()])
                ->filter(fn ($group) => $group['theories'] !== [])->values()->all(),
        ];
    }

    /**
     * Variabel: detail (docs/08 `/variabel/{slug}`, docs/23 F-07): identitas, perubahan makna,
     * status tinjauan + sumber, dan teori pemakai beserta perannya (catatan pivot). Teori
     * ter-soft-delete tidak ikut; urutan menurut tahun lalu nama, sama dengan profil tokoh.
     */
    public function variableDetail(Variable $variable, ?string $locale = null): array
    {
        $locale ??= App::getLocale();
        $variable->load(['claims.source', 'theories']);
        $texts = $this->texts($variable, ['name', 'evolution'], $locale);

        $theories = $variable->theories
            ->map(function (Theory $t) use ($locale) {
                [$note, $fallback] = $this->localize($this->decode($t->pivot->note), $locale);
                $name = $this->texts($t, ['name'], $locale);

                return [
                    'id' => "t:{$t->slug}",
                    'slug' => $t->slug,
                    'year_label' => $t->year_label,
                    'year_sort' => $t->year_sort,
                    'name' => $name['name'],
                    'note' => $note,
                    'untranslated' => [...$name['untranslated'], ...($fallback ? ['note'] : [])],
                ];
            })
            ->sortBy([fn ($a, $b) => ($a['year_sort'] ?? PHP_INT_MAX) <=> ($b['year_sort'] ?? PHP_INT_MAX), ['name', 'asc']])
            ->values();

        return [
            'slug' => $variable->slug,
            'symbol' => $variable->symbol,
            'unit' => $variable->unit,
            'dimension' => $variable->dimension,
            'value' => $variable->value,
            'kind' => $variable->kind,
            'is_generic' => $variable->is_generic,
            ...$texts,
            'review_status' => $variable->claims->first(fn (Claim $c) => $c->field === Claim::WHOLE_ROW && $c->locale === null)?->review_status
                ?? Claim::REVIEW_STATUSES[0],
            'sources' => $variable->claims->pluck('source')->filter()->unique('id')->values()
                ->map(fn ($s) => $s->only(['title', 'authors', 'year', 'url', 'kind']))->all(),
            'theories' => $theories->all(),
        ];
    }

    /**
     * Masalah terbuka: detail (docs/08 `/frontier/{slug}`, docs/23 F-11): deskripsi, keparahan, status,
     * status tinjauan + sumber, dan teori terkait beserta perannya (involves/addresses) dan label tautan.
     * Teori ter-soft-delete tidak ikut; urutan menurut peran, lalu tahun, lalu nama.
     */
    public function problemDetail(OpenProblem $problem, ?string $locale = null): array
    {
        $locale ??= App::getLocale();
        $problem->load(['claims.source', 'theories']);

        $theories = $problem->theories
            ->map(function (Theory $t) use ($locale) {
                [$label, $fallback] = $this->localize($this->decode($t->pivot->label), $locale);
                $name = $this->texts($t, ['name'], $locale);

                return [
                    'id' => "t:{$t->slug}",
                    'slug' => $t->slug,
                    'role' => $t->pivot->role,
                    'year_label' => $t->year_label,
                    'year_sort' => $t->year_sort,
                    'name' => $name['name'],
                    'label' => $label,
                    'untranslated' => [...$name['untranslated'], ...($fallback ? ['label'] : [])],
                ];
            })
            ->sortBy([
                fn ($a, $b) => array_search($a['role'], OpenProblem::ROLES, true) <=> array_search($b['role'], OpenProblem::ROLES, true),
                fn ($a, $b) => ($a['year_sort'] ?? PHP_INT_MAX) <=> ($b['year_sort'] ?? PHP_INT_MAX),
                ['name', 'asc'],
            ])
            ->values();

        return [
            'slug' => $problem->slug,
            'severity' => $problem->severity,
            'status' => $problem->status,
            ...$this->texts($problem, ['name', 'description'], $locale),
            'review_status' => $problem->claims->first(fn (Claim $c) => $c->field === Claim::WHOLE_ROW && $c->locale === null)?->review_status
                ?? Claim::REVIEW_STATUSES[0],
            'sources' => $problem->claims->pluck('source')->filter()->unique('id')->values()
                ->map(fn ($s) => $s->only(['title', 'authors', 'year', 'url', 'kind']))->all(),
            'theories' => $theories->all(),
        ];
    }

    /**
     * Pelacak jalur (docs/06 P3, docs/23 F-14): jalur terpendek antara dua teori lewat BFS pada tepi
     * relasi graf ter-cache. Arah diabaikan saat mencari; tepi dikembalikan apa adanya (source → target)
     * sehingga klien menampilkannya sesuai arah. Tetangga dikunjungi menurut urutan tepi di graf agar
     * hasil deterministik. Teori di luar graf (tak ada / ter-soft-delete) → tidak ditemukan.
     *
     * @return array{found: bool, nodes: list<array>, edges: list<array>} simpul dan tepi berurutan dari `from` ke `to`
     */
    public function path(string $fromSlug, string $toSlug, ?string $locale = null): array
    {
        $graph = $this->graph($locale);
        $nodes = collect($graph['nodes'])->where('kind', 'theory')->keyBy('id');
        $from = "t:{$fromSlug}";
        $to = "t:{$toSlug}";

        if (! $nodes->has($from) || ! $nodes->has($to)) {
            return ['found' => false, 'nodes' => [], 'edges' => []];
        }

        $adjacent = [];
        foreach ($graph['edges'] as $edge) {
            if ($edge['kind'] === 'relation') {
                $adjacent[$edge['source']][] = [$edge['target'], $edge];
                $adjacent[$edge['target']][] = [$edge['source'], $edge];
            }
        }

        $parent = [$from => null];
        $queue = [$from];
        while ($queue && ! array_key_exists($to, $parent)) {
            $current = array_shift($queue);
            foreach ($adjacent[$current] ?? [] as [$next, $edge]) {
                if (! array_key_exists($next, $parent)) {
                    $parent[$next] = [$current, $edge];
                    $queue[] = $next;
                }
            }
        }

        if (! array_key_exists($to, $parent)) {
            return ['found' => false, 'nodes' => [], 'edges' => []];
        }

        $chain = [$nodes[$to]];
        $edges = [];
        for ($step = $parent[$to]; $step !== null; $step = $parent[$step[0]]) {
            array_unshift($chain, $nodes[$step[0]]);
            array_unshift($edges, $step[1]);
        }

        return ['found' => true, 'nodes' => $chain, 'edges' => $edges];
    }

    /**
     * Jalur satu variabel (docs/06 P3): subgraf teori pemakai variabel beserta relasi di antara mereka.
     * Teori berurutan menurut urutan graf; `found` = ada teori pemakai.
     *
     * @return array{found: bool, variable: ?array, nodes: list<array>, edges: list<array>}
     */
    public function variablePath(string $variableSlug, ?string $locale = null): array
    {
        $graph = $this->graph($locale);
        $variable = collect($graph['variables'])->firstWhere('slug', $variableSlug);
        $users = collect($graph['usages'])->where('variable', $variableSlug)->pluck('theory')->flip();

        $nodes = collect($graph['nodes'])->filter(fn (array $n) => $n['kind'] === 'theory' && $users->has($n['id']))->values();
        $edges = collect($graph['edges'])
            ->filter(fn (array $e) => $e['kind'] === 'relation' && $users->has($e['source']) && $users->has($e['target']))
            ->values();

        return ['found' => $nodes->isNotEmpty(), 'variable' => $variable, 'nodes' => $nodes->all(), 'edges' => $edges->all()];
    }

    /** Identitas ringkas tokoh untuk daftar, kartu teori, dan PersonAvatar (docs/26). */
    private function personRef(Person $p): array
    {
        return [
            'slug' => $p->slug,
            'name' => $p->name,
            'born_year' => $p->born_year,
            'died_year' => $p->died_year,
            'photo' => $p->photo ? $this->photo($p->photo) : null,
            'review_status' => $p->claims->first()?->review_status ?? Claim::REVIEW_STATUSES[0],
        ];
    }

    /** Foto tokoh dan gambar teori selalu membawa lisensi, atribusi, dan URL sumber (docs/26: dilarang tanpa atribusi). */
    private function photo(Media $m): array
    {
        return [
            'url' => Storage::disk('public')->url($m->path),
            'width' => $m->width,
            'height' => $m->height,
            'license' => $m->license,
            'attribution' => $m->attribution,
            'source_url' => $m->source_url,
        ];
    }

    private static function wholeRowClaim($query): void
    {
        $query->where('field', Claim::WHOLE_ROW)->whereNull('locale');
    }

    private function theoryNode(Theory $t, string $locale, ?string $status): array
    {
        return [
            'id' => "t:{$t->slug}",
            'kind' => 'theory',
            'slug' => $t->slug,
            'branch' => $t->branch?->slug,
            'year_label' => $t->year_label,
            'year_sort' => $t->year_sort,
            'category' => $t->category,
            'pillar' => $t->pillar,
            'evidence_status' => $t->evidence_status,
            'is_candidate' => $t->is_candidate,
            'is_framework_root' => $t->is_framework_root,
            'map_col' => $t->map_col,
            'map_row' => $t->map_row,
            'review_status' => $status ?? Claim::REVIEW_STATUSES[0],
            ...$this->texts($t, ['name', 'summary'], $locale),
        ];
    }

    private function experimentNode(Experiment $e, string $locale, ?string $status): array
    {
        return [
            'id' => "e:{$e->slug}",
            'kind' => 'experiment',
            'slug' => $e->slug,
            'precision' => $e->precision,
            'year_label' => $e->year_label,
            'year_sort' => $e->year_sort,
            'pillar' => $e->pillar,
            'map_col' => $e->map_col,
            'map_row' => $e->map_row,
            'review_status' => $status ?? Claim::REVIEW_STATUSES[0],
            ...$this->texts($e, ['name', 'summary', 'result'], $locale),
        ];
    }

    private function problemNode(OpenProblem $p, string $locale, ?string $status): array
    {
        return [
            'id' => "p:{$p->slug}",
            'kind' => 'problem',
            'slug' => $p->slug,
            'severity' => $p->severity,
            'status' => $p->status,
            'map_col' => $p->map_col,
            'map_row' => $p->map_row,
            'review_status' => $status ?? Claim::REVIEW_STATUSES[0],
            ...$this->texts($p, ['name', 'description'], $locale),
        ];
    }

    /**
     * Tepi relasi hanya di antara teori yang tampil; relasi milik teori ter-soft-delete
     * tetap ada di DB (docs/07 aturan #6) tetapi tidak masuk graf.
     */
    private function relationEdges(array $theoryKeys, string $locale, array $status): array
    {
        return Relation::orderBy('id')->get()
            ->filter(fn (Relation $r) => isset($theoryKeys[$r->from_theory_id], $theoryKeys[$r->to_theory_id]))
            ->map(fn (Relation $r) => [
                'id' => "r:{$r->id}",
                'kind' => 'relation',
                'source' => $theoryKeys[$r->from_theory_id],
                'target' => $theoryKeys[$r->to_theory_id],
                'type' => $r->type,
                'basis' => $r->basis,
                'review_status' => $status[$r->id] ?? Claim::REVIEW_STATUSES[0],
                ...$this->texts($r, ['label'], $locale),
            ])->values()->all();
    }

    private function pivotEdges(string $table, string $fromColumn, string $typeColumn, string $kind, array $fromKeys, array $theoryKeys, string $locale): array
    {
        return DB::table($table)->orderBy($fromColumn)->orderBy('theory_id')->get()
            ->filter(fn ($row) => isset($fromKeys[$row->{$fromColumn}], $theoryKeys[$row->theory_id]))
            ->map(function ($row) use ($fromColumn, $typeColumn, $kind, $fromKeys, $theoryKeys, $locale) {
                [$label, $fallback] = $this->localize($this->decode($row->label), $locale);
                $source = $fromKeys[$row->{$fromColumn}];
                $target = $theoryKeys[$row->theory_id];

                return [
                    'id' => "{$source}>{$target}:{$row->{$typeColumn}}",
                    'kind' => $kind,
                    'source' => $source,
                    'target' => $target,
                    'type' => $row->{$typeColumn},
                    'label' => $label,
                    'untranslated' => $fallback ? ['label'] : [],
                ];
            })->values()->all();
    }

    private function usages(array $theoryKeys, array $variableSlugs, string $locale): array
    {
        return DB::table('theory_variable')->orderBy('theory_id')->orderBy('sort_order')->get()
            ->filter(fn ($row) => isset($theoryKeys[$row->theory_id], $variableSlugs[$row->variable_id]))
            ->map(function ($row) use ($theoryKeys, $variableSlugs, $locale) {
                [$note, $fallback] = $this->localize($this->decode($row->note), $locale);

                return [
                    'theory' => $theoryKeys[$row->theory_id],
                    'variable' => $variableSlugs[$row->variable_id],
                    'note' => $note,
                    'sort_order' => (int) $row->sort_order,
                    'untranslated' => $fallback ? ['note'] : [],
                ];
            })->values()->all();
    }

    /**
     * Status tinjauan seluruh baris (klaim `field='*'`) per jenis subjek; tanpa klaim = unverified.
     *
     * @return array<string, array<int, string>>
     */
    private function wholeRowStatuses(): array
    {
        $map = [];
        Claim::where('field', Claim::WHOLE_ROW)->whereNull('locale')
            ->get(['subject_type', 'subject_id', 'review_status'])
            ->each(function (Claim $c) use (&$map) {
                $map[$c->subject_type][$c->subject_id] = $c->review_status;
            });

        return $map;
    }

    /**
     * Status per isian: klaim kolom pada locale aktif → klaim kolom tanpa locale → klaim seluruh
     * baris → unverified. Status `unverified` tidak pernah disembunyikan (docs/20).
     */
    private function reviewByField($claims, string $locale): array
    {
        $find = fn (string $field, ?string $loc) => $claims
            ->first(fn (Claim $c) => $c->field === $field && $c->locale === $loc)?->review_status;

        $row = $find(Claim::WHOLE_ROW, null) ?? Claim::REVIEW_STATUSES[0];
        $review = ['*' => $row];
        foreach (self::REVIEWED_FIELDS as $field) {
            $review[$field] = $find($field, $locale) ?? $find($field, null) ?? $row;
        }

        return $review;
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    private function texts(Model $model, array $fields, string $locale): array
    {
        $out = [];
        $untranslated = [];
        foreach ($fields as $field) {
            if ($model->getAttribute($field) === null) {
                $out[$field] = null;

                continue;
            }
            ['text' => $text, 'fallback' => $fallback] = $model->translation($field, $locale);
            $out[$field] = $text;
            if ($fallback) {
                $untranslated[] = $field;
            }
        }
        $out['untranslated'] = $untranslated;

        return $out;
    }

    /**
     * Aturan sama dengan HasTranslations::translation(), untuk kolom pivot yang dibaca mentah.
     *
     * @return array{0: ?string, 1: bool}
     */
    private function localize(?array $value, string $locale): array
    {
        if ($value === null) {
            return [null, false];
        }
        if ($locale !== 'id' && filled($value[$locale] ?? null)) {
            return [$value[$locale], false];
        }

        return [$value['id'] ?? '', $locale !== 'id'];
    }

    private function decode(?string $json): ?array
    {
        return $json === null ? null : json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }
}
