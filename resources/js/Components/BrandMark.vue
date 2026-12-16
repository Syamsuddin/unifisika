<script setup>
// Logo "Simpul Bertemu" (docs/26 §Logo): enam simpul kategori bertemu di satu pusat.
// Jari-jari dan pusat memakai currentColor; simpul memakai token --brand-* (palet terang untuk topbar arang).
const nodes = [
    { x: 60, y: 18, tone: 'core-gr' },
    { x: 96.4, y: 39, tone: 'classical' },
    { x: 96.4, y: 81, tone: 'math' },
    { x: 60, y: 102, tone: 'experiment' },
    { x: 23.6, y: 81, tone: 'extension' },
    { x: 23.6, y: 39, tone: 'core-qm' },
];
</script>

<template>
    <svg class="brand-mark" viewBox="0 0 120 120" aria-hidden="true" focusable="false">
        <g class="brand-mark__spokes">
            <line v-for="n in nodes" :key="`s-${n.tone}`" x1="60" y1="60" :x2="n.x" :y2="n.y" />
        </g>
        <circle
            v-for="n in nodes"
            :key="n.tone"
            :class="`brand-mark__node brand-mark__node--${n.tone}`"
            :cx="n.x"
            :cy="n.y"
            r="14"
        />
        <circle class="brand-mark__hub" cx="60" cy="60" r="18" />
    </svg>
</template>

<style scoped>
.brand-mark {
    width: var(--sp-6);
    height: var(--sp-6);
    flex: none;
}
.brand-mark__spokes {
    stroke: currentColor;
    stroke-width: 7;
    stroke-linecap: round;
}
.brand-mark__hub {
    fill: currentColor;
}
.brand-mark__node--core-gr { fill: var(--brand-core-gr); }
.brand-mark__node--classical { fill: var(--brand-classical); }
.brand-mark__node--math { fill: var(--brand-math); }
.brand-mark__node--experiment { fill: var(--brand-experiment); }
.brand-mark__node--extension { fill: var(--brand-extension); }
.brand-mark__node--core-qm { fill: var(--brand-core-qm); }
</style>
