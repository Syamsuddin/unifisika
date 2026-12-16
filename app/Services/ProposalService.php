<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Experiment;
use App\Models\OpenProblem;
use App\Models\Person;
use App\Models\Proposal;
use App\Models\Source;
use App\Models\Theory;
use App\Models\User;
use App\Models\Variable;
use App\Support\ImportValidator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Antrean usulan dan tinjauan (F-17, docs/06 P2). Usulan tidak pernah menulis entitas; hanya `approve`
 * yang menulis, lewat ReviewService (klaim + revisi + buang cache graf). Payload berbentuk
 * `unifisika.import.v1` dengan tepat satu baris dan selalu melewati ImportValidator, saat diusulkan maupun
 * saat disahkan. Form pengguna hanya mengusulkan teori; impor JSON (F-16) mengusulkan semua jenis
 * `Proposal::SUBJECT_TABLES`, batch AI (F-15) entitas ber-slug dan rezim.
 */
class ProposalService
{
    /** Kolom teori yang boleh diusulkan pengguna lewat form (bagian kunci tertutup ImportValidator). */
    public const THEORY_FORM_FIELDS = [
        'slug', 'branch', 'name', 'summary', 'problem', 'idea', 'postulates', 'gap', 'year_label', 'category', 'pillar', 'evidence_status',
    ];

    public function __construct(
        private readonly ImportValidator $validator,
        private readonly ReviewService $review,
        private readonly IntakeService $intake,
    ) {}

    /**
     * Usulan pengguna: teori baru (`create`) atau koreksi teori yang ada (`update`). Status selalu `pending`.
     *
     * @param  array<string, mixed>  $row  kolom THEORY_FORM_FIELDS
     * @param  list<array{title: string, url: string}>  $sourceRefs
     */
    public function submit(User $user, string $action, ?Theory $subject, array $row, array $sourceRefs): Proposal
    {
        $row = $this->clean(array_intersect_key($row, array_flip(self::THEORY_FORM_FIELDS)));
        if ($action === 'update') {
            if ($subject === null) {
                throw ValidationException::withMessages(['theory' => __('admin.proposal_subject_missing')]);
            }
            $row['slug'] = $subject->slug;
            $current = $this->currentRow($subject);
            $changed = array_filter($row, fn ($value, $key) => ($current[$key] ?? null) != $value, ARRAY_FILTER_USE_BOTH);
            if (array_keys($changed) === ['slug'] || $changed === []) {
                throw ValidationException::withMessages(['row' => __('admin.proposal_no_changes')]);
            }
        }

        $payload = ['schema' => ImportValidator::SCHEMA, 'theories' => [$row]];
        $this->assertValid($payload, $action, $subject);

        return Proposal::create([
            'user_id' => $user->id,
            'action' => $action,
            'subject_type' => 'theory',
            'subject_id' => $subject?->id,
            'payload' => $payload,
            'source_refs' => $sourceRefs === [] ? null : array_values($sourceRefs),
            'status' => 'pending',
        ]);
    }

    /**
     * Banding before/after per kolom (docs/26 DiffView). `before` = isi subjek saat ini (null untuk usulan
     * baru); hanya kolom yang ada di usulan yang ditampilkan, urutan kolom format.
     *
     * @return list<array{field: string, before: mixed, after: mixed, changed: bool}>
     */
    public function diff(Proposal $proposal): array
    {
        $table = $proposal->table();
        $row = $this->intake->normalizeRow($table, $proposal->row());
        $subject = $proposal->action === 'create' ? null : $this->subject($proposal);
        $current = $subject ? $this->intake->currentRow($table, $subject, $row) : [];

        return collect($row)->map(fn ($after, string $field) => [
            'field' => $field,
            'before' => $current[$field] ?? null,
            'after' => $after,
            'changed' => ($current[$field] ?? null) !== $after,
        ])->values()->all();
    }

    /** Nama usulan untuk antrean: nama entitas menurut locale aktif, atau rujukan slug untuk relasi dan tautan. */
    public function label(Proposal $proposal): string
    {
        return $this->intake->label($proposal->table(), $proposal->row());
    }

