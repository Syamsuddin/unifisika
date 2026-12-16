<script setup>
import { useI18n } from 'vue-i18n';

// Gambar teori + kredit (docs/07 theories.image_media_id, docs/26 TheoryFigure). Seperti PersonAvatar, gambar
// tidak pernah tampil tanpa atribusi, lisensi, dan tautan sumber; data dari GraphService::photo().
defineProps({
    name: { type: String, required: true },
    image: { type: Object, required: true }, // { url, license, attribution, source_url, width, height }
    size: { type: String, default: 'lg', validator: (v) => ['sm', 'lg'].includes(v) },
});

const { t } = useI18n();
</script>

<template>
    <figure class="figure" :class="`figure--${size}`">
        <a :href="image.url" class="figure__frame" target="_blank" rel="noopener noreferrer" :aria-label="t('theory.image_open', { name })">
            <img
                class="figure__img"
                :src="image.url"
                :alt="t('theory.image_alt', { name })"
                :width="image.width ?? undefined"
                :height="image.height ?? undefined"
                loading="lazy"
            />
        </a>
        <figcaption class="figure__credit">
            <span>{{ image.attribution }}</span>
            <span>· {{ image.license }}</span>
            <a :href="image.source_url" class="figure__source" target="_blank" rel="noopener noreferrer">{{ t('person.photo_source') }}</a>
        </figcaption>
    </figure>
</template>

<style scoped>
.figure {
    display: grid;
    justify-items: center;
    gap: var(--sp-1);
    margin: 0;
    min-width: 0;
}
.figure__frame {
    display: grid;
    place-items: center;
    width: 100%;
    padding: var(--sp-2);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.figure__frame:focus-visible {
    outline: var(--focus-ring);
}
.figure__img {
    display: block;
    max-width: 100%;
    height: auto;
    object-fit: contain;
    border-radius: var(--node-r);
}
.figure--lg .figure__img {
    max-height: calc(var(--node-h) * 6);
}
.figure--sm .figure__img {
    max-height: calc(var(--node-h) * 2);
}
.figure__credit {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: var(--sp-1);
    color: var(--mut);
    font-size: var(--fs-1);
    line-height: var(--lh-title);
    text-align: center;
}
.figure__source {
    color: var(--acc);
}
.figure__source:focus-visible {
    outline: var(--focus-ring);
}
</style>
