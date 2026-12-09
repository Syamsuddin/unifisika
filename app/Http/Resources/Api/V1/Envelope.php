<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\JsonResponse;

/**
 * Amplop respons API baca v1 (docs/08 §API baca v1, docs/14): sukses `{data, meta}`, daftar menambah
 * `meta.page`, `meta.per_page`, `meta.total`; galat `{error: {code, message}}`. Respons sukses boleh
 * di-cache publik 5 menit; respons galat tidak.
 */
final class Envelope
{
    public const VERSION = 'v1';

    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

    public static function item(array $data, string $locale): JsonResponse
    {
        return self::success(['data' => $data, 'meta' => self::meta($locale)]);
    }

    /** Daftar dipotong per halaman di sini; `$items` sudah tersaring dan berurutan. */
    public static function list(array $items, int $page, int $perPage, string $locale): JsonResponse
    {
        return self::success([
            'data' => array_values(array_slice($items, ($page - 1) * $perPage, $perPage)),
            'meta' => [
                ...self::meta($locale),
                'page' => $page,
                'per_page' => $perPage,
                'total' => count($items),
            ],
        ]);
    }

    public static function error(string $code, string $message, int $status, array $extra = [], array $headers = []): JsonResponse
    {
        return new JsonResponse(
            ['error' => ['code' => $code, 'message' => $message, ...$extra]],
            $status,
            [...$headers, 'Cache-Control' => 'no-store'],
            self::JSON_FLAGS,
        );
    }

    private static function success(array $body): JsonResponse
    {
        return new JsonResponse($body, 200, ['Cache-Control' => 'public, max-age=300'], self::JSON_FLAGS);
    }

    private static function meta(string $locale): array
    {
        return [
            'api_version' => self::VERSION,
            'locale' => $locale,
            'generated_at' => now()->toIso8601String(),
            'license' => filled(config('app.data_license')) ? config('app.data_license') : null,
        ];
    }
}
