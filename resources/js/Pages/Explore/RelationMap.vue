<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import Button from '../../Components/Button.vue';
import FilterBar from '../../Components/FilterBar.vue';
import GraphCanvas from '../../Components/GraphCanvas.vue';
import StateBlock from '../../Components/StateBlock.vue';
import { useGraphStore } from '../../stores/graph';

// Peta relasi (docs/23 F-02): proyeksi dari store graf; tanpa logika domain selain saring dan sorot
// (docs/08 §Vue page). Klik simpul teori = sorot tetangga + buka kartu (docs/06 P1.3).
const EVIDENCE = ['established', 'partial', 'speculative', 'refuted'];
const PILLARS = ['gr', 'qm', 'shared'];
const EVIDENCE_TONE = { established: 'ok', partial: 'info', speculative: 'warn', refuted: 'danger' };
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };
const BASIS_TONE = { experimental: 'ok', independent: 'info', author_claim: 'warn' };
const TYPE_KEY = { relation: 'relation', experiment: 'outcome', problem: 'problem_role' };

const page = usePage();
const { t, locale } = useI18n();
const graph = useGraphStore();

onMounted(() => graph.ensure(page.props.locale));

const filters = ref({ branch: [], evidence: [], pillar: [] });
const selection = ref(null); // { node } | { edge } | null

const nodes = computed(() => graph.data?.nodes ?? []);
const edges = computed(() => graph.data?.edges ?? []);
const theories = computed(() => nodes.value.filter((n) => n.kind === 'theory'));

const filterGroups = computed(() => [
    {
        key: 'branch',
        label: t('filter.branch'),
        options: (graph.data?.branches ?? []).map((b) => ({ value: b.slug, label: b.name })),
    },
    { key: 'evidence', label: t('filter.evidence'), options: EVIDENCE.map((v) => ({ value: v, label: t(`theory.evidence.${v}`) })) },
    { key: 'pillar', label: t('filter.pillar'), options: PILLARS.map((v) => ({ value: v, label: t(`theory.pillar.${v}`) })) },
]);

function passes(list, value) {
    return list.length === 0 || list.includes(value);
}

// Teori lolos bila memenuhi semua saringan; eksperimen dan masalah terbuka ikut tampil bila
// terhubung ke teori yang lolos (keputusan pemilik 2026-12-05).
const visibleIds = computed(() => {
    const { branch, evidence, pillar } = filters.value;
    const ids = new Set(
        theories.value
            .filter((n) => passes(branch, n.branch) && passes(evidence, n.evidence_status) && passes(pillar, n.pillar))
            .map((n) => n.id),
    );
    for (const edge of edges.value) {
        if (edge.kind !== 'relation' && ids.has(edge.target)) {
            ids.add(edge.source);
        }
    }
    return ids;
});

const visibleTheoryCount = computed(() => theories.value.filter((n) => visibleIds.value.has(n.id)).length);
const visibleEdgeCount = computed(() => edges.value.filter((e) => visibleIds.value.has(e.source) && visibleIds.value.has(e.target)).length);

const visibleNodes = computed(() =>
    nodes.value.filter((n) => visibleIds.value.has(n.id)).sort((a, b) => a.name.localeCompare(b.name, locale.value)),
);
const unverifiedCount = computed(() => visibleNodes.value.filter((n) => n.review_status === 'unverified').length);

const canvasLabel = computed(() => t('map.canvas_label', { nodes: visibleIds.value.size, edges: visibleEdgeCount.value }));

// Sorotan yang ujungnya tersaring keluar dilepas.
watch(visibleIds, (ids) => {
    const current = selection.value;
    if (current?.node && !ids.has(current.node)) {
        selection.value = null;
    }
    if (current?.edge) {
        const edge = edges.value.find((e) => e.id === current.edge);
        if (!edge || !ids.has(edge.source) || !ids.has(edge.target)) {
            selection.value = null;
        }
    }
});

