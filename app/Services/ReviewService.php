<?php

namespace App\Services;

use App\Models\CandidateScore;
use App\Models\Claim;
use App\Models\Criterion;
use App\Models\Experiment;
use App\Models\Media;
use App\Models\OpenProblem;
use App\Models\Person;
use App\Models\Regime;
use App\Models\Relation;
use App\Models\Revision;
use App\Models\Source;
use App\Models\Theory;
use App\Models\User;
use App\Models\Variable;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation as MorphRelation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Satu titik tulis entitas graf (docs/08, docs/12): setiap tulis menulis klaim seluruh baris dan satu
 * baris `revisions`. Admin menulis langsung dengan klaim `origin=admin` (docs/06 P2.3); jalur sahkan
 * usulan (F-17) memakai inti yang sama.
 *
 * Aturan integritas docs/07 ditegakkan di sini juga, bukan hanya di FormRequest, agar tidak ada jalur
 * tulis yang bisa melewatinya.
 */
class ReviewService
{
    /** Kolom isian teori yang ditulis dari form admin (docs/07 theories). */
    public const THEORY_FIELDS = [
        'branch_id', 'slug', 'name', 'summary', 'problem', 'idea', 'postulates', 'gap', 'year_label', 'year_sort',
        'category', 'pillar', 'evidence_status', 'is_candidate', 'is_framework_root', 'map_col', 'map_row',
    ];

    /** Kolom isian tokoh, variabel, eksperimen dari form admin (docs/07 people, variables, experiments). */
    public const PERSON_FIELDS = [
        'slug', 'name', 'full_name', 'born_year', 'died_year', 'birth_date', 'death_date', 'birth_place', 'country',
        'bio', 'fields', 'contributions', 'affiliations', 'education', 'doctoral_advisors', 'awards',
        'website_url', 'wikidata_qid', 'photo_media_id',
    ];

    public const VARIABLE_FIELDS = ['slug', 'symbol', 'name', 'unit', 'dimension', 'value', 'kind', 'is_generic', 'evolution'];

    public const EXPERIMENT_FIELDS = [
        'slug', 'name', 'summary', 'result', 'precision', 'year_label', 'year_sort', 'pillar', 'map_col', 'map_row',
    ];

    public const PROBLEM_FIELDS = ['slug', 'name', 'description', 'severity', 'status', 'map_col', 'map_row'];

    /** Subjek revisi yang bisa dikembalikan: entitas yang ditulis lewat Service ini (docs/23 F-21 butir 3). */
    public const REVERTIBLE = ['theory', 'relation', 'person', 'variable', 'experiment', 'open_problem'];

    /** Kolom isi rezim (docs/07 regimes) di snapshot teori dan saat memulihkannya. */
    private const REGIME_FIELDS = ['axis', 'min_exp', 'max_exp', 'tested', 'fuzzy', 'note'];

    public function __construct(private GraphService $graph) {}

    /**
     * Buat atau perbarui teori beserta isi tabnya (variabel, persamaan, rezim, tokoh). Tab relasi
     * memakai rute sendiri (addRelation/deleteRelation). Rezim disinkronkan per `id` dan tiap baris membawa
     * status tinjauan dan sumbernya sendiri (klaim `regime`, docs/07).
     *
     * @param  array<string, mixed>  $data  kolom THEORY_FIELDS + variables, equations, regimes, people
     * @param  array{review_status: string, source_id: ?int}  $review
     */
    public function saveTheory(?Theory $theory, array $data, array $review, User $actor): Theory
    {
        $this->guardReview($review);
        foreach (array_values($data['regimes'] ?? []) as $i => $row) {
            $this->guardReview($this->regimeReview($row), "regimes.{$i}.source_id");
        }
        $attributes = Arr::only($data, self::THEORY_FIELDS);
        // Gambar dipilih di form teori dari berkas admin media (docs/07 theories.image_media_id); tidak dikirim = tetap.
        if (array_key_exists('image_media_id', $data)) {
            $attributes['image_media_id'] = $data['image_media_id'] ?: null;
        }
        if (($attributes['is_candidate'] ?? false) && ($attributes['evidence_status'] ?? null) !== 'speculative') {
            throw ValidationException::withMessages(['evidence_status' => __('admin.candidate_speculative')]);
        }
        foreach (['problem', 'idea', 'postulates', 'gap'] as $field) {
            $attributes[$field] = $this->optionalTr($attributes[$field] ?? null);
        }
        if (($attributes['year_sort'] ?? null) === null) {
            $attributes['year_sort'] = IntakeService::yearSortFrom($attributes['year_label'] ?? null);
        }

        $saved = DB::transaction(function () use ($theory, $attributes, $data, $review, $actor) {
            $before = $theory ? $this->snapshot($theory) : null;
            $theory ??= new Theory;
            $theory->fill($attributes)->save();

            $theory->variables()->sync(collect($data['variables'] ?? [])->mapWithKeys(fn ($row, $i) => [
                $row['variable_id'] => ['note' => $this->pivotTr($row['note'] ?? null), 'sort_order' => $row['sort_order'] ?? $i],
            ])->all());
            $theory->people()->sync(collect($data['people'] ?? [])->mapWithKeys(fn ($row, $i) => [
                $row['person_id'] => ['role' => $row['role'], 'sort_order' => $row['sort_order'] ?? $i],
            ])->all());

            // Persamaan tidak dirujuk dari luar teorinya: ganti seluruhnya dengan isi form.
            $theory->equations()->delete();
            foreach (array_values($data['equations'] ?? []) as $i => $row) {
                $theory->equations()->create([
                    'name' => $this->optionalTr($row['name'] ?? null),
                    'latex' => $row['latex'],
                    'note' => $this->optionalTr($row['note'] ?? null),
                    'sort_order' => $row['sort_order'] ?? $i,
                ]);
            }
            $this->syncRegimes($theory, $data['regimes'] ?? [], $actor);

            $this->writeClaim($theory, $review, $actor);
            $this->recordRevision($theory, $before, $this->snapshot($theory->refresh()), $actor);

            return $theory;
        });
        $this->graph->flush();

        return $saved;
    }

