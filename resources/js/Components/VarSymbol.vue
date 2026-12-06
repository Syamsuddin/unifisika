<script setup>
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useGraphStore } from '../stores/graph';

// Simbol variabel yang bisa diklik (docs/26 VarSymbol): membuka Variabel: detail, tempat teori
// pemakai dan tepi di antaranya disorot (docs/23 F-07). Bila dipakai di modal kartu, modal ditutup.
const props = defineProps({
    variable: { type: Object, required: true }, // { slug, symbol, name }
});

const { t } = useI18n();
const graph = useGraphStore();
</script>

<template>
    <Link
        :href="`/variabel/${encodeURIComponent(props.variable.slug)}`"
        class="var"
        :title="props.variable.name"
        :aria-label="t('variable.open', { name: props.variable.name, symbol: props.variable.symbol })"
        @click="graph.closeCard()"
        >{{ props.variable.symbol }}</Link
    >
</template>

<style scoped>
.var {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: var(--hit);
    min-height: var(--hit);
    padding: 0 var(--sp-2);
    border-radius: var(--r-control);
    color: var(--acc);
    font-family: var(--font-math);
    font-size: var(--fs-3);
    text-decoration: none;
    transition: background-color var(--t-hover);
}
.var:hover {
    background: var(--grid);
}
.var:focus-visible {
    outline: var(--focus-ring);
}
@media (prefers-reduced-motion: reduce) {
    .var {
        transition: none;
    }
}
</style>
