<?php

namespace App\Support;

use Illuminate\Support\Facades\App;

/**
 * Akses tampil kolom dwibahasa: `t()` mengembalikan teks pada locale aktif dan jatuh ke `id`
 * bila `en` kosong; `translation()` menyertakan tanda `fallback` untuk lencana
 * "belum diterjemahkan" (docs/23 F-20).
 */
trait HasTranslations
{
    public function t(string $attribute, ?string $locale = null): string
    {
        return $this->translation($attribute, $locale)['text'];
    }

    /**
     * @return array{text: string, fallback: bool}
     */
    public function translation(string $attribute, ?string $locale = null): array
    {
        $value = $this->getAttribute($attribute) ?? ['id' => '', 'en' => null];
        $locale ??= App::getLocale();

        if ($locale !== 'id' && filled($value[$locale] ?? null)) {
            return ['text' => $value[$locale], 'fallback' => false];
        }

        return ['text' => $value['id'], 'fallback' => $locale !== 'id'];
    }
}
