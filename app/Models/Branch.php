<?php

namespace App\Models;

use App\Support\HasTranslations;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['slug', 'name', 'weight', 'sort_order'])]
#[WithoutTimestamps]
class Branch extends Model
{
    use HasTranslations;

    protected function casts(): array
    {
        return [
            'name' => Translatable::class,
            'weight' => 'decimal:2',
        ];
    }

    public function theories(): HasMany
    {
        return $this->hasMany(Theory::class);
    }
}
