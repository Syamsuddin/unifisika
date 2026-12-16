<?php

namespace App\Models;

use App\Support\HasTranslations;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'branch_id', 'slug', 'name', 'summary', 'problem', 'idea', 'postulates', 'gap', 'year_label', 'year_sort',
    'category', 'pillar', 'evidence_status', 'is_candidate', 'is_framework_root', 'map_col', 'map_row', 'image_media_id',
])]
class Theory extends Model
{
    use HasTranslations, SoftDeletes;

    public const CATEGORIES = ['math', 'classical', 'old_quantum', 'core', 'extension'];

    public const PILLARS = ['gr', 'qm', 'shared'];

    public const EVIDENCE_STATUSES = ['established', 'partial', 'speculative', 'refuted'];

    protected function casts(): array
    {
        return [
            'name' => Translatable::class,
            'summary' => Translatable::class,
            'problem' => Translatable::class,
            'idea' => Translatable::class,
            'postulates' => Translatable::class,
            'gap' => Translatable::class,
            'year_sort' => 'integer',
            'is_candidate' => 'boolean',
            'is_framework_root' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** Gambar teori berlisensi dari tabel media (docs/07 theories.image_media_id, FK SET NULL). */
    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_media_id');
    }

    public function equations(): HasMany
    {
        return $this->hasMany(Equation::class)->orderBy('sort_order');
    }

    public function regimes(): HasMany
    {
        return $this->hasMany(Regime::class)->orderBy('id');
    }

    public function people(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'theory_person')->withPivot(['role', 'sort_order'])->orderByPivot('sort_order');
    }

    public function variables(): BelongsToMany
    {
        return $this->belongsToMany(Variable::class)->withPivot(['note', 'sort_order'])->orderByPivot('sort_order');
    }

    public function experiments(): BelongsToMany
    {
        return $this->belongsToMany(Experiment::class)->withPivot(['outcome', 'label']);
    }

    public function problems(): BelongsToMany
    {
        return $this->belongsToMany(OpenProblem::class, 'problem_theory', 'theory_id', 'problem_id')
            ->withPivot(['role', 'label']);
    }

    public function outgoingRelations(): HasMany
    {
        return $this->hasMany(Relation::class, 'from_theory_id');
    }

    public function incomingRelations(): HasMany
    {
        return $this->hasMany(Relation::class, 'to_theory_id');
    }

    public function claims(): MorphMany
    {
        return $this->morphMany(Claim::class, 'subject');
    }

    /** Skor kartu kandidat (F-13); berlaku untuk teori apa pun, kandidat maupun mapan (docs/07). */
    public function candidateScores(): HasMany
    {
        return $this->hasMany(CandidateScore::class);
    }
}
