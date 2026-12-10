<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Claim;
use App\Models\Equation;
use App\Models\Experiment;
use App\Models\IntakeBatch;
use App\Models\OpenProblem;
use App\Models\Proposal;
use App\Models\Relation;
use App\Models\Revision;
use App\Models\Theory;
use App\Models\User;
use App\Models\Variable;
use App\Support\ImportValidator;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Jalur masuk isi graf: isi awal (`unifisika:seed-import`, docs/11) yang menulis langsung ke basis data kosong
 * dengan klaim origin=ai, review_status=unverified; impor JSON (F-16) yang hanya membuat usulan di antrean
 * tinjauan; dan ekspor `unifisika.import.v1` (F-16, docs/11 `unifisika:export`).
 */
class IntakeService
{
    /** Tabel entitas ber-slug → model. */
    public const ENTITY_MODELS = [
        'theories' => Theory::class,
        'experiments' => Experiment::class,
        'open_problems' => OpenProblem::class,
        'variables' => Variable::class,
    ];

    /** Kolom yang hanya berarti saat teori dibuat (persamaan pertama), tidak dibanding atau ditulis saat koreksi. */
    private const CREATE_ONLY = ['equation_text'];

    public function __construct(private ImportValidator $validator) {}

    /**
     * Pratinjau impor (F-16): galat per baris dan rencana tiap baris (`create`, `update`, `unchanged`, `skipped`).
     * Tidak menulis apa pun. Rujukan boleh menunjuk entitas yang sudah ada di basis data.
     *
     * @return array{errors: list<string>, rows: list<array{table: string, index: int, label: string, action: string, changed: list<string>}>, counts: array<string, array<string, int>>}
     */
    public function preview(mixed $payload): array
    {
        $errors = $this->validator->validate($payload, Branch::pluck('slug')->all(), $this->knownSlugs());
        if ($errors !== []) {
            return ['errors' => $errors, 'rows' => [], 'counts' => []];
        }

        $rows = [];
        $counts = [];
        foreach (ImportValidator::TABLES as $table) {
            foreach ($payload[$table] ?? [] as $i => $row) {
                $plan = $this->plan($table, $row);
                if ($plan['error'] !== null) {
                    $errors[] = "{$table}[{$i}]: {$plan['error']}";

                    continue;
                }
                $rows[] = ['table' => $table, 'index' => $i, 'label' => $this->label($table, $row), 'action' => $plan['action'], 'changed' => $plan['changed']];
                $counts[$table][$plan['action']] = ($counts[$table][$plan['action']] ?? 0) + 1;
            }
        }

        return $errors === [] ? ['errors' => [], 'rows' => $rows, 'counts' => $counts] : ['errors' => $errors, 'rows' => [], 'counts' => []];
    }

    /**
     * Konfirmasi impor (F-16, docs/06 P2): satu `intake_batches(type=json)` dan satu usulan `pending` per baris
     * baru atau berubah. Tidak menulis entitas; baris yang sama dengan isi basis data dan baris yang dilewati
     * tidak menjadi usulan. Payload diperiksa ulang karena basis data bisa berubah sejak pratinjau.
     */
    public function confirm(mixed $payload, User $admin, ?string $fileName = null): IntakeBatch
    {
        $preview = $this->preview($payload);
        if ($preview['errors'] !== []) {
            throw ValidationException::withMessages(['file' => implode(' · ', array_slice($preview['errors'], 0, 50))]);
        }
        $changes = array_values(array_filter($preview['rows'], fn (array $r) => in_array($r['action'], ['create', 'update'], true)));
        if ($changes === []) {
            throw ValidationException::withMessages(['file' => __('admin.import_nothing')]);
        }

        return DB::transaction(function () use ($payload, $admin, $fileName, $preview, $changes) {
            $batch = IntakeBatch::create([
                'type' => 'json',
                'user_id' => $admin->id,
                'scope' => $fileName === null ? null : ['file' => mb_substr($fileName, 0, 200)],
                'status' => 'done',
                'stats' => $preview['counts'],
            ]);
            $types = array_flip(Proposal::SUBJECT_TABLES);
            foreach ($changes as $change) {
                $table = $change['table'];
                $row = $this->proposalRow($table, $payload[$table][$change['index']], $change['action']);
                Proposal::create([
                    'batch_id' => $batch->id,
                    'user_id' => $admin->id,
                    'action' => $change['action'],
                    'subject_type' => $types[$table],
                    'subject_id' => $change['action'] === 'update' && ($subject = $this->find($table, $row)) instanceof Model ? $subject->getKey() : null,
                    'payload' => ['schema' => ImportValidator::SCHEMA, $table => [$row]],
                    'status' => 'pending',
                ]);
            }

            return $batch;
        });
    }

