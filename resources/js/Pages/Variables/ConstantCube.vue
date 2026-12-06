<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import StateBlock from '../../Components/StateBlock.vue';
import VarSymbol from '../../Components/VarSymbol.vue';
import { useGraphStore } from '../../stores/graph';

// Kubus konstanta (docs/23 F-08). Sudut dihitung AnalysisService dari graf; halaman menata diagram
// kubus (dekoratif, bisa diklik), daftar delapan sudut sebagai padanan yang bisa difokus, dan panel
// teori sudut terpilih. Store graf dimuat untuk kartu teori (modal).
const props = defineProps({
    cube: { type: Object, required: true },
});

const EVIDENCE_TONE = { established: 'ok', partial: 'info', speculative: 'warn', refuted: 'danger' };
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

// Proyeksi miring diagram: sumbu c ke kanan, G ke atas, ħ ke belakang (satuan viewBox SVG).
const ORIGIN = { x: 60, y: 250 };
const EDGE = 150;
const DEPTH = 70;

const page = usePage();
const { t, n } = useI18n();
const graph = useGraphStore();

onMounted(() => graph.ensure(page.props.locale));

const axes = computed(() => Object.fromEntries(props.cube.axes.map((axis) => [axis.key, axis])));
const axisLabel = (key) => axes.value[key]?.variable?.symbol ?? t(`variable.cube.axis.${key}`);

const corners = computed(() =>
    props.cube.corners.map((corner) => {
        const has = (key) => corner.constants.includes(key);
        return {
            ...corner,
            label: corner.constants.length ? corner.constants.map(axisLabel).join(' · ') : t('variable.cube.none'),
            x: ORIGIN.x + (has('c') ? EDGE : 0) + (has('hbar') ? DEPTH : 0),
            y: ORIGIN.y - (has('G') ? EDGE : 0) - (has('hbar') ? DEPTH : 0),
        };
    }),
);

// Rusuk kubus: pasangan sudut yang berbeda tepat satu konstanta. Rusuk yang menyentuh sudut
// tersembunyi (hanya ħ, belakang-bawah-kiri pada proyeksi ini) digambar putus-putus.
const edges = computed(() => {
    const list = corners.value;
    const pairs = [];
    list.forEach((a, i) =>
        list.slice(i + 1).forEach((b) => {
            const diff = [...a.constants.filter((k) => !b.constants.includes(k)), ...b.constants.filter((k) => !a.constants.includes(k))];
            if (diff.length === 1) pairs.push({ key: `${a.key}|${b.key}`, a, b, back: a.key === 'hbar' || b.key === 'hbar' });
        }),
    );
    return pairs;
});

const emptyCount = computed(() => corners.value.filter((c) => c.empty).length);

const selectedKey = ref(props.cube.corners.at(-1)?.key ?? null);
const selected = computed(() => corners.value.find((c) => c.key === selectedKey.value) ?? null);

function select(key) {
    selectedKey.value = key;
}
</script>

<template>
    <Head :title="t('variable.cube.title')" />
    <AppShell>
        <div class="cube">
            <header class="cube__head">
                <h1 class="cube__title">{{ t('variable.cube.title') }}</h1>
                <p class="cube__intro">{{ t('variable.cube.intro') }}</p>
                <p class="cube__axes">
                    <span>{{ t('variable.cube.axes') }}</span>
                    <template v-for="axis in props.cube.axes" :key="axis.key">
                        <VarSymbol v-if="axis.variable" :variable="axis.variable" />
                        <span v-else class="cube__axis-missing">{{ t(`variable.cube.axis.${axis.key}`) }}</span>
                    </template>
                </p>
            </header>

            <!-- Kartu teori bergantung pada store graf; gagal dimuat tidak menyembunyikan kubus. -->
            <StateBlock v-if="graph.status === 'error'" kind="error" :message="t('variable.cube.graph_error')" @retry="graph.retry()" />

            <StateBlock v-if="!props.cube.total" kind="empty" :message="t('variable.cube.empty')" />

            <div v-else class="cube__body">
                <section class="cube__map" :aria-label="t('variable.cube.corners')">
                    <p class="cube__summary">
                        {{ t('variable.cube.summary', { theories: n(props.cube.total), empty: n(emptyCount) }) }}
                    </p>

                    <svg class="diagram" viewBox="0 0 340 300" aria-hidden="true" focusable="false">
                        <line
                            v-for="edge in edges"
                            :key="edge.key"
                            :x1="edge.a.x"
                            :y1="edge.a.y"
                            :x2="edge.b.x"
                            :y2="edge.b.y"
                            class="diagram__edge"
                            :class="{ 'diagram__edge--back': edge.back }"
                        />
                        <g
                            v-for="corner in corners"
                            :key="corner.key"
                            class="diagram__corner"
                            :class="{ 'diagram__corner--empty': corner.empty, 'diagram__corner--active': corner.key === selectedKey }"
                            @click="select(corner.key)"
                        >
                            <circle :cx="corner.x" :cy="corner.y" r="20" />
                            <text :x="corner.x" :y="corner.y" class="diagram__count">{{ n(corner.theories.length) }}</text>
                            <text :x="corner.x" :y="corner.y + 34" class="diagram__label diagram__label--halo">{{ corner.label }}</text>
                            <text :x="corner.x" :y="corner.y + 34" class="diagram__label">{{ corner.label }}</text>
                        </g>
                    </svg>

                    <ul class="corners">
                        <li v-for="corner in corners" :key="corner.key">
                            <button
                                type="button"
                                class="corner"
                                :class="{ 'corner--empty': corner.empty }"
                                :aria-pressed="corner.key === selectedKey"
                                @click="select(corner.key)"
                            >
                                <span class="corner__label">{{ corner.label }}</span>
                                <span class="corner__count">{{ t('variable.cube.theory_count', { n: n(corner.theories.length) }) }}</span>
                                <Badge v-if="corner.empty" tone="warn">{{ t('variable.cube.empty_corner') }}</Badge>
                            </button>
                        </li>
                    </ul>
                </section>

                <section v-if="selected" class="panel" aria-labelledby="cube-selected" aria-live="polite">
                    <h2 id="cube-selected" class="panel__title">
                        {{ t('variable.cube.selected', { corner: selected.label }) }}
                        <span class="panel__count">{{ n(selected.theories.length) }}</span>
                    </h2>
                    <p class="panel__hint">
                        {{ t('variable.cube.established_count', { n: n(selected.established) }) }}
                    </p>
                    <StateBlock
                        v-if="selected.empty"
                        kind="empty"
                        :message="selected.theories.length ? t('variable.cube.empty_established') : t('variable.cube.empty_corner_hint')"
                    />
                    <ul v-if="selected.theories.length" class="theories">
                        <li v-for="theory in selected.theories" :key="theory.id" class="theory">
                            <button type="button" class="link" @click="graph.openCard(theory.slug)">{{ theory.name }}</button>
                            <Badge :tone="EVIDENCE_TONE[theory.evidence_status]">{{
                                t(`theory.evidence.${theory.evidence_status}`)
                            }}</Badge>
                            <Badge v-if="theory.review_status !== 'verified'" :tone="REVIEW_TONE[theory.review_status]">{{
                                t(`review.${theory.review_status}`)
                            }}</Badge>
                            <Badge v-if="theory.untranslated.length" tone="info">{{ t('content.untranslated') }}</Badge>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </AppShell>
