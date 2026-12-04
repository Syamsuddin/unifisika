<?php

namespace App\Observers;

use App\Services\GraphService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Database\Eloquent\Model;

/**
 * Membuang cache `graf:{locale}` setiap ada tulis ke entitas graf (docs/08). Dijalankan setelah
 * commit agar tulis pivot di transaksi yang sama (mis. seed import) sudah terlihat saat graf dibangun ulang.
 */
class GraphCacheObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(private GraphService $graph) {}

    public function saved(Model $model): void
    {
        $this->graph->flush();
    }

    public function deleted(Model $model): void
    {
        $this->graph->flush();
    }

    public function restored(Model $model): void
    {
        $this->graph->flush();
    }

    public function forceDeleted(Model $model): void
    {
        $this->graph->flush();
    }
}