function selectNode(id) {
    selection.value = { node: id };
    const node = graph.nodeById.get(id);
    if (node?.kind === 'theory') {
        graph.openCard(node.slug);
    }
}

function selectEdge(id) {
    selection.value = { edge: id };
}

const selectedNode = computed(() => (selection.value?.node ? graph.nodeById.get(selection.value.node) : null));
const selectedEdge = computed(() => (selection.value?.edge ? edges.value.find((e) => e.id === selection.value.edge) : null));
const neighborCount = computed(() => (selectedNode.value ? (graph.edgesByNode.get(selectedNode.value.id) ?? []).length : 0));

const edgeEnds = computed(() => {
    const edge = selectedEdge.value;
    return edge ? { from: graph.nodeById.get(edge.source), to: graph.nodeById.get(edge.target) } : null;
});

// Variabel yang dipakai kedua ujung tepi; variabel generik diletakkan di belakang.
const sharedVariables = computed(() => {
    const edge = selectedEdge.value;
    if (!edge) {
        return [];
    }
    const theirs = new Set((graph.usagesByTheory.get(edge.target) ?? []).map((u) => u.variable));
    return (graph.usagesByTheory.get(edge.source) ?? [])
        .filter((u) => theirs.has(u.variable))
        .map((u) => graph.variableBySlug.get(u.variable))
        .filter(Boolean)
        .sort((a, b) => Number(a.is_generic) - Number(b.is_generic));
});

function typeText(edge) {
    return t(`${TYPE_KEY[edge.kind]}.${edge.type}`);
}

function kindText(node) {
    return t(`map.kind.${node.kind}`);
}

function untranslated(list, field) {
    return Array.isArray(list) && list.includes(field);
}

function openTheory(node) {
    if (node?.kind === 'theory') {
        graph.openCard(node.slug);
    }
}
</script>