    /**
     * Sahkan usulan teori (F-17, docs/06 P2): tulis hanya kolom yang ada di usulan, klaim seluruh baris dengan
     * `origin` asal usulan, dan revisi yang merujuk usulannya. Isi tab (variabel, persamaan, rezim, tokoh)
     * teori yang sudah ada tidak disentuh; teori baru boleh membawa satu persamaan dari `equation_text`.
     *
     * @param  array<string, mixed>  $attributes  kolom THEORY_FIELDS yang diusulkan
     * @param  array{review_status: string, source_id: ?int}  $review
     */
    public function applyTheoryProposal(?Theory $theory, array $attributes, ?string $equationText, array $review, User $actor, string $origin, int $proposalId): Theory
    {
        $this->guardReview($review);
        $attributes = Arr::only($attributes, self::THEORY_FIELDS);
        foreach (['problem', 'idea', 'postulates', 'gap'] as $field) {
            if (array_key_exists($field, $attributes)) {
                $attributes[$field] = $this->optionalTr($attributes[$field]);
            }
        }
        if (array_key_exists('year_label', $attributes)) {
            $attributes['year_sort'] = IntakeService::yearSortFrom($attributes['year_label']);
        }
        $candidate = $attributes['is_candidate'] ?? $theory?->is_candidate ?? false;
        $evidence = $attributes['evidence_status'] ?? $theory?->evidence_status ?? 'established';
        if ($candidate && $evidence !== 'speculative') {
            throw ValidationException::withMessages(['evidence_status' => __('admin.candidate_speculative')]);
        }

        $saved = DB::transaction(function () use ($theory, $attributes, $equationText, $review, $actor, $origin, $proposalId) {
            $before = $theory ? $this->snapshot($theory) : null;
            $theory ??= new Theory;
            $theory->fill($attributes)->save();
            if ($before === null && filled($equationText)) {
                $theory->equations()->create(['latex' => $equationText, 'sort_order' => 0]);
            }

            $this->writeClaim($theory, $review, $actor, $origin);
            $this->recordRevision($theory, $before, $this->snapshot($theory->refresh()), $actor, $proposalId);

            return $theory;
        });
        $this->graph->flush();

        return $saved;
    }

    /**
     * Sahkan usulan eksperimen, masalah terbuka, variabel, atau tokoh dari impor (F-16): tulis hanya kolom yang ada di
     * usulan, klaim seluruh baris ber-`origin` asal usulan, revisi yang merujuk usulannya. Tautan teori entitas
     * yang sudah ada tidak disentuh (tautan punya usulan sendiri).
     *
     * @param  array<string, mixed>  $attributes  kolom *_FIELDS yang diusulkan
     * @param  array{review_status: string, source_id: ?int}  $review
     */
    public function applyEntityProposal(Experiment|OpenProblem|Variable|Person $model, array $attributes, array $review, User $actor, string $origin, int $proposalId): Model
    {
        $fields = match (true) {
            $model instanceof Experiment => self::EXPERIMENT_FIELDS,
            $model instanceof OpenProblem => self::PROBLEM_FIELDS,
            $model instanceof Variable => self::VARIABLE_FIELDS,
            // Foto tidak lewat impor: dipilih di form tokoh dari berkas admin media (F-04).
            $model instanceof Person => array_diff(self::PERSON_FIELDS, ['photo_media_id']),
        };
        $attributes = Arr::only($attributes, $fields);
        if ($model instanceof Person) {
            return $this->persist($model, $this->personAttributes($attributes), $review, $actor, null, $origin, $proposalId);
        }
        foreach (['summary', 'result', 'evolution'] as $field) {
            if (array_key_exists($field, $attributes)) {
                $attributes[$field] = $this->optionalTr($attributes[$field]);
            }
        }
        if ($model instanceof Experiment && array_key_exists('year_label', $attributes)) {
            $attributes['year_sort'] = IntakeService::yearSortFrom($attributes['year_label']);
        }

        return $this->persist($model, $attributes, $review, $actor, null, $origin, $proposalId);
    }

    /**
     * Sahkan usulan relasi dari impor (F-16): buat relasi baru atau ubah label/basis relasi yang ada, dengan
     * aturan docs/07 #2 dan #7 yang sama dengan form admin.
     *
     * @param  array{type: string, label?: ?array, basis?: ?string}  $data
     * @param  array{review_status: string, source_id: ?int}  $review
     */
    public function applyRelationProposal(?Relation $relation, Theory $from, Theory $to, array $data, array $review, User $actor, string $origin, int $proposalId): Relation
    {
        $basis = array_key_exists('basis', $data) ? $data['basis'] : $relation?->basis;
        if ($basis !== null && $data['type'] !== 'limit_of') {
            throw ValidationException::withMessages(['basis' => __('admin.basis_limit_only')]);
        }
        if (in_array($basis, ['independent', 'experimental'], true) && $review['review_status'] !== 'verified') {
            throw ValidationException::withMessages(['basis' => __('admin.basis_requires_verified')]);
        }
        if ($from->id === $to->id) {
            throw ValidationException::withMessages(['to_theory_id' => __('admin.relation_self')]);
        }
        $attributes = ['from_theory_id' => $from->id, 'to_theory_id' => $to->id, 'type' => $data['type'], 'basis' => $basis];
        if (array_key_exists('label', $data)) {
            $attributes['label'] = $this->optionalTr($data['label']);
        }

        return $this->persist($relation ?? new Relation, $attributes, $review, $actor, null, $origin, $proposalId);
    }