</template>

<style scoped>
.cube {
    display: grid;
    gap: var(--sp-5);
}
.cube__head {
    display: grid;
    gap: var(--sp-2);
}
.cube__title {
    margin: 0;
    font-family: var(--font-title);
    font-weight: var(--fw-title);
    font-size: var(--fs-5);
    line-height: var(--lh-title);
}
.cube__intro,
.cube__summary,
.panel__hint {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-2);
    line-height: var(--lh-body);
}
.cube__axes {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-2);
}
.cube__axis-missing {
    font-family: var(--font-math);
    font-size: var(--fs-3);
}
.cube__body {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    align-items: start;
    gap: var(--sp-5);
}
.cube__map {
    display: grid;
    gap: var(--sp-3);
}
.diagram {
    width: 100%;
    max-width: calc(var(--node-w) * 2);
}
.diagram__edge {
    stroke: var(--mut);
    stroke-width: var(--bw-size);
}
.diagram__edge--back {
    stroke-dasharray: 3 3;
}
.diagram__corner {
    cursor: pointer;
}
.diagram__corner circle {
    fill: var(--card);
    stroke: var(--ink);
    stroke-width: var(--bw-size);
    transition: stroke var(--t-hover);
}
.diagram__corner--empty circle {
    stroke: var(--mut);
    stroke-dasharray: 3 3;
}
.diagram__corner--active circle {
    stroke: var(--acc);
    stroke-width: calc(var(--bw-size) * 2);
}
.diagram__count,
.diagram__label {
    fill: var(--ink);
    text-anchor: middle;
    dominant-baseline: middle;
}
.diagram__count {
    font-size: var(--fs-2);
    font-weight: var(--fw-semibold);
}
.diagram__label {
    font-family: var(--font-math);
    font-size: var(--fs-1);
}
/* Salinan label di belakangnya, bergaris tebal warna latar: label tetap terbaca di atas rusuk. */
.diagram__label--halo {
    fill: var(--bg);
    stroke: var(--bg);
    stroke-width: calc(var(--bw-size) * 4);
    stroke-linejoin: round;
}
.diagram__corner--empty .diagram__count {
    fill: var(--mut);
}
.corners,
.theories {
    display: grid;
    gap: var(--sp-2);
    margin: 0;
    padding: 0;
    list-style: none;
}
.corners {
    grid-template-columns: repeat(auto-fill, minmax(var(--node-w), 1fr));
}
.corner {
    display: grid;
    justify-items: start;
    gap: var(--sp-1);
    width: 100%;
    min-height: var(--hit);
    padding: var(--sp-2) var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
    color: var(--ink);
    font: inherit;
    text-align: left;
    cursor: pointer;
    transition: border-color var(--t-hover);
}
.corner--empty {
    border-style: dashed;
}
.corner[aria-pressed='true'] {
    border-color: var(--acc);
}
.corner__label {
    font-family: var(--font-math);
    font-size: var(--fs-3);
}
.corner__count {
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
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: var(--sp-2);
    margin: 0;
    font-size: var(--fs-4);
    font-weight: var(--fw-semibold);
}
.panel__count {
    color: var(--mut);
    font-size: var(--fs-2);
    font-weight: var(--fw-regular);
}
.theory {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: var(--sp-1) var(--sp-2);
    font-size: var(--fs-2);
}
.link {
    min-height: var(--hit);
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--acc);
    font: inherit;
    text-align: left;
    cursor: pointer;
}
.link:hover {
    text-decoration: underline;
}
@media (max-width: 980px) {
    .cube__body {
        grid-template-columns: minmax(0, 1fr);
    }
}
@media (prefers-reduced-motion: reduce) {
    .diagram__corner circle,
    .corner {
        transition: none;
    }
}
</style>
