<script setup>
import { Link } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { EDGE_STYLE } from '../views/palette';
import { createGraph3D, hasWebGL, project } from '../views/graph3d';
import Badge from './Badge.vue';
import StateBlock from './StateBlock.vue';

// Graf 3D (docs/26 inventaris Graph3D; docs/23 F-25): kanvas WebGL + kontrol mode sumbu, sakelar jenis
// simpul, cari, putar otomatis. Posisi tegak dihitung adaptor (views/graph3d.js) menurut docs/06 P1.
const props = defineProps({
    nodes: { type: Array, required: true },
    edges: { type: Array, required: true },
    axis: { type: String, required: true },
    axes: { type: Array, required: true },
});
const emit = defineEmits(['update:axis', 'open-card']);

const EVIDENCE_TONE = { established: 'ok', partial: 'info', speculative: 'warn', refuted: 'danger' };
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };
const TYPE_KEY = { relation: 'relation', experiment: 'outcome', problem: 'problem_role' };

const { t, locale } = useI18n();
const container = ref(null);
const status = ref('loading'); // loading | ready | error | nowebgl
const view = shallowRef(null);

const experiments = ref(false);
const problems = ref(false);
const autoRotate = ref(false);
const selected = ref(null);
const hovered = ref(null);
const query = ref('');

const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
const reducedMotion = ref(motionQuery.matches);
const onMotionChange = (event) => {
    reducedMotion.value = event.matches;
};

const projection = computed(() =>
    project(props.nodes, props.edges, { axis: props.axis, experiments: experiments.value, problems: problems.value }),
);
const visibleIds = computed(() => new Set(projection.value.nodes.map((p) => p.id)));
const nodeById = computed(() => new Map(props.nodes.map((n) => [n.id, n])));

// Tetangga = ujung lain tepi yang tampil, beserta tipe relasinya sebagai teks (docs/26: tipe disebut saat disorot).
function neighborsOf(id) {
    return projection.value.links
        .filter((l) => l.source === id || l.target === id)
        .map((l) => ({ edge: l.edge, node: nodeById.value.get(l.source === id ? l.target : l.source), outgoing: l.source === id }));
}

const selectedNode = computed(() => (selected.value ? nodeById.value.get(selected.value) : null));
const neighbors = computed(() => (selected.value ? neighborsOf(selected.value) : []));

const results = computed(() => {
    const needle = query.value.trim().toLocaleLowerCase(locale.value);
    return projection.value.nodes
        .map((p) => p.node)
        .filter((n) => !needle || String(n.name).toLocaleLowerCase(locale.value).includes(needle))
        .sort((a, b) => a.name.localeCompare(b.name, locale.value));
});

const legend = computed(() => {
    const seen = new Map();
    for (const { edge } of projection.value.links) {
        if (!seen.has(edge.type) && EDGE_STYLE[edge.type]) {
            seen.set(edge.type, { type: edge.type, text: t(`${TYPE_KEY[edge.kind]}.${edge.type}`), ...EDGE_STYLE[edge.type] });
        }
    }
    return [...seen.values()];
});

const canvasLabel = computed(() =>
    t('graph3d.canvas_label', {
        axis: t(`graph3d.axis.${props.axis}`),
        nodes: projection.value.nodes.length,
        edges: projection.value.links.length,
    }),
);

function typeText(edge) {
    return t(`${TYPE_KEY[edge.kind]}.${edge.type}`);
}

