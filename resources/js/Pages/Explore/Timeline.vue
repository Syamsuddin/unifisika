<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import FilterBar from '../../Components/FilterBar.vue';
import StateBlock from '../../Components/StateBlock.vue';
import Timeline from '../../Components/Timeline.vue';
import { useGraphStore } from '../../stores/graph';

// Garis waktu (docs/23 F-03): proyeksi teori dari store graf menurut `year_sort`; saring rumpun,
// status bukti, pilar, dan rentang tahun (docs/06 P1.2). Klik simpul membuka kartu (docs/06 P1.3).
const EVIDENCE = ['established', 'partial', 'speculative', 'refuted'];
const PILLARS = ['gr', 'qm', 'shared'];

const page = usePage();
const { t } = useI18n();
const graph = useGraphStore();

onMounted(() => graph.ensure(page.props.locale));

const filters = ref({ branch: [], evidence: [], pillar: [], year: { from: null, to: null } });

const theories = computed(() => (graph.data?.nodes ?? []).filter((n) => n.kind === 'theory'));
const hasYear = (n) => n.year_sort !== null && n.year_sort !== undefined;

const filterGroups = computed(() => [
    {
        key: 'branch',
        label: t('filter.branch'),
        options: (graph.data?.branches ?? []).map((b) => ({ value: b.slug, label: b.name })),
    },
    { key: 'evidence', label: t('filter.evidence'), options: EVIDENCE.map((v) => ({ value: v, label: t(`theory.evidence.${v}`) })) },
    { key: 'pillar', label: t('filter.pillar'), options: PILLARS.map((v) => ({ value: v, label: t(`theory.pillar.${v}`) })) },
]);

const yearRange = computed(() => {
    const dated = theories.value.filter(hasYear).map((n) => n.year_sort);
    return {
        key: 'year',
        label: t('filter.year'),
        min: dated.length ? Math.min(...dated) : null,
        max: dated.length ? Math.max(...dated) : null,
        hint: t('filter.year_hint'),
    };
});

function passes(list, value) {
    return list.length === 0 || list.includes(value);
}

const rangeActive = computed(() => filters.value.year.from !== null || filters.value.year.to !== null);

// Rentang tahun aktif hanya meloloskan teori bertahun; lajur tanpa tahun ikut disembunyikan.
const visible = computed(() => {
    const { branch, evidence, pillar, year } = filters.value;
    return theories.value.filter((n) => {
        if (!passes(branch, n.branch) || !passes(evidence, n.evidence_status) || !passes(pillar, n.pillar)) {
            return false;
        }
        if (!rangeActive.value) {
            return true;
        }
        return hasYear(n) && (year.from === null || n.year_sort >= year.from) && (year.to === null || n.year_sort <= year.to);
    });
});

const datedCount = computed(() => visible.value.filter(hasYear).length);
const undatedCount = computed(() => visible.value.length - datedCount.value);
const unverifiedCount = computed(() => visible.value.filter((n) => n.review_status === 'unverified').length);

const selected = ref(null);

function select(slug) {
    selected.value = slug;
    graph.openCard(slug);
}
</script>

<template>
    <Head :title="t('timeline.title')" />
    <AppShell>
        <div class="tl">
            <header class="tl__head">
                <h1 class="tl__title">{{ t('timeline.title') }}</h1>
                <p class="tl__intro">{{ t('timeline.intro') }}</p>
            </header>

            <StateBlock v-if="graph.status === 'loading' || graph.status === 'idle'" kind="loading" />
            <StateBlock v-else-if="graph.status === 'error'" kind="error" :message="t('timeline.error')" @retry="graph.retry()" />
            <StateBlock v-else-if="!theories.length" kind="empty" :message="t('timeline.empty')" />

            <template v-else>
                <FilterBar v-model="filters" :groups="filterGroups" :range="yearRange" />

                <div class="tl__meta">
                    <p class="tl__count">{{ t('timeline.count', { n: visible.length, dated: datedCount, undated: undatedCount }) }}</p>
                    <Badge v-if="unverifiedCount" tone="warn">
                        {{ t('timeline.unverified_count', { n: unverifiedCount, total: visible.length }) }}
                    </Badge>
                </div>

                <StateBlock v-if="!visible.length" kind="empty" :message="t('timeline.filtered_empty')" />
                <Timeline v-else :nodes="visible" :selected="selected" :show-undated="!rangeActive" @select="select" />
            </template>
        </div>
    </AppShell>
</template>

<style scoped>
.tl {
    display: grid;
    gap: var(--sp-5);
}
.tl__head {
    display: grid;
    gap: var(--sp-2);
}
.tl__title {
    font-size: var(--fs-5);
}
.tl__intro {
    margin: 0;
    color: var(--mut);
}
.tl__meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-3);
}
.tl__count {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
}
</style>
