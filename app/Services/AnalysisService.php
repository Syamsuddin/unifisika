<?php

namespace App\Services;

use Illuminate\Support\Collection;

/**
 * Alat analisis deterministik (docs/06 P3). Semua dihitung dari graf ber-cache GraphService
 * (docs/08: "Head to head dan konflik dihitung dari data graf, tanpa tabel aspek tersendiri"),
 * sehingga tidak ada fakta ganda dan tidak ada teks aspek di kode.
 */
class AnalysisService
{
    /** Dua pilar yang dibandingkan; `shared` adalah lajur titik temu (docs/04). */
    public const PILLARS = ['gr', 'qm'];

    /** Sumbu kubus konstanta (docs/23 F-08): kunci sumbu → slug variabel yang dihitung. */
    public const CUBE_AXES = ['c' => ['c'], 'G' => ['G'], 'hbar' => ['hbar', 'h']];

    public function __construct(private readonly GraphService $graph) {}

    /**
     * Head to head RU vs MK (docs/06 P3, F-06).
     *
     * - aspek: variabel yang dipakai teori pilar gr dan qm (+ catatan tiap teori) dan relasi
     *   `conflicts_with` lintas pilar;
     * - akar bersama: teori `shared` dengan keturunan langsung (`inherits`, from = induk) di dua pilar;
     * - jembatan: teori dengan induk langsung (`inherits`) di dua pilar;
     * - zona tabrakan: masalah terbuka yang terkait teori dua pilar;
     * - kandidat: teori `is_candidate`; skor baru tersedia setelah F-22 (null = "belum tersedia").
     *
     * @return array{aspects: list<array>, shared_roots: list<array>, bridges: list<array>, collision_zones: list<array>, candidates: list<array>}
     */
    public function headToHead(?string $locale = null): array
    {
        $graph = $this->graph->graph($locale);
        $nodes = collect($graph['nodes']);
        $theories = $nodes->where('kind', 'theory')->keyBy('id');
        $edges = collect($graph['edges']);
        $inherits = $edges->where('kind', 'relation')->where('type', 'inherits');

        return [
            'aspects' => [
                ...$this->variableAspects($graph, $theories),
                ...$this->conflictAspects($edges, $theories),
            ],
            'shared_roots' => $this->lineage($theories->where('pillar', 'shared'), $inherits, 'source', 'target', $theories),
            'bridges' => $this->lineage($theories, $inherits, 'target', 'source', $theories),
            'collision_zones' => $this->collisionZones($nodes->where('kind', 'problem'), $edges->where('kind', 'problem'), $theories),
            'candidates' => $theories->where('is_candidate', true)->values()
                ->map(fn (array $t) => ['theory' => $this->theoryRef($t), 'score' => null])->all(),
        ];
    }

    /**
     * Kubus konstanta (F-08, docs/23): tiap teori ditempatkan di satu dari delapan sudut menurut
     * himpunan konstanta c, G, ħ yang dipakainya (`theory_variable` → slug `c`, `G`, `hbar`/`h`).
     * Sudut `empty` = tidak ada teori ber-`evidence_status=established` di sudut itu.
     *
     * @return array{axes: list<array>, corners: list<array>, total: int}
     */
    public function constantCube(?string $locale = null): array
    {
        $graph = $this->graph->graph($locale);
        $theories = collect($graph['nodes'])->where('kind', 'theory')->values();
        $variables = collect($graph['variables'])->keyBy('slug');

        $axisOf = [];
        foreach (self::CUBE_AXES as $axis => $slugs) {
            foreach ($slugs as $slug) {
                $axisOf[$slug] = $axis;
            }
        }
        $used = collect($graph['usages'])
            ->filter(fn (array $u) => isset($axisOf[$u['variable']]))
            ->groupBy('theory')
            ->map(fn (Collection $rows) => $rows->map(fn (array $u) => $axisOf[$u['variable']])->unique()->all());

        $corners = collect(range(0, 2 ** count(self::CUBE_AXES) - 1))
            ->map(fn (int $mask) => collect(array_keys(self::CUBE_AXES))->filter(fn ($axis, int $i) => $mask & (1 << $i))->values()->all())
            ->sortBy(fn (array $constants) => count($constants))
            ->values()
            ->map(function (array $constants) use ($theories, $used) {
                $members = $theories->filter(function (array $t) use ($constants, $used) {
                    $have = $used->get($t['id'], []);

                    return count($have) === count($constants) && array_diff($constants, $have) === [];
                })->values();

                return [
                    'key' => $constants === [] ? 'none' : implode('+', $constants),
                    'constants' => $constants,
                    'established' => $members->where('evidence_status', 'established')->count(),
                    'empty' => $members->where('evidence_status', 'established')->isEmpty(),
                    'theories' => $members->map(fn (array $t) => $this->theoryRef($t))->all(),
                ];
            })->all();

        return [
            'axes' => collect(self::CUBE_AXES)->map(function (array $slugs, string $axis) use ($variables) {
                $variable = collect($slugs)->map(fn (string $s) => $variables->get($s))->filter()->first();

                return [
                    'key' => $axis,
                    'slugs' => $slugs,
                    'variable' => $variable === null ? null : [
                        'slug' => $variable['slug'],
                        'symbol' => $variable['symbol'],
                        'name' => $variable['name'],
                        'review_status' => $variable['review_status'],
                    ],
                ];
            })->values()->all(),
            'corners' => $corners,
            'total' => $theories->count(),
        ];
    }