    /**
     * Sahkan usulan rezim (impor F-16 atau batch AI F-15): buat rezim baru pada teorinya atau ubah rezim yang ada.
     * Status tinjauan dan sumber pilihan peninjau ditulis ke klaim seluruh baris rezim itu ber-`origin` asal usulan
     * (docs/07 claims, `regime`); klaim teorinya tidak disentuh. Perubahannya dicatat sebagai revisi teori
     * (snapshot memuat rezim beserta klaimnya) yang merujuk usulannya.
     *
     * @param  array<string, mixed>  $data  kolom regimes yang diusulkan (tanpa `theory`)
     * @param  array{review_status: string, source_id: ?int}  $review
     */
    public function applyRegimeProposal(Theory $theory, ?Regime $regime, array $data, array $review, User $actor, string $origin, int $proposalId): Theory
    {
        $this->guardReview($review);
        $attributes = Arr::only($data, ['axis', 'min_exp', 'max_exp', 'tested', 'fuzzy']);
        if (array_key_exists('note', $data)) {
            $attributes['note'] = $this->optionalTr($data['note']);
        }
        // docs/07 regimes: CHECK max_exp >= min_exp, ditegakkan di sini agar galatnya pesan, bukan galat basis data.
        $min = $attributes['min_exp'] ?? $regime?->min_exp;
        $max = $attributes['max_exp'] ?? $regime?->max_exp;
        if ($min === null || $max === null || $max < $min) {
            throw ValidationException::withMessages(['proposal' => __('admin.regime_range')]);
        }

        $saved = DB::transaction(function () use ($theory, $regime, $attributes, $review, $actor, $origin, $proposalId) {
            $before = $this->snapshot($theory);
            if ($regime === null) {
                $regime = $theory->regimes()->create($attributes);
            } else {
                $regime->update($attributes);
            }

            $this->writeClaim($regime, $review, $actor, $origin);
            $this->recordRevision($theory, $before, $this->snapshot($theory->refresh()), $actor, $proposalId);

            return $theory;
        });
        // Peta rezim tidak ada di /graf.json; cache graf tetap dibuang agar setiap sahkan berperilaku sama.
        $this->graph->flush();

        return $saved;
    }

    /**
     * Sahkan usulan tautan pivot dari impor (F-16): `experiment_theory`, `problem_theory`, `theory_person`, atau
     * `theory_variable`. Pivot tidak punya klaim (docs/07 claims); perubahannya dicatat sebagai revisi entitas induknya
     * (eksperimen, masalah terbuka, tokoh, atau teori, yang snapshot-nya memuat tautan) dengan rujukan usulan.
     *
     * @param  array<string, int|string>  $keys  kolom kunci pivot (id)
     * @param  array<string, mixed>  $values  kolom isi pivot (label/note dwibahasa, sort_order)
     */
    public function applyLinkProposal(Theory|Experiment|OpenProblem|Person $parent, string $table, array $keys, array $values, User $actor, int $proposalId): void
    {
        foreach (['label', 'note'] as $field) {
            if (array_key_exists($field, $values)) {
                $values[$field] = $this->pivotTr($values[$field]);
            }
        }

        DB::transaction(function () use ($parent, $table, $keys, $values, $actor, $proposalId) {
            $before = $this->snapshot($parent);
            $query = DB::table($table)->where($keys);
            if ($query->exists()) {
                if ($values !== []) {
                    $query->update($values);
                }
            } else {
                DB::table($table)->insert([...$keys, ...$values]);
            }
            $this->recordRevision($parent, $before, $this->snapshot($parent->refresh()), $actor, $proposalId);
        });
        // Tulis pivot lewat DB::table tidak memicu observer (AppServiceProvider): buang cache graf di sini.
        $this->graph->flush();
    }

    /** Soft delete: relasi dan pivot tetap ada sampai forceDelete (docs/07 aturan #6). */
    public function deleteTheory(Theory $theory, User $actor): void
    {
        DB::transaction(function () use ($theory, $actor) {
            $before = $this->snapshot($theory);
            $theory->delete();
            $this->recordRevision($theory, $before, null, $actor);
        });
        $this->graph->flush();
    }

    /**
     * @param  array{to_theory_id: int, type: string, label: ?array, basis: ?string}  $data
     * @param  array{review_status: string, source_id: ?int}  $review
     */
    public function addRelation(Theory $from, array $data, array $review, User $actor): Relation
    {
        $this->guardReview($review);
        $basis = $data['basis'] ?? null;
        if ($basis !== null && $data['type'] !== 'limit_of') {
            throw ValidationException::withMessages(['basis' => __('admin.basis_limit_only')]);
        }
        if (in_array($basis, ['independent', 'experimental'], true) && $review['review_status'] !== 'verified') {
            throw ValidationException::withMessages(['basis' => __('admin.basis_requires_verified')]);
        }
        if ((int) $data['to_theory_id'] === $from->id) {
            throw ValidationException::withMessages(['to_theory_id' => __('admin.relation_self')]);
        }

        $relation = DB::transaction(function () use ($from, $data, $basis, $review, $actor) {
            $relation = Relation::create([
                'from_theory_id' => $from->id,
                'to_theory_id' => $data['to_theory_id'],
                'type' => $data['type'],
                'label' => $this->optionalTr($data['label'] ?? null),
                'basis' => $basis,
            ]);
            $this->writeClaim($relation, $review, $actor);
            $this->recordRevision($relation, null, $this->snapshot($relation->refresh()), $actor);

            return $relation;
        });
        $this->graph->flush();

        return $relation;
    }

    /** Relasi tidak punya soft delete; isi dan klaimnya tersimpan di revisi penghapusan. */
    public function deleteRelation(Relation $relation, User $actor): void
    {
        DB::transaction(function () use ($relation, $actor) {
            $before = $this->snapshot($relation);
            $relation->claims()->delete();
            $relation->delete();
            $this->recordRevision($relation, $before, null, $actor);
        });
        $this->graph->flush();
    }

    /**
     * Tokoh: nama tidak diterjemahkan (docs/07 people.name). Foto dipilih di form tokoh dari berkas yang sudah
     * diunggah lewat admin media (F-04); `photo_media_id` yang tidak dikirim membiarkan foto tetap.
     *
     * @param  array<string, mixed>  $data  kolom PERSON_FIELDS
     * @param  array{review_status: string, source_id: ?int}  $review
     */
    public function savePerson(?Person $person, array $data, array $review, User $actor): Person
    {
        // Form mengirim semua kolom profil: kolom yang tidak dikirim (form lama) dianggap kosong, kecuali foto.
        $attributes = Arr::only($data, self::PERSON_FIELDS)
            + array_fill_keys(array_diff(self::PERSON_FIELDS, ['slug', 'name', 'photo_media_id']), null);

        return $this->persist($person ?? new Person, $this->personAttributes($attributes), $review, $actor);
    }

