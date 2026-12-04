<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'authors', 'year', 'url', 'kind'])]
class Source extends Model
{
    public const KINDS = ['paper', 'book', 'web', 'other'];

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }
}