    /**
     * Subjek usulan di basis data: teori koreksi lewat `subject_id` (termasuk yang terhapus), jenis lain lewat
     * kunci barisnya.
     */
    public function subject(Proposal $proposal): Model|\stdClass|null
    {
        if ($proposal->subject_type === 'theory' && $proposal->subject_id !== null) {
            return Theory::withTrashed()->find($proposal->subject_id);
        }

        return $this->intake->find($proposal->table(), $proposal->row());
    }

    /**
     * Sahkan: tulis entitas lewat ReviewService dengan klaim ber-origin asal usulan, lalu tandai usulan.
     * Usulan yang merujuk entitas yang belum ada (mis. relasi ke teori yang usulannya belum disahkan) ditolak
     * dengan pesan dan tetap `pending`.
     *
     * @param  array{review_status: string, source_id: ?int}  $review
     */
    public function approve(Proposal $proposal, User $reviewer, array $review): ?Model
    {
        $this->authorizeReviewer($proposal, $reviewer);
        $this->assertPending($proposal);
        if (! in_array($proposal->action, ['create', 'update'], true) || ! isset(Proposal::SUBJECT_TABLES[$proposal->subject_type])) {
            throw ValidationException::withMessages(['proposal' => __('admin.proposal_action_unsupported')]);
        }

        if ($proposal->subject_type === 'theory') {
            $subject = $proposal->action === 'update' ? Theory::find($proposal->subject_id) : null;
            $this->assertValid($proposal->payload, $proposal->action, $subject);
        } else {
            $subject = $this->assertValidRow($proposal);
        }
        $table = $proposal->table();
        $row = $this->intake->normalizeRow($table, $proposal->row());
        $origin = $this->origin($proposal);

        return DB::transaction(function () use ($proposal, $reviewer, $review, $subject, $table, $row, $origin) {
            $saved = match ($table) {
                'theories' => $this->review->applyTheoryProposal(
                    $subject, $this->attributes($row), $row['equation_text'] ?? null, $review, $reviewer, $origin, $proposal->id,
                ),
                'experiments' => $this->review->applyEntityProposal($subject ?? new Experiment, $row, $review, $reviewer, $origin, $proposal->id),
                'open_problems' => $this->review->applyEntityProposal($subject ?? new OpenProblem, $row, $review, $reviewer, $origin, $proposal->id),
                'variables' => $this->review->applyEntityProposal($subject ?? new Variable, $row, $review, $reviewer, $origin, $proposal->id),
                'people' => $this->review->applyEntityProposal($subject ?? new Person, $row, $review, $reviewer, $origin, $proposal->id),
                'relations' => $this->review->applyRelationProposal(
                    $subject, $this->theory($row['from']), $this->theory($row['to']),
                    array_intersect_key($row, array_flip(['type', 'label', 'basis'])), $review, $reviewer, $origin, $proposal->id,
                ),
                'regimes' => $this->review->applyRegimeProposal(
                    $this->theory($row['theory']), $subject, array_diff_key($row, ['theory' => true]), $review, $reviewer, $origin, $proposal->id,
                ),
                default => $this->applyLink($table, $row, $reviewer, $proposal->id),
            };
            $proposal->update(['status' => 'approved', 'reviewer_id' => $reviewer->id, 'reviewed_at' => now(), 'review_note' => null]);

            return $saved;
        });
    }

    /** Tolak dengan catatan wajib (docs/07 aturan #5). */
    /**
     * Jadikan sumber dari rujukan usulan (F-17, Mode Pembaruan 2026-12-13). URL diambil dari `source_refs[ref]`,
     * bukan dari permintaan; URL yang sudah tercatat tidak dicatat lagi. Tulis lewat ReviewService (docs/12).
     *
     * @param  array{ref: int, title: string, authors?: ?string, year?: ?int, kind: string}  $data
     * @return array{source: Source, created: bool}
     */
    public function sourceFromRef(Proposal $proposal, User $reviewer, array $data): array
    {
        $this->authorizeReviewer($proposal, $reviewer);
        $this->assertPending($proposal);
        $url = $proposal->source_refs[(int) $data['ref']]['url'] ?? null;
        if (! ImportValidator::isSourceUrl($url)) {
            throw ValidationException::withMessages(['ref' => __('admin.source_ref_missing')]);
        }

        return DB::transaction(function () use ($url, $data) {
            $existing = Source::where('url', $url)->lockForUpdate()->first();
            if ($existing !== null) {
                return ['source' => $existing, 'created' => false];
            }

            return ['source' => $this->review->saveSource(null, [...$data, 'url' => $url]), 'created' => true];
        });
    }

