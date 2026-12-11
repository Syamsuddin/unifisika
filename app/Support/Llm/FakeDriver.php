<?php

namespace App\Support\Llm;

use Closure;
use RuntimeException;

/**
 * Driver tanpa jaringan untuk tes dan pengembangan lokal (`LLM_DRIVER=fake`, docs/13). Tanpa respons yang
 * dipasang, ia membalas permintaan batch draf (prompt JSON berisi `table`, `branch`, `count`, `fields`) dengan
 * baris placeholder "Draf uji N" yang hanya mengisi kolom wajib — bukan isi fisika (docs/20). Untuk batch rezim
 * (`table=regimes`) ia membalas satu baris bernilai nol per teori sasaran di `theories`, paling banyak `count`.
 * Tes memasang respons lain lewat `respondWith()`: string mentah, Closure(system, prompt), atau Throwable.
 */
class FakeDriver implements LlmClient
{
    private static string|Closure|\Throwable|null $response = null;

    /** @var list<array{system: string, prompt: string, schema: array<string, mixed>|null}> */
    public static array $calls = [];

    public static function respondWith(string|Closure|\Throwable|null $response): void
    {
        self::$response = $response;
    }

    public static function reset(): void
    {
        self::$response = null;
        self::$calls = [];
    }

    public function complete(string $system, string $prompt, ?array $jsonSchema = null): array
    {
        self::$calls[] = ['system' => $system, 'prompt' => $prompt, 'schema' => $jsonSchema];

        $response = self::$response;
        if ($response instanceof \Throwable) {
            throw $response;
        }
        $text = match (true) {
            $response instanceof Closure => (string) $response($system, $prompt),
            is_string($response) => $response,
            default => $this->placeholderDrafts($prompt),
        };

        return ['text' => $text, 'model' => $this->model(), 'input_tokens' => null, 'output_tokens' => null];
    }

    public function driver(): string
    {
        return 'fake';
    }

    public function model(): string
    {
        return 'fake';
    }

    private function placeholderDrafts(string $prompt): string
    {
        $request = json_decode($prompt, true);
        if (! is_array($request) || ! isset($request['table'], $request['fields'], $request['schema'])) {
            throw new RuntimeException('llm_empty');
        }

        $targets = array_column($request['theories'] ?? [], 'slug');
        $count = (int) ($request['count'] ?? 1);
        if ($request['table'] === 'regimes') {
            // Kunci rezim (teori, sumbu, teruji) harus unik: satu baris per teori sasaran.
            $count = min($count, count($targets));
        }

        $rows = [];
        for ($n = 1; $n <= $count; $n++) {
            $row = [];
            foreach ($request['fields'] as $field => $spec) {
                if (! ($spec['required'] ?? false)) {
                    continue;
                }
                $row[$field] = match ($spec['type']) {
                    'slug' => "draf-uji-{$n}",
                    'tr' => ['id' => "Draf uji {$n}", 'en' => "Test draft {$n}"],
                    'enum' => $spec['values'][0],
                    'ref' => ($spec['ref'] ?? null) === 'theories' ? $targets[$n - 1] : ($request['branch'] ?? null),
                    'int', 'num' => 0,
                    'bool' => false,
                    default => "draf-uji-{$n}",
                };
            }
            $rows[] = $row;
        }

        return json_encode(['schema' => $request['schema'], $request['table'] => $rows], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