    /**
     * Ekspor seluruh isi graf yang punya jalur impor (F-16): teori tidak terhapus, eksperimen, masalah terbuka,
     * variabel, relasi, dan pivot di antara entitas itu. Berkasnya lulus pratinjau impor (docs/23 F-16).
     * Tokoh, sumber, persamaan, rezim, dan kartu skor tidak termasuk format `unifisika.import.v1` jalur ini.
     *
     * @return array<string, mixed>
     */
    public function export(): array
    {
        $theories = Theory::with('branch:id,slug')->orderBy('id')->get();
        $theorySlugs = $theories->pluck('slug', 'id');
        $payload = ['schema' => ImportValidator::SCHEMA];

        $payload['theories'] = $theories->map(fn (Theory $t) => $this->compact($this->currentRow('theories', $t)))->all();
        foreach (['experiments', 'open_problems', 'variables'] as $table) {
            $payload[$table] = (self::ENTITY_MODELS[$table])::orderBy('id')->get()
                ->map(fn (Model $m) => $this->compact($this->currentRow($table, $m)))->all();
        }
        $payload['relations'] = Relation::whereIn('from_theory_id', $theorySlugs->keys())->whereIn('to_theory_id', $theorySlugs->keys())
            ->orderBy('id')->get()
            ->map(fn (Relation $r) => $this->compact($this->currentRow('relations', $r)))->all();

        $experiments = Experiment::pluck('slug', 'id');
        $problems = OpenProblem::pluck('slug', 'id');
        $variables = Variable::pluck('slug', 'id');
        $payload['experiment_theory'] = DB::table('experiment_theory')->whereIn('theory_id', $theorySlugs->keys())
            ->orderBy('experiment_id')->orderBy('theory_id')->orderBy('outcome')->get()
            ->map(fn ($r) => $this->compact([
                'experiment' => $experiments[$r->experiment_id], 'theory' => $theorySlugs[$r->theory_id],
                'outcome' => $r->outcome, 'label' => $this->decodePivot($r->label),
            ]))->all();
        $payload['problem_theory'] = DB::table('problem_theory')->whereIn('theory_id', $theorySlugs->keys())
            ->orderBy('problem_id')->orderBy('theory_id')->orderBy('role')->get()
            ->map(fn ($r) => $this->compact([
                'problem' => $problems[$r->problem_id], 'theory' => $theorySlugs[$r->theory_id],
                'role' => $r->role, 'label' => $this->decodePivot($r->label),
            ]))->all();
        $payload['theory_variables'] = DB::table('theory_variable')->whereIn('theory_id', $theorySlugs->keys())
            ->orderBy('theory_id')->orderBy('sort_order')->orderBy('variable_id')->get()
            ->map(fn ($r) => $this->compact([
                'node' => $theorySlugs[$r->theory_id], 'node_kind' => 'theory', 'variable' => $variables[$r->variable_id],
                'note' => $this->decodePivot($r->note), 'sort_order' => (int) $r->sort_order,
            ]))->all();

        return $payload;
    }