    /**
     * Pemeriksa konflik (F-12, docs/06 P3): semua relasi `conflicts_with` di graf (arah from → to
     * dipertahankan, urutan graf) beserta irisan variabel non-umum (`is_generic=false`, docs/04)
     * yang dipakai kedua teori, lengkap dengan catatan pemakaian tiap sisi.
     *
     * @return list<array{relation: array, from: array, to: array, variables: list<array>}>
     */
    public function conflicts(?string $locale = null): array
    {
        $graph = $this->graph->graph($locale);
        $theories = collect($graph['nodes'])->where('kind', 'theory')->keyBy('id');
        $variables = collect($graph['variables'])->where('is_generic', false)->keyBy('slug');
        $usages = collect($graph['usages'])
            ->filter(fn (array $u) => $variables->has($u['variable']))
            ->groupBy('theory')
            ->map(fn (Collection $rows) => $rows->unique('variable')->keyBy('variable'));

        return collect($graph['edges'])->where('kind', 'relation')->where('type', 'conflicts_with')
            ->map(function (array $edge) use ($theories, $variables, $usages) {
                $from = $usages->get($edge['source'], collect());
                $to = $usages->get($edge['target'], collect());

                return [
                    'relation' => [
                        'id' => $edge['id'],
                        'label' => $edge['label'],
                        'review_status' => $edge['review_status'],
                        'untranslated' => $edge['untranslated'],
                    ],
                    'from' => $this->theoryRef($theories->get($edge['source'])),
                    'to' => $this->theoryRef($theories->get($edge['target'])),
                    'variables' => $from->intersectByKeys($to)
                        ->map(function (array $use, string $slug) use ($variables, $to) {
                            $variable = $variables->get($slug);

                            return [
                                'slug' => $variable['slug'],
                                'symbol' => $variable['symbol'],
                                'name' => $variable['name'],
                                'kind' => $variable['kind'],
                                'review_status' => $variable['review_status'],
                                'untranslated' => $this->shown($variable['untranslated']),
                                'from_note' => $use['note'],
                                'to_note' => $to->get($slug)['note'],
                                'untranslated_notes' => array_values(array_filter([
                                    $use['untranslated'] !== [] ? 'from_note' : null,
                                    $to->get($slug)['untranslated'] !== [] ? 'to_note' : null,
                                ])),
                            ];
                        })->values()->all(),
                ];
            })->values()->all();
    }

    /** Variabel dengan pemakai di kedua pilar; variabel non-umum lebih dulu, urutan graf dipertahankan. */
    private function variableAspects(array $graph, Collection $theories): array
    {
        $usages = collect($graph['usages'])->groupBy('variable');

        return collect($graph['variables'])
            ->map(function (array $variable) use ($usages, $theories) {
                $sides = $this->bySide(
                    collect($usages->get($variable['slug'], []))
                        ->map(fn (array $u) => ['theory' => $theories->get($u['theory']), 'note' => $u['note'], 'untranslated' => $u['untranslated']])
                );

                return $sides === null ? null : [
                    'kind' => 'variable',
                    'variable' => [
                        'slug' => $variable['slug'],
                        'symbol' => $variable['symbol'],
                        'name' => $variable['name'],
                        'unit' => $variable['unit'],
                        'kind' => $variable['kind'],
                        'is_generic' => $variable['is_generic'],
                        'review_status' => $variable['review_status'],
                        'untranslated' => $this->shown($variable['untranslated']),
                    ],
                    ...$sides,
                ];
            })
            ->filter()
            ->sortBy(fn (array $row) => $row['variable']['is_generic'] ? 1 : 0)
            ->values()->all();
    }

