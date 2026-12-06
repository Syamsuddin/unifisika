<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

// Foto tokoh + atribusi, atau inisial (docs/26 PersonAvatar). Foto tidak pernah tampil tanpa
// atribusi, lisensi, dan tautan sumber (docs/26 §Larangan); data dari GraphService::photo().
const props = defineProps({
    name: { type: String, required: true },
    photo: { type: Object, default: null }, // { url, license, attribution, source_url, width, height }
    size: { type: String, default: 'sm', validator: (v) => ['sm', 'lg'].includes(v) },
});

const { t } = useI18n();

const initials = computed(() => {
    const words = props.name.trim().split(/\s+/).filter(Boolean);
    const picked = words.length > 1 ? [words[0], words[words.length - 1]] : words;
    return picked.map((w) => w.charAt(0).toLocaleUpperCase()).join('');
});
</script>

<template>
    <figure class="avatar" :class="`avatar--${size}`">
        <img
            v-if="photo"
            class="avatar__img"
            :src="photo.url"
            :alt="t('person.photo_alt', { name })"
            :width="photo.width ?? undefined"
            :height="photo.height ?? undefined"
            loading="lazy"
        />
        <span v-else class="avatar__initials" role="img" :aria-label="t('person.initials_label', { name })">{{ initials }}</span>
        <span v-if="$slots.default" class="avatar__label"><slot /></span>
        <figcaption v-if="photo" class="avatar__credit">
            <span>{{ photo.attribution }}</span>
            <span>· {{ photo.license }}</span>
            <a :href="photo.source_url" class="avatar__source" target="_blank" rel="noopener noreferrer">{{ t('person.photo_source') }}</a>
        </figcaption>
    </figure>
</template>

<style scoped>
/* sm: gambar di kiri, label (slot) dan kredit di kanan; lg: gambar lalu kredit di bawahnya. */
.avatar {
    display: grid;
    justify-items: start;
    gap: var(--sp-1);
    margin: 0;
    min-width: 0;
}
.avatar--sm {
    grid-template-columns: var(--avatar-size) minmax(0, 1fr);
    grid-template-areas:
        'pic label'
        'pic credit';
    align-items: center;
    column-gap: var(--sp-3);
}
.avatar--sm .avatar__img,
.avatar--sm .avatar__initials {
    grid-area: pic;
    align-self: start;
}
.avatar--sm .avatar__label {
    grid-area: label;
}
.avatar--sm .avatar__credit {
    grid-area: credit;
}
.avatar__label {
    min-width: 0;
}
.avatar__img,
.avatar__initials {
    width: var(--avatar-size);
    height: var(--avatar-size);
    border: var(--bw);
    border-radius: var(--r-pill);
}
.avatar__img {
    object-fit: cover;
    background: var(--line);
}
.avatar__initials {
    display: grid;
    place-items: center;
    background: var(--card);
    color: var(--acc);
    font-family: var(--font-title);
    font-weight: var(--fw-title);
    line-height: var(--lh-title);
}
.avatar--sm {
    --avatar-size: var(--hit);
}
.avatar--sm .avatar__initials {
    font-size: var(--fs-2);
}
.avatar--lg {
    --avatar-size: calc(var(--node-h) * 3);
}
.avatar--lg .avatar__initials {
    font-size: var(--fs-6);
}
.avatar__credit {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-1);
    max-width: var(--node-w);
    color: var(--mut);
    font-size: var(--fs-1);
    line-height: var(--lh-title);
}
.avatar--lg .avatar__credit {
    max-width: calc(var(--node-h) * 3);
}
.avatar__source {
    color: var(--acc);
}
.avatar__source:focus-visible {
    outline: var(--focus-ring);
}
</style>
