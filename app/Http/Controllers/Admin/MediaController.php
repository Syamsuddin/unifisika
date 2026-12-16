<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MediaStoreRequest;
use App\Models\Media;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class MediaController extends Controller
{
    public function index(Request $request): Response
    {
        $media = Media::withCount(['people', 'theories' => fn ($q) => $q->withTrashed()])
            ->when($request->string('cari')->trim()->value(), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('attribution', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhere('license', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->latest('id')->paginate(25)->withQueryString()
            ->through(fn (Media $m) => $m->only(['id', 'mime', 'width', 'height', 'license', 'attribution', 'source_url']) + [
                'url' => Storage::disk('public')->url($m->path), 'people_count' => $m->people_count, 'theories_count' => $m->theories_count,
            ]);

        return Inertia::render('Admin/Media', ['media' => $media, 'filters' => ['cari' => $request->string('cari')->value()]]);
    }

    public function store(MediaStoreRequest $request, ReviewService $review): RedirectResponse
    {
        $review->storeMedia($request->file('file'), $request->safe()->only(['license', 'attribution', 'source_url']), $request->user());

        return to_route('admin.media.index')->with('success', __('admin.media_saved'));
    }

    public function destroy(Request $request, Media $media, ReviewService $review): RedirectResponse
    {
        $affected = $review->deleteMedia($media, $request->user());

        return back()->with('success', trans_choice('admin.media_deleted', $affected, ['n' => $affected]));
    }
}
