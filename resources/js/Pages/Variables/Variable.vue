<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import GraphCanvas from '../../Components/GraphCanvas.vue';
import StateBlock from '../../Components/StateBlock.vue';
import { useGraphStore } from '../../stores/graph';

// Variabel: detail (docs/26 pola detail; docs/23 F-07). Identitas, perubahan makna, sumber, dan
// teori pemakai dari server; sorotan graf (teori pemakai + tepi di antaranya) dari store graf.
const props = defineProps({
    variable: { type: Object, required: true },
});

const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

const page = usePage();
const { t, n } = useI18n();
const graph = useGraphStore();

onMounted(() => graph.ensure(page.props.locale));

// Peta relasi antarteori saja; eksperimen dan masalah terbuka tidak relevan untuk sorotan variabel.
const nodes = computed(() => (graph.data?.nodes ?? []).filter((node) => node.kind === 'theory'));
const edges = computed(() => (graph.data?.edges ?? []).filter((edge) => edge.kind === 'relation'));
const visibleIds = computed(() => new Set(nodes.value.map((node) => node.id)));

const users = computed(() => props.variable.theories.map((theory) => theory.id).filter((id) => visibleIds.value.has(id)));
const selection = computed(() => ({ nodes: users.value }));
const innerEdgeCount = computed(() => {
    const set = new Set(users.value);
    return edges.value.filter((edge) => set.has(edge.source) && set.has(edge.target)).length;
});
const canvasLabel = computed(() =>
    t('variable.detail.canvas_label', { symbol: props.variable.symbol, theories: users.value.length, edges: innerEdgeCount.value }),
);

function openTheory(id) {
    const node = graph.nodeById.get(id);
    if (node?.kind === 'theory') {
        graph.openCard(node.slug);
    }
}
</script>

<template>
    <Head :title="`${variable.symbol} — ${variable.name}`" />
    <AppShell>
        <article class="variable">
            <Link href="/variabel" class="variable__back">{{ t('variable.detail.back') }}</Link>

            <header class="variable__head">
                <span class="variable__symbol" aria-hidden="true">{{ variable.symbol }}</span>
                <div class="variable__id">
                    <h1 class="variable__title">
                        <span class="visually-hidden">{{ variable.symbol }} — </span>{{ variable.name }}
                    </h1>
                    <div class="badges">
                        <Badge tone="info">{{ t(`admin.variable.kinds.${variable.kind}`) }}</Badge>
                        <Badge v-if="variable.is_generic" tone="info">{{ t('variable.generic') }}</Badge>
                        <Badge :tone="REVIEW_TONE[variable.review_status]">{{ t(`review.${variable.review_status}`) }}</Badge>
                        <Badge v-if="variable.untranslated.includes('name')" tone="info">{{ t('content.untranslated') }}</Badge>
                    </div>
                </div>
            </header>

            <dl class="facts">
                <div class="facts__row">
                    <dt>{{ t('variable.unit') }}</dt>
                    <dd class="math">{{ variable.unit }}</dd>
                </div>
                <div class="facts__row">
                    <dt>{{ t('variable.dimension') }}</dt>
                    <dd class="math">{{ variable.dimension }}</dd>
                </div>
                <div v-if="variable.value" class="facts__row">
                    <dt>{{ t('variable.value') }}</dt>
                    <dd class="math">{{ variable.value }}</dd>
                </div>
            </dl>

            <section v-if="variable.evolution" class="variable__section">
                <h2 class="variable__heading">
                    {{ t('variable.detail.evolution') }}
                    <Badge v-if="variable.untranslated.includes('evolution')" tone="info">{{ t('content.untranslated') }}</Badge>
                </h2>
                <p class="variable__text">{{ variable.evolution }}</p>
            </section>

            <section class="variable__section">
                <h2 class="variable__heading">{{ t('variable.detail.highlight') }}</h2>
                <StateBlock v-if="!variable.theories.length" kind="empty" :message="t('variable.detail.theories_empty')" />
                <StateBlock v-else-if="graph.status === 'loading' || graph.status === 'idle'" kind="loading" />
                <StateBlock
                    v-else-if="graph.status === 'error'"
                    kind="error"
                    :message="t('variable.detail.graph_error')"
                    @retry="graph.retry()"
                />
                <template v-else>
                    <p class="variable__muted">
                        {{ t('variable.detail.highlight_count', { theories: n(users.length), edges: n(innerEdgeCount) }) }}
                    </p>
                    <GraphCanvas
                        :nodes="nodes"
                        :edges="edges"
                        :visible-ids="visibleIds"
                        :selection="selection"
                        :label="canvasLabel"
                        @node-tap="openTheory"
                    />
                </template>
            </section>

            <section class="variable__section">
                <h2 class="variable__heading">{{ t('variable.detail.theories') }}</h2>
                <StateBlock v-if="!variable.theories.length" kind="empty" :message="t('variable.detail.theories_empty')" />
                <ul v-else class="list">
                    <li v-for="theory in variable.theories" :key="theory.slug" class="list__item">
                        <Link :href="`/teori/${theory.slug}`" class="list__link">{{ theory.name }}</Link>
                        <span v-if="theory.year_label" class="variable__muted">{{ theory.year_label }}</span>
                        <span v-if="theory.note">— {{ theory.note }}</span>
                        <Badge v-if="theory.untranslated.length" tone="info">{{ t('content.untranslated') }}</Badge>
                    </li>
                </ul>
            </section>

            <section class="variable__section">
                <h2 class="variable__heading">{{ t('variable.detail.sources') }}</h2>
                <p v-if="!variable.sources.length" class="variable__muted">{{ t('variable.detail.sources_empty') }}</p>
                <ul v-else class="list">
                    <li v-for="source in variable.sources" :key="source.title" class="list__item">
                        <a v-if="source.url" :href="source.url" class="list__link" rel="noopener noreferrer" target="_blank">{{
                            source.title
                        }}</a>
                        <span v-else>{{ source.title }}</span>
                        <span v-if="source.authors || source.year" class="variable__muted">
                            {{ [source.authors, source.year].filter(Boolean).join(', ') }}
                        </span>
                    </li>
                </ul>
            </section>
        </article>
    </AppShell>
