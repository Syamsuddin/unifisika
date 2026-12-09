<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

// Garis waktu (docs/26 Timeline, docs/23 F-03): simpul dikelompokkan per `year_sort` dari yang
// terlama; simpul tanpa tahun berada di lajur terpisah di bawah sumbu. Warna kategori mengikuti
// pemetaan docs/26 (core diisi penuh dengan warna pilar, lainnya hanya garis tepi).
const props = defineProps({
    nodes: { type: Array, required: true }, // simpul teori dari store graf, sudah tersaring
    selected: { type: String, default: null }, // slug terpilih
    showUndated: { type: Boolean, default: true },
});
defineEmits(['select']);

const { t, locale } = useI18n();

const byName = (a, b) => a.name.localeCompare(b.name, locale.value);

const years = computed(() => {
    const groups = new Map();
    for (const node of props.nodes) {
        if (node.year_sort === null || node.year_sort === undefined) {
            continue;
        }
        if (!groups.has(node.year_sort)) {
            groups.set(node.year_sort, []);
        }
        groups.get(node.year_sort).push(node);
    }
    return [...groups.entries()].sort(([a], [b]) => a - b).map(([year, items]) => ({ year, items: items.sort(byName) }));
});

const undated = computed(() => props.nodes.filter((n) => n.year_sort === null || n.year_sort === undefined).sort(byName));

// Tahun sumbu tanpa pemisah ribuan; negatif = SM (docs/07 theories.year_sort).
function yearText(year) {
    return year < 0 ? t('timeline.bce', { year: String(-year) }) : String(year);
}

function catClass(node) {
    if (node.category === 'core') {
        return node.pillar === 'qm' ? 'cat--core-qm' : 'cat--core-gr';
    }
    return `cat--${node.category}`;
}
</script>

<template>
    <div class="timeline paper-grid">
        <ol class="timeline__axis">
            <li v-for="group in years" :key="group.year" class="timeline__row">
                <span class="timeline__year">{{ yearText(group.year) }}</span>
                <ul class="timeline__nodes">
                    <li v-for="node in group.items" :key="node.id">
                        <button
                            type="button"
                            class="tnode"
                            :class="[catClass(node), { 'tnode--on': selected === node.slug }]"
                            :aria-pressed="selected === node.slug"
                            @click="$emit('select', node.slug)"
                        >
                            <span class="tnode__name">{{ node.name }}</span>
                            <span v-if="node.year_label" class="tnode__year">{{ node.year_label }}</span>
                        </button>
                    </li>
                </ul>
            </li>
        </ol>

        <section v-if="showUndated && undated.length" class="timeline__undated" :aria-label="t('timeline.undated')">
            <h2 class="timeline__lane">{{ t('timeline.undated') }}</h2>
            <ul class="timeline__nodes">
                <li v-for="node in undated" :key="node.id">
                    <button
                        type="button"
                        class="tnode"
                        :class="[catClass(node), { 'tnode--on': selected === node.slug }]"
                        :aria-pressed="selected === node.slug"
                        @click="$emit('select', node.slug)"
                    >
                        <span class="tnode__name">{{ node.name }}</span>
                        <span v-if="node.year_label" class="tnode__year">{{ node.year_label }}</span>
                    </button>
                </li>
            </ul>
        </section>
    </div>
</template>

<style scoped>
.timeline {
    display: grid;
    gap: var(--sp-6);
    padding: var(--sp-4);
    border: var(--bw);
    border-radius: var(--r-card);
}
.timeline__axis {
    display: grid;
    margin: 0;
    padding: 0;
    list-style: none;
}
.timeline__row {
    display: grid;
    grid-template-columns: calc(var(--node-w) / 2) minmax(0, 1fr);
    gap: var(--sp-4);
}
.timeline__year {
    padding-top: var(--sp-3);
    color: var(--mut);
    font-family: var(--font-title);
    font-size: var(--fs-4);
    font-weight: var(--fw-title);
    line-height: var(--lh-title);
    text-align: right;
}
.timeline__nodes {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-2);
    margin: 0;
    padding: var(--sp-2) 0 var(--sp-4) var(--sp-4);
    border-left: var(--bw);
    list-style: none;
}
.timeline__undated {
    display: grid;
    gap: var(--sp-2);
    padding-top: var(--sp-4);
    border-top: var(--bw);
}
.timeline__undated .timeline__nodes {
    padding-left: 0;
    border-left: 0;
}
.timeline__lane {
    color: var(--mut);
    font-family: var(--font-body);
    font-size: var(--fs-2);
    font-weight: var(--fw-semibold);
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
    .timeline__row {
        grid-template-columns: minmax(0, 1fr);
        gap: var(--sp-1);
    }
    .timeline__year {
        padding-top: 0;
        text-align: left;
    }
}
</style>