<template>
    <Head :title="t('map.title')" />
    <AppShell>
        <div class="map">
            <header class="map__head">
                <h1 class="map__title">{{ t('map.title') }}</h1>
                <p class="map__intro">{{ t('map.intro') }}</p>
            </header>

            <StateBlock v-if="graph.status === 'loading' || graph.status === 'idle'" kind="loading" />
            <StateBlock v-else-if="graph.status === 'error'" kind="error" :message="t('map.error')" @retry="graph.retry()" />
            <StateBlock v-else-if="!theories.length" kind="empty" :message="t('map.empty')" />

            <template v-else>
                <FilterBar v-model="filters" :groups="filterGroups" />

                <div class="map__body">
                    <div class="map__stage">
                        <StateBlock v-if="!visibleTheoryCount" kind="empty" :message="t('map.filtered_empty')" />
                        <GraphCanvas
                            v-else
                            :nodes="nodes"
                            :edges="edges"
                            :visible-ids="visibleIds"
                            :selection="selection"
                            :label="canvasLabel"
                            @node-tap="selectNode"
                            @edge-tap="selectEdge"
                            @clear="selection = null"
                        />
                    </div>

                    <aside class="map__panel" :aria-label="t('map.panel')">
                        <p class="map__count">
                            {{ t('map.count', { theories: visibleTheoryCount, nodes: visibleIds.size, edges: visibleEdgeCount }) }}
                        </p>
                        <Badge v-if="unverifiedCount" tone="warn">
                            {{ t('map.unverified_count', { n: unverifiedCount, total: visibleNodes.length }) }}
                        </Badge>

                        <!-- Tepi terpilih: label dan variabel bersama (docs/23 F-02). -->
                        <section v-if="selectedEdge && edgeEnds" class="panel" aria-live="polite">
                            <h2 class="panel__title">{{ t('map.edge.title') }}</h2>
                            <p class="panel__ends">
                                <button
                                    type="button"
                                    class="panel__link u-link"
                                    :disabled="edgeEnds.from?.kind !== 'theory'"
                                    @click="openTheory(edgeEnds.from)"
                                >
                                    {{ edgeEnds.from?.name }}
                                </button>
                                <span class="panel__muted">{{ typeText(selectedEdge) }}</span>
                                <button
                                    type="button"
                                    class="panel__link u-link"
                                    :disabled="edgeEnds.to?.kind !== 'theory'"
                                    @click="openTheory(edgeEnds.to)"
                                >
                                    {{ edgeEnds.to?.name }}
                                </button>
                            </p>
                            <div class="panel__badges">
                                <Badge v-if="selectedEdge.review_status" :tone="REVIEW_TONE[selectedEdge.review_status]">
                                    {{ t(`review.${selectedEdge.review_status}`) }}
                                </Badge>
                                <Badge v-if="selectedEdge.type === 'limit_of'" :tone="BASIS_TONE[selectedEdge.basis ?? 'author_claim']">
                                    {{ t(`basis.${selectedEdge.basis ?? 'author_claim'}`) }}
                                </Badge>
                            </div>
                            <h3 class="panel__heading">{{ t('map.edge.label') }}</h3>
                            <p class="panel__text">
                                {{ selectedEdge.label || t('map.edge.label_none') }}
                                <Badge v-if="untranslated(selectedEdge.untranslated, 'label')" tone="info">{{
                                    t('content.untranslated')
                                }}</Badge>
                            </p>
                            <h3 class="panel__heading">{{ t('map.edge.shared') }}</h3>
                            <p v-if="!sharedVariables.length" class="panel__muted">{{ t('map.edge.shared_none') }}</p>
                            <ul v-else class="panel__list">
                                <li
                                    v-for="variable in sharedVariables"
                                    :key="variable.slug"
                                    class="panel__var"
                                    :class="{ 'panel__var--generic': variable.is_generic }"
                                >
                                    <span class="math">{{ variable.symbol }}</span>
                                    <span>{{ variable.name }}</span>
                                    <Badge v-if="untranslated(variable.untranslated, 'name')" tone="info">{{
                                        t('content.untranslated')
                                    }}</Badge>
                                </li>
                            </ul>
                        </section>

                        <!-- Simpul terpilih (eksperimen/masalah tidak punya kartu teori). -->
                        <section v-else-if="selectedNode" class="panel" aria-live="polite">
                            <h2 class="panel__title">{{ selectedNode.name }}</h2>
                            <div class="panel__badges">
                                <span class="panel__muted">{{ kindText(selectedNode) }}</span>
                                <Badge v-if="selectedNode.evidence_status" :tone="EVIDENCE_TONE[selectedNode.evidence_status]">
                                    {{ t(`theory.evidence.${selectedNode.evidence_status}`) }}
                                </Badge>
                                <Badge :tone="REVIEW_TONE[selectedNode.review_status]">{{
                                    t(`review.${selectedNode.review_status}`)
                                }}</Badge>
                                <Badge v-if="untranslated(selectedNode.untranslated, 'name')" tone="info">{{
                                    t('content.untranslated')
                                }}</Badge>
                            </div>
                            <p v-if="selectedNode.summary || selectedNode.description" class="panel__text">
                                {{ selectedNode.summary || selectedNode.description }}
                            </p>
                            <p class="panel__muted">{{ t('map.node.neighbors', { n: neighborCount }) }}</p>
                            <Button v-if="selectedNode.kind === 'theory'" variant="secondary" @click="openTheory(selectedNode)">
                                {{ t('map.node.open_card') }}
                            </Button>
                        </section>

                        <p v-else class="panel__muted">{{ t('map.hint') }}</p>

                        <!-- Padanan aksesibel kanvas (docs/26 §Aksesibilitas): daftar simpul yang bisa difokus. -->
                        <section class="panel">
                            <h2 class="panel__title">{{ t('map.list') }}</h2>
                            <ul class="nodes">
                                <li v-for="node in visibleNodes" :key="node.id">
                                    <button
                                        type="button"
                                        class="nodes__item"
                                        :class="{ 'nodes__item--on': selection?.node === node.id }"
                                        :aria-pressed="selection?.node === node.id"
                                        @click="selectNode(node.id)"
                                    >
                                        <span class="nodes__name">{{ node.name }}</span>
                                        <span class="nodes__meta">
                                            <span class="panel__muted">{{ kindText(node) }}</span>
                                            <Badge :tone="REVIEW_TONE[node.review_status]">{{ t(`review.${node.review_status}`) }}</Badge>
                                            <Badge v-if="untranslated(node.untranslated, 'name')" tone="info">{{
                                                t('content.untranslated')
                                            }}</Badge>
                                        </span>
                                    </button>
                                </li>
                            </ul>
                        </section>
                    </aside>
                </div>
            </template>
        </div>
    </AppShell>
