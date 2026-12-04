<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { applyLocale } from '../i18n';
import LocaleSwitch from './LocaleSwitch.vue';
import Toast from './Toast.vue';

const page = usePage();
const { t, locale } = useI18n();
const user = computed(() => page.props.auth?.user);

// Sumber kebenaran locale adalah server (sesi / users.locale); klien hanya mengikuti props halaman.
watch(
    () => page.props.locale,
    (value) => applyLocale(locale, value),
    { immediate: true },
);

const toast = ref(null);
watch(
    () => page.props.flash?.success,
    (message) => {
        toast.value = message ? { kind: 'success', message } : null;
    },
    { immediate: true },
);

function logout() {
    router.post('/keluar');
}
</script>

<template>
    <div class="shell">
        <header class="topbar">
            <span class="topbar__brand">{{ t('app.name') }}</span>
            <nav class="topbar__nav" :aria-label="t('nav.main')">
                <LocaleSwitch />
                <template v-if="user">
                    <Link href="/akun/profil" class="topbar__link">{{ t('nav.profile') }}</Link>
                    <button type="button" class="topbar__link topbar__button" @click="logout">{{ t('nav.logout') }}</button>
                </template>
                <template v-else>
                    <Link href="/masuk" class="topbar__link">{{ t('nav.login') }}</Link>
                    <Link href="/daftar" class="topbar__link">{{ t('nav.register') }}</Link>
                </template>
            </nav>
        </header>
        <main class="shell__main">
            <slot />
        </main>
        <Toast v-if="toast" :kind="toast.kind" :message="toast.message" @close="toast = null" />
    </div>
</template>

<style scoped>
.topbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--sp-3);
    padding: var(--sp-2) var(--sp-5);
    border-bottom: var(--bw);
    background: var(--card);
}
.topbar__brand {
    font-family: var(--font-title);
    font-weight: var(--fw-title);
    font-size: var(--fs-4);
    letter-spacing: 0;
}
.topbar__nav {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
.topbar__link {
    display: inline-flex;
    align-items: center;
    min-height: var(--hit);
    padding: 0 var(--sp-2);
    color: var(--ink);
    font-size: var(--fs-2);
    font-weight: var(--fw-medium);
    text-decoration: none;
}
.topbar__link:hover {
    color: var(--acc);
}
.topbar__button {
    border: 0;
    background: transparent;
    font-family: inherit;
    cursor: pointer;
}
.shell__main {
    max-width: var(--content-max);
    margin: 0 auto;
    padding: var(--sp-6) var(--sp-4);
}
@media (max-width: 600px) {
    .topbar {
        padding: var(--sp-2) var(--sp-3);
    }
    .shell__main {
        padding: var(--sp-5) var(--sp-3);
    }
}
</style>
