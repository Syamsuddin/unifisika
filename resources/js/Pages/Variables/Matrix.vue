<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import FilterBar from '../../Components/FilterBar.vue';
import StateBlock from '../../Components/StateBlock.vue';
import VarSymbol from '../../Components/VarSymbol.vue';
import { useGraphStore } from '../../stores/graph';

// Matriks variabel × teori (docs/23 F-07): proyeksi dari store graf. Saring per jenis variabel;
// variabel umum (is_generic) ditandai. Pilih baris = sorot kolom teori pemakai; simbol membuka
// Variabel: detail (sorotan teori + tepi di graf).
const KINDS = ['constant', 'quantity', 'tensor', 'operator', 'dimensionless'];

const page = usePage();
const { t, n, locale } = useI18n();
const graph = useGraphStore();

onMounted(() => graph.ensure(page.props.locale));

const filters = ref({ kind: [] });
const selected = ref(null); // slug variabel terpilih

const filterGroups = computed(() => [
    { key: 'kind', label: t('variable.kind'), options: KINDS.map((k) => ({ value: k, label: t(`admin.variable.kinds.${k}`) })) },
]);

const allVariables = computed(() => graph.data?.variables ?? []);

const rows = computed(() => {
    const kinds = filters.value.kind;
    return allVariables.value
        .filter((v) => kinds.length === 0 || kinds.includes(v.kind))
        .map((variable) => {
            const usages = graph.theoriesByVariable.get(variable.slug) ?? [];
            return { variable, usages: new Map(usages.map((u) => [u.theory, u])) };
        })
        .sort((a, b) => b.usages.size - a.usages.size || a.variable.symbol.localeCompare(b.variable.symbol, locale.value));
});

// Kolom: teori yang memakai sedikitnya satu variabel yang tampil, urut tahun lalu nama.
const columns = computed(() => {
    const ids = new Set();
    for (const row of rows.value) {
        for (const id of row.usages.keys()) {
            ids.add(id);
        }
    }
    return [...ids]
        .map((id) => graph.nodeById.get(id))
        .filter(Boolean)
        .sort((a, b) => (a.year_sort ?? Infinity) - (b.year_sort ?? Infinity) || a.name.localeCompare(b.name, locale.value));
});

const selectedRow = computed(() => rows.value.find((row) => row.variable.slug === selected.value) ?? null);
const genericCount = computed(() => rows.value.filter((row) => row.variable.is_generic).length);
const unverifiedCount = computed(() => rows.value.filter((row) => row.variable.review_status === 'unverified').length);

// Baris terpilih yang tersaring keluar dilepas.
watch(rows, () => {
    if (selected.value && !selectedRow.value) {
        selected.value = null;
    }
});

function toggle(slug) {
    selected.value = selected.value === slug ? null : slug;
}

function isLit(theoryId) {
    return selectedRow.value?.usages.has(theoryId) ?? false;
}

function cellTitle(row, theory) {
    const usage = row.usages.get(theory.id);
    return usage ? `${row.variable.symbol} · ${theory.name}${usage.note ? ` — ${usage.note}` : ''}` : '';
}
</script>

