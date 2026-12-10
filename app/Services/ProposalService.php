<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Proposal;
use App\Models\Theory;
use App\Models\User;
use App\Support\ImportValidator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Antrean usulan dan tinjauan (F-17, docs/06 P2). Usulan tidak pernah menulis entitas; hanya `approve`
 * yang menulis, lewat ReviewService (klaim + revisi + buang cache graf). Payload berbentuk
 * `unifisika.import.v1` dan selalu melewati ImportValidator, saat diusulkan maupun saat disahkan.
 */
class ProposalService
{
    /** Kolom teori yang boleh diusulkan pengguna lewat form (bagian kunci tertutup ImportValidator). */
    public const THEORY_FORM_FIELDS = [
        'slug', 'branch', 'name', 'summary', 'problem', 'idea', 'postulates', 'gap', 'year_label', 'category', 'pillar', 'evidence_status',
    ];

    /** Kolom teori yang ditampilkan di banding, urutan tetap. */
    public const THEORY_DIFF_FIELDS = [
        'slug', 'branch', 'name', 'summary', 'problem', 'idea', 'postulates', 'gap', 'year_label', 'category', 'pillar', 'evidence_status',
        'is_candidate', 'is_framework_root', 'map_col', 'map_row', 'equation_text',
    ];

    public function __construct(private readonly ImportValidator $validator, private readonly ReviewService $review) {}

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
     * Banding before/after per kolom (docs/26 DiffView). `before` = isi teori saat ini (null untuk usulan
     * teori baru); hanya kolom yang ada di usulan yang ditampilkan.
     *
     * @return list<array{field: string, before: mixed, after: mixed, changed: bool}>
     */
    public function diff(Proposal $proposal): array
    {
        $row = $proposal->payload['theories'][0] ?? [];
        $subject = $proposal->subject_id ? Theory::withTrashed()->find($proposal->subject_id) : null;
        $current = $subject ? $this->currentRow($subject) : [];

        return collect(self::THEORY_DIFF_FIELDS)
            ->filter(fn (string $field) => array_key_exists($field, $row))
            ->map(fn (string $field) => [
                'field' => $field,
                'before' => $current[$field] ?? null,
                'after' => $row[$field],
                'changed' => ($current[$field] ?? null) != $row[$field],
            ])->values()->all();
    }

    /**
     * Sahkan: tulis entitas lewat ReviewService dengan klaim ber-origin asal usulan, lalu tandai usulan.
     *
     * @param  array{review_status: string, source_id: ?int}  $review
     */
    public function approve(Proposal $proposal, User $reviewer, array $review): Theory
    {
        $this->authorizeReviewer($proposal, $reviewer);
        $this->assertPending($proposal);
        if (! in_array($proposal->action, ['create', 'update'], true) || $proposal->subject_type !== 'theory') {
            throw ValidationException::withMessages(['proposal' => __('admin.proposal_action_unsupported')]);
        }

        $subject = $proposal->action === 'update' ? Theory::find($proposal->subject_id) : null;
        $this->assertValid($proposal->payload, $proposal->action, $subject);
        $row = $proposal->payload['theories'][0];

        return DB::transaction(function () use ($proposal, $reviewer, $review, $subject, $row) {
            $theory = $this->review->applyTheoryProposal(
                $subject,
                $this->attributes($row),
                $row['equation_text'] ?? null,
                $review,
                $reviewer,
                $this->origin($proposal),
                $proposal->id,
            );
            $proposal->update(['status' => 'approved', 'reviewer_id' => $reviewer->id, 'reviewed_at' => now(), 'review_note' => null]);

            return $theory;
        });
    }

    /** Tolak dengan catatan wajib (docs/07 aturan #5). */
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
        return [
            'slug' => $theory->slug,
            'branch' => $theory->branch?->slug,
            'name' => $theory->name,
            'summary' => $theory->summary,
            'problem' => $theory->problem,
            'idea' => $theory->idea,
            'postulates' => $theory->postulates,
            'gap' => $theory->gap,
            'year_label' => $theory->year_label,
            'category' => $theory->category,
            'pillar' => $theory->pillar,
            'evidence_status' => $theory->evidence_status,
            'is_candidate' => (bool) $theory->is_candidate,
            'is_framework_root' => (bool) $theory->is_framework_root,
            'map_col' => $theory->map_col,
            'map_row' => $theory->map_row,
        ];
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
