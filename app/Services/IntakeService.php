<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Claim;
use App\Models\Equation;
use App\Models\Experiment;
use App\Models\OpenProblem;
use App\Models\Relation;
use App\Models\Revision;
use App\Models\Theory;
use App\Models\Variable;
use App\Support\ImportValidator;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Jalur masuk isi graf. Saat ini: isi awal (`unifisika:seed-import`, docs/11) yang menulis langsung
 * dengan klaim origin=ai, review_status=unverified. Impor berikutnya wajib lewat antrean tinjauan (F-16).
 */
class IntakeService
{
    public function __construct(private ImportValidator $validator) {}

    /**
     * @return array{errors: list<string>, counts: array<string, int>}
     *
     * @throws RuntimeException bila basis data graf tidak kosong (docs/22: harus menolak)
     */
    public function seedImport(mixed $payload): array
    {
        if (! $this->graphIsEmpty()) {
            throw new RuntimeException('Basis data graf tidak kosong; seed-import hanya untuk isi awal. Impor berikutnya lewat antrean tinjauan (F-16).');
        }

        $branches = Branch::pluck('id', 'slug')->all();
        $errors = $this->validator->validate($payload, array_keys($branches));
        if ($errors !== []) {
            return ['errors' => $errors, 'counts' => []];
        }

        $counts = DB::transaction(fn () => $this->writeSeed($payload, $branches));

        return ['errors' => [], 'counts' => $counts];
    }

    /**
     * Tahun urut garis waktu dari label tampil: angka tahun 3–4 digit pertama; diikuti "SM" berarti
     * negatif; label tanpa angka tahun (mis. "terbuka") → NULL (docs/16 #7).
     */
    public static function yearSortFrom(?string $label): ?int
    {
        if ($label === null || ! preg_match('/(?<!\d)(\d{3,4})(?!\d)(\s*SM(?![[:alpha:]]))?/u', $label, $m)) {
            return null;
        }

        return isset($m[2]) && $m[2] !== '' ? -(int) $m[1] : (int) $m[1];
    }

    private function graphIsEmpty(): bool
    {
        return ! Theory::withTrashed()->exists()
            && ! Experiment::exists()
            && ! OpenProblem::exists()
            && ! Variable::exists()
            && ! Relation::exists();
    }