    /**
     * Rujukan usulan beserta `source_id` sumber yang URL-nya sama (null bila belum tercatat), untuk layar tinjauan.
     *
     * @return list<array{title: string, url: string, source_id: ?int}>
     */
    public function refsWithSources(Proposal $proposal): array
    {
        $refs = array_values($proposal->source_refs ?? []);
        $ids = Source::whereIn('url', array_column($refs, 'url'))->pluck('id', 'url');

        return array_map(fn (array $ref) => [
            'title' => (string) ($ref['title'] ?? ''),
            'url' => (string) ($ref['url'] ?? ''),
            'source_id' => $ids[$ref['url'] ?? ''] ?? null,
        ], $refs);
    }

    public function reject(Proposal $proposal, User $reviewer, ?string $note): void
    {
        $this->authorizeReviewer($proposal, $reviewer);
        $this->assertPending($proposal);
        $note = trim((string) $note);
        if ($note === '') {
            throw ValidationException::withMessages(['review_note' => __('admin.proposal_note_required')]);
        }

        $proposal->update(['status' => 'rejected', 'reviewer_id' => $reviewer->id, 'reviewed_at' => now(), 'review_note' => mb_substr($note, 0, 500)]);
    }

    /** Pengusul tidak boleh meninjau usulannya sendiri, kecuali admin (docs/05, docs/21). */
    public function authorizeReviewer(Proposal $proposal, User $reviewer): void
    {
        if (! $reviewer->hasRole('curator', 'admin')) {
            throw new AuthorizationException;
        }
        if ($proposal->user_id !== null && $proposal->user_id === $reviewer->id && ! $reviewer->hasRole('admin')) {
            throw new AuthorizationException;
        }
    }

    /** Isi teori saat ini dalam bentuk baris `unifisika.import.v1`. */
    public function currentRow(Theory $theory): array
    {
        return $this->intake->currentRow('theories', $theory);
    }

    /** Klaim mengikuti jalur masuk: form pengguna `user`, batch AI `ai`, impor JSON `web` (docs/07 claims.origin). */
    private function origin(Proposal $proposal): string
    {
        return match ($proposal->batch?->type) {
            null => 'user',
            'ai' => 'ai',
            default => 'web',
        };
    }

    private function assertPending(Proposal $proposal): void
    {
        if ($proposal->status !== 'pending') {
            throw ValidationException::withMessages(['proposal' => __('admin.proposal_not_pending')]);
        }
    }

