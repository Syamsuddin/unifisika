<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import Badge from './Badge.vue';

// Peta rezim (docs/26 RegimeChart; docs/23 F-10). Sumbu datar = log10 nilai sumbu. Pengodean (keputusan
// pemilik 2026-12-08, docs/26): teruji = isi penuh warna kategori; ekstrapolasi = garis tepi putus 6-4
// tanpa isi; batas kabur = ujung bergaris titik 1-4, batas tegas = ujung garis penuh; gap = latar --grid
// berlabel. Koordinat SVG memakai persen sehingga pola garis tidak ikut terskala.
const props = defineProps({
    domain: { type: Object, required: true }, // { min, max } log10
    bands: { type: Array, required: true }, // [{ theory, regimes: [{ id, min_exp, max_exp, tested, fuzzy, review_status }] }]
    gaps: { type: Array, required: true }, // [{ min, max }]
});
defineEmits(['select']);

const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };
const MAX_TICKS = 8;

const { t, locale } = useI18n();

// Rentang tampil dibulatkan ke pangkat bulat agar tanda sumbu jatuh pada 10^n.
const view = computed(() => {
    let lo = Math.floor(props.domain.min);
    let hi = Math.ceil(props.domain.max);
    if (hi === lo) {
        lo -= 1;
        hi += 1;
    }
    return { lo, hi, span: hi - lo };
});

const ticks = computed(() => {
    const { lo, hi, span } = view.value;
    const step = Math.max(1, Math.ceil(span / MAX_TICKS));
    const out = [];
    for (let v = lo; v <= hi; v += step) {
        out.push(v);
    }
    return out;
});

function pct(v) {
    return ((v - view.value.lo) / view.value.span) * 100;
}

function x(v) {
    return `${pct(v)}%`;
}

function width(min, max) {
    return `${pct(max) - pct(min)}%`;
}

const numberFormat = computed(() => new Intl.NumberFormat(locale.value, { maximumFractionDigits: 2 }));

function exp(v) {
    return numberFormat.value.format(v);
}

function rangeText(min, max) {
    return t('regime.range_text', { min: exp(min), max: exp(max) });
}

function catClass(theory) {
    if (theory.category === 'core') {
        return theory.pillar === 'qm' ? 'cat--core-qm' : 'cat--core-gr';
    }
    return `cat--${theory.category}`;
}

function regimeTitle(regime) {
    return [
        rangeText(regime.min_exp, regime.max_exp),
        t(regime.tested ? 'regime.tested' : 'regime.extrapolated'),
        t(regime.fuzzy ? 'regime.fuzzy' : 'regime.sharp'),
        t(`review.${regime.review_status}`),
    ].join(' · ');
}
</script>

<template>
    <div class="chart-scroll">
        <div class="chart">
            <div class="row row--gaps">
                <span class="row__label muted">{{ t('regime.gap') }}</span>
                <svg class="track" aria-hidden="true" focusable="false">
                    <g v-for="gap in props.gaps" :key="`gap-${gap.min}`">
                        <rect class="gap" :x="x(gap.min)" y="0" :width="width(gap.min, gap.max)" height="100%" />
                        <text class="gap__text" :x="`${(pct(gap.min) + pct(gap.max)) / 2}%`" y="50%">{{ t('regime.gap') }}</text>
                    </g>
                </svg>
            </div>

            <div v-for="band in props.bands" :key="band.theory.id" class="row" :class="catClass(band.theory)">
                <div class="row__label">
                    <button type="button" class="link u-link" @click="$emit('select', band.theory.slug)">{{ band.theory.name }}</button>
                    <Badge v-if="band.theory.review_status !== 'verified'" :tone="REVIEW_TONE[band.theory.review_status]">
                        {{ t(`review.${band.theory.review_status}`) }}
                    </Badge>
                </div>
                <svg class="track" role="img" :aria-label="band.theory.name">
                    <rect
                        v-for="gap in props.gaps"
                        :key="`g-${gap.min}`"
                        class="gap"
                        :x="x(gap.min)"
                        y="0"
                        :width="width(gap.min, gap.max)"
                        height="100%"
                    />
                    <g v-for="regime in band.regimes" :key="regime.id">
                        <title>{{ regimeTitle(regime) }}</title>
                        <rect
                            class="band"
                            :class="regime.tested ? 'band--tested' : 'band--extrapolated'"
                            :x="x(regime.min_exp)"
                            y="25%"
                            :width="width(regime.min_exp, regime.max_exp)"
                            height="50%"
                        />
                        <line
                            v-for="end in [regime.min_exp, regime.max_exp]"
                            :key="end"
                            class="edge"
                            :class="{ 'edge--fuzzy': regime.fuzzy }"
                            :x1="x(end)"
                            :x2="x(end)"
                            y1="0"
                            y2="100%"
                        />
                    </g>
                </svg>
            </div>

            <div class="row row--axis">
                <span class="row__label" />
                <div class="ticks">
                    <span
                        v-for="tick in ticks"
                        :key="tick"
                        class="tick"
                        :class="{ 'tick--first': tick === view.lo, 'tick--last': tick === view.hi }"
                        :style="{ left: x(tick) }"
                    >
                        10<sup>{{ exp(tick) }}</sup>
                    </span>
                </div>
            </div>
        </div>

        <ul class="legend" :aria-label="t('regime.legend')">
            <li v-for="item in ['tested', 'extrapolated', 'fuzzy', 'gap']" :key="item" class="legend__item">
                <svg class="legend__swatch" aria-hidden="true" focusable="false">
                    <rect v-if="item === 'gap'" class="gap" x="0" y="0" width="100%" height="100%" />
                    <rect v-else-if="item !== 'fuzzy'" class="band" :class="`band--${item}`" x="10%" y="25%" width="80%" height="50%" />
                    <line v-else class="edge edge--fuzzy" x1="50%" x2="50%" y1="0" y2="100%" />
                </svg>
                {{ t(`regime.${item}`) }}
            </li>
        </ul>
    </div>
