<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Relation;
use App\Models\Revision;
use App\Models\Theory;
use App\Models\User;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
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

    public function __construct(private GraphService $graph) {}

    /**
     * Buat atau perbarui teori beserta isi tabnya (variabel, persamaan, rezim, tokoh). Tab relasi
     * memakai rute sendiri (addRelation/deleteRelation).
     *
     * @param  array<string, mixed>  $data  kolom THEORY_FIELDS + variables, equations, regimes, people
     * @param  array{review_status: string, source_id: ?int}  $review
     */
    public function saveTheory(?Theory $theory, array $data, array $review, User $actor): Theory
    {
        $this->guardReview($review);
        $attributes = Arr::only($data, self::THEORY_FIELDS);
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

            // Persamaan dan rezim tidak dirujuk dari luar teorinya: ganti seluruhnya dengan isi form.
            $theory->equations()->delete();
            foreach (array_values($data['equations'] ?? []) as $i => $row) {
                $theory->equations()->create([
                    'name' => $this->optionalTr($row['name'] ?? null),
                    'latex' => $row['latex'],
                    'note' => $this->optionalTr($row['note'] ?? null),
                    'sort_order' => $row['sort_order'] ?? $i,
                ]);
            }
            $theory->regimes()->delete();
            foreach ($data['regimes'] ?? [] as $row) {
                $theory->regimes()->create([
                    ...Arr::only($row, ['axis', 'min_exp', 'max_exp', 'tested']),
                    'fuzzy' => $row['fuzzy'] ?? true,
                    'note' => $this->optionalTr($row['note'] ?? null),
                ]);
            }

            $this->writeClaim($theory, $review, $actor);
            $this->recordRevision($theory, $before, $this->snapshot($theory->refresh()), $actor);

            return $theory;
        });
        $this->graph->flush();

        return $saved;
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
            $snapshot['regimes'] = $model->regimes()->get()
                ->map(fn ($r) => Arr::only($r->attributesToArray(), ['axis', 'min_exp', 'max_exp', 'tested', 'fuzzy', 'note']))->all();
        }

        return $snapshot;
    }

    /** docs/07 aturan integritas #1: `verified` wajib bersumber. */
    private function guardReview(array $review): void
    {
        if ($review['review_status'] === 'verified' && empty($review['source_id'])) {
            throw ValidationException::withMessages(['source_id' => __('admin.verified_requires_source')]);
        }
    }

    private function writeClaim(Model $subject, array $review, User $actor): Claim
    {
        $claim = $this->wholeRowClaim($subject) ?? new Claim([
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'field' => Claim::WHOLE_ROW,
            'locale' => null,
        ]);
        $claim->fill(['origin' => 'admin', 'source_id' => $review['source_id'] ?? null]);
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

    private function recordRevision(Model $subject, ?array $before, ?array $after, User $actor): void
    {
        Revision::create([
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'user_id' => $actor->id,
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
