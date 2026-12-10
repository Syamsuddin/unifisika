<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportConfirmRequest;
use App\Http\Requests\ImportPreviewRequest;
use App\Models\IntakeBatch;
use App\Services\IntakeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Impor / Ekspor JSON (F-16, docs/08 §Peta Rute: /admin/impor, /admin/ekspor; admin). */
class ImportController extends Controller
{
    public function index(): Response
    {
        $batches = IntakeBatch::with('user:id,name')->where('type', 'json')->latest('id')->limit(10)
            ->withCount(['proposals', 'proposals as pending_count' => fn ($q) => $q->where('status', 'pending')])
            ->get()
            ->map(fn (IntakeBatch $b) => [
                'id' => $b->id,
                'file' => $b->scope['file'] ?? null,
                'user' => $b->user?->name,
                'proposals' => $b->proposals_count,
                'pending' => $b->pending_count,
                'created_at' => $b->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Admin/Import', ['batches' => $batches]);
    }

    /** Pratinjau: galat per baris + rencana per baris; tidak menulis apa pun (docs/23 F-16 butir 1). */
    public function preview(ImportPreviewRequest $request, IntakeService $intake): JsonResponse
    {
        return response()->json($intake->preview($request->payload()));
    }

    public function confirm(ImportConfirmRequest $request, IntakeService $intake): RedirectResponse
    {
        $batch = $intake->confirm($request->payload(), $request->user(), $request->file('file')->getClientOriginalName());
        $n = $batch->proposals()->count();

        return to_route('admin.import.index')->with('success', trans_choice('admin.import_confirmed', $n, ['n' => $n]));
    }

    public function export(IntakeService $intake): StreamedResponse
    {
        $json = json_encode($intake->export(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

        return response()->streamDownload(fn () => print ($json), 'unifisika-'.now()->format('Ymd-His').'.json', [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}
