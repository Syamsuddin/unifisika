<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TheoryStoreRequest;
use App\Http\Requests\TheoryUpdateRequest;
use App\Models\Branch;
use App\Models\Claim;
use App\Models\Media;
use App\Models\Person;
use App\Models\Source;
use App\Models\Theory;
use App\Models\Variable;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class TheoryController extends Controller
{
    public function index(Request $request): Response
    {
        $theories = Theory::with(['branch', 'claims' => fn ($q) => $q->where('field', Claim::WHOLE_ROW)->whereNull('locale')])
            ->when($request->string('cari')->trim()->value(), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('slug', 'like', "%{$term}%")->orWhere('name->id', 'like', "%{$term}%")->orWhere('name->en', 'like', "%{$term}%")))
            ->when($request->integer('rumpun'), fn ($q, $branch) => $q->where('branch_id', $branch))
            ->orderBy('name->id')->paginate(25)->withQueryString()
            ->through(fn (Theory $t) => [
                'id' => $t->id, 'slug' => $t->slug, 'name' => $t->t('name'), 'branch' => $t->branch->t('name'),
                'category' => $t->category, 'evidence_status' => $t->evidence_status, 'year_label' => $t->year_label,
                'review_status' => $t->claims->first()?->review_status ?? Claim::REVIEW_STATUSES[0],
            ]);

        return Inertia::render('Admin/Theories', [
            'theories' => $theories,
            'filters' => ['cari' => $request->string('cari')->value(), 'rumpun' => $request->integer('rumpun') ?: null],
            'branches' => $this->branchOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/TheoryForm', [...$this->options(), 'theory' => null, 'relations' => []]);
    }

    public function store(TheoryStoreRequest $request, ReviewService $review): RedirectResponse
    {
        $theory = $review->saveTheory(null, $request->validated(), $request->safe()->only(['review_status', 'source_id']), $request->user());

        return to_route('admin.teori.edit', $theory)->with('success', __('admin.theory_saved'));
    }

    public function edit(Theory $theory, ReviewService $review): Response
    {
        $relations = $theory->outgoingRelations()->with(['to' => fn ($q) => $q->withTrashed(), 'claims'])->get()->map(fn ($r) => [
            'id' => $r->id, 'type' => $r->type, 'basis' => $r->basis, 'label' => $r->label,
            'to' => ['id' => $r->to->id, 'slug' => $r->to->slug, 'name' => $r->to->t('name'), 'deleted' => $r->to->trashed()],
            'review_status' => $r->claims->firstWhere('field', Claim::WHOLE_ROW)?->review_status ?? Claim::REVIEW_STATUSES[0],
        ]);

        return Inertia::render('Admin/TheoryForm', [...$this->options(), 'theory' => $review->snapshot($theory), 'relations' => $relations]);
    }

    public function update(TheoryUpdateRequest $request, Theory $theory, ReviewService $review): RedirectResponse
    {
        $review->saveTheory($theory, $request->validated(), $request->safe()->only(['review_status', 'source_id']), $request->user());

        return back()->with('success', __('admin.theory_saved'));
    }

    public function destroy(Request $request, Theory $theory, ReviewService $review): RedirectResponse
    {
        $review->deleteTheory($theory, $request->user());

        return to_route('admin.teori.index')->with('success', __('admin.theory_deleted'));
    }

    /** Pilihan untuk select form: rumpun, teori tujuan relasi, variabel, tokoh, sumber, gambar. */
    private function options(): array
    {
        return [
            'branches' => $this->branchOptions(),
            'theoryOptions' => Theory::orderBy('name->id')->get()->map(fn ($t) => ['value' => $t->id, 'label' => $t->t('name')]),
            'variableOptions' => Variable::orderBy('slug')->get()->map(fn ($v) => ['value' => $v->id, 'label' => "{$v->symbol} · {$v->t('name')}"]),
            'personOptions' => Person::orderBy('name')->get()->map(fn ($p) => ['value' => $p->id, 'label' => $p->name]),
            'sourceOptions' => Source::orderBy('title')->get()->map(fn ($s) => ['value' => $s->id, 'label' => $s->title]),
            'mediaOptions' => $this->mediaOptions(),
        ];
    }

    /** Pilihan gambar membawa kredit lengkap agar pratinjau di form tetap menampilkan atribusi (docs/26). */
    private function mediaOptions(): array
    {
        return Media::latest('id')->get()->map(fn (Media $m) => [
            'value' => $m->id, 'label' => "#{$m->id} · {$m->attribution} · {$m->license}",
            'photo' => $m->only(['width', 'height', 'license', 'attribution', 'source_url']) + ['url' => Storage::disk('public')->url($m->path)],
        ])->all();
    }

    private function branchOptions(): array
    {
        return Branch::orderBy('sort_order')->get()->map(fn ($b) => ['value' => $b->id, 'label' => $b->t('name')])->all();
    }
}
