<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AiBatchStoreRequest;
use App\Models\Branch;
use App\Models\IntakeBatch;
use App\Services\IntakeService;
use App\Support\Llm\LlmClient;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Pengisian AI (F-15, docs/08 §Peta Rute: /admin/ai, /admin/ai/{id}; admin). Satu halaman: jalankan, riwayat, status. */
class AiBatchController extends Controller
{
    public function index(): Response
    {
        return $this->page(null);
    }

    public function store(AiBatchStoreRequest $request, IntakeService $intake, LlmClient $llm): RedirectResponse
    {
        $batch = $intake->startAiBatch($request->validated(), $request->user(), $llm);

        return to_route('admin.ai.show', $batch)->with('success', __('admin.ai_started', ['id' => $batch->id]));
    }

    public function show(IntakeBatch $batch): Response
    {
        abort_unless($batch->type === 'ai', 404);

        return $this->page($batch);
    }

    private function page(?IntakeBatch $selected): Response
    {
        $batches = IntakeBatch::with('user:id,name')->where('type', 'ai')->latest('id')->limit(20)
            ->withCount(['proposals', 'proposals as pending_count' => fn ($q) => $q->where('status', 'pending')])
            ->get();
        if ($selected !== null && ! $batches->contains('id', $selected->id)) {
            $selected->load('user:id,name')->loadCount(['proposals', 'proposals as pending_count' => fn ($q) => $q->where('status', 'pending')]);
        }
        $detail = $selected === null ? null : ($batches->firstWhere('id', $selected->id) ?? $selected);

        return Inertia::render('Admin/AiBatches', [
            'batches' => $batches->map(fn (IntakeBatch $b) => $this->row($b)),
            'batch' => $detail === null ? null : $this->row($detail) + ['stats' => $detail->stats, 'error' => $detail->error],
            'branches' => Branch::orderBy('sort_order')->get(['slug', 'name'])->map(fn (Branch $b) => ['slug' => $b->slug, 'name' => $b->t('name')]),
            'tables' => IntakeService::AI_TABLES,
            'maxCount' => IntakeService::AI_MAX_COUNT,
        ]);
    }

    private function row(IntakeBatch $b): array
    {
        return [
            'id' => $b->id,
            'status' => $b->status,
            'scope' => $b->scope,
            'provider' => $b->provider,
            'model' => $b->model,
            'user' => $b->user?->name,
            'proposals' => $b->proposals_count,
            'pending' => $b->pending_count,
            'created_at' => $b->created_at?->toIso8601String(),
            'updated_at' => $b->updated_at?->toIso8601String(),
        ];
    }
}
