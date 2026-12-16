<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, defineAsyncComponent, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { applyLocale } from '../i18n';
import { useGraphStore } from '../stores/graph';
import BrandMark from './BrandMark.vue';
import LocaleSwitch from './LocaleSwitch.vue';
import Modal from './Modal.vue';
import Toast from './Toast.vue';

const page = usePage();
const { t, locale } = useI18n();
const user = computed(() => page.props.auth?.user);
const isAdmin = computed(() => user.value?.role === 'admin');
const isCurator = computed(() => ['curator', 'admin'].includes(user.value?.role));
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
    { href: '/admin/ai', key: 'ai' },
    { href: '/admin/impor', key: 'import' },
    { href: '/admin/pengguna', key: 'users' },
    { href: '/admin/riwayat', key: 'revisions' },
];
function isCurrent(item) {
    const path = page.url.split('?')[0];
    return item.exact ? path === item.href : path === item.href || path.startsWith(`${item.href}/`);
}
// Penanda aktif topbar (docs/26 §Gaya Jenkins: blok --nav-active bersudut siku + aria-current).
function here(href) {
    return isCurrent({ href, exact: href === '/' });
}
function currentIf(href) {
    return here(href) ? 'page' : undefined;
}
const sections = {
    explore: ['/peta', '/graf-3d', '/waktu', '/penyatuan', '/tokoh', '/teori'],
    variables: ['/variabel', '/konstanta'],
    analysis: ['/head-to-head', '/rezim', '/frontier', '/konflik', '/kandidat', '/jalur', '/tanya'],
    curation: ['/kurasi/tinjauan'],
    account: ['/akun/usulan', '/akun/profil'],
};
function inSection(key) {
    return !inAdmin.value && sections[key].some(here);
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
            <Link href="/" class="topbar__brand name-serif"><BrandMark />{{ t('app.name') }}</Link>
            <nav class="topbar__nav" :aria-label="t('nav.main')">
                <!-- Menu publik docs/26 §Navigasi; submenu ditambah saat halamannya dibangun. -->
                <Link href="/" class="topbar__link" :aria-current="currentIf('/')">{{ t('nav.home') }}</Link>
                <details class="menu">
                    <summary class="topbar__link menu__toggle" :class="{ 'is-active': inSection('explore') }">
                        {{ t('nav.explore') }}
                    </summary>
                    <ul class="menu__list">
                        <li>
                            <Link href="/peta" class="topbar__link menu__item" :aria-current="currentIf('/peta')">{{ t('nav.map') }}</Link>
                        </li>
                        <li>
                            <Link href="/graf-3d" class="topbar__link menu__item" :aria-current="currentIf('/graf-3d')">{{
                                t('nav.graph3d')
                            }}</Link>
                        </li>
                        <li>
                            <Link href="/waktu" class="topbar__link menu__item" :aria-current="currentIf('/waktu')">{{
                                t('nav.timeline')
                            }}</Link>
                        </li>
                        <li>
                            <Link href="/penyatuan" class="topbar__link menu__item" :aria-current="currentIf('/penyatuan')">{{
                                t('nav.tree')
                            }}</Link>
                        </li>
                        <li>
                            <Link href="/tokoh" class="topbar__link menu__item" :aria-current="currentIf('/tokoh')">{{
                                t('nav.people')
                            }}</Link>
                        </li>
                    </ul>
                </details>
                <details class="menu">
                    <summary class="topbar__link menu__toggle" :class="{ 'is-active': inSection('variables') }">
                        {{ t('nav.variables') }}
                    </summary>
                    <ul class="menu__list">
                        <li>
                            <Link href="/variabel" class="topbar__link menu__item" :aria-current="currentIf('/variabel')">{{
                                t('nav.matrix')
                            }}</Link>
                        </li>
                        <li>
                            <Link href="/konstanta" class="topbar__link menu__item" :aria-current="currentIf('/konstanta')">{{
                                t('nav.cube')
                            }}</Link>
                        </li>
                    </ul>
                </details>
                <details class="menu">
                    <summary class="topbar__link menu__toggle" :class="{ 'is-active': inSection('analysis') }">
                        {{ t('nav.analysis') }}
                    </summary>
                    <ul class="menu__list">
                        <li>
                            <Link href="/head-to-head" class="topbar__link menu__item" :aria-current="currentIf('/head-to-head')">{{
                                t('nav.head_to_head')
                            }}</Link>
                        </li>
                        <li>
                            <Link href="/rezim" class="topbar__link menu__item" :aria-current="currentIf('/rezim')">{{
                                t('nav.regimes')
                            }}</Link>
                        </li>
                        <li>
                            <Link href="/frontier" class="topbar__link menu__item" :aria-current="currentIf('/frontier')">{{
                                t('nav.frontier')
                            }}</Link>
                        </li>
                        <li>
                            <Link href="/konflik" class="topbar__link menu__item" :aria-current="currentIf('/konflik')">{{
                                t('nav.conflicts')
                            }}</Link>
                        </li>
                        <li>
                            <Link href="/kandidat" class="topbar__link menu__item" :aria-current="currentIf('/kandidat')">{{
                                t('nav.candidates')
                            }}</Link>
                        </li>
                        <li>
                            <Link href="/jalur" class="topbar__link menu__item" :aria-current="currentIf('/jalur')">{{
                                t('nav.path')
                            }}</Link>
                        </li>
                        <li>
                            <Link href="/tanya" class="topbar__link menu__item" :aria-current="currentIf('/tanya')">{{
                                t('nav.ask')
                            }}</Link>
                        </li>
                    </ul>
                </details>
                <LocaleSwitch />
                <template v-if="user">
                    <details v-if="isCurator" class="menu">
                        <summary class="topbar__link menu__toggle" :class="{ 'is-active': inSection('curation') }">
                            {{ t('nav.curation') }}
                        </summary>
                        <ul class="menu__list">
                            <li>
                                <Link
                                    href="/kurasi/tinjauan"
                                    class="topbar__link menu__item"
                                    :aria-current="currentIf('/kurasi/tinjauan')"
                                    >{{ t('nav.reviews') }}</Link
                                >
                            </li>
                        </ul>
                    </details>
                    <Link v-if="isAdmin" href="/admin" class="topbar__link" :aria-current="currentIf('/admin')">{{ t('nav.admin') }}</Link>
                    <details class="menu menu--end">
                        <summary class="topbar__link menu__toggle" :class="{ 'is-active': inSection('account') }">
                            {{ t('nav.account') }}
                        </summary>
                        <ul class="menu__list">
                            <li>
                                <Link href="/akun/usulan" class="topbar__link menu__item" :aria-current="currentIf('/akun/usulan')">{{
                                    t('nav.proposals')
                                }}</Link>
                            </li>
                            <li>
                                <Link href="/akun/profil" class="topbar__link menu__item" :aria-current="currentIf('/akun/profil')">{{
                                    t('nav.profile')
                                }}</Link>
                            </li>
                        </ul>
                    </details>
                    <button type="button" class="topbar__link topbar__button" @click="logout">{{ t('nav.logout') }}</button>
                </template>
                <template v-else>
                    <Link href="/masuk" class="topbar__link" :aria-current="currentIf('/masuk')">{{ t('nav.login') }}</Link>
                    <Link href="/daftar" class="topbar__link" :aria-current="currentIf('/daftar')">{{ t('nav.register') }}</Link>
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
        <!-- Footer biru penutup setiap halaman (docs/26 §Gaya Jenkins: bingkai arang di atas, biru di bawah). -->
        <footer class="footer">
            <span class="footer__name name-serif">{{ t('app.name') }}</span>
            <span class="footer__tagline">{{ t('app.tagline') }}</span>
        </footer>
        <Toast v-if="toast" :kind="toast.kind" :message="toast.message" @close="toast = null" />
    </div>
</template>

<style scoped>
.shell {
    display: flex;
    flex-direction: column;
    min-height: 100vh;
}
/* Topbar arang (docs/26 §Gaya Jenkins): tautan --nav-ink, sorot putih, butir aktif blok --nav-active. */
.topbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--sp-3);
    min-height: var(--bar-h);
    padding: var(--sp-1) var(--sp-5);
    background: var(--nav-bg);
    color: var(--nav-ink);
}
/* Cincin fokus putih di atas arang (biru --acc kurang kontras di sini). */
.topbar :focus-visible {
    outline-color: var(--nav-ink-strong);
}
.topbar__brand {
    display: inline-flex;
    align-items: center;
    gap: var(--sp-2);
    color: var(--nav-ink-strong);
    font-weight: var(--fw-title);
    font-size: var(--fs-4);
    letter-spacing: 0;
    text-decoration: none;
}
.topbar__nav {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-1);
}
.topbar__link {
    display: inline-flex;
    align-items: center;
    min-height: var(--hit);
    padding: 0 var(--sp-2);
    border-radius: 0;
    color: var(--nav-ink);
    font-size: var(--fs-2);
    font-weight: var(--fw-regular);
    text-decoration: none;
    transition:
        color var(--t-hover),
        background-color var(--t-hover);
}
.topbar__link:hover {
    color: var(--nav-ink-strong);
}
/* Butir aktif: blok --nav-active bersudut siku, teks putih (Jenkins nav-item-active). */
.topbar__link[aria-current='page'],
.menu__toggle.is-active {
    background: var(--nav-active);
    color: var(--nav-ink-strong);
}
.topbar__button {
    border: 0;
    background: transparent;
    font-family: inherit;
    cursor: pointer;
}
.menu {
    position: relative;
    display: flex;
}
.menu__toggle {
    cursor: pointer;
}
/* Daftar tarik-turun terang di bawah bar arang: tautan biru, tanpa bayangan (pemisah garis). */
.menu__list {
    position: absolute;
    z-index: 2;
    top: 100%;
    left: 0;
    display: grid;
    min-width: calc(var(--node-w) - var(--sp-5));
    margin: 0;
    padding: var(--sp-1) 0;
    border: var(--bw);
    border-radius: 0 0 var(--r-control) var(--r-control);
    background: var(--bg);
    list-style: none;
}
/* Menu di ujung kanan topbar dibuka rata kanan agar tidak keluar layar. */
.menu--end .menu__list {
    right: 0;
    left: auto;
}
.menu__list :focus-visible {
    outline-color: var(--acc);
}
.menu__item {
    display: flex;
    padding: 0 var(--sp-3);
    border-left: var(--line-strong) solid transparent;
    color: var(--acc);
}
.menu__item:hover {
    color: var(--acc);
    background: var(--card);
}
/* Di dalam daftar tarik-turun, butir aktif ditandai garis kiri --acc + tinta tebal. */
.menu__item[aria-current='page'] {
    border-left-color: var(--acc);
    background: var(--card);
    color: var(--ink);
    font-weight: var(--fw-semibold);
}
.shell__main {
    flex: 1;
    width: 100%;
    max-width: var(--content-max);
    margin: 0 auto;
    padding: var(--sp-6) var(--sp-4);
}
.shell__admin {
    flex: 1;
    display: grid;
    grid-template-columns: var(--node-w) minmax(0, 1fr);
    width: 100%;
    max-width: var(--content-max);
    margin: 0 auto;
}
.shell__main--admin {
    width: 100%;
    margin: 0;
    min-width: 0;
}
/* Sidebar admin bergaya sidebar dokumentasi: tautan biru, garis rambut pemisah ke isi. */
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
    border-left: var(--line-strong) solid transparent;
    color: var(--acc);
    font-size: var(--fs-2);
    text-decoration: none;
}
.sidebar__link:hover {
    background: var(--card);
}
/* Butir aktif sidebar admin: garis kiri --line-strong --acc + isian --card + tinta tebal. */
.sidebar__link[aria-current='page'] {
    border-left-color: var(--acc);
    background: var(--card);
    color: var(--ink);
    font-weight: var(--fw-semibold);
}
/* Footer biru (Jenkins footer): teks putih, satu baris nama + kalimat pendamping. */
.footer {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: var(--sp-2) var(--sp-4);
    padding: var(--sp-6) var(--sp-5);
    background: var(--footer-bg);
    color: var(--footer-ink);
    font-size: var(--fs-1);
}
.footer__name {
    font-size: var(--fs-4);
    font-weight: var(--fw-title);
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
        padding: var(--sp-1) var(--sp-3);
    }
    .shell__main {
        padding: var(--sp-5) var(--sp-3);
    }
    .footer {
        padding: var(--sp-5) var(--sp-3);
    }
}
</style>
