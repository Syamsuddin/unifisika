<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExperimentStoreRequest;
use App\Http\Requests\ExperimentUpdateRequest;
use App\Models\Claim;
use App\Models\Experiment;
use App\Models\Source;
use App\Models\Theory;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ExperimentController extends Controller
{
    public function index(Request $request): Response
    {
        $pillar = $request->validate(['pilar' => ['nullable', Rule::in(Theory::PILLARS)]])['pilar'] ?? null;
        $experiments = Experiment::withCount('theories')->with(['claims' => fn ($q) => $q->where('field', Claim::WHOLE_ROW)->whereNull('locale')])
            ->when($request->string('cari')->trim()->value(), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('slug', 'like', "%{$term}%")->orWhere('name->id', 'like', "%{$term}%")->orWhere('name->en', 'like', "%{$term}%")))
            ->when($pillar, fn ($q, $p) => $q->where('pillar', $p))
            ->orderBy('year_sort')->orderBy('slug')->paginate(25)->withQueryString()
            ->through(fn (Experiment $e) => [
                'id' => $e->id, 'slug' => $e->slug, 'name' => $e->t('name'), 'year_label' => $e->year_label, 'pillar' => $e->pillar,
                'theories_count' => $e->theories_count,
                'review_status' => $e->claims->first()?->review_status ?? Claim::REVIEW_STATUSES[0],
            ]);

        return Inertia::render('Admin/Experiments', [
            'experiments' => $experiments, 'filters' => ['cari' => $request->string('cari')->value(), 'pilar' => $pillar],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/ExperimentForm', ['experiment' => null, ...$this->options([])]);
    }

    public function store(ExperimentStoreRequest $request, ReviewService $review): RedirectResponse
    {
        $experiment = $review->saveExperiment(null, $request->validated(), $request->safe()->only(['review_status', 'source_id']), $request->user());

        return to_route('admin.eksperimen.edit', $experiment)->with('success', __('admin.experiment_saved'));
    }

    public function edit(Experiment $experiment, ReviewService $review): Response
    {
        $snapshot = $review->snapshot($experiment);

        return Inertia::render('Admin/ExperimentForm', ['experiment' => $snapshot, ...$this->options(array_column($snapshot['theories'], 'theory_id'))]);
    }

    public function update(ExperimentUpdateRequest $request, Experiment $experiment, ReviewService $review): RedirectResponse
    {
        $review->saveExperiment($experiment, $request->validated(), $request->safe()->only(['review_status', 'source_id']), $request->user());

        return back()->with('success', __('admin.experiment_saved'));
    }

    public function destroy(Request $request, Experiment $experiment, ReviewService $review): RedirectResponse
    {
        $review->deleteEntity($experiment, $request->user());

        return to_route('admin.eksperimen.index')->with('success', __('admin.experiment_deleted'));
    }

    /** Teori aktif + teori terhapus yang masih tertaut, agar tautan lama tetap terbaca di form. */
    private function options(array $linkedIds): array
    {
        $theories = Theory::withTrashed()->where(fn ($q) => $q->whereNull('deleted_at')->orWhereIn('id', $linkedIds))->orderBy('name->id')->get();

        return [
            'theoryOptions' => $theories->map(fn (Theory $t) => ['value' => $t->id, 'label' => $t->t('name'), 'deleted' => $t->trashed()])->all(),
            'sourceOptions' => $this->sourceOptions(),
        ];
    }

    private function sourceOptions(): array
    {
        return Source::orderBy('title')->get()->map(fn ($s) => ['value' => $s->id, 'label' => $s->title])->all();
    }
}
