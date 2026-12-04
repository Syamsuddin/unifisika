<?php

namespace App\Console\Commands;

use App\Services\IntakeService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use JsonException;
use RuntimeException;

#[Signature('unifisika:seed-import {path : Berkas JSON berformat unifisika.import.v1}')]
#[Description('Muat isi awal graf ke basis data kosong (klaim origin=ai, unverified). Menolak bila graf tidak kosong.')]
class SeedImportCommand extends Command
{
    public function handle(IntakeService $intake): int
    {
        $path = $this->argument('path');
        $path = str_starts_with($path, '/') ? $path : base_path($path);

        if (! is_file($path)) {
            $this->error("Berkas tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        try {
            $payload = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $result = $intake->seedImport($payload);
        } catch (JsonException $e) {
            $this->error('JSON tidak sah: '.$e->getMessage());

            return self::FAILURE;
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($result['errors'] !== []) {
            $this->error('Payload ditolak; tidak ada yang ditulis. Galat ('.count($result['errors']).'):');
            foreach ($result['errors'] as $error) {
                $this->line("  - {$error}");
            }

            return self::FAILURE;
        }

        $this->table(['Tabel', 'Baris'], collect($result['counts'])->map(fn (int $n, string $t) => [$t, $n])->values()->all());
        $this->info('Isi awal dimuat. Semua klaim berstatus unverified.');

        return self::SUCCESS;
    }
}
