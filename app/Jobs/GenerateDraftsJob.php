<?php

namespace App\Jobs;

use App\Models\IntakeBatch;
use App\Services\IntakeService;
use App\Support\Llm\LlmClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Batch draf AI (F-15, docs/06 P2): satu panggilan LlmClient → validasi → usulan `pending`. Tidak diulang
 * otomatis (docs/14: `--tries=1`; admin menjalankan ulang batch).
 */
class GenerateDraftsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public int $batchId) {}

    public function handle(IntakeService $intake, LlmClient $llm): void
    {
        $batch = IntakeBatch::find($this->batchId);
        if ($batch !== null) {
            $intake->runAiBatch($batch, $llm);
        }
    }

    /** Job mati di luar runAiBatch (timeout worker, galat tak tertangkap) → batch tidak tertahan di running. */
    public function failed(?Throwable $e): void
    {
        $batch = IntakeBatch::whereKey($this->batchId)->whereIn('status', ['queued', 'running'])->first();
        if ($batch !== null) {
            app(IntakeService::class)->failAiBatch($batch, 'job_failed', [], ['exception' => $e ? get_class($e) : null]);
        }
    }
}
