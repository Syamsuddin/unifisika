<?php

namespace App\Support;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Cast kolom dwibahasa `json {id,en}` (docs/07): kunci `id` wajib terisi, `en` boleh kosong,
 * kunci lain ditolak.
 *
 * @implements CastsAttributes<array{id: string, en: ?string}|null, array<string, mixed>|null>
 */
class Translatable implements CastsAttributes
{
    public const KEYS = ['id', 'en'];

    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null) {
            return null;
        }

        $decoded = is_array($value) ? $value : json_decode($value, true, 512, JSON_THROW_ON_ERROR);

        return ['id' => $decoded['id'] ?? '', 'en' => $decoded['en'] ?? null];
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return json_encode(self::normalize($value, $key), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * @return array{id: string, en: ?string}
     */
    public static function normalize(mixed $value, string $key = 'value'): array
    {
        if (! is_array($value)) {
            throw new InvalidArgumentException("Kolom dwibahasa '{$key}' harus berupa objek {id, en}.");
        }

        $foreign = array_diff(array_keys($value), self::KEYS);
        if ($foreign !== []) {
            throw new InvalidArgumentException("Kolom dwibahasa '{$key}' memuat kunci tak dikenal: ".implode(', ', $foreign).'.');
        }

        $id = $value['id'] ?? null;
        if (! is_string($id) || trim($id) === '') {
            throw new InvalidArgumentException("Kolom dwibahasa '{$key}' wajib memiliki teks 'id'.");
        }

        $en = $value['en'] ?? null;
        if ($en !== null && ! is_string($en)) {
            throw new InvalidArgumentException("Kolom dwibahasa '{$key}': 'en' harus teks atau kosong.");
        }

        return ['id' => $id, 'en' => ($en === null || trim($en) === '') ? null : $en];
    }
}