<template>
    <Head :title="t('variable.matrix.title')" />
    <AppShell>
        <div class="matrix">
            <header class="matrix__head">
                <h1 class="matrix__title">{{ t('variable.matrix.title') }}</h1>
                <p class="matrix__intro">{{ t('variable.matrix.intro') }}</p>
            </header>

            <StateBlock v-if="graph.status === 'loading' || graph.status === 'idle'" kind="loading" />
            <StateBlock v-else-if="graph.status === 'error'" kind="error" :message="t('variable.matrix.error')" @retry="graph.retry()" />
            <StateBlock v-else-if="!allVariables.length" kind="empty" :message="t('variable.matrix.empty')" />

            <template v-else>
                <FilterBar v-model="filters" :groups="filterGroups" />

                <div class="matrix__summary">
                    <p class="matrix__count">
                        {{ t('variable.matrix.count', { variables: n(rows.length), theories: n(columns.length) }) }}
                    </p>
                    <Badge v-if="genericCount" tone="info">{{ t('variable.matrix.generic_count', { n: n(genericCount) }) }}</Badge>
                    <Badge v-if="unverifiedCount" tone="warn">{{ t('variable.matrix.unverified_count', { n: n(unverifiedCount) }) }}</Badge>
                </div>

                <section v-if="selectedRow" class="panel" :aria-label="t('variable.matrix.selection')" aria-live="polite">
                    <p class="panel__line">
                        <VarSymbol :variable="selectedRow.variable" />
                        <span>{{ selectedRow.variable.name }}</span>
                        <Badge v-if="selectedRow.variable.is_generic" tone="info">{{ t('variable.generic') }}</Badge>
                    </p>
                    <p class="panel__muted">{{ t('variable.matrix.selection_count', { n: n(selectedRow.usages.size) }) }}</p>
                    <Link :href="`/variabel/${encodeURIComponent(selectedRow.variable.slug)}`" class="panel__link">
                        {{ t('variable.matrix.open_detail') }}
                    </Link>
                </section>

                <StateBlock v-if="!rows.length" kind="empty" :message="t('variable.matrix.filtered_empty')" />

                <div v-else class="matrix__scroll" tabindex="0" :aria-label="t('variable.matrix.scroll_label')">
                    <table class="grid">
                        <caption class="visually-hidden">
                            {{
                                t('variable.matrix.caption')
                            }}
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col" class="grid__corner">{{ t('variable.matrix.variable_col') }}</th>
                                <th
                                    v-for="theory in columns"
                                    :key="theory.id"
                                    scope="col"
                                    class="grid__theory"
                                    :class="{ 'is-lit': isLit(theory.id) }"
                                >
                                    <button
                                        type="button"
                                        class="grid__theory-btn"
                                        :title="theory.name"
                                        @click="graph.openCard(theory.slug)"
                                    >
                                        {{ theory.name }}
                                    </button>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in rows"
                                :key="row.variable.slug"
                                :class="{ 'is-generic': row.variable.is_generic, 'is-selected': row.variable.slug === selected }"
                            >
                                <th scope="row" class="grid__var">
                                    <div class="grid__var-line">
                                        <VarSymbol :variable="row.variable" />
                                        <button
                                            type="button"
                                            class="grid__var-btn"
                                            :aria-pressed="row.variable.slug === selected"
                                            @click="toggle(row.variable.slug)"
                                        >
                                            {{ row.variable.name }}
                                        </button>
                                        <span class="grid__total">{{ n(row.usages.size) }}</span>
                                    </div>
                                    <div
                                        v-if="row.variable.is_generic || row.variable.review_status === 'unverified'"
                                        class="grid__var-badges"
                                    >
                                        <Badge v-if="row.variable.is_generic" tone="info">{{ t('variable.generic') }}</Badge>
                                        <Badge v-if="row.variable.review_status === 'unverified'" tone="warn">{{
                                            t('review.unverified')
                                        }}</Badge>
                                    </div>
                                </th>
                                <td
                                    v-for="theory in columns"
                                    :key="theory.id"
                                    class="grid__cell"
                                    :class="{ 'is-lit': isLit(theory.id) }"
                                    :title="cellTitle(row, theory)"
                                >
                                    <span v-if="row.usages.has(theory.id)" class="grid__mark">
                                        <span class="visually-hidden">{{ cellTitle(row, theory) }}</span>
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
        </div>
    </AppShell>
</template>

