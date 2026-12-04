<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\VariableStoreRequest;
use App\Http\Requests\VariableUpdateRequest;
use App\Models\Claim;
use App\Models\Source;
use App\Models\Variable;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class VariableController extends Controller
{
    public function index(Request $request): Response
    {
        $kind = $request->validate(['jenis' => ['nullable', Rule::in(Variable::KINDS)]])['jenis'] ?? null;
        $variables = Variable::withCount('theories')->with(['claims' => fn ($q) => $q->where('field', Claim::WHOLE_ROW)->whereNull('locale')])
            ->when($request->string('cari')->trim()->value(), fn ($q, $term) => $q->where(fn ($w) => $w->where('slug', 'like', "%{$term}%")
                ->orWhere('symbol', 'like', "%{$term}%")->orWhere('name->id', 'like', "%{$term}%")->orWhere('name->en', 'like', "%{$term}%")))
            ->when($kind, fn ($q, $k) => $q->where('kind', $k))
            ->orderBy('slug')->paginate(25)->withQueryString()
            ->through(fn (Variable $v) => [
                'id' => $v->id, 'slug' => $v->slug, 'symbol' => $v->symbol, 'name' => $v->t('name'), 'kind' => $v->kind,
                'unit' => $v->unit, 'is_generic' => $v->is_generic, 'theories_count' => $v->theories_count,
                'review_status' => $v->claims->first()?->review_status ?? Claim::REVIEW_STATUSES[0],
            ]);

        return Inertia::render('Admin/Variables', [
            'variables' => $variables, 'filters' => ['cari' => $request->string('cari')->value(), 'jenis' => $kind],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/VariableForm', ['variable' => null, 'sourceOptions' => $this->sourceOptions()]);
    }

    public function store(VariableStoreRequest $request, ReviewService $review): RedirectResponse
    {
        $variable = $review->saveVariable(null, $request->validated(), $request->safe()->only(['review_status', 'source_id']), $request->user());

        return to_route('admin.variabel.edit', $variable)->with('success', __('admin.variable_saved'));
    }

    public function edit(Variable $variable, ReviewService $review): Response
    {
        return Inertia::render('Admin/VariableForm', [
            'variable' => $review->snapshot($variable), 'sourceOptions' => $this->sourceOptions(),
        ]);
    }

    public function update(VariableUpdateRequest $request, Variable $variable, ReviewService $review): RedirectResponse
    {
        $review->saveVariable($variable, $request->validated(), $request->safe()->only(['review_status', 'source_id']), $request->user());

        return back()->with('success', __('admin.variable_saved'));
    }

    public function destroy(Request $request, Variable $variable, ReviewService $review): RedirectResponse
    {
        $review->deleteEntity($variable, $request->user());

        return to_route('admin.variabel.index')->with('success', __('admin.variable_deleted'));
    }

    private function sourceOptions(): array
    {
        return Source::orderBy('title')->get()->map(fn ($s) => ['value' => $s->id, 'label' => $s->title])->all();
    }
}
