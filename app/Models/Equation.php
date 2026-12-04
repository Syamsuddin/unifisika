<?php

namespace App\Models;

use App\Support\HasTranslations;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['theory_id', 'name', 'latex', 'note', 'sort_order'])]
#[WithoutTimestamps]
class Equation extends Model
{
    use HasTranslations;

    protected function casts(): array
    {
        return [
            'name' => Translatable::class,
            'note' => Translatable::class,
        ];
    }

    public function theory(): BelongsTo
    {
        return $this->belongsTo(Theory::class);
    }
}