    /**
     * Kolom tokoh dibakukan untuk form dan sahkan usulan: dwibahasa kosong → NULL, daftar teks dipangkas
     * (kosong → NULL), isian teks kosong → NULL. Hanya kolom yang ada di $attributes yang disentuh.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function personAttributes(array $attributes): array
    {
        foreach ($attributes as $field => $value) {
            $attributes[$field] = match (true) {
                in_array($field, Person::TRANSLATED_FIELDS, true) => $this->optionalTr($value),
                in_array($field, Person::LIST_FIELDS, true) => Person::normalizeList($value),
                $value === '' => null,
                default => $value,
            };
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $data  kolom VARIABLE_FIELDS
     * @param  array{review_status: string, source_id: ?int}  $review
     */
    public function saveVariable(?Variable $variable, array $data, array $review, User $actor): Variable
    {
        $attributes = Arr::only($data, self::VARIABLE_FIELDS);
        $attributes['evolution'] = $this->optionalTr($attributes['evolution'] ?? null);
        $attributes['value'] = blank($attributes['value'] ?? null) ? null : $attributes['value'];

        return $this->persist($variable ?? new Variable, $attributes, $review, $actor);
    }

    /**
     * Eksperimen beserta tautan teorinya (`experiment_theory`, PK experiment+teori+hasil). Tautan tidak
     * punya rute sendiri (docs/08), jadi diganti seluruhnya dengan isi form, seperti persamaan teori.
     *
     * @param  array<string, mixed>  $data  kolom EXPERIMENT_FIELDS + theories[{theory_id, outcome, label}]
     * @param  array{review_status: string, source_id: ?int}  $review
     */
    public function saveExperiment(?Experiment $experiment, array $data, array $review, User $actor): Experiment
    {
        $attributes = Arr::only($data, self::EXPERIMENT_FIELDS);
        foreach (['summary', 'result'] as $field) {
            $attributes[$field] = $this->optionalTr($attributes[$field] ?? null);
        }
        if (($attributes['year_sort'] ?? null) === null) {
            $attributes['year_sort'] = IntakeService::yearSortFrom($attributes['year_label'] ?? null);
        }
        $links = collect($data['theories'] ?? [])->map(fn ($row) => [
            'theory_id' => (int) $row['theory_id'], 'outcome' => $row['outcome'], 'label' => $this->pivotTr($row['label'] ?? null),
        ]);
        if ($links->unique(fn ($row) => "{$row['theory_id']}|{$row['outcome']}")->count() !== $links->count()) {
            throw ValidationException::withMessages(['theories' => __('admin.experiment_link_duplicate')]);
        }

        return $this->persist($experiment ?? new Experiment, $attributes, $review, $actor, function (Experiment $saved) use ($links) {
            DB::table('experiment_theory')->where('experiment_id', $saved->id)->delete();
            DB::table('experiment_theory')->insert($links->map(fn ($row) => ['experiment_id' => $saved->id, ...$row])->all());
        });
    }

    /**
     * Masalah terbuka beserta tautan teorinya (`problem_theory`, PK masalah+teori+peran, docs/07 F-11).
     * Sama seperti eksperimen: tautan tidak punya rute sendiri, jadi diganti seluruhnya dengan isi form.
     *
     * @param  array<string, mixed>  $data  kolom PROBLEM_FIELDS + theories[{theory_id, role, label}]
     * @param  array{review_status: string, source_id: ?int}  $review
     */
    public function saveProblem(?OpenProblem $problem, array $data, array $review, User $actor): OpenProblem
    {
        $attributes = Arr::only($data, self::PROBLEM_FIELDS);
        $links = collect($data['theories'] ?? [])->map(fn ($row) => [
            'theory_id' => (int) $row['theory_id'], 'role' => $row['role'], 'label' => $this->pivotTr($row['label'] ?? null),
        ]);
        if ($links->unique(fn ($row) => "{$row['theory_id']}|{$row['role']}")->count() !== $links->count()) {
            throw ValidationException::withMessages(['theories' => __('admin.problem_link_duplicate')]);
        }

        return $this->persist($problem ?? new OpenProblem, $attributes, $review, $actor, function (OpenProblem $saved) use ($links) {
            DB::table('problem_theory')->where('problem_id', $saved->id)->delete();
            DB::table('problem_theory')->insert($links->map(fn ($row) => ['problem_id' => $saved->id, ...$row])->all());
        });
    }

    /**
     * Kartu skor satu teori (docs/07 candidate_scores, F-13): baris yang dikirim menjadi isi kartu; syarat yang
     * tidak dikirim tidak punya baris (= tidak diketahui). Tiap baris punya klaim seluruh baris sendiri dengan
     * sumber baris itu, dan revisi hanya bila isi atau klaimnya berubah.
     *
     * @param  list<array{criterion_id: int, achievement: float|int|string, basis: string, source_id: ?int, review_status: string, note: ?array}>  $rows
     */
    public function saveScores(Theory $theory, array $rows, User $actor): void
    {
        $criteria = Criterion::whereIn('id', array_column($rows, 'criterion_id'))->get()->keyBy('id');
        $seen = [];
        foreach (array_values($rows) as $i => $row) {
            $criterion = $criteria->get((int) $row['criterion_id']);
            if ($criterion === null || isset($seen[$criterion->id])) {
                throw ValidationException::withMessages(["scores.{$i}.criterion_id" => __('admin.score_criterion_invalid')]);
            }
            $seen[$criterion->id] = true;
            $this->guardScore($criterion, $row, $i);
        }

        DB::transaction(function () use ($theory, $rows, $actor) {
            $existing = $theory->candidateScores()->get()->keyBy('criterion_id');
            foreach ($rows as $row) {
                $score = $existing->pull((int) $row['criterion_id']) ?? new CandidateScore(['theory_id' => $theory->id]);
                $sourceId = empty($row['source_id']) ? null : (int) $row['source_id'];
                $before = $score->exists ? $this->snapshot($score) : null;
                $score->fill([
                    'criterion_id' => (int) $row['criterion_id'],
                    'achievement' => round((float) $row['achievement'], 2),
                    'basis' => $row['basis'],
                    'source_id' => $sourceId,
                    'note' => $this->optionalTr($row['note'] ?? null),
                ])->save();

                $claim = $this->wholeRowClaim($score);
                $review = ['review_status' => $row['review_status'], 'source_id' => $sourceId];
                if ($claim === null || $claim->review_status !== $review['review_status'] || $claim->source_id !== $review['source_id']) {
                    $this->writeClaim($score, $review, $actor);
                }

                $after = $this->snapshot($score->refresh());
                if ($before != $after) {
                    $this->recordRevision($score, $before, $after, $actor);
                }
            }
            $existing->each(fn (CandidateScore $score) => $this->deleteScore($score, $actor));
        });
    }

