<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, defineAsyncComponent, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { applyLocale } from '../i18n';
import { useGraphStore } from '../stores/graph';
import LocaleSwitch from './LocaleSwitch.vue';
import Modal from './Modal.vue';
import Toast from './Toast.vue';

const page = usePage();
const { t, locale } = useI18n();
const user = computed(() => page.props.auth?.user);
const isAdmin = computed(() => user.value?.role === 'admin');
// Sidebar area Admin (docs/26 inventaris AppShell); butir ditambah saat halamannya dibangun.
const inAdmin = computed(() => page.url === '/admin' || page.url.startsWith('/admin/') || page.url.startsWith('/admin?'));
const adminMenu = [
    { href: '/admin', key: 'dashboard', exact: true },
    { href: '/admin/teori', key: 'theories' },
    { href: '/admin/tokoh', key: 'people' },
    { href: '/admin/variabel', key: 'variables' },
    { href: '/admin/eksperimen', key: 'experiments' },
    { href: '/admin/masalah', key: 'problems' },
    { href: '/admin/kandidat', key: 'candidates' },
    { href: '/admin/sumber', key: 'sources' },
    { href: '/admin/media', key: 'media' },
    { href: '/admin/pengguna', key: 'users' },
    { href: '/admin/riwayat', key: 'revisions' },
];
function isCurrent(item) {
    const path = page.url.split('?')[0];
    return item.exact ? path === item.href : path === item.href || path.startsWith(`${item.href}/`);
}
const graph = useGraphStore();
// Dimuat malas: KaTeX dan kartu hanya diunduh saat modal pertama kali dibuka.
const TheoryCard = defineAsyncComponent(() => import('./TheoryCard.vue'));

