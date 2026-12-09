<script setup>
import { Head, useHttp, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import Button from '../../Components/Button.vue';
import FormField from '../../Components/FormField.vue';
import GraphCanvas from '../../Components/GraphCanvas.vue';
import StateBlock from '../../Components/StateBlock.vue';
import { useGraphStore } from '../../stores/graph';

// Pelacak jalur (docs/23 F-14, docs/06 P3): pilihan teori dan variabel dari store graf; jalur dihitung
// server (POST /jalur, BFS di GraphService). Hasil disimpan sebagai id saja — nama dan label dibaca
// dari store sehingga tetap benar setelah ganti bahasa.
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

const page = usePage();
const { t, locale } = useI18n();
const graph = useGraphStore();

onMounted(() => graph.ensure(page.props.locale));

const form = useHttp('post', '/jalur', { mode: 'theories', dari: '', ke: '', variabel: '' });
const result = ref(null); // { mode, found, nodes: id[], edges: id[], variable } | null
const failure = ref(null); // 'throttled' | 'failed' | null

const nodes = computed(() => (graph.data?.nodes ?? []).filter((node) => node.kind === 'theory'));
const edges = computed(() => (graph.data?.edges ?? []).filter((edge) => edge.kind === 'relation'));
const visibleIds = computed(() => new Set(nodes.value.map((node) => node.id)));
const edgeById = computed(() => new Map(edges.value.map((edge) => [edge.id, edge])));

const byName = (a, b) => a.label.localeCompare(b.label, locale.value);
const theoryOptions = computed(() => nodes.value.map((node) => ({ value: node.slug, label: node.name })).sort(byName));
const variableOptions = computed(() =>
    (graph.data?.variables ?? []).map((v) => ({ value: v.slug, label: `${v.symbol} — ${v.name}` })).sort(byName),
);
const modeOptions = computed(() => [
    { value: 'theories', label: t('path.mode.theories') },
    { value: 'variable', label: t('path.mode.variable') },
]);

const ready = computed(() => (form.mode === 'variable' ? Boolean(form.variabel) : Boolean(form.dari && form.ke)));

function submit() {
    failure.value = null;
    form.post('/jalur', {
        onSuccess: (data) => {
            result.value = {
                mode: form.mode,
                found: data.found,
                nodes: data.nodes.map((node) => node.id),
                edges: data.edges.map((edge) => edge.id),
                variable: data.variable?.slug ?? null,
            };
        },
        onError: () => {
            result.value = null;
        },
        onHttpException: (response) => {
            result.value = null;
            failure.value = response.status === 429 ? 'throttled' : 'failed';
            return false;
        },
        onNetworkError: () => {
            result.value = null;
            failure.value = 'failed';
        },
    }).catch(() => {});
}

function changeMode(mode) {
    form.mode = mode;
    form.clearErrors();
    result.value = null;
    failure.value = null;
}

const chainNodes = computed(() => (result.value?.nodes ?? []).map((id) => graph.nodeById.get(id)).filter(Boolean));

// Langkah rantai: tepi beserta arah tampilnya relatif terhadap urutan jalur (docs/06 P3).
const steps = computed(() => {
    if (result.value?.mode !== 'theories') {
        return [];
    }
    return result.value.edges.map((id, i) => {
        const edge = edgeById.value.get(id);
        return { edge, forward: edge?.source === result.value.nodes[i] };
    });
});

const selection = computed(() => {
    if (!result.value?.found) {
        return null;
    }
    return result.value.mode === 'theories' ? { nodes: result.value.nodes, edges: result.value.edges } : { nodes: result.value.nodes };
});

const resultVariable = computed(() => (graph.data?.variables ?? []).find((v) => v.slug === result.value?.variable) ?? null);

const canvasLabel = computed(() => {
    if (!result.value?.found) {
        return t('path.canvas_label_idle', { nodes: nodes.value.length });
    }
    return t('path.canvas_label', { nodes: result.value.nodes.length, edges: result.value.edges.length });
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
    <Head :title="t('path.title')" />
    <AppShell>
        <div class="path">
            <header class="path__head">
                <h1 class="path__title">{{ t('path.title') }}</h1>
                <p class="path__intro">{{ t('path.intro') }}</p>
            </header>

            <StateBlock v-if="graph.status === 'loading' || graph.status === 'idle'" kind="loading" />
            <StateBlock v-else-if="graph.status === 'error'" kind="error" :message="t('path.graph_error')" @retry="graph.retry()" />
            <StateBlock v-else-if="!nodes.length" kind="empty" :message="t('path.empty')" />

            <template v-else>
                <form class="picker" @submit.prevent="submit">
                    <FormField
                        :model-value="form.mode"
                        as="select"
                        :label="t('path.mode.label')"
                        :options="modeOptions"
                        @update:model-value="changeMode"
                    />
                    <template v-if="form.mode === 'theories'">
                        <FormField
                            v-model="form.dari"
                            as="select"
                            :label="t('path.from')"
                            :options="[{ value: '', label: t('path.choose_theory') }, ...theoryOptions]"
                            :error="form.errors.dari ? t('path.invalid_theory') : ''"
                        />
                        <FormField
                            v-model="form.ke"
                            as="select"
                            :label="t('path.to')"
                            :options="[{ value: '', label: t('path.choose_theory') }, ...theoryOptions]"
                            :error="form.errors.ke ? t('path.invalid_theory') : ''"
                        />
                    </template>
                    <FormField
                        v-else
                        v-model="form.variabel"
                        as="select"
                        :label="t('path.variable')"
                        :options="[{ value: '', label: t('path.choose_variable') }, ...variableOptions]"
                        :error="form.errors.variabel ? t('path.invalid_variable') : ''"
                    />
                    <div class="picker__actions">
                        <Button type="submit" :busy="form.processing" :disabled="!ready">{{ t('path.submit') }}</Button>
                    </div>
                </form>

                <div class="path__body">
                    <div class="path__stage">
                        <GraphCanvas
                            :nodes="nodes"
                            :edges="edges"
                            :visible-ids="visibleIds"
                            :selection="selection"
                            :label="canvasLabel"
                            @node-tap="selectNode"
                        />
                    </div>

                    <aside class="path__panel" :aria-label="t('path.panel')" aria-live="polite">
                        <StateBlock v-if="form.processing" kind="loading" />
                        <StateBlock
                            v-else-if="failure"
                            kind="error"
                            :message="t(failure === 'throttled' ? 'path.throttled' : 'path.failed')"
                            @retry="submit"
                        />
                        <StateBlock v-else-if="result && !result.found" kind="empty" :message="t('path.none')">
                            <p class="panel__muted">
                                {{ t(result.mode === 'theories' ? 'path.none_theories' : 'path.none_variable') }}
                            </p>
                        </StateBlock>

                        <!-- Rantai dua teori: simpul dan tepi berurutan, arah tepi ditulis (bukan hanya warna). -->
                        <section v-else-if="result && result.mode === 'theories'" class="panel">
                            <h2 class="panel__title">{{ t('path.result_title') }}</h2>
                            <p class="panel__muted">{{ t('path.steps', { n: steps.length }) }}</p>
                            <ol class="chain">
                                <template v-for="(node, i) in chainNodes" :key="node.id">
                                    <li class="chain__node">
                                        <button type="button" class="panel__link u-link" @click="openTheory(node)">{{ node.name }}</button>
                                        <span class="chain__badges">
                                            <Badge :tone="REVIEW_TONE[node.review_status]">{{ t(`review.${node.review_status}`) }}</Badge>
                                            <Badge v-if="untranslated(node.untranslated, 'name')" tone="info">{{
                                                t('content.untranslated')
                                            }}</Badge>
                                        </span>
                                    </li>
                                    <li v-if="steps[i]?.edge" class="chain__edge">
                                        <span aria-hidden="true">{{ steps[i].forward ? '↓' : '↑' }}</span>
                                        <span>{{
                                            t(steps[i].forward ? 'path.edge_forward' : 'path.edge_backward', {
                                                type: t(`relation.${steps[i].edge.type}`),
                                            })
                                        }}</span>
                                        <Badge :tone="REVIEW_TONE[steps[i].edge.review_status]">{{
                                            t(`review.${steps[i].edge.review_status}`)
                                        }}</Badge>
                                    </li>
                                </template>
                            </ol>
                        </section>

                        <!-- Mode variabel: teori pemakai dan jumlah relasi di antara mereka. -->
                        <section v-else-if="result" class="panel">
                            <h2 class="panel__title">
                                <span class="math">{{ resultVariable?.symbol }}</span> {{ resultVariable?.name }}
                            </h2>
                            <Badge v-if="untranslated(resultVariable?.untranslated, 'name')" tone="info" class="panel__badge">{{
                                t('content.untranslated')
                            }}</Badge>
                            <p class="panel__muted">
                                {{ t('path.variable_count', { theories: chainNodes.length, edges: result.edges.length }) }}
                            </p>
                            <ul class="chain">
                                <li v-for="node in chainNodes" :key="node.id" class="chain__node">
                                    <button type="button" class="panel__link u-link" @click="openTheory(node)">{{ node.name }}</button>
                                    <span class="chain__badges">
                                        <Badge :tone="REVIEW_TONE[node.review_status]">{{ t(`review.${node.review_status}`) }}</Badge>
                                        <Badge v-if="untranslated(node.untranslated, 'name')" tone="info">{{
                                            t('content.untranslated')
                                        }}</Badge>
                                    </span>
                                </li>
                            </ul>
                        </section>

                        <p v-else class="panel__muted">{{ t('path.hint') }}</p>
                    </aside>
                </div>
            </template>
        </div>
    </AppShell>
</template>

<style scoped>
.path {
    display: grid;
    gap: var(--sp-5);
}
.path__head {
    display: grid;
    gap: var(--sp-2);
}
.path__title {
    font-size: var(--fs-5);
}
.path__intro {
    margin: 0;
    color: var(--mut);
}
.picker {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(calc(var(--content-max) / 6), 1fr));
    gap: var(--sp-3) var(--sp-4);
    align-items: end;
    padding: var(--sp-4);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.picker__actions {
    display: flex;
    align-items: end;
}
.path__body {
    display: grid;
    grid-template-columns: minmax(0, 1fr) calc(var(--content-max) / 4);
    gap: var(--sp-5);
    align-items: start;
}
.path__stage,
.path__panel {
    min-width: 0;
}
.path__panel {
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
.panel__badge {
    justify-self: start;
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
.chain {
    display: grid;
    gap: var(--sp-1);
    margin: 0;
    padding: 0;
    list-style: none;
}
.chain__node {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
.chain__badges {
    display: inline-flex;
    flex-wrap: wrap;
    gap: var(--sp-1);
}
.chain__edge {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    padding-left: var(--sp-4);
    color: var(--mut);
    font-size: var(--fs-1);
}
.math {
    font-family: var(--font-math);
}
@media (max-width: 980px) {
    .path__body {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
