<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { EDGE_STYLE, createRelationMap } from '../views/cytoscape';

// Kanvas graf + legenda (docs/26 GraphCanvas). Warna tidak pernah satu-satunya pembeda: setiap tipe
// tepi di legenda punya pola garis dan nama.
const props = defineProps({
    nodes: { type: Array, required: true },
    edges: { type: Array, required: true },
    visibleIds: { type: Set, required: true },
    selection: { type: Object, default: null },
    label: { type: String, required: true },
});
const emit = defineEmits(['node-tap', 'edge-tap', 'clear']);

const { t } = useI18n();
const container = ref(null);
let map = null;

const LEGEND_LABEL = {
    relation: (type) => t(`relation.${type}`),
    experiment: (type) => t(`outcome.${type}`),
    problem: (type) => t(`problem_role.${type}`),
};

// Legenda hanya untuk tipe tepi yang benar-benar ada di graf.
const legend = computed(() => {
    const seen = new Map();
    for (const edge of props.edges) {
        if (!seen.has(edge.type) && EDGE_STYLE[edge.type]) {
            seen.set(edge.type, { type: edge.type, text: LEGEND_LABEL[edge.kind]?.(edge.type) ?? edge.type, ...EDGE_STYLE[edge.type] });
        }
    }
    return [...seen.values()];
});

function build() {
    map?.destroy();
    map = createRelationMap(container.value, {
        nodes: props.nodes,
        edges: props.edges,
        onNodeTap: (id) => emit('node-tap', id),
        onEdgeTap: (id) => emit('edge-tap', id),
        onBackgroundTap: () => emit('clear'),
    });
    map.setVisible(props.visibleIds);
    map.highlight(props.selection);
}

onMounted(build);
onBeforeUnmount(() => map?.destroy());

// Graf dimuat ulang (mis. ganti bahasa) → gambar ulang dari salinan baru di store.
watch(() => [props.nodes, props.edges], build);
watch(
    () => props.visibleIds,
    (ids) => map?.setVisible(ids),
);
watch(
    () => props.selection,
    (selection) => map?.highlight(selection),
);

defineExpose({ fit: () => map?.fit() });
</script>

<template>
    <figure class="canvas">
        <div ref="container" class="canvas__surface" role="img" :aria-label="label" />
        <figcaption class="canvas__legend">
            <span class="canvas__legend-title">{{ t('map.legend_edges') }}</span>
            <ul class="canvas__legend-list">
                <li v-for="item in legend" :key="item.type" class="canvas__legend-item">
                    <svg class="canvas__swatch" viewBox="0 0 32 8" aria-hidden="true">
                        <line
                            x1="0"
                            y1="4"
                            x2="32"
                            y2="4"
                            :style="{ stroke: `var(${item.color})` }"
                            :stroke-width="item.width ?? 1"
                            :stroke-dasharray="item.dash ? item.dash.join(' ') : null"
                        />
                    </svg>
                    <span>{{ item.text }}</span>
                </li>
            </ul>
        </figcaption>
    </figure>
</template>

<style scoped>
.canvas {
    display: grid;
    gap: var(--sp-2);
    margin: 0;
    min-width: 0;
}
.canvas__surface {
    height: calc(var(--node-h) * 12);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--bg);
    overflow: hidden;
}
.canvas__legend {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2) var(--sp-4);
    color: var(--mut);
    font-size: var(--fs-1);
}
.canvas__legend-title {
    font-weight: var(--fw-semibold);
}
.canvas__legend-list {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-2) var(--sp-4);
    margin: 0;
    padding: 0;
    list-style: none;
}
.canvas__legend-item {
    display: inline-flex;
    align-items: center;
    gap: var(--sp-2);
}
.canvas__swatch {
    width: var(--sp-6);
    height: var(--sp-2);
}
@media (max-width: 600px) {
    .canvas__surface {
        height: calc(var(--node-h) * 8);
    }
}
</style>
