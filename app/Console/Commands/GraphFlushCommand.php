<?php

namespace App\Console\Commands;

use App\Services\GraphService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('unifisika:graph-flush')]
#[Description('Buang cache graf (graf:id, graf:en); /graf.json dibangun ulang pada permintaan berikutnya.')]
class GraphFlushCommand extends Command
{
    public function handle(GraphService $graph): int
    {
        $graph->flush();
        $this->info('Cache graf dibuang.');

        return self::SUCCESS;
    }
}