function formatIndex(value) {
    return new Intl.NumberFormat(locale.value, { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value ?? 0);
}

function untranslated(list, field) {
    return Array.isArray(list) && list.includes(field);
}

function draw() {
    view.value?.setData(projection.value, {
        axis: props.axis,
        labels: { peak: t('graph3d.peak'), noYear: t('graph3d.no_year') },
    });
    syncHighlight();
}

function syncHighlight() {
    if (!view.value) {
        return;
    }
    const labeled = new Set([selected.value, hovered.value].filter(Boolean));
    // Tanpa pilihan: hanya label simpul yang disorot tetikus, tanpa meredupkan yang lain.
    if (!selected.value) {
        view.value.setHighlight(labeled.size ? { focus: null, ids: visibleIds.value, labeled } : null);
        return;
    }
    const ids = new Set([selected.value, ...neighbors.value.map((nb) => nb.node?.id).filter(Boolean)]);
    ids.forEach((id) => labeled.add(id));
    view.value.setHighlight({ focus: selected.value, ids, labeled });
}

function select(id, { focus = false } = {}) {
    selected.value = id;
    const node = nodeById.value.get(id);
    if (focus) {
        view.value?.focus(id);
    }
    if (node?.kind === 'theory') {
        emit('open-card', node.slug);
    }
}

function clear() {
    selected.value = null;
}

async function mount() {
    if (!hasWebGL()) {
        status.value = 'nowebgl';
        return;
    }
    status.value = 'loading';
    try {
        view.value = await createGraph3D(container.value, {
            onNodeClick: (id) => select(id),
            onNodeHover: (id) => {
                hovered.value = id;
            },
            onBackgroundClick: clear,
            reducedMotion: () => reducedMotion.value,
        });
        status.value = 'ready';
        draw();
    } catch {
        status.value = 'error';
    }
}

function retry() {
    view.value?.destroy();
    view.value = null;
    mount();
}

onMounted(() => {
    motionQuery.addEventListener('change', onMotionChange);
    mount();
});
onBeforeUnmount(() => {
    motionQuery.removeEventListener('change', onMotionChange);
    view.value?.destroy();
});

watch(projection, () => {
    if (selected.value && !visibleIds.value.has(selected.value)) {
        selected.value = null;
    }
    draw();
});
watch([selected, hovered], syncHighlight);
watch([autoRotate, reducedMotion], () => view.value?.setAutoRotate(autoRotate.value && !reducedMotion.value));
watch(reducedMotion, (on) => {
    if (on) {
        autoRotate.value = false;
    }
});
</script>

<template>
    <div class="g3d">
        <div class="g3d__controls">
            <div class="g3d__group" role="group" :aria-label="t('graph3d.axis_label')">
                <span class="g3d__label">{{ t('graph3d.axis_label') }}</span>
                <div class="g3d__chips">
                    <button
                        v-for="mode in axes"
                        :key="mode"
                        type="button"
                        class="chip"
                        :class="{ 'chip--on': mode === axis }"
                        :aria-pressed="mode === axis"
                        @click="emit('update:axis', mode)"
                    >
                        {{ t(`graph3d.axis.${mode}`) }}
                    </button>
                </div>
            </div>
            <div v-if="axis !== 'indeks'" class="g3d__group" role="group" :aria-label="t('graph3d.show')">
                <span class="g3d__label">{{ t('graph3d.show') }}</span>
                <div class="g3d__chips">
                    <button
                        type="button"
                        class="chip"
                        :class="{ 'chip--on': experiments }"
                        :aria-pressed="experiments"
                        @click="experiments = !experiments"
                    >
                        {{ t('map.kind.experiment') }}
                    </button>
                    <button
                        type="button"
                        class="chip"
                        :class="{ 'chip--on': problems }"
                        :aria-pressed="problems"
                        @click="problems = !problems"
                    >
                        {{ t('map.kind.problem') }}
                    </button>
                </div>
            </div>
            <div class="g3d__group">
                <span class="g3d__label">{{ t('graph3d.view') }}</span>
                <div class="g3d__chips">
                    <button
                        v-if="!reducedMotion"
                        type="button"
                        class="chip"
                        :class="{ 'chip--on': autoRotate }"
                        :aria-pressed="autoRotate"
                        :disabled="status !== 'ready'"
                        @click="autoRotate = !autoRotate"
                    >
                        {{ t('graph3d.autorotate') }}
                    </button>
                    <Link href="/peta" class="chip g3d__link">{{ t('graph3d.view_2d') }}</Link>
                </div>
            </div>
        </div>

        <p class="g3d__axis-hint">{{ t(`graph3d.axis_hint.${axis}`) }}</p>
        <p class="g3d__narrow">{{ t('graph3d.narrow') }}</p>

        <div class="g3d__body">
            <figure class="g3d__stage">
                <StateBlock v-if="status === 'nowebgl'" kind="error" :message="t('graph3d.no_webgl')" @retry="retry">
                    <Link href="/peta" class="g3d__state-link">{{ t('graph3d.view_2d') }}</Link>
                </StateBlock>
                <StateBlock v-else-if="status === 'error'" kind="error" :message="t('graph3d.load_error')" @retry="retry" />
                <StateBlock v-else-if="!projection.nodes.length" kind="empty" :message="t('graph3d.empty')" />
                <StateBlock v-if="status === 'loading'" kind="loading" />
                <div
                    v-show="status === 'ready' && projection.nodes.length"
                    ref="container"
                    class="g3d__surface"
                    role="img"
                    :aria-label="canvasLabel"
                />
                <figcaption v-if="status === 'ready' && legend.length" class="g3d__legend">
                    <span class="g3d__legend-title">{{ t('map.legend_edges') }}</span>
                    <ul class="g3d__legend-list">
                        <li v-for="item in legend" :key="item.type" class="g3d__legend-item">
                            <svg class="g3d__swatch" viewBox="0 0 32 8" aria-hidden="true">
                                <line
                                    x1="0"
                                    y1="4"
                                    x2="32"
                                    y2="4"
                                    :style="{ stroke: `var(${item.color})` }"
                                    :stroke-width="item.width ?? 1"
                                />
                            </svg>
                            <span>{{ item.text }}</span>
                        </li>
                    </ul>
                </figcaption>
            </figure>

            <aside class="g3d__panel" :aria-label="t('graph3d.panel')">
                <section v-if="selectedNode" class="panel" aria-live="polite">
                    <h2 class="panel__title name-serif">{{ selectedNode.name }}</h2>
                    <div class="panel__badges">
                        <span class="panel__muted">{{ t(`map.kind.${selectedNode.kind}`) }}</span>
                        <Badge v-if="selectedNode.evidence_status" :tone="EVIDENCE_TONE[selectedNode.evidence_status]">
                            {{ t(`theory.evidence.${selectedNode.evidence_status}`) }}
                        </Badge>
                        <Badge :tone="REVIEW_TONE[selectedNode.review_status]">{{ t(`review.${selectedNode.review_status}`) }}</Badge>
                        <Badge v-if="untranslated(selectedNode.untranslated, 'name')" tone="info">{{ t('content.untranslated') }}</Badge>
                    </div>
                    <p v-if="axis === 'indeks' && selectedNode.kind === 'theory'" class="panel__muted">
                        {{ t('graph3d.index_value', { value: formatIndex(selectedNode.toe_index_inti) }) }}
                    </p>
                    <p v-if="axis === 'tahun'" class="panel__muted">{{ selectedNode.year_label || t('graph3d.no_year') }}</p>
                    <h3 class="panel__heading">{{ t('graph3d.neighbors') }}</h3>
                    <p v-if="!neighbors.length" class="panel__muted">{{ t('graph3d.neighbors_none') }}</p>
                    <ul v-else class="panel__list">
                        <li v-for="nb in neighbors" :key="nb.edge.id" class="panel__neighbor">
                            <span class="panel__muted">{{ nb.outgoing ? '→' : '←' }} {{ typeText(nb.edge) }}</span>
                            <button type="button" class="u-link panel__link" @click="select(nb.node.id, { focus: true })">
                                {{ nb.node?.name }}
                            </button>
                        </li>
                    </ul>
                </section>
                <p v-else class="panel__muted">{{ t('graph3d.hint') }}</p>

                <!-- Padanan aksesibel kanvas (docs/26 §Graf 3D): cari + daftar hasil yang bisa difokus. -->
                <section class="panel">
                    <label class="panel__title" for="g3d-search">{{ t('graph3d.search') }}</label>
                    <input id="g3d-search" v-model="query" type="search" class="g3d__search" autocomplete="off" />
                    <p v-if="!results.length" class="panel__muted">{{ t('graph3d.no_results') }}</p>
                    <ul v-else class="nodes">
                        <li v-for="node in results" :key="node.id">
                            <button
                                type="button"
                                class="nodes__item"
                                :class="{ 'nodes__item--on': selected === node.id }"
                                :aria-pressed="selected === node.id"
                                @click="select(node.id, { focus: true })"
                            >
                                <span class="nodes__name">{{ node.name }}</span>
                                <span class="nodes__meta">
                                    <span class="panel__muted">{{ t(`map.kind.${node.kind}`) }}</span>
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
    </div>
</template>

<style scoped>
.g3d {
    display: grid;
    gap: var(--sp-3);
}
.g3d__controls {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-3) var(--sp-5);
}
.g3d__group {
    display: grid;
    gap: var(--sp-1);
    min-width: 0;
}
.g3d__label {
    color: var(--mut);
    font-size: var(--fs-1);
    font-weight: var(--fw-semibold);
}
.g3d__chips {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-2);
}
.chip {
    display: inline-flex;
    align-items: center;
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-pill);
    background: var(--card);
    color: var(--ink);
    font: inherit;
    font-size: var(--fs-1);
    font-weight: var(--fw-medium);
    text-decoration: none;
    cursor: pointer;
    transition:
        border-color var(--t-hover),
        background-color var(--t-hover),
        color var(--t-hover);
}
.chip:hover {
    border-color: var(--ink);
}
.chip:disabled {
    color: var(--mut);
    cursor: default;
}
/* Chip aktif: isian --acc-tint, garis dan teks --acc, tebal 600 (docs/26 §Gaya Jenkins). */
.chip--on {
    border-color: var(--acc);
    background: var(--acc-tint);
    color: var(--acc);
    font-weight: var(--fw-semibold);
}
.g3d__axis-hint {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
}
.g3d__narrow {
    display: none;
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
}
.g3d__body {
    display: grid;
    grid-template-columns: minmax(0, 1fr) calc(var(--content-max) / 4);
    gap: var(--sp-5);
    align-items: start;
}
.g3d__stage {
    display: grid;
    gap: var(--sp-2);
    margin: 0;
    min-width: 0;
}
.g3d__surface {
    position: relative;
    height: calc(var(--node-h) * 12);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--bg);
    overflow: hidden;
    touch-action: none;
}
/* Lapisan label CSS2D menumpang di atas kanvas WebGL; klik tetap sampai ke kanvas. */
.g3d__surface :deep(.g3d-labels) {
    position: absolute;
    inset: 0;
    pointer-events: none;
}
.g3d__surface :deep(.g3d-label) {
    padding-bottom: var(--sp-2);
    color: var(--ink);
    font-family: var(--font-body);
    font-size: var(--fs-1);
    font-weight: var(--fw-medium);
    white-space: nowrap;
}
.g3d__surface :deep(.g3d-marker) {
    color: var(--mut);
    font-family: var(--font-body);
    font-size: var(--fs-1);
    white-space: nowrap;
}
.g3d__state-link {
    color: var(--ink);
    text-decoration: underline;
    text-decoration-color: var(--mut);
    text-underline-offset: var(--link-offset);
}
.g3d__legend {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2) var(--sp-4);
    color: var(--mut);
    font-size: var(--fs-1);
}
.g3d__legend-title {
    font-weight: var(--fw-semibold);
}
.g3d__legend-list {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-2) var(--sp-4);
    margin: 0;
    padding: 0;
    list-style: none;
}
.g3d__legend-item {
    display: flex;
    align-items: center;
    gap: var(--sp-2);
}
.g3d__swatch {
    width: var(--sp-6);
    height: var(--sp-2);
}
.g3d__panel {
    display: grid;
    gap: var(--sp-3);
    min-width: 0;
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
    font-weight: var(--fw-title);
}
.panel__heading {
    margin: var(--sp-2) 0 0;
    color: var(--mut);
    font-family: var(--font-body);
    font-size: var(--fs-1);
    font-weight: var(--fw-semibold);
}
.panel__badges {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
.panel__muted {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
}
.panel__list {
    display: grid;
    margin: 0;
    padding: 0;
    list-style: none;
}
.panel__neighbor {
    display: grid;
    padding: var(--sp-1) 0;
    border-top: var(--bw);
}
.panel__link {
    justify-self: start;
    min-height: var(--hit);
    padding: 0;
    border: 0;
    background: transparent;
    font: inherit;
    font-size: var(--fs-2);
    text-align: left;
    cursor: pointer;
}
.g3d__search {
    min-height: var(--hit);
    padding: 0 var(--sp-2);
    border: var(--bw);
    border-radius: var(--r-control);
    background: var(--card);
    color: var(--ink);
    font: inherit;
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
/* Simpul terpilih: garis kiri --line-strong --acc + isian --card (docs/26 §Gaya Jenkins). */
.nodes__item--on {
    padding-left: calc(var(--sp-2) - var(--line-strong));
    border-left: var(--line-strong) solid var(--acc);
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
    .g3d__body {
        grid-template-columns: minmax(0, 1fr);
    }
}
@media (max-width: 600px) {
    .g3d__narrow {
        display: block;
    }
}
</style>
