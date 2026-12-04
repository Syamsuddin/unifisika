<?php

namespace App\Models;

use App\Support\HasTranslations;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

// Nama tokoh tidak diterjemahkan (docs/07 people.name); hanya bio yang dwibahasa.
#[Fillable(['slug', 'name', 'born_year', 'died_year', 'country', 'bio', 'photo_media_id'])]
class Person extends Model
{
    use HasTranslations;

    public const THEORY_ROLES = ['founder', 'contributor', 'tester', 'critic'];

    protected function casts(): array
    {
        return [
            'bio' => Translatable::class,
            'born_year' => 'integer',
            'died_year' => 'integer',
        ];
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'photo_media_id');
    }

    public function theories(): BelongsToMany
    {
        return $this->belongsToMany(Theory::class, 'theory_person')->withPivot(['role', 'sort_order']);
    }

    public function claims(): MorphMany
    {
        return $this->morphMany(Claim::class, 'subject');
    }
}
