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

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'source_refs' => 'array',
            'reviewed_at' => 'datetime',
        ];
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
