<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CandidateScoreRequest;
use App\Models\CandidateScore;
use App\Models\Claim;
use App\Models\Criterion;
use App\Models\Source;
use App\Models\Theory;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin kandidat (docs/08 F-13): kartu skor per teori. `{theory}` = id teori; simpan menyinkronkan baris
 * `candidate_scores` teori itu, hapus mengosongkan kartunya (teori tidak ikut terhapus). Tulis lewat
 * ReviewService (klaim + revisi per baris skor).
 */
class CandidateController extends Controller
{
    public function index(Request $request): Response
    {
        $theories = Theory::withCount('candidateScores')
            ->where(fn ($q) => $q->where('is_candidate', true)->orHas('candidateScores'))
            ->when($request->string('cari')->trim()->value(), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('slug', 'like', "%{$term}%")->orWhere('name->id', 'like', "%{$term}%")->orWhere('name->en', 'like', "%{$term}%")))
            ->orderBy('slug')->paginate(25)->withQueryString()
            ->through(fn (Theory $t) => [
                'id' => $t->id, 'slug' => $t->slug, 'name' => $t->t('name'), 'is_candidate' => $t->is_candidate,
                'evidence_status' => $t->evidence_status, 'scores_count' => $t->candidate_scores_count,
            ]);

        return Inertia::render('Admin/Candidates', [
            'theories' => $theories, 'criteriaCount' => Criterion::count(), 'filters' => ['cari' => $request->string('cari')->value()],
        ]);
    }

    public function create(Request $request): Response
    {
        $preset = $request->integer('teori') ?: null;

        return Inertia::render('Admin/CandidateForm', [
            'theory' => null,
            'scores' => [],
            'preset' => $preset,
            'theoryOptions' => Theory::doesntHave('candidateScores')->orderByDesc('is_candidate')->orderBy('name->id')->get()
                ->map(fn (Theory $t) => ['value' => $t->id, 'label' => $t->t('name'), 'is_candidate' => $t->is_candidate])->all(),
            ...$this->options(),
        ]);
    }

    public function store(CandidateScoreRequest $request, ReviewService $review): RedirectResponse
    {
        $theory = Theory::findOrFail($request->validated('theory_id'));
        $review->saveScores($theory, $request->validated('scores'), $request->user());

        return to_route('admin.kandidat.edit', $theory)->with('success', __('admin.score_saved'));
    }

    public function edit(Theory $theory): Response
    {
        $scores = $theory->candidateScores()->with(['claims' => fn ($q) => $q->where('field', Claim::WHOLE_ROW)->whereNull('locale')])->get()
            ->map(fn (CandidateScore $s) => [
                'criterion_id' => $s->criterion_id, 'achievement' => (float) $s->achievement, 'basis' => $s->basis,
                'source_id' => $s->source_id, 'note' => $s->note,
                'review_status' => $s->claims->first()?->review_status ?? Claim::REVIEW_STATUSES[0],
            ])->values()->all();

        return Inertia::render('Admin/CandidateForm', [
            'theory' => [
                'id' => $theory->id, 'slug' => $theory->slug, 'name' => $theory->t('name'),
                'is_candidate' => $theory->is_candidate, 'evidence_status' => $theory->evidence_status,
            ],
            'scores' => $scores,
            'preset' => null,
            'theoryOptions' => [],
            ...$this->options(),
        ]);
    }

    public function update(CandidateScoreRequest $request, Theory $theory, ReviewService $review): RedirectResponse
    {
        $review->saveScores($theory, $request->validated('scores'), $request->user());

        return back()->with('success', __('admin.score_saved'));
    }

    public function destroy(Request $request, Theory $theory, ReviewService $review): RedirectResponse
    {
        $review->deleteScores($theory, $request->user());

        return to_route('admin.kandidat.index')->with('success', __('admin.score_deleted'));
    }

    private function options(): array
    {
        return [
            'criteria' => Criterion::orderBy('layer')->orderBy('sort_order')->orderBy('code')->get()
                ->map(fn (Criterion $c) => ['id' => $c->id, 'code' => $c->code, 'name' => $c->t('name'), 'layer' => $c->layer, 'scale' => $c->scale])->all(),
            'sourceOptions' => Source::orderBy('title')->get()->map(fn ($s) => ['value' => $s->id, 'label' => $s->title])->all(),
        ];
    }
}
