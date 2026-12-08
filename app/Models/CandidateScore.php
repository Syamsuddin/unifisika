<?php

namespace App\Models;

use App\Support\HasTranslations;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Capaian satu teori pada satu syarat (docs/07 candidate_scores). Tidak ada baris = tidak diketahui (bernilai 0
 * di Indeks ToE). Aturan integritas #2 dan #8 ditegakkan ReviewService.
 */
#[Fillable(['theory_id', 'criterion_id', 'achievement', 'basis', 'source_id', 'note'])]
class CandidateScore extends Model
{
    use HasTranslations;

    /** Urut dari bukti terlemah ke terkuat. */
    public const BASES = ['author_claim', 'independent', 'experimental'];

    /** docs/07 aturan integritas #2: basis ini wajib bersumber. */
    public const SOURCED_BASES = ['independent', 'experimental'];

    protected function casts(): array
    {
        return [
            'achievement' => 'float',
            'note' => Translatable::class,
        ];
    }

    public function theory(): BelongsTo
    {
        return $this->belongsTo(Theory::class)->withTrashed();
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(Criterion::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function claims(): MorphMany
    {
        return $this->morphMany(Claim::class, 'subject');
    }
}
