<?php

namespace App\Models;

use App\Support\HasTranslations;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

// Nama tokoh, tempat lahir, institusi, dan penghargaan tidak diterjemahkan (docs/07 people); bio, bidang riset,
// dan kontribusi dwibahasa. Tanggal disimpan apa adanya (YYYY-MM-DD) tanpa cast agar banding impor tetap teks.
#[Fillable([
    'slug', 'name', 'full_name', 'born_year', 'died_year', 'birth_date', 'death_date', 'birth_place', 'country',
    'bio', 'fields', 'contributions', 'affiliations', 'education', 'doctoral_advisors', 'awards',
    'website_url', 'wikidata_qid', 'photo_media_id',
])]
class Person extends Model
{
    use HasTranslations;

    public const THEORY_ROLES = ['founder', 'contributor', 'tester', 'critic'];

    /** Kolom daftar teks (json [string]); isi tidak diterjemahkan. */
    public const LIST_FIELDS = ['affiliations', 'education', 'doctoral_advisors', 'awards'];

    /** Kolom dwibahasa (json {id,en}). */
    public const TRANSLATED_FIELDS = ['bio', 'fields', 'contributions'];

    /** Batas daftar per kolom dan panjang tiap butir (validator form dan impor). */
    public const LIST_MAX_ITEMS = 30;

    public const LIST_ITEM_MAX = 300;

    protected function casts(): array
    {
        return [
            'bio' => Translatable::class,
            'fields' => Translatable::class,
            'contributions' => Translatable::class,
            'affiliations' => 'array',
            'education' => 'array',
            'doctoral_advisors' => 'array',
            'awards' => 'array',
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

    /**
     * Daftar teks dibakukan: butir dipangkas, butir kosong dibuang, urutan dipertahankan; daftar kosong → NULL.
     *
     * @return list<string>|null
     */
    public static function normalizeList(mixed $value): ?array
    {
        if (is_string($value)) {
            $value = preg_split('/\R/u', $value) ?: [];
        }
        if (! is_array($value)) {
            return null;
        }
        $items = array_values(array_filter(array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', $value), fn (string $v) => $v !== ''));

        return $items === [] ? null : $items;
    }
}