</template>

<style scoped>
.chart-scroll {
    display: grid;
    gap: var(--sp-3);
    overflow-x: auto;
}
.chart {
    display: grid;
    gap: var(--sp-1);
    min-width: calc(var(--node-w) * 3);
}
.row {
    display: grid;
    grid-template-columns: var(--node-w) minmax(0, 1fr);
    align-items: center;
    gap: var(--sp-3);
}
.row__label {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-1) var(--sp-2);
    font-size: var(--fs-2);
}
.muted {
    color: var(--mut);
}
.track {
    display: block;
    width: 100%;
    height: var(--sp-6);
    overflow: visible;
}
.gap {
    fill: var(--grid);
}
.gap__text {
    fill: var(--mut);
    font-size: var(--fs-1);
    text-anchor: middle;
    dominant-baseline: middle;
}
.band {
    stroke: var(--cat-color);
    stroke-width: calc(var(--bw-size) * 2);
}
.band--tested {
    fill: var(--cat-color);
}
.band--extrapolated {
    fill: none;
    stroke-dasharray: 6 4;
}
.edge {
    stroke: var(--ink);
    stroke-width: calc(var(--bw-size) * 2);
}
.edge--fuzzy {
    stroke-dasharray: 1 4;
}
.legend .band {
    --cat-color: var(--mut);
}
.ticks {
    position: relative;
    height: var(--sp-5);
    color: var(--mut);
    font-size: var(--fs-1);
}
.tick {
    position: absolute;
    top: 0;
    transform: translateX(-50%);
    white-space: nowrap;
}
/* Tanda di kedua ujung tidak melewati tepi grafik. */
.tick--first {
    transform: none;
}
.tick--last {
    transform: translateX(-100%);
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
.legend {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-2) var(--sp-4);
    margin: 0;
    padding: 0;
    list-style: none;
    color: var(--mut);
    font-size: var(--fs-1);
}
.legend__item {
    display: inline-flex;
    align-items: center;
    gap: var(--sp-2);
}
.legend__swatch {
    width: var(--sp-6);
    height: var(--sp-4);
    overflow: visible;
}
.cat--math {
    --cat-color: var(--cat-math);
}
.cat--classical {
    --cat-color: var(--cat-classical);
}
.cat--old_quantum {
    --cat-color: var(--cat-old-quantum);
}
.cat--extension {
    --cat-color: var(--cat-extension);
}
.cat--core-gr {
    --cat-color: var(--cat-core-gr);
}
.cat--core-qm {
    --cat-color: var(--cat-core-qm);
}
@media (max-width: 600px) {
    .row {
        grid-template-columns: calc(var(--node-w) / 2) minmax(0, 1fr);
    }
}
</style>
