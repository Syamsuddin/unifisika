<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SourceStoreRequest;
use App\Http\Requests\SourceUpdateRequest;
use App\Models\Source;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Admin › Sumber (F-21; docs/08 /admin/sumber): daftar + dialog tambah/ubah. Tulis lewat ReviewService. */
class SourceController extends Controller
{
    public function index(Request $request): Response
    {
        $term = addcslashes($request->string('cari')->trim()->value(), '%_\\');
        $sources = Source::withCount('claims')
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$term}%")->orWhere('authors', 'like', "%{$term}%")->orWhere('url', 'like', "%{$term}%")))
            ->orderBy('title')->paginate(25)->withQueryString()
            ->through(fn (Source $s) => $s->only(['id', 'title', 'authors', 'year', 'url', 'kind']) + ['claims_count' => $s->claims_count]);

        return Inertia::render('Admin/Sources', [
            'sources' => $sources,
            'kinds' => Source::KINDS,
            'filters' => ['cari' => $request->string('cari')->value()],
        ]);
    }

    public function store(SourceStoreRequest $request, ReviewService $review): RedirectResponse
    {
        $review->saveSource(null, $request->validated());

        return back()->with('success', __('admin.source_saved'));
    }

    public function update(SourceUpdateRequest $request, Source $source, ReviewService $review): RedirectResponse
    {
        $review->saveSource($source, $request->validated());

        return back()->with('success', __('admin.source_saved'));
    }

    public function destroy(Source $source, ReviewService $review): RedirectResponse
    {
        $review->deleteSource($source);

        return back()->with('success', __('admin.source_deleted'));
    }
}