</template>

<style scoped>
.variable {
    display: grid;
    gap: var(--sp-5);
    min-width: 0;
}
.variable__back {
    justify-self: start;
    display: inline-flex;
    align-items: center;
    min-height: var(--hit);
    color: var(--acc);
}
.variable__head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-5);
}
.variable__symbol {
    color: var(--acc);
    font-family: var(--font-math);
    font-size: var(--fs-6);
    line-height: var(--lh-title);
}
.variable__id {
    display: grid;
    gap: var(--sp-2);
    min-width: 0;
}
.variable__title {
    font-size: var(--fs-5);
}
.badges {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-2);
}
.facts {
    display: grid;
    gap: var(--sp-2);
    margin: 0;
}
.facts__row {
    display: grid;
    grid-template-columns: calc(var(--node-w) * 0.75) minmax(0, 1fr);
    gap: var(--sp-3);
}
.facts dt {
    color: var(--mut);
    font-size: var(--fs-2);
}
.facts dd {
    margin: 0;
    overflow-wrap: anywhere;
}
.math {
    font-family: var(--font-math);
}
.variable__section {
    display: grid;
    gap: var(--sp-3);
    padding-top: var(--sp-4);
    border-top: var(--bw);
    min-width: 0;
}
.variable__heading {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    font-size: var(--fs-4);
}
.variable__text {
    margin: 0;
    line-height: var(--lh-body);
}
.variable__muted {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-2);
}
.list {
    display: grid;
    gap: var(--sp-2);
    margin: 0;
    padding: 0;
    list-style: none;
}
.list__item {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    line-height: var(--lh-body);
}
.list__link {
    color: var(--acc);
}
@media (max-width: 600px) {
    .facts__row {
        grid-template-columns: minmax(0, 1fr);
        gap: 0;
    }
}
</style>
