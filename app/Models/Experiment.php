<?php

namespace App\Models;

use App\Support\HasTranslations;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'slug', 'name', 'summary', 'result', 'precision', 'year_label', 'year_sort', 'pillar', 'map_col', 'map_row',
])]
class Experiment extends Model
{
    use HasTranslations;

    public const OUTCOMES = ['tests', 'refutes', 'motivates', 'enabled_by'];

    protected function casts(): array
    {
        return [
            'name' => Translatable::class,
            'summary' => Translatable::class,
            'result' => Translatable::class,
            'year_sort' => 'integer',
        ];
    }

    public function theories(): BelongsToMany
    {
        return $this->belongsToMany(Theory::class)->withPivot(['outcome', 'label']);
    }

    public function claims(): MorphMany
    {
        return $this->morphMany(Claim::class, 'subject');
    }
}
