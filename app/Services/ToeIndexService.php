<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\CandidateScore;
use App\Models\Claim;
use App\Models\Criterion;
use App\Models\Relation;
use App\Models\Theory;
use Illuminate\Database\Eloquent\Builder;

/**
 * Indeks ToE (docs/06 P5): I(S) = G · U · (α·R + (1−α)·P), dihitung dari graf ter-cache (docs/08) dengan
 * parameter dari `config/toe_index.php`. Tiga cara ukur: satu teori, himpunan pilihan, dan fisika mapan
 * (garis dasar, S = T). Angka tidak pernah dikembalikan tanpa komponennya.
 */
class ToeIndexService
{
    /** @var array<string, array> konteks hitung per locale, dibangun sekali per instans. */
    private array $contexts = [];

    public function __construct(private readonly GraphService $graph) {}

    /** @return list<string> */
    public function profiles(): array
    {
        return array_keys(config('toe_index.profiles'));
    }

    /** Profil tak dikenal jatuh ke `inti` (docs/23 F-22). */
    public function resolveProfile(mixed $profile): string
    {
        return is_string($profile) && in_array($profile, $this->profiles(), true) ? $profile : 'inti';
    }

    /**
     * Indeks satu himpunan teori (id simpul graf `t:{slug}`). Anggota berkategori `math` dibuang; himpunan
     * yang kosong setelahnya mengembalikan null (pemanggil menampilkan pesan, bukan angka).
     */
    public function index(array $memberIds, string $profile = 'inti', ?string $locale = null): ?array
    {
        $ctx = $this->context($locale);
        $members = array_values(array_filter(
            array_unique($memberIds),
            fn (string $id) => isset($ctx['theories'][$id]) && $ctx['theories'][$id]['category'] !== 'math',
        ));
        if ($members === []) {
            return null;
        }

        $gate = collect($members)->contains(fn (string $id) => $ctx['theories'][$id]['evidence_status'] === 'refuted') ? 0 : 1;
        $frameworks = $this->frameworks($members, $ctx);
        $unity = count($frameworks) ** (-(float) config('toe_index.beta'));
        $reproduction = $this->reproduction($members, $ctx);
        $resolution = $this->resolution($members, $profile, $ctx);
        $alpha = (float) config('toe_index.alpha');

        return [
            'value' => round($gate * $unity * ($alpha * $reproduction + (1 - $alpha) * $resolution), 4),
            'profile' => $profile,
            'date' => now()->toDateString(),
            'components' => [
                'G' => $gate,
                'U' => round($unity, 4),
                'R' => round($reproduction, 4),
                'P' => round($resolution, 4),
            ],
            'frameworks' => array_map(fn (string $id) => $this->ref($ctx['theories'][$id]), $frameworks),
        ];
    }

    /** Satu teori: S = {teori} (docs/06 P5, "Satu teori"). */
    public function forTheory(string $slug, string $profile = 'inti', ?string $locale = null): ?array
    {
        return $this->index(["t:{$slug}"], $profile, $locale);
    }

    /**
     * Garis dasar fisika mapan: S = T, ditambah tanda "kurasi belum cukup" bila salah satu indikator
     * di bawah ambang (null dihitung di bawah ambang).
     */
    public function baseline(string $profile = 'inti', ?string $locale = null): array
    {
        $completeness = $this->completeness($profile);
        $thresholds = config('toe_index.thresholds');
        $insufficient = collect($thresholds)->contains(fn (float $min, string $key) => ($completeness[$key] ?? null) === null || $completeness[$key] < $min);

        return [
            'index' => $this->index($this->context($locale)['established'], $profile, $locale),
            'insufficient' => $insufficient,
        ];
    }

