<?php

namespace App\Support\Llm;

use RuntimeException;

/**
 * Antarmuka model bahasa (docs/08 §Keputusan: penyedia bisa diganti tanpa mengubah Service). Driver dipilih
 * `LLM_DRIVER` (docs/10): `anthropic` (SDK resmi) atau `fake` (tes, docs/13). Hanya dipanggil dari Job dan
 * tanya graf (docs/08 §Integrasi). Keluaran selalu teks mentah; pemanggil wajib mem-parse dan memvalidasinya
 * terhadap skema (docs/21 §LLM) dan tidak pernah menampilkannya ke pengguna (docs/14).
 */
interface LlmClient
{
    /**
     * Satu permintaan tanpa riwayat. `$jsonSchema` (opsional) meminta keluaran berbentuk JSON menurut skema itu;
     * pemanggil tetap memvalidasi ulang.
     *
     * @param  array<string, mixed>|null  $jsonSchema
     * @return array{text: string, model: string, input_tokens: int|null, output_tokens: int|null}
     *
     * @throws RuntimeException pesan ringkas tanpa isi respons (`llm_api_error`, `llm_refusal`, `llm_truncated`, `llm_empty`)
     */
    public function complete(string $system, string $prompt, ?array $jsonSchema = null): array;

    /** Nama driver untuk `intake_batches.provider` dan log (docs/15). */
    public function driver(): string;

    /** Model yang dipakai untuk `intake_batches.model`. */
    public function model(): string;
}
