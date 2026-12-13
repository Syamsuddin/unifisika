<script setup>
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { SUPPORTED_LOCALES } from '../i18n';

const page = usePage();
const { t } = useI18n();
const current = computed(() => page.props.locale);

function choose(locale) {
    if (locale !== current.value) {
        router.post('/bahasa', { locale }, { preserveScroll: true, preserveState: true });
    }
}
</script>

<template>
    <div class="locale" role="group" :aria-label="t('locale.label')">
        <button
            v-for="locale in SUPPORTED_LOCALES"
            :key="locale"
            type="button"
            class="locale__option"
            :class="{ 'locale__option--active': locale === current }"
            :aria-pressed="locale === current"
            :aria-label="t(`locale.${locale}_full`)"
            :lang="locale"
            @click="choose(locale)"
        >
            {{ t(`locale.${locale}`) }}
        </button>
    </div>
</template>

<style scoped>
/* Pengalih bahasa di atas bar arang (docs/26 §Gaya Jenkins). */
.locale {
    display: inline-flex;
    border: var(--bw-size) solid color-mix(in srgb, var(--nav-ink) 45%, var(--nav-bg));
    border-radius: var(--r-pill);
}
.locale__option {
    min-width: var(--hit);
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: 0;
    border-radius: var(--r-pill);
    background: transparent;
    color: var(--nav-ink);
    font: inherit;
    font-size: var(--fs-1);
    font-weight: var(--fw-semibold);
    cursor: pointer;
    transition: color var(--t-hover);
}
.locale__option:hover {
    color: var(--nav-ink-strong);
}
/* Bahasa aktif: teks putih + garis bawah --line-strong (pembeda non-warna). */
.locale__option--active {
    color: var(--nav-ink-strong);
    text-decoration-line: underline;
    text-decoration-thickness: var(--line-strong);
    text-underline-offset: var(--link-offset);
}
</style>