    /** Relasi `conflicts_with` yang ujungnya satu di pilar gr dan satu di pilar qm (arah bebas). */
    private function conflictAspects(Collection $edges, Collection $theories): array
    {
        return $edges->where('kind', 'relation')->where('type', 'conflicts_with')
            ->map(function (array $edge) use ($theories) {
                $sides = $this->bySide(collect([
                    ['theory' => $theories->get($edge['source'])],
                    ['theory' => $theories->get($edge['target'])],
                ]));

                return $sides === null ? null : [
                    'kind' => 'conflict',
                    'relation' => [
                        'id' => $edge['id'],
                        'label' => $edge['label'],
                        'review_status' => $edge['review_status'],
                        'untranslated' => $edge['untranslated'],
                    ],
                    ...$sides,
                ];
            })
            ->filter()->values()->all();
    }

    /**
     * Teori dari `$candidates` yang kerabat langsungnya (lewat `inherits`) ada di kedua pilar.
     * Akar bersama: kerabat = keturunan (self di `source`); jembatan: kerabat = induk (self di `target`).
     */
    private function lineage(Collection $candidates, Collection $inherits, string $selfEnd, string $kinEnd, Collection $theories): array
    {
        $kin = $inherits->groupBy($selfEnd);

        return $candidates->values()
            ->map(function (array $theory) use ($kin, $kinEnd, $theories) {
                $sides = $this->bySide(
                    collect($kin->get($theory['id'], []))->map(fn (array $edge) => ['theory' => $theories->get($edge[$kinEnd])])
                );

                return $sides === null ? null : ['theory' => $this->theoryRef($theory), ...$sides];
            })
            ->filter()->values()->all();
    }

    /** Masalah terbuka yang terkait (involves/addresses) dengan teori di kedua pilar. */
    private function collisionZones(Collection $problems, Collection $links, Collection $theories): array
    {
        $byProblem = $links->groupBy('source');

        return $problems->values()
            ->map(function (array $problem) use ($byProblem, $theories) {
                $sides = $this->bySide(
                    collect($byProblem->get($problem['id'], []))
                        ->map(fn (array $edge) => ['theory' => $theories->get($edge['target']), 'note' => $edge['label'], 'untranslated' => $edge['untranslated']])
                );

                return $sides === null ? null : [
                    'problem' => [
                        'slug' => $problem['slug'],
                        'name' => $problem['name'],
                        'severity' => $problem['severity'],
                        'status' => $problem['status'],
                        'review_status' => $problem['review_status'],
                        'untranslated' => $this->shown($problem['untranslated']),
                    ],
                    ...$sides,
                ];
            })
            ->filter()->values()->all();
    }

    /**
     * Bagi entri (berkunci `theory`) ke lajur gr dan qm; null bila salah satu lajur kosong.
     * Entri yang teorinya tidak tampil di graf (mis. ter-soft-delete) diabaikan.
     *
     * @return array{gr: list<array>, qm: list<array>}|null
     */
    private function bySide(Collection $entries): ?array
    {
        $sides = [];
        foreach (self::PILLARS as $pillar) {
            $sides[$pillar] = $entries
                ->filter(fn (array $e) => ($e['theory']['pillar'] ?? null) === $pillar)
                ->map(fn (array $e) => ['theory' => $this->theoryRef($e['theory'])] + array_diff_key($e, ['theory' => true]))
                ->unique(fn (array $e) => $e['theory']['id'].'|'.($e['note'] ?? ''))
                ->values()->all();
            if ($sides[$pillar] === []) {
                return null;
            }
        }

        return $sides;
    }

    private function theoryRef(array $theory): array
    {
        return [
            'id' => $theory['id'],
            'slug' => $theory['slug'],
            'name' => $theory['name'],
            'pillar' => $theory['pillar'],
            'category' => $theory['category'],
            'evidence_status' => $theory['evidence_status'],
            'review_status' => $theory['review_status'],
            'untranslated' => $this->shown($theory['untranslated']),
        ];
    }

    /** Head to head hanya menampilkan nama; lencana "belum diterjemahkan" hanya untuk kolom itu. */
    private function shown(array $untranslated): array
    {
        return array_values(array_intersect($untranslated, ['name']));
    }
}
