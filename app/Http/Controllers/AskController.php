<?php

namespace App\Http\Controllers;

use App\Http\Requests\AskRequest;
use App\Services\GraphQueryService;
use App\Support\Llm\LlmClient;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/** Tanya graf (F-18, docs/06 P3): halaman dan satu aksi baca; logika di GraphQueryService. */
class AskController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Analysis/Ask', ['maxLength' => AskRequest::MAX_LENGTH]);
    }

    /**
     * Pertanyaan → intent terdaftar → hasil (id simpul/tepi graf). Intent `unknown` atau hasil kosong dikirim apa
     * adanya (`found: false`) agar klien menampilkan pesan baku; LLM gagal → 503 (docs/14).
     */
    public function ask(AskRequest $request, GraphQueryService $query, LlmClient $llm): JsonResponse
    {
        try {
            $answer = $query->ask($request->validated('pertanyaan'), app()->getLocale(), $llm);
        } catch (RuntimeException $e) {
            if ($e->getMessage() !== 'llm_unavailable') {
                throw $e;
            }

            return response()->json(['error' => 'unavailable'], 503);
        }

        return response()->json([...$answer, 'args' => (object) $answer['args']]);
    }
}