    /**
     * @param  array<string, int>  $branches  slug → id
     * @return array<string, int>
     */
    private function writeSeed(array $payload, array $branches): array
    {
        $ids = ['theories' => [], 'experiments' => [], 'open_problems' => [], 'variables' => []];
        $counts = array_fill_keys(['theories', 'equations', 'experiments', 'open_problems', 'variables',
            'relations', 'experiment_theory', 'problem_theory', 'theory_variable', 'theory_variable_skipped'], 0);

        foreach ($payload['theories'] ?? [] as $row) {
            $theory = $this->create(Theory::class, [
                'branch_id' => $branches[$row['branch']],
                'slug' => $row['slug'],
                'name' => $row['name'],
                'summary' => $row['summary'],
                'problem' => $this->optionalTr($row['problem'] ?? null),
                'idea' => $this->optionalTr($row['idea'] ?? null),
                'postulates' => $this->optionalTr($row['postulates'] ?? null),
                'gap' => $this->optionalTr($row['gap'] ?? null),
                'year_label' => $row['year_label'] ?? null,
                'year_sort' => self::yearSortFrom($row['year_label'] ?? null),
                'category' => $row['category'],
                'pillar' => $row['pillar'] ?? null,
                'evidence_status' => $row['evidence_status'] ?? 'established',
                'is_candidate' => $row['is_candidate'] ?? false,
                'is_framework_root' => $row['is_framework_root'] ?? false,
                'map_col' => $row['map_col'] ?? null,
                'map_row' => $row['map_row'] ?? null,
            ]);
            $ids['theories'][$row['slug']] = $theory->id;
            $counts['theories']++;

            // Teks rumus seed disimpan apa adanya; merapikannya menjadi LaTeX adalah pekerjaan kurasi.
            if (filled($row['equation_text'] ?? null)) {
                Equation::create(['theory_id' => $theory->id, 'latex' => $row['equation_text'], 'sort_order' => 0]);
                $counts['equations']++;
            }
        }

        foreach ($payload['experiments'] ?? [] as $row) {
            $ids['experiments'][$row['slug']] = $this->create(Experiment::class, [
                'slug' => $row['slug'],
                'name' => $row['name'],
                'summary' => $this->optionalTr($row['summary'] ?? null),
                'result' => $this->optionalTr($row['result'] ?? null),
                'precision' => $row['precision'] ?? null,
                'year_label' => $row['year_label'] ?? null,
                'year_sort' => self::yearSortFrom($row['year_label'] ?? null),
                'pillar' => $row['pillar'] ?? null,
                'map_col' => $row['map_col'] ?? null,
                'map_row' => $row['map_row'] ?? null,
            ])->id;
            $counts['experiments']++;
        }

        foreach ($payload['open_problems'] ?? [] as $row) {
            $ids['open_problems'][$row['slug']] = $this->create(OpenProblem::class, [
                'slug' => $row['slug'],
                'name' => $row['name'],
                'description' => $row['description'],
                'severity' => $row['severity'] ?? 'medium',
                'status' => $row['status'] ?? 'open',
                'map_col' => $row['map_col'] ?? null,
                'map_row' => $row['map_row'] ?? null,
            ])->id;
            $counts['open_problems']++;
        }

        foreach ($payload['variables'] ?? [] as $row) {
            $ids['variables'][$row['slug']] = $this->create(Variable::class, [
                'slug' => $row['slug'],
                'symbol' => $row['symbol'],
                'name' => $row['name'],
                'unit' => $row['unit'],
                'dimension' => $row['dimension'],
                'value' => filled($row['value'] ?? null) ? $row['value'] : null,
                'kind' => $row['kind'],
                'is_generic' => $row['is_generic'] ?? false,
                'evolution' => $this->optionalTr($row['evolution'] ?? null),
            ])->id;
            $counts['variables']++;
        }

        foreach ($payload['relations'] ?? [] as $row) {
            $this->create(Relation::class, [
                'from_theory_id' => $ids['theories'][$row['from']],
                'to_theory_id' => $ids['theories'][$row['to']],
                'type' => $row['type'],
                'label' => $this->optionalTr($row['label'] ?? null),
                'basis' => $row['basis'] ?? null,
            ]);
            $counts['relations']++;
        }

        foreach ($payload['experiment_theory'] ?? [] as $row) {
            DB::table('experiment_theory')->insert([
                'experiment_id' => $ids['experiments'][$row['experiment']],
                'theory_id' => $ids['theories'][$row['theory']],
                'outcome' => $row['outcome'],
                'label' => $this->pivotTr($row['label'] ?? null),
            ]);
            $counts['experiment_theory']++;
        }

        foreach ($payload['problem_theory'] ?? [] as $row) {
            DB::table('problem_theory')->insert([
                'problem_id' => $ids['open_problems'][$row['problem']],
                'theory_id' => $ids['theories'][$row['theory']],
                'role' => $row['role'] ?? 'involves',
                'label' => $this->pivotTr($row['label'] ?? null),
            ]);
            $counts['problem_theory']++;
        }

        $order = [];
        foreach ($payload['theory_variables'] ?? [] as $row) {
            // theory_variable hanya untuk teori; pemakaian pada eksperimen/masalah tidak diimpor (docs/16 #4).
            if ($row['node_kind'] !== 'theory') {
                $counts['theory_variable_skipped']++;

                continue;
            }
            $theoryId = $ids['theories'][$row['node']];
            $order[$theoryId] = ($order[$theoryId] ?? -1) + 1;
            DB::table('theory_variable')->insert([
                'theory_id' => $theoryId,
                'variable_id' => $ids['variables'][$row['variable']],
                'note' => $this->pivotTr($row['note'] ?? null),
                'sort_order' => $row['sort_order'] ?? $order[$theoryId],
            ]);
            $counts['theory_variable']++;
        }

        return $counts;
    }

    /**
     * Tulis entitas beserta klaim seluruh baris dan revisi pembuatannya (docs/12 konvensi).
     *
     * @template T of Model
     *
     * @param  class-string<T>  $class
     * @return T
     */
    private function create(string $class, array $attributes): Model
    {
        $model = $class::create($attributes);

        Claim::create([
            'subject_type' => $model->getMorphClass(),
            'subject_id' => $model->getKey(),
            'field' => Claim::WHOLE_ROW,
            'locale' => null,
            'origin' => 'ai',
        ]);

        Revision::create([
            'subject_type' => $model->getMorphClass(),
            'subject_id' => $model->getKey(),
            'before' => null,
            'after' => $model->fresh()->toArray(),
        ]);

        return $model;
    }

    private function optionalTr(mixed $value): ?array
    {
        return $value === null || ImportValidator::isBlankTranslation($value) ? null : $value;
    }

    private function pivotTr(mixed $value): ?string
    {
        $value = $this->optionalTr($value);

        return $value === null ? null : json_encode(Translatable::normalize($value), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
