<?php

namespace App\Console\Commands;

use App\Services\IntakeService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('unifisika:export {path : Berkas tujuan (format unifisika.import.v1)}')]
#[Description('Ekspor isi graf ke berkas JSON unifisika.import.v1 (sama dengan unduhan /admin/ekspor).')]
class ExportCommand extends Command
{
    public function handle(IntakeService $intake): int
    {
        $path = $this->argument('path');
        $path = str_starts_with($path, '/') ? $path : base_path($path);
        if (! is_dir(dirname($path))) {
            $this->error('Folder tujuan tidak ada: '.dirname($path));

            return self::FAILURE;
        }

        $payload = $intake->export();
        file_put_contents($path, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        $this->table(['Tabel', 'Baris'], collect($payload)->except('schema')->map(fn (array $rows, string $t) => [$t, count($rows)])->values()->all());
        $this->info("Ekspor ditulis ke {$path}.");

        return self::SUCCESS;
    }
}