    /**
     * Subjek di basis data yang dirujuk satu baris impor: model entitas (teori termasuk yang terhapus), model
     * relasi, atau baris pivot. NULL bila belum ada (atau bila entitas yang dirujuknya belum ada).
     */
    public function find(string $table, array $row): Model|\stdClass|null
    {
        if (isset(self::ENTITY_MODELS[$table])) {
            $query = (self::ENTITY_MODELS[$table])::query();

            return ($table === 'theories' ? $query->withTrashed() : $query)->where('slug', $row['slug'] ?? null)->first();
        }

        if ($table === 'theory_variables' && ($row['node_kind'] ?? null) !== 'theory') {
            return null;
        }
        $theoryId = fn (?string $slug) => $slug === null ? null : Theory::where('slug', $slug)->value('id');

        return match ($table) {
            'relations' => ($from = $theoryId($row['from'] ?? null)) && ($to = $theoryId($row['to'] ?? null))
                ? Relation::where('from_theory_id', $from)->where('to_theory_id', $to)->where('type', $row['type'] ?? null)->first()
                : null,
            'experiment_theory' => ($e = Experiment::where('slug', $row['experiment'] ?? null)->value('id')) && ($t = $theoryId($row['theory'] ?? null))
                ? DB::table('experiment_theory')->where(['experiment_id' => $e, 'theory_id' => $t, 'outcome' => $row['outcome'] ?? null])->first()
                : null,
            'problem_theory' => ($p = OpenProblem::where('slug', $row['problem'] ?? null)->value('id')) && ($t = $theoryId($row['theory'] ?? null))
                ? DB::table('problem_theory')->where(['problem_id' => $p, 'theory_id' => $t, 'role' => $row['role'] ?? 'involves'])->first()
                : null,
            'theory_variables' => ($t = $theoryId($row['node'] ?? null)) && ($v = Variable::where('slug', $row['variable'] ?? null)->value('id'))
                ? DB::table('theory_variable')->where(['theory_id' => $t, 'variable_id' => $v])->first()
                : null,
        };
    }

    /**
     * Isi subjek saat ini sebagai baris `unifisika.import.v1` (kolom format, nilai basis data). Untuk pivot,
     * kolom kunci diambil dari baris impor yang menemukannya.
     *
     * @param  array<string, mixed>  $keyRow  baris impor (hanya untuk pivot)
     * @return array<string, mixed>
     */
    public function currentRow(string $table, Model|\stdClass $subject, array $keyRow = []): array
    {
        if ($subject instanceof Model) {
            $row = [];
            foreach (ImportValidator::fields($table) as $field) {
                if (in_array($field, self::CREATE_ONLY, true)) {
                    continue;
                }
                $row[$field] = match ($field) {
                    'branch' => $subject->branch?->slug,
                    'from' => $subject->from?->slug,
                    'to' => $subject->to?->slug,
                    default => $subject->getAttribute($field),
                };
            }

            return $this->normalizeRow($table, $row);
        }

        return $this->normalizeRow($table, match ($table) {
            'experiment_theory' => [...array_intersect_key($keyRow, array_flip(['experiment', 'theory', 'outcome'])), 'label' => $this->decodePivot($subject->label)],
            'problem_theory' => ['problem' => $keyRow['problem'] ?? null, 'theory' => $keyRow['theory'] ?? null, 'role' => $subject->role, 'label' => $this->decodePivot($subject->label)],
            'theory_variables' => [...array_intersect_key($keyRow, array_flip(['node', 'node_kind', 'variable'])), 'note' => $this->decodePivot($subject->note), 'sort_order' => (int) $subject->sort_order],
        });
    }

    /**
     * Kolom baris impor yang nilainya berbeda dari isi basis data (hanya kolom yang ada di baris).
     *
     * @return list<string>
     */
    public function changedFields(string $table, array $row, array $current): array
    {
        $row = $this->normalizeRow($table, $row);

        return array_values(array_filter(
            array_keys($row),
            fn (string $field) => ! in_array($field, self::CREATE_ONLY, true) && $row[$field] !== ($current[$field] ?? null),
        ));
    }