// Sumber kebenaran locale adalah server (sesi / users.locale); klien hanya mengikuti props halaman.
watch(
    () => page.props.locale,
    (value) => {
        applyLocale(locale, value);
        graph.followLocale(value);
    },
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
                <!-- Menu publik docs/26 §Navigasi; submenu ditambah saat halamannya dibangun. -->
                <Link href="/" class="topbar__link" :aria-current="page.url.split('?')[0] === '/' ? 'page' : undefined">{{
                    t('nav.home')
                }}</Link>
                <details class="menu">
                    <summary class="topbar__link menu__toggle">{{ t('nav.explore') }}</summary>
                    <ul class="menu__list">
                        <li>
                            <Link href="/peta" class="topbar__link menu__item">{{ t('nav.map') }}</Link>
                        </li>
                        <li>
                            <Link href="/waktu" class="topbar__link menu__item">{{ t('nav.timeline') }}</Link>
                        </li>
                        <li>
                            <Link href="/penyatuan" class="topbar__link menu__item">{{ t('nav.tree') }}</Link>
                        </li>
                        <li>
                            <Link href="/tokoh" class="topbar__link menu__item">{{ t('nav.people') }}</Link>
                        </li>
                    </ul>
                </details>
                <details class="menu">
                    <summary class="topbar__link menu__toggle">{{ t('nav.variables') }}</summary>
                    <ul class="menu__list">
                        <li>
                            <Link href="/variabel" class="topbar__link menu__item">{{ t('nav.matrix') }}</Link>
                        </li>
                        <li>
                            <Link href="/konstanta" class="topbar__link menu__item">{{ t('nav.cube') }}</Link>
                        </li>
                    </ul>
                </details>
                <details class="menu">
                    <summary class="topbar__link menu__toggle">{{ t('nav.analysis') }}</summary>
                    <ul class="menu__list">
                        <li>
                            <Link href="/rezim" class="topbar__link menu__item">{{ t('nav.regimes') }}</Link>
                        </li>
                        <li>
                            <Link href="/frontier" class="topbar__link menu__item">{{ t('nav.frontier') }}</Link>
                        </li>
                        <li>
                            <Link href="/konflik" class="topbar__link menu__item">{{ t('nav.conflicts') }}</Link>
                        </li>
                        <li>
                            <Link href="/kandidat" class="topbar__link menu__item">{{ t('nav.candidates') }}</Link>
                        </li>
                        <li>
                            <Link href="/jalur" class="topbar__link menu__item">{{ t('nav.path') }}</Link>
                        </li>
                    </ul>
                </details>
                <LocaleSwitch />
                <template v-if="user">
                    <Link v-if="isAdmin" href="/admin" class="topbar__link">{{ t('nav.admin') }}</Link>
                    <Link href="/akun/profil" class="topbar__link">{{ t('nav.profile') }}</Link>
                    <button type="button" class="topbar__link topbar__button" @click="logout">{{ t('nav.logout') }}</button>
                </template>
                <template v-else>
                    <Link href="/masuk" class="topbar__link">{{ t('nav.login') }}</Link>
                    <Link href="/daftar" class="topbar__link">{{ t('nav.register') }}</Link>
                </template>
            </nav>
        </header>
        <div v-if="inAdmin && isAdmin" class="shell__admin">
            <nav class="sidebar" :aria-label="t('nav.admin')">
                <Link
                    v-for="item in adminMenu"
                    :key="item.href"
                    :href="item.href"
                    class="sidebar__link"
                    :aria-current="isCurrent(item) ? 'page' : undefined"
                >
                    {{ t(`admin.menu.${item.key}`) }}
                </Link>
            </nav>
            <main class="shell__main shell__main--admin">
                <slot />
            </main>
        </div>
        <main v-else class="shell__main">
            <slot />
        </main>
        <!-- Kartu teori sebagai modal: view mana pun memanggil graph.openCard(slug) (docs/06 P1.3). -->
        <Modal :open="graph.openSlug !== null" :label="t('theory.card.dialog')" @close="graph.closeCard()">
            <TheoryCard v-if="graph.openSlug" :key="graph.openSlug" :slug="graph.openSlug" variant="modal" />
        </Modal>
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
.menu {
    position: relative;
}
.menu__toggle {
    cursor: pointer;
}
.menu__list {
    position: absolute;
    z-index: 1;
    top: 100%;
    left: 0;
    display: grid;
    min-width: calc(var(--node-w) - var(--sp-5));
    margin: 0;
    padding: var(--sp-1) 0;
    border: var(--bw);
    border-radius: var(--r-control);
    background: var(--card);
    list-style: none;
}
.menu__item {
    display: flex;
    padding: 0 var(--sp-3);
}
.shell__main {
    max-width: var(--content-max);
    margin: 0 auto;
    padding: var(--sp-6) var(--sp-4);
}
.shell__admin {
    display: grid;
    grid-template-columns: var(--node-w) minmax(0, 1fr);
    max-width: var(--content-max);
    margin: 0 auto;
}
.shell__main--admin {
    width: 100%;
    margin: 0;
    min-width: 0;
}
.sidebar {
    display: grid;
    align-content: start;
    gap: var(--sp-1);
    padding: var(--sp-6) var(--sp-3);
    border-right: var(--bw);
}
.sidebar__link {
    display: flex;
    align-items: center;
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border-radius: var(--r-control);
    color: var(--ink);
    font-size: var(--fs-2);
    font-weight: var(--fw-medium);
    text-decoration: none;
}
.sidebar__link:hover {
    color: var(--acc);
}
.sidebar__link[aria-current='page'] {
    color: var(--acc);
    background: var(--card);
    border: var(--bw);
}
/* docs/26 §Perangkat: di bawah 980 px panel samping pindah ke atas isi. */
@media (max-width: 980px) {
    .shell__admin {
        grid-template-columns: minmax(0, 1fr);
    }
    .sidebar {
        display: flex;
        flex-wrap: wrap;
        padding: var(--sp-3) var(--sp-4) 0;
        border-right: 0;
        border-bottom: var(--bw);
    }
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
