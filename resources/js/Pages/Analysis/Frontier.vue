<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import StateBlock from '../../Components/StateBlock.vue';
import { useGraphStore } from '../../stores/graph';

// Frontier: daftar (docs/26 pola daftar; docs/23 F-11). Masalah terbuka dan teori terkaitnya
// diproyeksikan dari store graf: simpul `problem` + tepi `problem` (source = masalah, target = teori).
const SEVERITIES = ['high', 'medium', 'low'];
const ROLES = ['involves', 'addresses'];
const SEVERITY_TONE = { low: 'info', medium: 'warn', high: 'danger' };
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

const page = usePage();
const { t, n } = useI18n();
const graph = useGraphStore();

onMounted(() => graph.ensure(page.props.locale));

const severity = ref('');

const problems = computed(() =>
    (graph.data?.nodes ?? [])
        .filter((node) => node.kind === 'problem')
        .map((problem) => ({
            ...problem,
            links: (graph.edgesByNode.get(problem.id) ?? [])
                .filter((edge) => edge.kind === 'problem' && edge.source === problem.id)
                .map((edge) => ({ edge, theory: graph.nodeById.get(edge.target) }))
                .filter(({ theory }) => theory?.kind === 'theory')
                .sort((a, b) => ROLES.indexOf(a.edge.type) - ROLES.indexOf(b.edge.type) || a.theory.name.localeCompare(b.theory.name)),
        }))
        .sort((a, b) => SEVERITIES.indexOf(a.severity) - SEVERITIES.indexOf(b.severity) || a.name.localeCompare(b.name)),
);
const shown = computed(() => (severity.value ? problems.value.filter((p) => p.severity === severity.value) : problems.value));
</script>

<template>
    <Head :title="t('frontier.title')" />
    <AppShell>
        <header class="head">
            <h1>{{ t('frontier.title') }}</h1>
            <p class="muted">{{ t('frontier.intro') }}</p>
        </header>

        <StateBlock v-if="graph.status === 'loading' || graph.status === 'idle'" kind="loading" />
        <StateBlock v-else-if="graph.status === 'error'" kind="error" :message="t('frontier.error')" @retry="graph.retry()" />
        <StateBlock v-else-if="!problems.length" kind="empty" :message="t('frontier.empty')" />
        <template v-else>
            <div class="toolbar">
                <label class="filter">
                    <span class="filter__label">{{ t('frontier.severity') }}</span>
                    <select v-model="severity" class="filter__control">
                        <option value="">{{ t('admin.table.all') }}</option>
                        <option v-for="s in SEVERITIES" :key="s" :value="s">{{ t(`home.severity.${s}`) }}</option>
                    </select>
                </label>
                <p class="muted" role="status">{{ t('frontier.count', { shown: n(shown.length), total: n(problems.length) }) }}</p>
            </div>

            <StateBlock v-if="!shown.length" kind="empty" :message="t('frontier.filtered_empty')" />
            <ul v-else class="problems">
                <li v-for="problem in shown" :key="problem.id" class="problem">
                    <div class="problem__head">
                        <h2 class="problem__title">
                            <Link :href="`/frontier/${problem.slug}`" class="problem__link">{{ problem.name }}</Link>
                        </h2>
                        <div class="badges">
                            <Badge :tone="SEVERITY_TONE[problem.severity]">{{ t(`home.severity.${problem.severity}`) }}</Badge>
                            <Badge tone="info">{{ t(`home.problem_status.${problem.status}`) }}</Badge>
                            <Badge :tone="REVIEW_TONE[problem.review_status]">{{ t(`review.${problem.review_status}`) }}</Badge>
                            <Badge v-if="problem.untranslated.includes('name')" tone="info">{{ t('content.untranslated') }}</Badge>
                        </div>
                    </div>
                    <p v-if="problem.description" class="problem__text">{{ problem.description }}</p>
                    <div class="problem__theories">
                        <h3 class="problem__label">{{ t('frontier.theories') }}</h3>
                        <p v-if="!problem.links.length" class="muted">{{ t('frontier.theories_empty') }}</p>
                        <ul v-else class="chips">
                            <li v-for="{ edge, theory } in problem.links" :key="edge.id">
                                <button type="button" class="chip" @click="graph.openCard(theory.slug)">
                                    <span>{{ theory.name }}</span>
                                    <span class="chip__role">{{ t(`problem_role.${edge.type}`) }}</span>
                                </button>
                            </li>
                        </ul>
                    </div>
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
.toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: end;
    justify-content: space-between;
    gap: var(--sp-3);
    margin-bottom: var(--sp-4);
}
.filter {
    display: grid;
    gap: var(--sp-1);
}
.filter__label {
    font-size: var(--fs-1);
    color: var(--mut);
}
.filter__control {
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-control);
    background: var(--card);
    color: var(--ink);
    font: inherit;
}
.problems {
    display: grid;
    gap: var(--sp-4);
    margin: 0;
    padding: 0;
    list-style: none;
}
.problem {
    display: grid;
    gap: var(--sp-3);
    min-width: 0;
    padding: var(--sp-4);
    border: var(--bw);
    border-left: var(--bw-size) solid var(--cat-problem);
    border-radius: var(--r-card);
    background: var(--card);
}
.problem__head {
    display: grid;
    gap: var(--sp-2);
}
.problem__title {
    font-size: var(--fs-4);
}
.problem__link {
    color: var(--acc);
}
.problem__text {
    margin: 0;
    line-height: var(--lh-body);
    overflow-wrap: anywhere;
}
.problem__theories {
    display: grid;
    gap: var(--sp-2);
}
.problem__label {
    color: var(--mut);
    font-size: var(--fs-2);
}
.badges,
.chips {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-2);
}
.chips {
    margin: 0;
    padding: 0;
    list-style: none;
}
.chip {
    display: inline-flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-pill);
    background: var(--bg);
    color: var(--ink);
    font: inherit;
    text-align: left;
    cursor: pointer;
}
.chip__role {
    color: var(--mut);
    font-size: var(--fs-1);
}
</style>