    /**
     * Nilai baris dibakukan agar banding tidak melaporkan perubahan semu: hanya kolom format, isian kosong → NULL,
     * dwibahasa → {id, en|null}, bilangan dan boolean bertipe tetap.
     *
     * @return array<string, mixed>
     */
    public function normalizeRow(string $table, array $row): array
    {
        $out = [];
        foreach (ImportValidator::fields($table) as $field) {
            if (! array_key_exists($field, $row)) {
                continue;
            }
            $value = $row[$field];
            $type = ImportValidator::type($table, $field);
            $out[$field] = match (true) {
                $value === null, $value === '' => null,
                $type === 'tr' => ImportValidator::isBlankTranslation($value) ? null : Translatable::normalize($value, $field),
                $type === 'int' => is_numeric($value) ? (int) $value : $value,
                $type === 'bool' => is_bool($value) ? $value : (bool) $value,
                default => $value,
            };
        }

        return $out;
    }

    /** Nama baris untuk daftar pratinjau dan antrean: nama entitas, atau rujukan slug untuk relasi dan pivot. */
    public function label(string $table, array $row): string
    {
        if (isset(self::ENTITY_MODELS[$table])) {
            $name = is_array($row['name'] ?? null) ? $row['name'] : [];

            return (app()->getLocale() === 'en' && filled($name['en'] ?? null)) ? $name['en'] : (string) ($name['id'] ?? $row['slug'] ?? '');
        }

        return match ($table) {
            'relations' => ($row['from'] ?? '?').' → '.($row['to'] ?? '?'),
            'experiment_theory' => ($row['experiment'] ?? '?').' ↔ '.($row['theory'] ?? '?'),
            'problem_theory' => ($row['problem'] ?? '?').' ↔ '.($row['theory'] ?? '?'),
            'theory_variables' => ($row['node'] ?? '?').' ↔ '.($row['variable'] ?? '?'),
            default => '',
        };
    }

    /**
     * @return array{action: string, changed: list<string>, error: ?string}
     */
    private function plan(string $table, array $row): array
    {
        if ($table === 'theory_variables' && ($row['node_kind'] ?? null) !== 'theory') {
            // theory_variable hanya untuk teori; pemakaian pada eksperimen/masalah tidak diimpor (docs/16 #4).
            return ['action' => 'skipped', 'changed' => [], 'error' => null];
        }
        $existing = $this->find($table, $row);
        if ($existing === null) {
            return ['action' => 'create', 'changed' => [], 'error' => null];
        }
        if ($existing instanceof Theory && $existing->trashed()) {
            return ['action' => 'error', 'changed' => [], 'error' => __('admin.import_theory_trashed', ['slug' => $existing->slug])];
        }
        $changed = $this->changedFields($table, $row, $this->currentRow($table, $existing, $row));

        return ['action' => $changed === [] ? 'unchanged' : 'update', 'changed' => $changed, 'error' => null];
    }

    /**
     * Baris yang disimpan di usulan: kolom format saja, nilai dibakukan; koreksi tidak membawa kolom khusus-buat.
     *
     * @return array<string, mixed>
     */
    private function proposalRow(string $table, array $row, string $action): array
    {
        $row = $this->normalizeRow($table, $row);
        if ($action === 'update') {
            $row = array_diff_key($row, array_flip(self::CREATE_ONLY));
        }

        return array_filter($row, fn ($v) => $v !== null);
    }

    /** @return array<string, list<string>> slug entitas di basis data (teori terhapus tidak bisa dirujuk) */
    private function knownSlugs(): array
    {
        return collect(self::ENTITY_MODELS)->map(fn (string $class) => $class::pluck('slug')->all())->all();
    }

    /** Baris ekspor tanpa isian kosong. */
    private function compact(array $row): array
    {
        return array_filter($row, fn ($v) => $v !== null);
    }

    private function decodePivot(?string $json): ?array
    {
        return $json === null ? null : json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }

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