    /** Kosongkan kartu skor satu teori; teorinya sendiri tidak disentuh. */
    public function deleteScores(Theory $theory, User $actor): void
    {
        DB::transaction(fn () => $theory->candidateScores()->get()->each(fn (CandidateScore $score) => $this->deleteScore($score, $actor)));
    }

    /**
     * Aturan integritas docs/07 #1 (verified wajib bersumber), #2 (basis independent/experimental wajib
     * source_id), dan #8 (capaian pecahan hanya pada skala fraction).
     */
    private function guardScore(Criterion $criterion, array $row, int $i): void
    {
        $achievement = (float) $row['achievement'];
        $sourced = ! empty($row['source_id']);
        if ($achievement < 0 || $achievement > 1) {
            throw ValidationException::withMessages(["scores.{$i}.achievement" => __('admin.score_achievement_range')]);
        }
        if ($criterion->scale !== 'fraction' && ! in_array($achievement, [0.0, 1.0], true)) {
            throw ValidationException::withMessages(["scores.{$i}.achievement" => __('admin.score_fraction_only')]);
        }
        if (in_array($row['basis'], CandidateScore::SOURCED_BASES, true) && ! $sourced) {
            throw ValidationException::withMessages(["scores.{$i}.source_id" => __('admin.score_basis_requires_source')]);
        }
        if ($row['review_status'] === 'verified' && ! $sourced) {
            throw ValidationException::withMessages(["scores.{$i}.source_id" => __('admin.verified_requires_source')]);
        }
    }

    private function deleteScore(CandidateScore $score, User $actor): void
    {
        $before = $this->snapshot($score);
        $score->claims()->delete();
        $score->delete();
        $this->recordRevision($score, $before, null, $actor);
    }

    /**
     * Hapus fisik tokoh, variabel, eksperimen, atau masalah terbuka (docs/07 tidak memberi soft delete selain teori). Pivot
     * ikut terhapus lewat FK CASCADE; isinya tersimpan di snapshot revisi penghapusan, begitu juga klaimnya.
     */
    public function deleteEntity(Person|Variable|Experiment|OpenProblem $model, User $actor): void
    {
        DB::transaction(function () use ($model, $actor) {
            $before = $this->snapshot($model);
            $model->claims()->delete();
            $model->delete();
            $this->recordRevision($model, $before, null, $actor);
        });
        $this->graph->flush();
    }

    /**
     * Unggah media (docs/21 §Unggah media): berkas disimpan di disk `public` dengan nama acak (`store` memakai
     * hashName), mime dibaca dari isi berkas, ukuran piksel dicatat agar gambar tidak menggeser tata letak.
     * Media bukan entitas graf (tidak ada di morph `claims`), jadi tidak menulis klaim atau revisi.
     *
     * @param  array{license: string, attribution: string, source_url: string}  $meta
     */
    public function storeMedia(UploadedFile $file, array $meta, User $actor): Media
    {
        $path = $file->store('media', 'public');
        [$width, $height] = getimagesize($file->getRealPath()) ?: [null, null];

        try {
            return Media::create([
                'path' => $path,
                'mime' => $file->getMimeType(),
                'width' => $width,
                'height' => $height,
                'license' => $meta['license'],
                'attribution' => $meta['attribution'],
                'source_url' => $meta['source_url'],
                'uploaded_by' => $actor->id,
            ]);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }
    }

    /**
     * Pasang atau lepas gambar teori (docs/07 theories.image_media_id) tanpa menyentuh isi lain. Seperti pelepasan
     * foto di deleteMedia, hanya revisi yang ditulis: gambar membawa lisensi, atribusi, dan URL sumbernya sendiri di
     * `media`, dan klaim seluruh baris teori (status tinjauan isinya) tidak berubah karena gambar.
     */
    public function setTheoryImage(Theory $theory, ?Media $media, User $actor): Theory
    {
        if ($theory->image_media_id === $media?->id) {
            return $theory;
        }
        DB::transaction(function () use ($theory, $media, $actor) {
            $before = $this->snapshot($theory);
            $theory->forceFill(['image_media_id' => $media?->id])->save();
            $this->recordRevision($theory, $before, $this->snapshot($theory->refresh()), $actor);
        });
        $this->graph->flush();

        return $theory;
    }

    /**
     * Impor gambar teori dari paket berkas (unifisika:theory-images): simpan berkas ke media lalu pasang ke teori.
     * Berkas yang gagal dipasang dihapus lagi agar tidak ada media yatim. Validasi berkas dan kredit dilakukan
     * pemanggil dengan aturan MediaStoreRequest (docs/21 §Unggah media).
     *
     * @param  array{license: string, attribution: string, source_url: string}  $meta
     */
    /**
     * Ganti gambar teori dari paket (unifisika:theory-images --timpa): pasang media baru dengan satu revisi, lalu
     * hapus media lama beserta berkasnya bila tidak lagi dipakai teori atau tokoh mana pun (tanpa media yatim).
     * Pemanggil memutuskan bahwa gambar lama memang berasal dari paket; gambar pilihan admin tidak lewat sini.
     *
     * @param  array{license: string, attribution: string, source_url: string}  $meta
     */
    public function replaceTheoryImage(Theory $theory, string $path, array $meta, User $actor): Media
    {
        $old = $theory->image_media_id ? Media::find($theory->image_media_id) : null;
        $media = $this->importTheoryImage($theory, $path, $meta, $actor);
        if ($old && ! $old->theories()->withTrashed()->exists() && ! $old->people()->exists()) {
            $oldPath = $old->path;
            $old->delete();
            Storage::disk('public')->delete($oldPath);
        }

        return $media;
    }

    public function importTheoryImage(Theory $theory, string $path, array $meta, User $actor): Media
    {
        $media = $this->storeMedia(new UploadedFile($path, basename($path), null, null, true), $meta, $actor);
        try {
            $this->setTheoryImage($theory, $media, $actor);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($media->path);
            $media->delete();
            throw $e;
        }

        return $media;
    }

