<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProblemStoreRequest;
use App\Http\Requests\ProblemUpdateRequest;
use App\Models\Claim;
use App\Models\OpenProblem;
use App\Models\Source;
use App\Models\Theory;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Admin masalah terbuka (docs/08 F-11); setiap tulis lewat ReviewService (klaim + revisi). */
class ProblemController extends Controller
{
    public function index(Request $request): Response
    {
        $severity = $request->validate(['keparahan' => ['nullable', Rule::in(OpenProblem::SEVERITIES)]])['keparahan'] ?? null;
        $problems = OpenProblem::withCount('theories')->with(['claims' => fn ($q) => $q->where('field', Claim::WHOLE_ROW)->whereNull('locale')])
            ->when($request->string('cari')->trim()->value(), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('slug', 'like', "%{$term}%")->orWhere('name->id', 'like', "%{$term}%")->orWhere('name->en', 'like', "%{$term}%")))
            ->when($severity, fn ($q, $s) => $q->where('severity', $s))
            ->orderBy('slug')->paginate(25)->withQueryString()
            ->through(fn (OpenProblem $p) => [
                'id' => $p->id, 'slug' => $p->slug, 'name' => $p->t('name'), 'severity' => $p->severity, 'status' => $p->status,
                'theories_count' => $p->theories_count,
                'review_status' => $p->claims->first()?->review_status ?? Claim::REVIEW_STATUSES[0],
            ]);

        return Inertia::render('Admin/Problems', [
            'problems' => $problems, 'filters' => ['cari' => $request->string('cari')->value(), 'keparahan' => $severity],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/ProblemForm', ['problem' => null, ...$this->options([])]);
    }

    public function store(ProblemStoreRequest $request, ReviewService $review): RedirectResponse
    {
        $problem = $review->saveProblem(null, $request->validated(), $request->safe()->only(['review_status', 'source_id']), $request->user());

        return to_route('admin.masalah.edit', $problem)->with('success', __('admin.problem_saved'));
    }

    public function edit(OpenProblem $problem, ReviewService $review): Response
    {
        $snapshot = $review->snapshot($problem);

        return Inertia::render('Admin/ProblemForm', ['problem' => $snapshot, ...$this->options(array_column($snapshot['theories'], 'theory_id'))]);
    }

    public function update(ProblemUpdateRequest $request, OpenProblem $problem, ReviewService $review): RedirectResponse
    {
        $review->saveProblem($problem, $request->validated(), $request->safe()->only(['review_status', 'source_id']), $request->user());

        return back()->with('success', __('admin.problem_saved'));
    }

    public function destroy(Request $request, OpenProblem $problem, ReviewService $review): RedirectResponse
    {
        $review->deleteEntity($problem, $request->user());

        return to_route('admin.masalah.index')->with('success', __('admin.problem_deleted'));
    }

    /** Teori aktif + teori terhapus yang masih tertaut, agar tautan lama tetap terbaca di form. */
    private function options(array $linkedIds): array
    {
        $theories = Theory::withTrashed()->where(fn ($q) => $q->whereNull('deleted_at')->orWhereIn('id', $linkedIds))->orderBy('name->id')->get();

        return [
            'theoryOptions' => $theories->map(fn (Theory $t) => ['value' => $t->id, 'label' => $t->t('name'), 'deleted' => $t->trashed()])->all(),
            'sourceOptions' => Source::orderBy('title')->get()->map(fn ($s) => ['value' => $s->id, 'label' => $s->title])->all(),
        ];
    }
}