    /**
     * Empat indikator kelengkapan kurasi (docs/06 P5). "Syarat tercatat" = syarat aktif pada profil ÷ semua syarat.
     *
     * @return array{branch_coverage: ?float, connectedness: ?float, verification: ?float, criteria_recorded: ?float}
     */
    public function completeness(string $profile = 'inti'): array
    {
        $weighted = Branch::where('weight', '>', 0)->pluck('id');
        $established = $this->establishedTheories()->get(['id', 'branch_id', 'is_framework_root']);

        $absorbed = Relation::where('type', 'limit_of')
            ->whereIn('to_theory_id', $established->pluck('id'))
            ->whereHas('from')
            ->distinct()->pluck('to_theory_id')->flip();
        $connected = $established->filter(fn (Theory $t) => $t->is_framework_root || isset($absorbed[$t->id]))->count();

        // Klaim ber-locale NULL (kolom tak-terjemah dan seluruh baris) berlaku juga untuk locale id.
        $claims = Claim::where(fn ($q) => $q->where('locale', 'id')->orWhereNull('locale'));
        $total = (clone $claims)->count();

        $codes = Criterion::pluck('code');
        $weights = config("toe_index.profiles.{$profile}", []);

        return [
            'branch_coverage' => $this->ratio($established->pluck('branch_id')->unique()->count(), $weighted->count()),
            'connectedness' => $this->ratio($connected, $established->count()),
            'verification' => $this->ratio($claims->where('review_status', 'verified')->count(), $total),
            'criteria_recorded' => $this->ratio($codes->filter(fn (string $c) => ($weights[$c] ?? 0) > 0)->count(), $codes->count()),
        ];
    }

    /**
     * `/graf.json` membawa `toe_index_inti` per teori (docs/08; dipakai graf 3D F-25). Nilai sama dengan
     * forTheory(slug, 'inti'); teori `math` bernilai null. Dihitung saat dilayani, bukan disimpan di cache
     * graf, karena tulis skor kandidat tidak membuang cache graf.
     */
    public function withTheoryIndex(array $graph): array
    {
        $locale = $graph['locale'] ?? null;
        $graph['nodes'] = array_map(fn (array $node) => $node['kind'] === 'theory'
            ? [...$node, 'toe_index_inti' => $this->index([$node['id']], 'inti', $locale)['value'] ?? null]
            : $node, $graph['nodes']);

        return $graph;
    }

    /**
     * Isi halaman `/kandidat` (docs/23 F-22): indeks tiap kandidat, garis dasar, kelengkapan, himpunan
     * pilihan (`?himpunan=`), dan tabel kepekaan. Profil selain `inti` membawa angka kedua (`selected`).
     */
    public function page(mixed $profile, mixed $selection, ?string $locale = null): array
    {
        $ctx = $this->context($locale);
        $profile = $this->resolveProfile($profile);
        $pair = fn (callable $compute) => ['inti' => $compute('inti'), 'selected' => $profile === 'inti' ? null : $compute($profile)];

        $baseline = $pair(fn (string $p) => $this->baseline($p, $locale));

        return [
            'profile' => $profile,
            'profiles' => $this->profiles(),
            'date' => now()->toDateString(),
            'thresholds' => config('toe_index.thresholds'),
            'max_selection' => (int) config('toe_index.max_selection'),
            'candidates' => collect($ctx['candidates'])->mapWithKeys(fn (string $id) => [
                $ctx['theories'][$id]['slug'] => $pair(fn (string $p) => $this->index([$id], $p, $locale)),
            ])->all(),
            'baseline' => [
                'inti' => $baseline['inti']['index'],
                'selected' => $baseline['selected']['index'] ?? null,
                'insufficient' => $baseline['inti']['insufficient'],
            ],
            'completeness' => $this->completeness($profile),
            'selection' => $this->selection($selection, $pair, $ctx, $locale),
            'sensitivity' => $this->sensitivity($locale),
        ];
    }

    /**
     * Tabel kepekaan (docs/06 P5 aturan 4): peringkat tiap kandidat di bawah setiap profil, kandidat
     * dinilai sendirian. Nilai sama berbagi peringkat (1, 1, 3).
     *
     * @return array{profiles: list<string>, rows: list<array>}
     */
    public function sensitivity(?string $locale = null): array
    {
        $ctx = $this->context($locale);
        $values = [];
        foreach ($this->profiles() as $profile) {
            foreach ($ctx['candidates'] as $id) {
                $values[$profile][$id] = $this->index([$id], $profile, $locale)['value'] ?? 0.0;
            }
        }

        return [
            'profiles' => $this->profiles(),
            'rows' => array_map(fn (string $id) => [
                'theory' => $this->ref($ctx['theories'][$id]),
                'ranks' => collect($this->profiles())->mapWithKeys(fn (string $p) => [$p => [
                    'value' => $values[$p][$id],
                    'rank' => 1 + collect($values[$p])->filter(fn (float $v) => $v > $values[$p][$id])->count(),
                ]])->all(),
            ], $ctx['candidates']),
        ];
    }

