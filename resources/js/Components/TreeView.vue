<script setup>
import { useI18n } from 'vue-i18n';
import { UNIFIES_LINE_WIDTH } from '../views/tree';
import Badge from './Badge.vue';

// Pohon penyatuan (docs/26 TreeView, docs/23 F-09): daftar bersarang induk → anak hasil
// views/tree.js. Garis penghubung = tepi unifies (garis penuh `--data-emph`, tebal dari adaptor).
// Warna kategori mengikuti pemetaan docs/26 (core diisi penuh warna pilar, lainnya garis tepi).
defineProps({
    items: { type: Array, required: true }, // simpul pohon: { key, node, edge, cycle, children }
    selected: { type: String, default: null }, // slug terpilih
    root: { type: Boolean, default: true },
});
defineEmits(['select']);

const { t } = useI18n();
const lineWidth = `${UNIFIES_LINE_WIDTH}px`;

function catClass(node) {
    if (node.category === 'core') {
        return node.pillar === 'qm' ? 'cat--core-qm' : 'cat--core-gr';
    }
    return `cat--${node.category}`;
}
</script>

<template>
    <ul class="tree" :class="{ 'tree--sub': !root, 'tree--root paper-grid': root }">
        <li v-for="item in items" :key="item.key" class="tree__item">
            <div class="tree__row">
                <button
                    type="button"
                    class="tnode"
                    :class="[catClass(item.node), { 'tnode--on': selected === item.node.slug }]"
                    :aria-pressed="selected === item.node.slug"
                    @click="$emit('select', item.node.slug)"
                >
                    <span class="tnode__name">{{ item.node.name }}</span>
                    <span v-if="item.node.year_label" class="tnode__year">{{ item.node.year_label }}</span>
                </button>
                <div v-if="item.edge || item.cycle || item.node.review_status === 'unverified'" class="tree__meta">
                    <span v-if="item.edge?.label" class="tree__label">{{ item.edge.label }}</span>
                    <Badge v-if="item.edge?.review_status === 'unverified'" tone="warn">{{ t('tree.edge_unverified') }}</Badge>
                    <Badge v-if="item.node.review_status === 'unverified'" tone="warn">{{ t('review.unverified') }}</Badge>
                    <Badge v-if="item.cycle" tone="danger">{{ t('tree.cycle') }}</Badge>
                </div>
            </div>
            <TreeView
                v-if="item.children.length"
                :items="item.children"
                :selected="selected"
                :root="false"
                @select="$emit('select', $event)"
            />
        </li>
    </ul>
</template>

<style scoped>
.tree {
    display: grid;
    gap: var(--sp-3);
    margin: 0;
    padding: 0;
    list-style: none;
}
.tree--root {
    padding: var(--sp-4);
    border: var(--bw);
    border-radius: var(--r-card);
}
.tree--sub {
    margin-top: var(--sp-3);
    margin-left: var(--sp-4);
    padding-left: var(--sp-4);
    border-left: v-bind(lineWidth) solid var(--data-emph);
}
.tree--sub > .tree__item {
    position: relative;
}
.tree--sub > .tree__item::before {
    content: '';
    position: absolute;
    top: calc(var(--node-h) / 2);
    left: calc(-1 * var(--sp-4));
    width: var(--sp-4);
    border-top: v-bind(lineWidth) solid var(--data-emph);
}
.tree__row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
.tree__meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    min-width: 0;
}
.tree__label {
    color: var(--mut);
    font-size: var(--fs-1);
}
.tnode {
    display: grid;
    align-content: center;
    gap: var(--sp-1);
    width: var(--node-w);
    max-width: 100%;
    min-height: var(--node-h);
    padding: var(--sp-2) var(--sp-3);
    border: var(--bw-size) solid var(--cat-color);
    border-radius: var(--node-r);
    background: var(--card);
    color: var(--ink);
    font: inherit;
    text-align: left;
    cursor: pointer;
    transition: border-color var(--t-hover);
}
.tnode:focus-visible {
    outline: var(--focus-ring);
    outline-offset: var(--sp-1);
}
.tnode--on {
    outline: var(--focus-ring);
}
.tnode__name {
    font-size: var(--fs-1);
    font-weight: var(--fw-medium);
    line-height: var(--lh-title);
}
.tnode__year {
    color: var(--mut);
    font-size: var(--fs-1);
}
.cat--core-gr,
.cat--core-qm {
    background: var(--cat-color);
    color: var(--card);
}
.cat--core-gr .tnode__year,
.cat--core-qm .tnode__year {
    color: var(--card);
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
    .tree--sub {
        margin-left: var(--sp-2);
        padding-left: var(--sp-3);
    }
    .tree--sub > .tree__item::before {
        left: calc(-1 * var(--sp-3));
        width: var(--sp-3);
    }
}
</style>