<style scoped>
.matrix {
    display: grid;
    gap: var(--sp-5);
    min-width: 0;
}
.matrix__head {
    display: grid;
    gap: var(--sp-2);
}
.matrix__title {
    font-size: var(--fs-5);
}
.matrix__intro {
    margin: 0;
    color: var(--mut);
}
.matrix__summary {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
.matrix__count {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
}
.panel {
    display: grid;
    gap: var(--sp-2);
    justify-items: start;
    padding: var(--sp-4);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.panel__line {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    margin: 0;
}
.panel__muted {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-2);
}
.panel__link {
    display: inline-flex;
    align-items: center;
    min-height: var(--hit);
    color: var(--acc);
}
/* position: relative → span visually-hidden (absolute) di sel ikut terpotong wadah gulir; tanpanya
   halaman ikut melebar dan bergulir ke samping di 360 px. */
.matrix__scroll {
    position: relative;
    max-width: 100%;
    max-height: calc(var(--node-h) * 12);
    overflow: auto;
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.matrix__scroll:focus-visible {
    outline: var(--focus-ring);
}
.grid {
    border-collapse: separate;
    border-spacing: 0;
    font-size: var(--fs-2);
}
.grid th,
.grid td {
    border-bottom: var(--bw);
}
.grid thead th {
    position: sticky;
    top: 0;
    z-index: 1;
    background: var(--card);
    vertical-align: bottom;
}
.grid__corner {
    left: 0;
    z-index: 2;
    padding: var(--sp-2);
    color: var(--mut);
    font-size: var(--fs-1);
    font-weight: var(--fw-medium);
    text-align: left;
}
.grid__theory {
    width: var(--sp-6);
    min-width: var(--sp-6);
    height: calc(var(--node-w) * 0.75);
    padding: 0;
}
/* Rotasi lewat transform saja (tanpa writing-mode): sudut kiri-atas tombol di dasar sel, diputar
   -90° sehingga teks naik dari bawah ke atas dan lebarnya menjadi tinggi sel. */
.grid__theory-btn {
    position: absolute;
    top: 100%;
    left: 0;
    width: calc(var(--node-w) * 0.75 - var(--sp-2));
    height: var(--sp-6);
    padding: 0 var(--sp-2);
    overflow: hidden;
    border: 0;
    background: transparent;
    color: var(--ink);
    font: inherit;
    font-size: var(--fs-1);
    text-align: left;
    text-overflow: ellipsis;
    white-space: nowrap;
    transform-origin: 0 0;
    transform: rotate(-90deg);
    cursor: pointer;
}
.grid__theory-btn:focus-visible,
.grid__var-btn:focus-visible {
    outline: var(--focus-ring);
}
.grid__var {
    position: sticky;
    left: 0;
    min-width: calc(var(--node-w) * 1.4);
    padding: 0 var(--sp-2) var(--sp-1);
    background: var(--card);
    font-weight: var(--fw-regular);
    text-align: left;
}
.grid__var-line {
    display: flex;
    align-items: center;
    gap: var(--sp-1);
}
.grid__var-badges {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-1);
}
.grid__var-btn {
    min-height: var(--hit);
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--ink);
    font: inherit;
    text-align: left;
    cursor: pointer;
}
.grid__total {
    margin-left: auto;
    color: var(--mut);
    font-size: var(--fs-1);
}
.is-generic .grid__var-btn {
    color: var(--mut);
}
.grid__cell {
    min-width: var(--sp-6);
    text-align: center;
    border-left: var(--bw);
    transition: background-color var(--t-hover);
}
.grid__mark {
    display: inline-block;
    width: var(--sp-3);
    height: var(--sp-3);
    border-radius: var(--r-pill);
    background: var(--data-emph);
    vertical-align: middle;
}
.is-generic .grid__mark {
    background: transparent;
    border: var(--bw-size) solid var(--mut);
}
.is-selected .grid__var,
.is-selected .grid__cell,
.grid__cell.is-lit,
.grid__theory.is-lit {
    background: var(--grid);
}
.is-selected .grid__var-btn {
    font-weight: var(--fw-semibold);
}
@media (prefers-reduced-motion: reduce) {
    .grid__cell {
        transition: none;
    }
}
</style>
