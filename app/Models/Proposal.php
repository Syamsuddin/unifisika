<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Usulan perubahan isi graf (docs/07 proposals, docs/06 P2). Payload berbentuk `unifisika.import.v1`;
 * entitas hanya ditulis saat kurator mengesahkan (ProposalService::approve).
 */
#[Fillable(['batch_id', 'user_id', 'action', 'subject_type', 'subject_id', 'payload', 'source_refs', 'status', 'reviewer_id', 'review_note', 'reviewed_at'])]
class Proposal extends Model
{
    public const ACTIONS = ['create', 'update', 'delete'];

    public const STATUSES = ['pending', 'approved', 'rejected'];

    /**
     * Jenis subjek usulan → tabel `unifisika.import.v1` yang memuat barisnya (F-16). Payload usulan selalu
     * berisi tepat satu baris di tabel itu; jenis pivot tidak punya `subject_id` (kuncinya komposit). `regime`
     * (F-10): koreksi membawa id rezimnya; kunci barisnya (teori, sumbu, teruji).
     */
    public const SUBJECT_TABLES = [
        'theory' => 'theories',
        'experiment' => 'experiments',
        'open_problem' => 'open_problems',
        'variable' => 'variables',
        'person' => 'people',
        'relation' => 'relations',
        'experiment_theory' => 'experiment_theory',
        'problem_theory' => 'problem_theory',
        'theory_person' => 'theory_person',
        'theory_variable' => 'theory_variables',
        'regime' => 'regimes',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'source_refs' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    /** Tabel payload untuk jenis subjek usulan ini. */
    public function table(): string
    {
        return self::SUBJECT_TABLES[$this->subject_type] ?? 'theories';
    }

    /** Satu-satunya baris payload. */
    public function row(): array
    {
        return $this->payload[$this->table()][0] ?? [];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(IntakeBatch::class, 'batch_id');
    }
}
