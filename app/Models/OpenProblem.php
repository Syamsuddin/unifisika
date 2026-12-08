<?php

namespace App\Models;

use App\Support\HasTranslations;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['slug', 'name', 'description', 'severity', 'status', 'map_col', 'map_row'])]
class OpenProblem extends Model
{
    use HasTranslations;

    public const SEVERITIES = ['low', 'medium', 'high'];

    public const STATUSES = ['open', 'partly_resolved', 'resolved'];

    public const ROLES = ['involves', 'addresses'];

    protected function casts(): array
    {
        return [
            'name' => Translatable::class,
            'description' => Translatable::class,
        ];
    }

    public function theories(): BelongsToMany
    {
        return $this->belongsToMany(Theory::class, 'problem_theory', 'problem_id', 'theory_id')
            ->withPivot(['role', 'label']);
    }

    public function claims(): MorphMany
    {
        return $this->morphMany(Claim::class, 'subject');
    }
}