    /** Himpunan pilihan: slug dipisah koma, maksimum `max_selection`; slug tak dikenal dan anggota `math` dilaporkan. */
    private function selection(mixed $raw, callable $pair, array $ctx, ?string $locale): ?array
    {
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }
        $slugs = array_values(array_unique(array_filter(array_map('trim', explode(',', $raw)), fn (string $s) => $s !== '')));
        $known = array_values(array_filter($slugs, fn (string $s) => isset($ctx['theories']["t:{$s}"])));
        $max = (int) config('toe_index.max_selection');

        $result = [
            'slugs' => $slugs,
            'members' => array_map(fn (string $s) => $this->ref($ctx['theories']["t:{$s}"]), $known),
            'unknown' => array_values(array_diff($slugs, $known)),
            'excluded' => array_values(array_filter($known, fn (string $s) => $ctx['theories']["t:{$s}"]['category'] === 'math')),
            'max' => $max,
            'error' => null,
            'inti' => null,
            'selected' => null,
        ];

        if (count($slugs) > $max) {
            return [...$result, 'error' => 'too_many'];
        }
        $values = $pair(fn (string $p) => $this->index(array_map(fn (string $s) => "t:{$s}", $known), $p, $locale));

        return $values['inti'] === null ? [...$result, 'error' => 'empty'] : [...$result, ...$values];
    }

    /**
     * Kerangka mandiri (komponen U): anggota yang tidak terjangkau dari anggota lain lewat rantai `limit_of`.
     * Anggota yang saling menjangkau (siklus) dihitung satu kali, diwakili yang lebih dulu di urutan graf.
     *
     * @return list<string>
     */
    private function frameworks(array $members, array $ctx): array
    {
        $reach = [];
        foreach ($members as $id) {
            $reach[$id] = $this->bottleneck([$id], $ctx);
        }
        $order = array_flip(array_keys($ctx['theories']));

        return array_values(array_filter($members, function (string $m) use ($members, $reach, $order) {
            foreach ($members as $other) {
                if ($other === $m || ! isset($reach[$other][$m])) {
                    continue;
                }
                if (! isset($reach[$m][$other]) || $order[$other] < $order[$m]) {
                    return false;
                }
            }

            return true;
        }));
    }

    /** Komponen R: Σ w_t·e_t / Σ w_t atas T; e_t = 1 bila anggota, bobot bukti terkecil rantai terbaik bila terjangkau. */
    private function reproduction(array $members, array $ctx): float
    {
        $best = $this->bottleneck($members, $ctx);
        $sum = 0.0;
        $weighted = 0.0;
        foreach ($ctx['established'] as $id) {
            $w = $ctx['t_weight'][$id];
            $sum += $w;
            $weighted += $w * ($best[$id] ?? 0.0);
        }

        return $sum > 0 ? $weighted / $sum : 0.0;
    }

    /** Komponen P: Σ w_i·c_i / Σ w_i atas syarat berbobot profil; c_i = maks capaian × bobot bukti P di anggota. */
    private function resolution(array $members, string $profile, array $ctx): float
    {
        $basisWeight = config('toe_index.basis_weight_p');
        $sum = 0.0;
        $weighted = 0.0;
        foreach (config("toe_index.profiles.{$profile}", []) as $code => $w) {
            if ($w <= 0 || ! in_array($code, $ctx['criteria'], true)) {
                continue;
            }
            $c = 0.0;
            foreach ($members as $id) {
                $score = $ctx['scores'][$id][$code] ?? null;
                if ($score !== null) {
                    $c = max($c, $score['achievement'] * $basisWeight[$score['basis']]);
                }
            }
            $sum += $w;
            $weighted += $w * $c;
        }

        return $sum > 0 ? $weighted / $sum : 0.0;
    }

    /**
     * Rantai `limit_of` terbaik dari sumber: tiap simpul terjangkau mendapat maksimum (atas rantai) dari bobot
     * bukti R terkecil di sepanjang rantai; sumber sendiri bernilai 1.
     *
     * @return array<string, float>
     */
    private function bottleneck(array $sources, array $ctx): array
    {
        $best = array_fill_keys($sources, 1.0);
        $queue = $sources;
        while ($queue !== []) {
            $from = array_shift($queue);
            foreach ($ctx['limit_of'][$from] ?? [] as [$to, $weight]) {
                $value = min($best[$from], $weight);
                if ($value > ($best[$to] ?? 0.0)) {
                    $best[$to] = $value;
                    $queue[] = $to;
                }
            }
        }

        return $best;
    }

    /** Data hitung dari graf ter-cache + bobot rumpun, daftar syarat, dan skor kandidat. */
    private function context(?string $locale): array
    {
        $locale ??= app()->getLocale();
        if (isset($this->contexts[$locale])) {
            return $this->contexts[$locale];
        }

        $graph = $this->graph->graph($locale);
        $theories = collect($graph['nodes'])->where('kind', 'theory')->keyBy('id')->all();
        $branchWeights = Branch::pluck('weight', 'slug')->map(fn ($w) => (float) $w)->all();
        $basisWeight = config('toe_index.basis_weight_r');

        $limitOf = [];
        foreach ($graph['edges'] as $e) {
            if ($e['kind'] === 'relation' && $e['type'] === 'limit_of') {
                $limitOf[$e['source']][] = [$e['target'], $basisWeight[$e['basis'] ?? 'author_claim']];
            }
        }

        $established = array_keys(array_filter($theories, fn (array $t) => $t['evidence_status'] === 'established'
            && $t['category'] !== 'math' && ($branchWeights[$t['branch']] ?? 0) > 0));
        $perBranch = array_count_values(array_map(fn (string $id) => $theories[$id]['branch'], $established));

        $scores = [];
        CandidateScore::with(['theory:id,slug', 'criterion:id,code'])->get()
            ->each(function (CandidateScore $s) use (&$scores) {
                if ($s->theory !== null) {
                    $scores["t:{$s->theory->slug}"][$s->criterion->code] = ['achievement' => (float) $s->achievement, 'basis' => $s->basis];
                }
            });

        $candidates = array_values(array_filter(array_keys($theories), fn (string $id) => $theories[$id]['is_candidate']));
        usort($candidates, fn (string $a, string $b) => strcmp(mb_strtolower($theories[$a]['name'] ?? ''), mb_strtolower($theories[$b]['name'] ?? '')));

        return $this->contexts[$locale] = [
            'theories' => $theories,
            'limit_of' => $limitOf,
            'established' => $established,
            't_weight' => array_combine($established, array_map(
                fn (string $id) => $branchWeights[$theories[$id]['branch']] / $perBranch[$theories[$id]['branch']],
                $established,
            )),
            'criteria' => Criterion::pluck('code')->all(),
            'scores' => $scores,
            'candidates' => $candidates,
        ];
    }

    private function ref(array $theory): array
    {
        return [
            'id' => $theory['id'],
            'slug' => $theory['slug'],
            'name' => $theory['name'],
            'is_framework_root' => (bool) $theory['is_framework_root'],
            'untranslated' => array_values(array_intersect($theory['untranslated'], ['name'])),
        ];
    }

    /** T: teori `established` berkategori bukan `math` di rumpun berbobot > 0 (docs/06 P5). */
    private function establishedTheories(): Builder
    {
        return Theory::query()
            ->where('evidence_status', 'established')
            ->where('category', '!=', 'math')
            ->whereHas('branch', fn ($q) => $q->where('weight', '>', 0));
    }

    private function ratio(int $part, int $whole): ?float
    {
        return $whole === 0 ? null : round($part / $whole, 4);
    }
}
