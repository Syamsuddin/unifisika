<?php

namespace App\Models;

use App\Support\HasTranslations;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['slug', 'symbol', 'name', 'unit', 'dimension', 'value', 'kind', 'is_generic', 'evolution'])]
class Variable extends Model
{
    use HasTranslations;

    public const KINDS = ['constant', 'quantity', 'tensor', 'operator', 'dimensionless'];

    protected function casts(): array
    {
        return [
            'name' => Translatable::class,
            'evolution' => Translatable::class,
            'is_generic' => 'boolean',
        ];
    }

    public function theories(): BelongsToMany
    {
        return $this->belongsToMany(Theory::class)->withPivot(['note', 'sort_order']);
    }

    public function claims(): MorphMany
    {
        return $this->morphMany(Claim::class, 'subject');
    }
}
