<?php

namespace App\Models;

use App\Support\HasTranslations;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Syarat ToE S01–S13 (docs/04, docs/07 criteria). Lapis 2 = masalah yang harus dijawab, lapis 3 = diperdebatkan.
#[Fillable(['code', 'name', 'layer', 'scale', 'open_problem_id', 'sort_order'])]
#[WithoutTimestamps]
class Criterion extends Model
{
    use HasTranslations;

    public const LAYERS = [2, 3];

    public const SCALES = ['evidence', 'fraction', 'binary'];

    protected $table = 'criteria';

    protected function casts(): array
    {
        return [
            'name' => Translatable::class,
            'layer' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function openProblem(): BelongsTo
    {
        return $this->belongsTo(OpenProblem::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(CandidateScore::class);
    }
}
