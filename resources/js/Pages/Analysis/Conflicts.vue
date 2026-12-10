<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { computed, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import StateBlock from '../../Components/StateBlock.vue';
import VarSymbol from '../../Components/VarSymbol.vue';
import { useGraphStore } from '../../stores/graph';

// Pemeriksa konflik (docs/23 F-12; docs/26 pola daftar). Relasi `conflicts_with` dan irisan variabel
// non-umum kedua teori dihitung AnalysisService dari graf; store graf dimuat untuk kartu teori (modal).
const props = defineProps({
    conflicts: { type: Array, required: true },
});

const EVIDENCE_TONE = { established: 'ok', partial: 'info', speculative: 'warn', refuted: 'danger' };
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

const page = usePage();
const { t, n } = useI18n();
const graph = useGraphStore();

onMounted(() => graph.ensure(page.props.locale));

const withVariables = computed(() => props.conflicts.filter((c) => c.variables.length).length);
</script>

<template>
    <Head :title="t('conflict.title')" />
    <AppShell>
        <header class="head">
            <h1>{{ t('conflict.title') }}</h1>
            <p class="muted">{{ t('conflict.intro') }}</p>
        </header>

        <!-- Kartu teori bergantung pada store graf; gagal dimuat tidak menyembunyikan daftar. -->
        <StateBlock v-if="graph.status === 'error'" kind="error" :message="t('conflict.graph_error')" @retry="graph.retry()" />

        <StateBlock v-if="!props.conflicts.length" kind="empty" :message="t('conflict.empty')" />
        <template v-else>
            <p class="muted summary" role="status">
                {{ t('conflict.count', { total: n(props.conflicts.length), shared: n(withVariables) }) }}
            </p>

            <ul class="conflicts">
                <li v-for="conflict in props.conflicts" :key="conflict.relation.id" class="conflict">
                    <div class="conflict__pair">
                        <template v-for="(side, i) in [conflict.from, conflict.to]" :key="side.id">
                            <span v-if="i === 1" class="conflict__verb">{{ t('relation.conflicts_with') }}</span>
                            <div class="theory">
                                <button type="button" class="theory__name u-link" @click="graph.openCard(side.slug)">
                                    {{ side.name }}
                                </button>
                                <div class="badges">
                                    <Badge v-if="side.pillar" tone="info">{{ t(`theory.pillar.${side.pillar}`) }}</Badge>
                                    <Badge v-if="side.evidence_status" :tone="EVIDENCE_TONE[side.evidence_status]">
                                        {{ t(`theory.evidence.${side.evidence_status}`) }}
                                    </Badge>
                                    <Badge v-if="side.review_status !== 'verified'" :tone="REVIEW_TONE[side.review_status]">
                                        {{ t(`review.${side.review_status}`) }}
                                    </Badge>
                                    <Badge v-if="side.untranslated.includes('name')" tone="info">{{ t('content.untranslated') }}</Badge>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="conflict__meta">
                        <p v-if="conflict.relation.label" class="conflict__label">{{ conflict.relation.label }}</p>
                        <div class="badges">
                            <Badge :tone="REVIEW_TONE[conflict.relation.review_status]">
                                {{ t('conflict.relation_status', { status: t(`review.${conflict.relation.review_status}`) }) }}
                            </Badge>
                            <Badge v-if="conflict.relation.untranslated.includes('label')" tone="info">{{
                                t('content.untranslated')
                            }}</Badge>
                        </div>
                    </div>

                    <section class="conflict__vars">
                        <h2 class="conflict__heading">{{ t('conflict.variables') }}</h2>
                        <p v-if="!conflict.variables.length" class="muted">{{ t('conflict.variables_empty') }}</p>
                        <ul v-else class="vars">
                            <li v-for="variable in conflict.variables" :key="variable.slug" class="var">
                                <div class="var__head">
                                    <VarSymbol :variable="variable" />
                                    <span class="var__name">{{ variable.name }}</span>
                                    <Badge v-if="variable.review_status !== 'verified'" :tone="REVIEW_TONE[variable.review_status]">
                                        {{ t(`review.${variable.review_status}`) }}
                                    </Badge>
                                    <Badge v-if="variable.untranslated.includes('name')" tone="info">{{ t('content.untranslated') }}</Badge>
                                </div>
                                <dl v-if="variable.from_note || variable.to_note" class="notes">
                                    <template v-for="key in ['from', 'to']" :key="key">
                                        <div v-if="variable[`${key}_note`]" class="note">
                                            <dt class="note__theory">{{ conflict[key].name }}</dt>
                                            <dd class="note__text">
                                                {{ variable[`${key}_note`] }}
                                                <Badge v-if="variable.untranslated_notes.includes(`${key}_note`)" tone="info">
                                                    {{ t('content.untranslated') }}
                                                </Badge>
                                            </dd>
                                        </div>
                                    </template>
                                </dl>
                            </li>
                        </ul>
                    </section>
                </li>
            </ul>
        </template>
    </AppShell>
</template>

<style scoped>
.head {
    display: grid;
    gap: var(--sp-2);
    margin-bottom: var(--sp-5);
}
.muted {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-2);
}
.summary {
    margin-bottom: var(--sp-4);
}
.conflicts,
.vars {
    display: grid;
    gap: var(--sp-4);
    margin: 0;
    padding: 0;
    list-style: none;
}
.conflict {
    display: grid;
    gap: var(--sp-4);
    min-width: 0;
    padding: var(--sp-4);
    border: var(--bw);
    border-left: var(--bw-size) dashed var(--danger);
    border-radius: var(--r-card);
    background: var(--card);
}
.conflict__pair {
    display: flex;
    flex-wrap: wrap;
    align-items: start;
    gap: var(--sp-3);
}
.conflict__verb {
    align-self: center;
    color: var(--danger);
    font-size: var(--fs-2);
    font-weight: var(--fw-medium);
}
.theory {
    display: grid;
    gap: var(--sp-2);
    min-width: 0;
}
.theory__name {
    min-height: var(--hit);
    padding: 0;
    border: 0;
    background: none;
    color: var(--acc);
    font: inherit;
    font-size: var(--fs-4);
    font-family: var(--font-title);
    text-align: left;
    overflow-wrap: anywhere;
    cursor: pointer;
}
.conflict__meta {
    display: grid;
    gap: var(--sp-2);
}
.conflict__label {
    margin: 0;
    line-height: var(--lh-body);
    overflow-wrap: anywhere;
}
.conflict__vars {
    display: grid;
    gap: var(--sp-2);
    padding-top: var(--sp-3);
    border-top: var(--bw);
}
.conflict__heading {
    color: var(--mut);
    font-size: var(--fs-2);
}
.vars {
    gap: var(--sp-3);
}
.var {
    display: grid;
    gap: var(--sp-2);
    min-width: 0;
}
.var__head,
.badges {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
.var__name {
    overflow-wrap: anywhere;
}
.notes {
    display: grid;
    gap: var(--sp-2);
    margin: 0;
}
.note {
    display: grid;
    gap: var(--sp-1);
    padding-left: var(--sp-3);
    border-left: var(--bw);
}
.note__theory {
    color: var(--mut);
    font-size: var(--fs-1);
}
.note__text {
    margin: 0;
    line-height: var(--lh-body);
    overflow-wrap: anywhere;
}
</style>
