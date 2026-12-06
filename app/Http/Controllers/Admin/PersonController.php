<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PersonStoreRequest;
use App\Http\Requests\PersonUpdateRequest;
use App\Models\Claim;
use App\Models\Media;
use App\Models\Person;
use App\Models\Source;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PersonController extends Controller
{
    public function index(Request $request): Response
    {
        $people = Person::withCount('theories')->with(['claims' => fn ($q) => $q->where('field', Claim::WHOLE_ROW)->whereNull('locale')])
            ->when($request->string('cari')->trim()->value(), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('slug', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%")))
            ->orderBy('name')->paginate(25)->withQueryString()
            ->through(fn (Person $p) => [
                'id' => $p->id, 'slug' => $p->slug, 'name' => $p->name, 'born_year' => $p->born_year, 'died_year' => $p->died_year,
                'country' => $p->country, 'theories_count' => $p->theories_count,
                'review_status' => $p->claims->first()?->review_status ?? Claim::REVIEW_STATUSES[0],
            ]);

        return Inertia::render('Admin/People', ['people' => $people, 'filters' => ['cari' => $request->string('cari')->value()]]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/PersonForm', ['person' => null, 'sourceOptions' => $this->sourceOptions(), 'mediaOptions' => $this->mediaOptions()]);
    }

    public function store(PersonStoreRequest $request, ReviewService $review): RedirectResponse
    {
        $person = $review->savePerson(null, $request->validated(), $request->safe()->only(['review_status', 'source_id']), $request->user());

        return to_route('admin.tokoh.edit', $person)->with('success', __('admin.person_saved'));
    }

    public function edit(Person $person, ReviewService $review): Response
    {
        return Inertia::render('Admin/PersonForm', [
            'person' => $review->snapshot($person), 'sourceOptions' => $this->sourceOptions(), 'mediaOptions' => $this->mediaOptions(),
        ]);
    }

    public function update(PersonUpdateRequest $request, Person $person, ReviewService $review): RedirectResponse
    {
        $review->savePerson($person, $request->validated(), $request->safe()->only(['review_status', 'source_id']), $request->user());

        return back()->with('success', __('admin.person_saved'));
    }

    public function destroy(Request $request, Person $person, ReviewService $review): RedirectResponse
    {
        $review->deleteEntity($person, $request->user());

        return to_route('admin.tokoh.index')->with('success', __('admin.person_deleted'));
    }

    /** Pilihan foto membawa kredit lengkap agar pratinjau di form tetap menampilkan atribusi (docs/26). */
    private function mediaOptions(): array
    {
        return Media::latest('id')->get()->map(fn (Media $m) => [
            'value' => $m->id, 'label' => "#{$m->id} · {$m->attribution} · {$m->license}",
            'photo' => $m->only(['width', 'height', 'license', 'attribution', 'source_url']) + ['url' => Storage::disk('public')->url($m->path)],
        ])->all();
    }

    private function sourceOptions(): array
    {
        return Source::orderBy('title')->get()->map(fn ($s) => ['value' => $s->id, 'label' => $s->title])->all();
    }
}
