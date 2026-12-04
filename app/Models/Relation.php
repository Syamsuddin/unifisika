<?php

namespace App\Models;

use App\Support\HasTranslations;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

// Hanya teori→teori (docs/16 #2). limit_of: `to` adalah limit dari `from` (docs/16 #8).
#[Fillable(['from_theory_id', 'to_theory_id', 'type', 'label', 'basis'])]
class Relation extends Model
{
    use HasTranslations;

    public const TYPES = ['inherits', 'math_prerequisite', 'challenges', 'limit_of', 'unifies', 'conflicts_with'];

    public const BASES = ['author_claim', 'independent', 'experimental'];

    protected function casts(): array
    {
        return [
            'label' => Translatable::class,
        ];
    }

    public function from(): BelongsTo
    {
        return $this->belongsTo(Theory::class, 'from_theory_id');
    }

    public function to(): BelongsTo
    {
        return $this->belongsTo(Theory::class, 'to_theory_id');
    }

    public function claims(): MorphMany
    {
        return $this->morphMany(Claim::class, 'subject');
    }
}
