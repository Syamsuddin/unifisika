<?php

namespace App\Http\Controllers\Curation;

use App\Http\Controllers\Account\ProposalController;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewApproveRequest;
use App\Http\Requests\ReviewRejectRequest;
use App\Http\Requests\ReviewSourceStoreRequest;
use App\Models\Branch;
use App\Models\Claim;
use App\Models\Proposal;
use App\Models\Source;
use App\Models\Theory;
use App\Services\ProposalService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Antrean tinjauan (F-17, docs/08 §Peta Rute: /kurasi/tinjauan; kurator + admin). Usulan impor F-16 ikut antrean yang sama. */
class ReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $status = in_array($request->query('status'), Proposal::STATUSES, true) ? $request->query('status') : 'pending';
        $proposals = Proposal::with('user:id,name')->where('status', $status)
            ->tap(fn ($q) => ProposalController::searchName($q, $request))
            ->orderBy($status === 'pending' ? 'id' : 'reviewed_at', $status === 'pending' ? 'asc' : 'desc')
            ->paginate(25)->withQueryString()
            ->through(fn (Proposal $p) => [
                'id' => $p->id,
                'action' => $p->action,
                'kind' => $p->subject_type,
                'name' => ProposalController::payloadName($p),
                'proposer' => $p->user?->name,
                'own' => $p->user_id === $request->user()->id,
                'batch' => $p->batch_id !== null,
                'created_at' => $p->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Curation/Reviews', [
            'proposals' => $proposals,
            'status' => $status,
            'statuses' => Proposal::STATUSES,
            'counts' => Proposal::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'filters' => ['status' => $status, 'cari' => $request->string('cari')->value()],
        ]);
    }

    public function show(Request $request, Proposal $proposal, ProposalService $service): Response
    {
        $proposal->load(['user:id,name', 'reviewer:id,name']);
        try {
            $service->authorizeReviewer($proposal, $request->user());
            $canReview = $proposal->status === 'pending';
        } catch (AuthorizationException) {
            $canReview = false;
        }
        $subject = $proposal->subject_type === 'theory' ? $service->subject($proposal) : null;

        return Inertia::render('Curation/Review', [
            'proposal' => [
                'id' => $proposal->id,
                'action' => $proposal->action,
                'kind' => $proposal->subject_type,
                'name' => ProposalController::payloadName($proposal),
                'status' => $proposal->status,
                'proposer' => $proposal->user?->name,
                'own' => $proposal->user_id === $request->user()->id,
                'reviewer' => $proposal->reviewer?->name,
                'review_note' => $proposal->review_note,
                'source_refs' => $service->refsWithSources($proposal),
                'created_at' => $proposal->created_at?->toIso8601String(),
                'reviewed_at' => $proposal->reviewed_at?->toIso8601String(),
                'subject_slug' => $subject instanceof Theory && ! $subject->trashed() ? $subject->slug : null,
            ],
            'diff' => $service->diff($proposal),
            'canReview' => $canReview,
            'reviewStatuses' => Claim::REVIEW_STATUSES,
            'sources' => Source::orderBy('title')->get(['id', 'title', 'year']),
            'sourceKinds' => Source::KINDS,
            'branches' => Branch::get()->mapWithKeys(fn (Branch $b) => [$b->slug => $b->t('name')]),
        ]);
    }

    public function approve(ReviewApproveRequest $request, Proposal $proposal, ProposalService $service): RedirectResponse
    {
        $data = $request->validated();
        $service->approve($proposal, $request->user(), ['review_status' => $data['review_status'], 'source_id' => $data['source_id'] ?? null]);

        return redirect()->route('curation.reviews.index')->with('success', __('admin.proposal_approved'));
    }

    /** Jadikan sumber dari rujukan usulan (F-17, Mode Pembaruan 2026-12-13); kembali ke layar tinjauan. */
    public function storeSource(ReviewSourceStoreRequest $request, Proposal $proposal, ProposalService $service): RedirectResponse
    {
        $result = $service->sourceFromRef($proposal, $request->user(), $request->validated());

        return back()->with('success', __($result['created'] ? 'admin.source_from_ref_saved' : 'admin.source_from_ref_exists'));
    }

    public function reject(ReviewRejectRequest $request, Proposal $proposal, ProposalService $service): RedirectResponse
    {
        $service->reject($proposal, $request->user(), $request->validated('review_note'));

        return redirect()->route('curation.reviews.index')->with('success', __('admin.proposal_rejected'));
    }
}
