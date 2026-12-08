<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import StateBlock from '../../Components/StateBlock.vue';
import { useGraphStore } from '../../stores/graph';

// Masalah terbuka: detail (docs/26 pola detail; docs/23 F-11). Isi, sumber, dan teori terkait dari
// server; tiap teori membuka kartu teori (modal milik AppShell, dibaca dari store graf).
defineProps({
    problem: { type: Object, required: true },
});

const SEVERITY_TONE = { low: 'info', medium: 'warn', high: 'danger' };
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

const page = usePage();
const { t } = useI18n();
const graph = useGraphStore();

onMounted(() => graph.ensure(page.props.locale));
</script>

<template>
    <Head :title="problem.name" />
    <AppShell>
        <article class="problem">
            <Link href="/frontier" class="problem__back">{{ t('frontier.detail.back') }}</Link>

            <header class="problem__head">
                <h1 class="problem__title">{{ problem.name }}</h1>
                <div class="badges">
                    <Badge :tone="SEVERITY_TONE[problem.severity]">{{ t(`home.severity.${problem.severity}`) }}</Badge>
                    <Badge tone="info">{{ t(`home.problem_status.${problem.status}`) }}</Badge>
                    <Badge :tone="REVIEW_TONE[problem.review_status]">{{ t(`review.${problem.review_status}`) }}</Badge>
                    <Badge v-if="problem.untranslated.includes('name')" tone="info">{{ t('content.untranslated') }}</Badge>
                </div>
            </header>

            <section class="problem__section">
                <h2 class="problem__heading">
                    {{ t('frontier.detail.description') }}
                    <Badge v-if="problem.untranslated.includes('description')" tone="info">{{ t('content.untranslated') }}</Badge>
                </h2>
                <p class="problem__text">{{ problem.description }}</p>
            </section>

            <section class="problem__section">
                <h2 class="problem__heading">{{ t('frontier.theories') }}</h2>
                <StateBlock v-if="!problem.theories.length" kind="empty" :message="t('frontier.theories_empty')" />
                <StateBlock
                    v-else-if="graph.status === 'error'"
                    kind="error"
                    :message="t('frontier.detail.graph_error')"
                    @retry="graph.retry()"
                />
                <ul v-else class="list">
                    <li v-for="theory in problem.theories" :key="`${theory.id}:${theory.role}`" class="list__item">
                        <button
                            type="button"
                            class="list__button"
                            :disabled="graph.status !== 'ready'"
                            :aria-busy="graph.status !== 'ready'"
                            @click="graph.openCard(theory.slug)"
                        >
                            {{ theory.name }}
                        </button>
                        <span v-if="theory.year_label" class="muted">{{ theory.year_label }}</span>
                        <Badge tone="info">{{ t(`problem_role.${theory.role}`) }}</Badge>
                        <span v-if="theory.label" class="muted">— {{ theory.label }}</span>
                        <Badge v-if="theory.untranslated.length" tone="info">{{ t('content.untranslated') }}</Badge>
                    </li>
                </ul>
            </section>

            <section class="problem__section">
                <h2 class="problem__heading">{{ t('frontier.detail.sources') }}</h2>
                <p v-if="!problem.sources.length" class="muted">{{ t('frontier.detail.sources_empty') }}</p>
                <ul v-else class="list">
                    <li v-for="source in problem.sources" :key="source.title" class="list__item">
                        <a v-if="source.url" :href="source.url" class="list__link" rel="noopener noreferrer" target="_blank">{{
                            source.title
                        }}</a>
                        <span v-else>{{ source.title }}</span>
                        <span v-if="source.authors || source.year" class="muted">
                            {{ [source.authors, source.year].filter(Boolean).join(', ') }}
                        </span>
                    </li>
                </ul>
            </section>
        </article>
    </AppShell>
</template>

<style scoped>
.problem {
    display: grid;
    gap: var(--sp-5);
    min-width: 0;
}
.problem__back {
    justify-self: start;
    display: inline-flex;
    align-items: center;
    min-height: var(--hit);
    color: var(--acc);
}
.problem__head {
    display: grid;
    gap: var(--sp-2);
    padding-left: var(--sp-3);
    border-left: var(--bw-size) solid var(--cat-problem);
}
.problem__title {
    font-size: var(--fs-5);
    overflow-wrap: anywhere;
}
.badges {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-2);
}
.problem__section {
    display: grid;
    gap: var(--sp-3);
    padding-top: var(--sp-4);
    border-top: var(--bw);
    min-width: 0;
}
.problem__heading {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    font-size: var(--fs-4);
}
.problem__text {
    margin: 0;
    line-height: var(--lh-body);
    overflow-wrap: anywhere;
}
.muted {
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
.list__link,
.list__button {
    color: var(--acc);
}
.list__button {
    min-height: var(--hit);
    padding: 0;
    border: 0;
    background: none;
    font: inherit;
    text-align: left;
    text-decoration: underline;
    cursor: pointer;
}
.list__button:disabled {
    color: var(--mut);
    cursor: progress;
}
</style>
