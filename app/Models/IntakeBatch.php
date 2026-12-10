<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Satu kali impor JSON (F-16) atau batch AI (F-15) yang menghasilkan usulan (docs/07 intake_batches). */
#[Fillable(['type', 'user_id', 'provider', 'model', 'scope', 'status', 'stats', 'error'])]
class IntakeBatch extends Model
{
    public const TYPES = ['ai', 'json'];

    public const STATUSES = ['queued', 'running', 'done', 'failed'];

    protected function casts(): array
    {
        return [
            'scope' => 'array',
            'stats' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class, 'batch_id');
    }
}