    /** ImportValidator + aturan yang bergantung pada isi basis data: slug baru belum dipakai, teori koreksi masih ada. */
    private function assertValid(array $payload, string $action, ?Theory $subject): void
    {
        $errors = $this->validator->validate($payload, Branch::pluck('slug')->all());
        if ($errors !== []) {
            // Satu pesan berisi semua galat baris: tas galat Inertia hanya membawa pesan pertama per kunci.
            throw ValidationException::withMessages(['payload' => implode(' · ', $errors)]);
        }
        $slug = $payload['theories'][0]['slug'] ?? null;
        if ($action === 'create' && Theory::withTrashed()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['slug' => __('admin.proposal_slug_taken')]);
        }
        if ($action === 'update' && ($subject === null || $subject->trashed() || $subject->slug !== $slug)) {
            throw ValidationException::withMessages(['theory' => __('admin.proposal_subject_missing')]);
        }
    }

    /**
     * Usulan non-teori (impor F-16): ImportValidator dengan rujukan ke entitas di basis data, lalu aturan basis
     * data: subjek baru belum ada, subjek koreksi masih ada.
     */
    private function assertValidRow(Proposal $proposal): Model|\stdClass|null
    {
        $known = collect(IntakeService::ENTITY_MODELS)->map(fn (string $class) => $class::pluck('slug')->all())->all();
        $errors = $this->validator->validate($proposal->payload, Branch::pluck('slug')->all(), $known);
        if ($errors !== []) {
            throw ValidationException::withMessages(['payload' => implode(' · ', $errors)]);
        }
        $table = $proposal->table();
        if ($table === 'regimes' && $this->intake->regimeAmbiguous($proposal->row())) {
            throw ValidationException::withMessages(['proposal' => __('admin.import_regime_ambiguous')]);
        }
        $subject = $this->intake->find($table, $proposal->row());
        if ($proposal->action === 'create' && $subject !== null) {
            throw ValidationException::withMessages(['proposal' => __('admin.proposal_subject_exists')]);
        }
        if ($proposal->action === 'update' && $subject === null) {
            throw ValidationException::withMessages(['proposal' => __('admin.proposal_row_missing')]);
        }

        return $subject;
    }

    private function theory(string $slug): Theory
    {
        return Theory::where('slug', $slug)->firstOrFail();
    }

    /** Tautan pivot: kunci dari slug baris, isi dari kolom non-kunci yang ada di baris; revisi pada entitas induk. */
    private function applyLink(string $table, array $row, User $reviewer, int $proposalId): Model
    {
        [$parent, $pivot, $keys, $values] = match ($table) {
            'experiment_theory' => [
                Experiment::where('slug', $row['experiment'])->firstOrFail(), 'experiment_theory',
                ['theory_id' => $this->theory($row['theory'])->id, 'outcome' => $row['outcome']],
                array_intersect_key($row, ['label' => true]),
            ],
            'problem_theory' => [
                OpenProblem::where('slug', $row['problem'])->firstOrFail(), 'problem_theory',
                ['theory_id' => $this->theory($row['theory'])->id, 'role' => $row['role'] ?? 'involves'],
                array_intersect_key($row, ['label' => true]),
            ],
            'theory_person' => [
                Person::where('slug', $row['person'])->firstOrFail(), 'theory_person',
                ['theory_id' => $this->theory($row['theory'])->id],
                array_intersect_key($row, ['role' => true, 'sort_order' => true]),
            ],
            'theory_variables' => [
                $this->theory($row['node']), 'theory_variable',
                ['variable_id' => Variable::where('slug', $row['variable'])->firstOrFail()->id],
                array_intersect_key($row, ['note' => true, 'sort_order' => true]),
            ],
        };
        $keys = [match (true) {
            $parent instanceof Experiment => 'experiment_id',
            $parent instanceof OpenProblem => 'problem_id',
            $parent instanceof Person => 'person_id',
            default => 'theory_id',
        } => $parent->id, ...$keys];
        $this->review->applyLinkProposal($parent, $pivot, $keys, $values, $reviewer, $proposalId);

        return $parent;
    }

    /** Baris import → kolom THEORY_FIELDS; hanya kolom yang ada di baris. */
    private function attributes(array $row): array
    {
        $attributes = array_intersect_key($row, array_flip(ReviewService::THEORY_FIELDS));
        if (array_key_exists('branch', $row)) {
            $attributes['branch_id'] = Branch::where('slug', $row['branch'])->value('id');
        }

        return $attributes;
    }

    /**
     * Isian opsional yang kosong dibuang dari baris (teks dwibahasa kosong, string kosong, null); teks `en`
     * kosong menjadi null seperti di basis data, agar banding tidak melaporkan perubahan semu.
     */
    private function clean(array $row): array
    {
        $row = array_filter($row, function ($value) {
            if (is_array($value)) {
                return ! ImportValidator::isBlankTranslation($value);
            }

            return $value !== null && $value !== '';
        });

        return array_map(fn ($value) => is_array($value) && array_key_exists('en', $value) && trim((string) $value['en']) === ''
            ? [...$value, 'en' => null]
            : $value, $row);
    }
}