</template>

<style scoped>
.map {
    display: grid;
    gap: var(--sp-5);
}
.map__head {
    display: grid;
    gap: var(--sp-2);
}
.map__title {
    font-size: var(--fs-5);
}
.map__intro {
    margin: 0;
    color: var(--mut);
}
.map__body {
    display: grid;
    grid-template-columns: minmax(0, 1fr) calc(var(--content-max) / 4);
    gap: var(--sp-5);
    align-items: start;
}
.map__stage {
    min-width: 0;
}
.map__panel {
    display: grid;
    gap: var(--sp-3);
    min-width: 0;
}
.map__panel > .badge {
    justify-self: start;
}
.map__count {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
}
.panel {
    display: grid;
    gap: var(--sp-2);
    padding: var(--sp-4);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.panel__title {
    font-size: var(--fs-4);
}
.panel__heading {
    margin: var(--sp-2) 0 0;
    color: var(--mut);
    font-family: var(--font-body);
    font-size: var(--fs-1);
    font-weight: var(--fw-semibold);
}
.panel__ends {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    margin: 0;
}
.panel__link {
    min-height: var(--hit);
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--acc);
    font: inherit;
    font-weight: var(--fw-semibold);
    text-align: left;
    cursor: pointer;
}
.panel__link:disabled {
    color: var(--ink);
    cursor: default;
}
.panel__badges {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
.panel__text {
    margin: 0;
    font-size: var(--fs-2);
}
.panel__muted {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
}
.panel__list {
    display: grid;
    gap: var(--sp-1);
    margin: 0;
    padding: 0;
    list-style: none;
}
.panel__var {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: var(--sp-2);
    font-size: var(--fs-2);
}
.panel__var--generic {
    color: var(--mut);
}
.math {
    font-family: var(--font-math);
}
.nodes {
    display: grid;
    max-height: calc(var(--node-h) * 8);
    margin: 0;
    padding: 0;
    overflow-y: auto;
    list-style: none;
}
.nodes__item {
    display: grid;
    gap: var(--sp-1);
    width: 100%;
    min-height: var(--hit);
    padding: var(--sp-2);
    border: 0;
    border-bottom: var(--bw);
    background: transparent;
    color: var(--ink);
    font: inherit;
    text-align: left;
    cursor: pointer;
}
.nodes__item:hover {
    background: var(--card);
}
/* Simpul terpilih: garis kiri --line-strong --ink + isian --card (bukan warna, docs/26 §Gaya jurnal riset). */
.nodes__item--on {
    padding-left: calc(var(--sp-2) - var(--line-strong));
    border-left: var(--line-strong) solid var(--ink);
    background: var(--card);
}
.nodes__item--on .nodes__name {
    font-weight: var(--fw-semibold);
}
.nodes__name {
    font-size: var(--fs-2);
    font-weight: var(--fw-medium);
}
.nodes__meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
@media (max-width: 980px) {
    .map__body {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
