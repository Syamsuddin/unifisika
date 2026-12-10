<script setup>
import { Head, Link, useHttp, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import Button from '../../Components/Button.vue';
import FormField from '../../Components/FormField.vue';
import GraphCanvas from '../../Components/GraphCanvas.vue';
import StateBlock from '../../Components/StateBlock.vue';
import { useGraphStore } from '../../stores/graph';

// Tanya graf (docs/23 F-18, docs/06 P3): server memetakan pertanyaan ke satu intent terdaftar dan mengirim
// hanya id simpul/tepi graf. Kalimat jawaban disusun dari templat i18n + nama dari store graf — tidak ada
// teks buatan LLM yang tampil (docs/14, docs/20). Intent `unknown` / hasil kosong → pesan baku.
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

const props = defineProps({
    maxLength: { type: Number, required: true },
});

const page = usePage();
const { t, locale } = useI18n();
const graph = useGraphStore();

onMounted(() => graph.ensure(page.props.locale));

const form = useHttp('post', '/tanya', { pertanyaan: '' });
const result = ref(null); // { intent, args, found, focus: id[], results: id[], edges: id[] } | null
const failure = ref(null); // 'throttled' | 'unavailable' | 'failed' | null

const nodes = computed(() => (graph.data?.nodes ?? []).filter((node) => node.kind === 'theory'));
const edges = computed(() => (graph.data?.edges ?? []).filter((edge) => edge.kind === 'relation'));
const visibleIds = computed(() => new Set(nodes.value.map((node) => node.id)));

const length = computed(() => form.pertanyaan.length);
const ready = computed(() => form.pertanyaan.trim() !== '' && length.value <= props.maxLength);

function submit() {
    if (!ready.value) {
        return;
    }
    failure.value = null;
    form.post('/tanya', {
        onSuccess: (data) => {
            result.value = data;
        },
        onError: () => {
            result.value = null;
        },
        onHttpException: (response) => {
            result.value = null;
            failure.value = { 429: 'throttled', 503: 'unavailable' }[response.status] ?? 'failed';
            return false;
        },
        onNetworkError: () => {
            result.value = null;
            failure.value = 'failed';
        },
    }).catch(() => {});
}

const nodeName = (id) => graph.nodeById.get(id)?.name ?? '';
const variableBySlug = computed(() => new Map((graph.data?.variables ?? []).map((v) => [v.slug, v])));
const listFormat = computed(() => new Intl.ListFormat(locale.value, { style: 'long', type: 'conjunction' }));
const numberFormat = computed(() => new Intl.NumberFormat(locale.value));

const resultNodes = computed(() => (result.value?.results ?? []).map((id) => graph.nodeById.get(id)).filter(Boolean));
const theoryResults = computed(() => resultNodes.value.filter((node) => node.kind === 'theory'));
const problemResults = computed(() => resultNodes.value.filter((node) => node.kind === 'problem'));

// Rincian saringan `theories_by` dari label i18n yang sudah ada; tanpa saringan = semua teori.
function filterText(args) {
    const parts = [];
    if (args.branch) {
        parts.push(graph.branchBySlug.get(args.branch)?.name ?? args.branch);
    }
    if (args.status) {
        parts.push(t(`theory.evidence.${args.status}`));
    }
    if (args.pillar) {
        parts.push(t(`theory.pillar.${args.pillar}`));
    }
    const from = args.year_from ?? null;
    const to = args.year_to ?? null;
    if (from !== null && to !== null) {
        parts.push(t('ask.years.range', { from, to }));
    } else if (from !== null) {
        parts.push(t('ask.years.from', { from }));
    } else if (to !== null) {
        parts.push(t('ask.years.to', { to }));
    }
    return parts.length ? listFormat.value.format(parts) : t('ask.filters_none');
}

const answer = computed(() => {
    const r = result.value;
    if (!r?.found) {
        return '';
    }
    const args = r.args ?? {};
    const params = {
        n: numberFormat.value.format(r.results.length),
        theory: args.slug ? nodeName(`t:${args.slug}`) : '',
        from: args.from ? nodeName(`t:${args.from}`) : '',
        to: args.to ? nodeName(`t:${args.to}`) : '',
        problem: args.problem ? nodeName(`p:${args.problem}`) : '',
        vars: listFormat.value.format((args.vars ?? []).map((slug) => variableBySlug.value.get(slug)?.symbol ?? slug)),
        filters: r.intent === 'theories_by' ? filterText(args) : '',
    };
    const key = r.intent === 'theories_using_variables' ? `ask.answer.theories_using_variables_${args.mode}` : `ask.answer.${r.intent}`;
    return t(key, params);
});

const selection = computed(() => {
    if (!result.value?.found) {
        return null;
    }
    const ids = [...result.value.focus, ...result.value.results].filter((id) => visibleIds.value.has(id));
    return ids.length ? { nodes: [...new Set(ids)], edges: result.value.edges } : null;
});

const canvasLabel = computed(() => {
    if (!selection.value) {
        return t('ask.canvas_label_idle', { nodes: nodes.value.length });
    }
    return t('ask.canvas_label', { nodes: selection.value.nodes.length, edges: selection.value.edges.length });
});

function openTheory(node) {
    if (node?.kind === 'theory') {
        graph.openCard(node.slug);
    }
}

function selectNode(id) {
    openTheory(graph.nodeById.get(id));
}

function untranslated(list, field) {
    return Array.isArray(list) && list.includes(field);
}
</script>

<template>
    <Head :title="t('ask.title')" />
    <AppShell>
        <div class="ask">
            <header class="ask__head">
                <h1 class="ask__title">{{ t('ask.title') }}</h1>
                <p class="ask__intro">{{ t('ask.intro') }}</p>
            </header>

            <StateBlock v-if="graph.status === 'loading' || graph.status === 'idle'" kind="loading" />
            <StateBlock v-else-if="graph.status === 'error'" kind="error" :message="t('ask.graph_error')" @retry="graph.retry()" />
            <StateBlock v-else-if="!nodes.length" kind="empty" :message="t('ask.empty')" />

            <template v-else>
                <form class="picker" @submit.prevent="submit">
                    <FormField
                        v-model="form.pertanyaan"
                        as="textarea"
                        :label="t('ask.question')"
                        :hint="t('ask.length', { n: length, max: maxLength })"
                        :error="form.errors.pertanyaan ? t('ask.invalid', { max: maxLength }) : ''"
                        required
                    />
                    <div class="picker__actions">
                        <Button type="submit" :busy="form.processing" :disabled="!ready">{{ t('ask.submit') }}</Button>
                    </div>
                </form>

                <div class="ask__body">
                    <div class="ask__stage">
                        <GraphCanvas
                            :nodes="nodes"
                            :edges="edges"
                            :visible-ids="visibleIds"
                            :selection="selection"
                            :label="canvasLabel"
                            @node-tap="selectNode"
                        />
                    </div>

                    <aside class="ask__panel" :aria-label="t('ask.panel')" aria-live="polite">
                        <StateBlock v-if="form.processing" kind="loading" />
                        <StateBlock v-else-if="failure" kind="error" :message="t(`ask.${failure}`)" @retry="submit" />
                        <StateBlock v-else-if="result && result.intent === 'unknown'" kind="empty" :message="t('ask.unmapped')">
                            <p class="panel__muted">{{ t('ask.unmapped_hint') }}</p>
                        </StateBlock>
                        <StateBlock v-else-if="result && !result.found" kind="empty" :message="t('ask.none')">
                            <p class="panel__muted">{{ t('ask.none_hint', { intent: t(`ask.intent.${result.intent}`) }) }}</p>
                        </StateBlock>

                        <section v-else-if="result" class="panel">
                            <p class="panel__muted">{{ t('ask.read_as', { intent: t(`ask.intent.${result.intent}`) }) }}</p>
                            <h2 class="panel__title">{{ answer }}</h2>

                            <component :is="result.intent === 'path_between' ? 'ol' : 'ul'" v-if="theoryResults.length" class="list">
                                <li v-for="node in theoryResults" :key="node.id" class="list__item">
                                    <button type="button" class="panel__link u-link" @click="openTheory(node)">{{ node.name }}</button>
                                    <span class="list__badges">
                                        <Badge :tone="REVIEW_TONE[node.review_status]">{{ t(`review.${node.review_status}`) }}</Badge>
                                        <Badge v-if="untranslated(node.untranslated, 'name')" tone="info">{{
                                            t('content.untranslated')
                                        }}</Badge>
                                    </span>
                                </li>
                            </component>

                            <ul v-if="problemResults.length" class="list">
                                <li v-for="node in problemResults" :key="node.id" class="list__item">
                                    <Link :href="`/frontier/${node.slug}`" class="panel__link u-link">{{ node.name }}</Link>
                                    <span class="list__badges">
                                        <Badge :tone="REVIEW_TONE[node.review_status]">{{ t(`review.${node.review_status}`) }}</Badge>
                                        <Badge v-if="untranslated(node.untranslated, 'name')" tone="info">{{
                                            t('content.untranslated')
                                        }}</Badge>
                                    </span>
                                </li>
                            </ul>
                        </section>

                        <p v-else class="panel__muted">{{ t('ask.hint') }}</p>
                    </aside>
                </div>
            </template>
        </div>
    </AppShell>
</template>

<style scoped>
.ask {
    display: grid;
    gap: var(--sp-5);
}
.ask__head {
    display: grid;
    gap: var(--sp-2);
}
.ask__title {
    font-size: var(--fs-5);
}
.ask__intro {
    margin: 0;
    color: var(--mut);
}
.picker {
    display: grid;
    gap: var(--sp-3);
    padding: var(--sp-4);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.picker__actions {
    display: flex;
    justify-content: flex-end;
}
.ask__body {
    display: grid;
    grid-template-columns: minmax(0, 1fr) calc(var(--content-max) / 4);
    gap: var(--sp-5);
    align-items: start;
}
.ask__stage,
.ask__panel {
    min-width: 0;
}
.ask__panel {
    display: grid;
    gap: var(--sp-3);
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
.panel__muted {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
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
.list {
    display: grid;
    gap: var(--sp-1);
    margin: 0;
    padding-left: var(--sp-4);
}
.list__item {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
.list__badges {
    display: inline-flex;
    flex-wrap: wrap;
    gap: var(--sp-1);
}
@media (max-width: 980px) {
    .ask__body {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
