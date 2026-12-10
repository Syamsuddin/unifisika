<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProposalStoreRequest;
use App\Models\Branch;
use App\Models\Proposal;
use App\Models\Theory;
use App\Services\ProposalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Usulan saya + form usulan (F-17, docs/08 §Peta Rute: /akun/usulan). */
class ProposalController extends Controller
{
    public function index(Request $request): Response
    {
        $proposals = Proposal::where('user_id', $request->user()->id)
            ->tap(fn ($q) => self::searchName($q, $request))
            ->latest('id')->paginate(25)->withQueryString()
            ->through(fn (Proposal $p) => [
                'id' => $p->id,
                'action' => $p->action,
                'name' => self::payloadName($p),
                'status' => $p->status,
                'review_note' => $p->review_note,
                'created_at' => $p->created_at?->toIso8601String(),
                'reviewed_at' => $p->reviewed_at?->toIso8601String(),
            ]);

        return Inertia::render('Account/Proposals', ['proposals' => $proposals, 'filters' => ['cari' => $request->string('cari')->value()]]);
    }

    /** `?teori={slug}` membuka form koreksi berisi isi teori saat ini; tanpa itu form teori baru. */
    public function create(Request $request, ProposalService $service): Response
    {
        $slug = $request->query('teori');
        $theory = is_string($slug) ? Theory::with('branch:id,slug')->where('slug', $slug)->first() : null;

        return Inertia::render('Account/ProposalForm', [
            'theory' => $theory ? [...$service->currentRow($theory), 'display_name' => $theory->t('name')] : null,
            'branches' => Branch::orderBy('sort_order')->orderBy('id')->get()->map(fn (Branch $b) => ['slug' => $b->slug, 'name' => $b->t('name')]),
            'categories' => Theory::CATEGORIES,
            'pillars' => Theory::PILLARS,
            'evidenceStatuses' => Theory::EVIDENCE_STATUSES,
        ]);
    }

    public function store(ProposalStoreRequest $request, ProposalService $service): RedirectResponse
    {
        $data = $request->validated();
        $subject = $data['action'] === 'update' ? Theory::where('slug', $data['theory'])->first() : null;
        $service->submit($request->user(), $data['action'], $subject, $data['row'], $data['sources'] ?? []);

        return redirect()->route('proposals.index')->with('success', __('admin.proposal_submitted'));
    }

    /** Cari nama teori di payload (id dan en), parameter terikat (docs/21). */
    public static function searchName($query, Request $request): void
    {
        $term = addcslashes($request->string('cari')->trim()->value(), '%_\\');
        if ($term !== '') {
            // Nama entitas di payload satu baris (teori dari form; teori, eksperimen, masalah, variabel dari impor F-16).
            $query->where(function ($w) use ($term) {
                foreach (['theories', 'experiments', 'open_problems', 'variables'] as $table) {
                    $w->orWhere("payload->{$table}[0]->name->id", 'like', "%{$term}%")
                        ->orWhere("payload->{$table}[0]->name->en", 'like', "%{$term}%");
                }
            });
        }
    }

    /** Nama usulan menurut locale aktif (entitas: nama, jatuh ke `id`; relasi dan tautan: rujukan slug). */
    public static function payloadName(Proposal $proposal): string
    {
        return app(ProposalService::class)->label($proposal);
    }
}