    /**
     * Hapus media (docs/22: sebut jumlah baris terdampak). FK `SET NULL` akan melepas foto tokoh dan gambar teori
     * diam-diam, maka pelepasan dilakukan di sini lebih dulu dengan satu revisi per baris, lalu berkas dihapus dari
     * disk setelah transaksi berhasil.
     *
     * @return int jumlah tokoh yang kembali tampil inisial ditambah teori yang kehilangan gambar
     */
    public function deleteMedia(Media $media, User $actor): int
    {
        $affected = DB::transaction(function () use ($media, $actor) {
            $people = $media->people()->get();
            foreach ($people as $person) {
                $before = $this->snapshot($person);
                $person->forceFill(['photo_media_id' => null])->save();
                $this->recordRevision($person, $before, $this->snapshot($person->refresh()), $actor);
            }
            $theories = $media->theories()->withTrashed()->get();
            foreach ($theories as $theory) {
                $before = $this->snapshot($theory);
                $theory->forceFill(['image_media_id' => null])->save();
                $this->recordRevision($theory, $before, $this->snapshot($theory->refresh()), $actor);
            }
            $media->delete();

            return $people->count() + $theories->count();
        });
        Storage::disk('public')->delete($media->path);
        if ($affected > 0) {
            $this->graph->flush();
        }

        return $affected;
    }

    /**
     * Sumber (F-21) bukan entitas graf (tidak ada di morph `claims`): tanpa klaim dan revisi, seperti media.
     * Kartu teori membaca sumber langsung (GraphService::theoryDetail, tidak di-cache), jadi tak ada cache dibuang.
     *
     * @param  array{title: string, authors: ?string, year: ?int, url: ?string, kind: string}  $data
     */
    public function saveSource(?Source $source, array $data): Source
    {
        $source ??= new Source;
        $source->fill(Arr::only($data, ['title', 'authors', 'year', 'url', 'kind']))->save();

        return $source;
    }

    /**
     * FK `claims.source_id` SET NULL akan melahirkan klaim `verified` tanpa sumber (docs/20 #3) bila sumber yang
     * masih dirujuk dihapus; maka hapus ditolak selama ada klaim yang merujuknya (docs/23 F-21).
     */
    public function deleteSource(Source $source): void
    {
        DB::transaction(function () use ($source) {
            $used = $source->claims()->lockForUpdate()->count();
            if ($used > 0) {
                throw ValidationException::withMessages(['source' => trans_choice('admin.source_in_use', $used, ['n' => $used])]);
            }
            $source->delete();
        });
    }

    /**
     * Kembalikan revisi (F-21): subjek dipulihkan ke keadaan `before` revisi itu. `before` NULL (revisi pembuatan)
     * berarti subjek belum ada, maka subjek dihapus; subjek yang sudah dihapus dibuat ulang dengan id yang sama.
     * Pemulihan tercatat sebagai revisi baru, jadi bisa dikembalikan lagi. Klaim ikut dipulihkan dengan aturan
     * yang sama dengan tulis biasa: `verified` tanpa sumber yang masih ada ditolak (docs/07 aturan #1).
     */
    public function revert(Revision $revision, User $actor): void
    {
        if (! in_array($revision->subject_type, self::REVERTIBLE, true)) {
            throw ValidationException::withMessages(['revision' => __('admin.revision_not_revertible')]);
        }
        /** @var class-string<Model> $class */
        $class = MorphRelation::getMorphedModel($revision->subject_type);
        $target = $revision->before;

        DB::transaction(function () use ($class, $revision, $target, $actor) {
            $model = $class::query()
                ->when($class === Theory::class, fn ($q) => $q->withTrashed())
                ->lockForUpdate()->find($revision->subject_id);
            $live = $model !== null && ! ($model instanceof Theory && $model->trashed());

            if ($target === null) {
                if (! $live) {
                    throw ValidationException::withMessages(['revision' => __('admin.revision_already_absent')]);
                }
                match (true) {
                    $model instanceof Theory => $this->deleteTheory($model, $actor),
                    $model instanceof Relation => $this->deleteRelation($model, $actor),
                    default => $this->deleteEntity($model, $actor),
                };

                return;
            }

            $before = $live ? $this->snapshot($model) : null;
            if ($model === null) {
                $model = new $class;
                $model->setAttribute($model->getKeyName(), $revision->subject_id);
            }
            $model->forceFill($this->restorableAttributes($model, $target));
            if ($model instanceof Theory) {
                $model->deleted_at = null;
            }
            $model->save();
            $this->restoreChildren($model, $target, $actor);
            $this->restoreClaim($model, $target['claim'] ?? null, $actor);
            $this->recordRevision($model, $before, $this->snapshot($model->refresh()), $actor);
        });
        $this->graph->flush();
    }

    /**
     * Kolom baris dari snapshot, setelah diperiksa terhadap keadaan sekarang: slug dan UNIQUE relasi tidak boleh
     * sudah dipakai baris lain; foto tokoh dan gambar teori yang medianya sudah dihapus dilepas (seperti deleteMedia).
     */
    private function restorableAttributes(Model $model, array $target): array
    {
        $attributes = Arr::except($target, [
            $model->getKeyName(), 'claim', 'variables', 'people', 'equations', 'regimes', 'theories',
            'created_at', 'updated_at', 'deleted_at',
        ]);
        $others = fn () => $model::query()->when($model instanceof Theory, fn ($q) => $q->withTrashed())
            ->whereKeyNot($model->getKey());

        if (isset($attributes['slug']) && $others()->where('slug', $attributes['slug'])->exists()) {
            throw ValidationException::withMessages(['revision' => __('admin.revision_slug_taken', ['slug' => $attributes['slug']])]);
        }
        if ($model instanceof Relation && $others()->where(Arr::only($attributes, ['from_theory_id', 'to_theory_id', 'type']))->exists()) {
            throw ValidationException::withMessages(['revision' => __('admin.revision_relation_taken')]);
        }
        if ($model instanceof Person && isset($attributes['photo_media_id']) && ! Media::whereKey($attributes['photo_media_id'])->exists()) {
            $attributes['photo_media_id'] = null;
        }
        if ($model instanceof Theory && isset($attributes['image_media_id']) && ! Media::whereKey($attributes['image_media_id'])->exists()) {
            $attributes['image_media_id'] = null;
        }

        return $attributes;
    }

