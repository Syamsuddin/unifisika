<?php

namespace App\Models;

use App\Support\HasTranslations;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Batas berupa log10 (docs/07 regimes); tested=false berarti ekstrapolasi.
#[Fillable(['theory_id', 'axis', 'min_exp', 'max_exp', 'tested', 'fuzzy', 'note'])]
#[WithoutTimestamps]
class Regime extends Model
{
    use HasTranslations;

    public const AXES = ['length_m', 'energy_ev', 'speed_c', 'gravity_phi'];

    protected $attributes = [
        'fuzzy' => true,
    ];

    protected function casts(): array
    {
        return [
            'min_exp' => 'float',
            'max_exp' => 'float',
            'tested' => 'boolean',
            'fuzzy' => 'boolean',
            'note' => Translatable::class,
        ];
    }

    public function theory(): BelongsTo
    {
        return $this->belongsTo(Theory::class);
    }
}
