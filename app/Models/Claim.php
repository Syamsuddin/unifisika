<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

// Status tinjauan dan reviewer sengaja tidak fillable: `verified` hanya lewat jalur tinjauan yang
// mewajibkan source_id (docs/07 aturan integritas #1).
#[Fillable(['subject_type', 'subject_id', 'field', 'locale', 'origin', 'confidence', 'source_id'])]
class Claim extends Model
{
    public const ORIGINS = ['ai', 'web', 'admin', 'user'];

    public const REVIEW_STATUSES = ['unverified', 'sourced', 'verified'];

    /** Klaim atas seluruh baris, bukan satu kolom (docs/07 claims.field). */
    public const WHOLE_ROW = '*';

    protected $attributes = [
        'confidence' => 'medium',
        'review_status' => 'unverified',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