    /** Isi tab teori dan pivot ke teori, persis seperti di snapshot; baris yang rujukannya sudah dihapus dilewati. */
    private function restoreChildren(Model $model, array $target, User $actor): void
    {
        $theoryIds = fn (array $rows) => Theory::withTrashed()->whereKey(array_column($rows, 'theory_id'))->pluck('id')->all();

        if ($model instanceof Theory) {
            if (array_key_exists('variables', $target)) {
                $existing = Variable::whereKey(array_column($target['variables'], 'variable_id'))->pluck('id')->all();
                $model->variables()->sync(collect($target['variables'])->whereIn('variable_id', $existing)->mapWithKeys(fn ($row) => [
                    $row['variable_id'] => ['note' => $this->pivotTr($row['note'] ?? null), 'sort_order' => $row['sort_order']],
                ])->all());
            }
            if (array_key_exists('people', $target)) {
                $existing = Person::whereKey(array_column($target['people'], 'person_id'))->pluck('id')->all();
                $model->people()->sync(collect($target['people'])->whereIn('person_id', $existing)->mapWithKeys(fn ($row) => [
                    $row['person_id'] => ['role' => $row['role'], 'sort_order' => $row['sort_order']],
                ])->all());
            }
            if (array_key_exists('equations', $target)) {
                $model->equations()->delete();
                foreach ($target['equations'] as $row) {
                    $model->equations()->create($row);
                }
            }
            if (array_key_exists('regimes', $target)) {
                $model->regimes()->get()->each(function (Regime $regime) {
                    $regime->claims()->delete();
                    $regime->delete();
                });
                foreach ($target['regimes'] as $row) {
                    // Snapshot lama tidak membawa id dan klaim rezim: rezimnya dibuat baru dan dibaca `unverified`.
                    $regime = new Regime(['theory_id' => $model->getKey(), ...Arr::only($row, self::REGIME_FIELDS)]);
                    if (isset($row['id'])) {
                        $regime->id = $row['id'];
                    }
                    $regime->save();
                    if (array_key_exists('claim', $row)) {
                        $this->restoreClaim($regime, $row['claim'], $actor);
                    }
                }
            }

            return;
        }

        if (! array_key_exists('theories', $target) || $model instanceof Relation) {
            return;
        }
        [$table, $key] = match (true) {
            $model instanceof Person => ['theory_person', 'person_id'],
            $model instanceof Variable => ['theory_variable', 'variable_id'],
            $model instanceof Experiment => ['experiment_theory', 'experiment_id'],
            $model instanceof OpenProblem => ['problem_theory', 'problem_id'],
        };
        $existing = $theoryIds($target['theories']);
        DB::table($table)->where($key, $model->getKey())->delete();
        DB::table($table)->insert(collect($target['theories'])->whereIn('theory_id', $existing)->map(fn ($row) => [
            $key => $model->getKey(),
            ...$row,
            ...(array_key_exists('note', $row) ? ['note' => $this->pivotTr($row['note'])] : []),
            ...(array_key_exists('label', $row) ? ['label' => $this->pivotTr($row['label'])] : []),
        ])->values()->all());
    }

    /**
     * Klaim seluruh baris dari snapshot. Snapshot tanpa klaim membiarkan klaim yang ada; subjek yang dibuat ulang
     * tanpa klaim mendapat klaim admin `unverified`.
     *
     * @param  ?array{origin: string, review_status: string, source_id: ?int}  $claim
     */
    private function restoreClaim(Model $model, ?array $claim, User $actor): void
    {
        if ($claim === null) {
            if ($this->wholeRowClaim($model) === null) {
                $this->writeClaim($model, ['review_status' => 'unverified', 'source_id' => null], $actor);
            }

            return;
        }
        $this->guardReview($claim);
        if ($claim['source_id'] !== null && ! Source::whereKey($claim['source_id'])->exists()) {
            throw ValidationException::withMessages(['revision' => __('admin.revision_source_missing')]);
        }
        $this->writeClaim($model, $claim, $actor, $claim['origin']);
    }

    /**
     * Isi revisi: kolom baris (tanpa cap waktu), klaim seluruh barisnya, dan untuk teori isi tab-tabnya,
     * agar "kembalikan revisi" (F-21) bisa memulihkan nilai tanpa sumber lain.
     */
    public function snapshot(Model $model): array
    {
        $snapshot = Arr::except($model->attributesToArray(), ['created_at', 'updated_at', 'deleted_at']);
        $claim = $this->wholeRowClaim($model);
        $snapshot['claim'] = $claim?->only(['origin', 'review_status', 'source_id']);

        if ($model instanceof Theory) {
            $snapshot['variables'] = $model->variables()->get()->map(fn ($v) => [
                'variable_id' => $v->id, 'note' => $this->decodePivot($v->pivot->note), 'sort_order' => (int) $v->pivot->sort_order,
            ])->all();
            $snapshot['people'] = $model->people()->get()->map(fn ($p) => [
                'person_id' => $p->id, 'role' => $p->pivot->role, 'sort_order' => (int) $p->pivot->sort_order,
            ])->all();
            $snapshot['equations'] = $model->equations()->get()
                ->map(fn ($e) => Arr::only($e->attributesToArray(), ['name', 'latex', 'note', 'sort_order']))->all();
            $snapshot['regimes'] = $model->regimes()->with('claims')->orderBy('id')->get()->map(fn (Regime $r) => [
                'id' => $r->id,
                ...Arr::only($r->attributesToArray(), self::REGIME_FIELDS),
                'claim' => $r->wholeRowClaim()?->only(['origin', 'review_status', 'source_id']),
            ])->all();
        }
        // Pivot ke teori ikut disimpan: hapus fisik memutusnya lewat CASCADE, kembalikan revisi (F-21) memulihkannya.
        if ($model instanceof Person) {
            $snapshot['theories'] = DB::table('theory_person')->where('person_id', $model->id)->orderBy('theory_id')
                ->get(['theory_id', 'role', 'sort_order'])->map(fn ($row) => (array) $row)->all();
        }
        if ($model instanceof Variable) {
            $snapshot['theories'] = DB::table('theory_variable')->where('variable_id', $model->id)->orderBy('theory_id')
                ->get(['theory_id', 'note', 'sort_order'])
                ->map(fn ($row) => ['theory_id' => $row->theory_id, 'note' => $this->decodePivot($row->note), 'sort_order' => $row->sort_order])->all();
        }
        if ($model instanceof Experiment) {
            $snapshot['theories'] = $this->experimentLinks($model);
        }
        if ($model instanceof OpenProblem) {
            $snapshot['theories'] = $this->problemLinks($model);
        }

        return $snapshot;
    }

