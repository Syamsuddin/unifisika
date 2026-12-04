<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RelationStoreRequest;
use App\Models\Relation;
use App\Models\Theory;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RelationController extends Controller
{
    public function store(RelationStoreRequest $request, Theory $theory, ReviewService $review): RedirectResponse
    {
        $data = $request->safe()->only(['to_theory_id', 'type', 'label', 'basis']);
        $review->addRelation($theory, $data, $request->safe()->only(['review_status', 'source_id']), $request->user());

        return back()->with('success', __('admin.relation_added'));
    }

    public function destroy(Request $request, Relation $relation, ReviewService $review): RedirectResponse
    {
        $review->deleteRelation($relation, $request->user());

        return back()->with('success', __('admin.relation_deleted'));
    }
}