    /** @return list<array{theory_id: int, outcome: string, label: ?array}> */
    public function experimentLinks(Experiment $experiment): array
    {
        return DB::table('experiment_theory')->where('experiment_id', $experiment->id)->orderBy('theory_id')->orderBy('outcome')
            ->get(['theory_id', 'outcome', 'label'])
            ->map(fn ($row) => ['theory_id' => $row->theory_id, 'outcome' => $row->outcome, 'label' => $this->decodePivot($row->label)])->all();
    }

    /** @return list<array{theory_id: int, role: string, label: ?array}> */
    public function problemLinks(OpenProblem $problem): array
    {
        return DB::table('problem_theory')->where('problem_id', $problem->id)->orderBy('theory_id')->orderBy('role')
            ->get(['theory_id', 'role', 'label'])
            ->map(fn ($row) => ['theory_id' => $row->theory_id, 'role' => $row->role, 'label' => $this->decodePivot($row->label)])->all();
    }

    /**
     * Inti tulis entitas non-teori: isi kolom, tulis anak (pivot) bila ada, klaim seluruh baris (origin=admin untuk
     * form admin, asal usulan untuk sahkan), dan satu revisi sebelum/sesudah (merujuk usulan bila ada) — dalam satu transaksi, lalu cache graf dibuang.
     */
    private function persist(Model $model, array $attributes, array $review, User $actor, ?\Closure $children = null, string $origin = 'admin', ?int $proposalId = null): Model
    {
        $this->guardReview($review);

        $saved = DB::transaction(function () use ($model, $attributes, $review, $actor, $children, $origin, $proposalId) {
            $before = $model->exists ? $this->snapshot($model) : null;
            $model->fill($attributes)->save();
            if ($children) {
                $children($model);
            }
            $this->writeClaim($model, $review, $actor, $origin);
            $this->recordRevision($model, $before, $this->snapshot($model->refresh()), $actor, $proposalId);

            return $model;
        });
        $this->graph->flush();

        return $saved;
    }

    /** docs/07 aturan integritas #1: `verified` wajib bersumber. */
    private function guardReview(array $review, string $key = 'source_id'): void
    {
        if ($review['review_status'] === 'verified' && empty($review['source_id'])) {
            throw ValidationException::withMessages([$key => __('admin.verified_requires_source')]);
        }
    }

    /** @return array{review_status: string, source_id: ?int} status tinjauan satu baris rezim dari form teori */
    private function regimeReview(array $row): array
    {
        return [
            'review_status' => $row['review_status'] ?? Claim::REVIEW_STATUSES[0],
            'source_id' => empty($row['source_id']) ? null : (int) $row['source_id'],
        ];
    }

    /**
     * Rezim form teori (F-05/F-10): baris ber-`id` memperbarui rezim teori ini, baris tanpa `id` membuat rezim baru,
     * rezim yang tidak dikirim dihapus beserta klaimnya. Klaim rezim (origin=admin) ditulis ulang hanya bila isi
     * rezim, status tinjauan, atau sumbernya berubah; rezim yang tidak disentuh mempertahankan klaim dan asalnya.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function syncRegimes(Theory $theory, array $rows, User $actor): void
    {
        $existing = $theory->regimes()->with('claims')->get()->keyBy('id');
        foreach ($rows as $row) {
            $regime = isset($row['id']) ? $existing->pull((int) $row['id']) : null;
            $regime ??= new Regime(['theory_id' => $theory->id]);
            $regime->fill([
                ...Arr::only($row, ['axis', 'min_exp', 'max_exp', 'tested']),
                'fuzzy' => $row['fuzzy'] ?? true,
                'note' => $this->optionalTr($row['note'] ?? null),
            ])->save();

            $review = $this->regimeReview($row);
            $claim = $regime->wholeRowClaim();
            if ($claim === null || $regime->wasRecentlyCreated || $regime->wasChanged()
                || $claim->review_status !== $review['review_status'] || $claim->source_id !== $review['source_id']) {
                $this->writeClaim($regime, $review, $actor);
            }
        }
        $existing->each(function (Regime $regime) {
            $regime->claims()->delete();
            $regime->delete();
        });
    }

    private function writeClaim(Model $subject, array $review, User $actor, string $origin = 'admin'): Claim
    {
        $claim = $this->wholeRowClaim($subject) ?? new Claim([
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'field' => Claim::WHOLE_ROW,
            'locale' => null,
        ]);
        $claim->fill(['origin' => $origin, 'source_id' => $review['source_id'] ?? null]);
        $claim->review_status = $review['review_status'];
        $claim->reviewed_by = $actor->id;
        $claim->reviewed_at = now();
        $claim->save();

        return $claim;
    }

    private function wholeRowClaim(Model $subject): ?Claim
    {
        // UNIQUE(subject, field, locale) tidak menahan duplikat ber-locale NULL di MySQL: cari dulu, baru tulis.
        return Claim::where('subject_type', $subject->getMorphClass())->where('subject_id', $subject->getKey())
            ->where('field', Claim::WHOLE_ROW)->whereNull('locale')->first();
    }

    private function recordRevision(Model $subject, ?array $before, ?array $after, User $actor, ?int $proposalId = null): void
    {
        Revision::create([
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'user_id' => $actor->id,
            'proposal_id' => $proposalId,
            'before' => $before,
            'after' => $after,
        ]);
    }

    /** Kolom dwibahasa opsional: id dan en kosong disimpan NULL (keputusan pemilik di F-01). */
    private function optionalTr(?array $value): ?array
    {
        return $value === null || (blank($value['id'] ?? null) && blank($value['en'] ?? null)) ? null : $value;
    }

    private function pivotTr(?array $value): ?string
    {
        $value = $this->optionalTr($value);

        return $value === null ? null : json_encode(Translatable::normalize($value), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function decodePivot(?string $json): ?array
    {
        return $json === null ? null : json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }
}
