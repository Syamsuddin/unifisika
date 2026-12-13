<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { computed, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import IndexBar from '../../Components/IndexBar.vue';
import StateBlock from '../../Components/StateBlock.vue';
import VarSymbol from '../../Components/VarSymbol.vue';
import { useGraphStore } from '../../stores/graph';

// Beranda head to head (docs/23 F-06). Isi dihitung AnalysisService dari graf (docs/06 P3); halaman
// hanya menata tiga lajur RU | titik temu | MK. Store graf dimuat untuk kartu teori (modal). Kandidat dan
// garis dasar membawa Indeks ToE profil `inti` (F-22) dalam varian ringkas IndexBar.
const props = defineProps({
    headToHead: { type: Object, required: true },
});

const EVIDENCE_TONE = { established: 'ok', partial: 'info', speculative: 'warn', refuted: 'danger' };
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };
const SEVERITY_TONE = { low: 'info', medium: 'warn', high: 'danger' };

const page = usePage();
const { t, n } = useI18n();
const graph = useGraphStore();

onMounted(() => graph.ensure(page.props.locale));

// Tiap bagian dinormalkan ke baris tiga lajur: kiri (gr), tengah (titik temu), kanan (qm).
const sections = computed(() => {
    const data = props.headToHead;
    const lineage = (row) => ({ key: row.theory.id, gr: row.gr, qm: row.qm, middle: { type: 'theory', theory: row.theory } });

    return [
        {
            key: 'aspects',
            rows: data.aspects.map((row) =>
                row.kind === 'variable'
                    ? { key: `v:${row.variable.slug}`, gr: row.gr, qm: row.qm, middle: { type: 'variable', variable: row.variable } }
                    : { key: row.relation.id, gr: row.gr, qm: row.qm, middle: { type: 'conflict', relation: row.relation } },
            ),
        },
        { key: 'shared_roots', rows: data.shared_roots.map(lineage) },
        { key: 'bridges', rows: data.bridges.map(lineage) },
        {
            key: 'collision_zones',
            rows: data.collision_zones.map((row) => ({
                key: `p:${row.problem.slug}`,
                gr: row.gr,
                qm: row.qm,
                middle: { type: 'problem', problem: row.problem },
            })),
        },
    ];
});

const candidates = computed(() => props.headToHead.candidates);
const baseline = computed(() => props.headToHead.baseline);
</script>

<template>
    <Head :title="t('home.title')" />
    <AppShell>
        <div class="h2h">
            <header class="h2h__head">
                <h1 class="h2h__brand name-serif">{{ t('app.name') }}</h1>
                <p class="h2h__tagline">{{ t('app.tagline') }}</p>
                <!-- Kalimat pembuka (docs/26 §Gaya Jenkins): pembuka tebal, lanjutan reguler; hierarki dari ukuran dan tebal saja. -->
                <h2 class="h2h__title">
                    <span class="h2h__title-lead">{{ t('home.title_lead') }}</span>
                    {{ ' ' }}<span class="h2h__title-rest">{{ t('home.title_rest') }}</span>
                </h2>
                <p class="h2h__intro">{{ t('home.intro') }}</p>
            </header>

            <!-- Kartu teori bergantung pada store graf; gagal dimuat tidak menyembunyikan isi beranda. -->
            <StateBlock v-if="graph.status === 'error'" kind="error" :message="t('home.graph_error')" @retry="graph.retry()" />

            <div class="lanes lanes--head" aria-hidden="true">
                <span class="lane lane--gr lanes__label">{{ t('home.lane.gr') }}</span>
                <span class="lane lane--shared lanes__label">{{ t('home.lane.shared') }}</span>
                <span class="lane lane--qm lanes__label">{{ t('home.lane.qm') }}</span>
            </div>

            <section v-for="section in sections" :key="section.key" class="block" :aria-labelledby="`h2h-${section.key}`">
                <h3 :id="`h2h-${section.key}`" class="block__title">
                    {{ t(`home.${section.key}.title`) }}
                    <span class="block__count">{{ n(section.rows.length) }}</span>
                </h3>
                <p class="block__hint">{{ t(`home.${section.key}.hint`) }}</p>

                <StateBlock v-if="!section.rows.length" kind="empty" :message="t(`home.${section.key}.empty`)" />

                <ul v-else class="rows">
                    <li v-for="row in section.rows" :key="row.key" class="lanes">
                        <div class="lane lane--gr">
                            <span class="lane__caption">{{ t('home.lane.gr') }}</span>
                            <ul class="entries">
                                <li v-for="entry in row.gr" :key="`${entry.theory.id}|${entry.note ?? ''}`" class="entry">
                                    <button type="button" class="link u-link" @click="graph.openCard(entry.theory.slug)">
                                        {{ entry.theory.name }}
                                    </button>
                                    <Badge v-if="entry.theory.review_status === 'unverified'" tone="warn">{{
                                        t('review.unverified')
                                    }}</Badge>
                                    <span v-if="entry.note" class="entry__note">{{ entry.note }}</span>
                                    <Badge v-if="entry.untranslated?.length || entry.theory.untranslated.length" tone="info">{{
                                        t('content.untranslated')
                                    }}</Badge>
                                </li>
                            </ul>
                        </div>

                        <div class="lane lane--shared lane--middle">
                            <span class="lane__caption">{{ t('home.lane.shared') }}</span>
                            <template v-if="row.middle.type === 'variable'">
                                <p class="middle">
                                    <VarSymbol :variable="row.middle.variable" />
                                    <span>{{ row.middle.variable.name }}</span>
                                </p>
                                <p class="middle__badges">
                                    <Badge v-if="row.middle.variable.is_generic" tone="info">{{ t('variable.generic') }}</Badge>
                                    <Badge :tone="REVIEW_TONE[row.middle.variable.review_status]">{{
                                        t(`review.${row.middle.variable.review_status}`)
                                    }}</Badge>
                                    <Badge v-if="row.middle.variable.untranslated.length" tone="info">{{
                                        t('content.untranslated')
                                    }}</Badge>
                                </p>
                            </template>
                            <template v-else-if="row.middle.type === 'conflict'">
                                <p class="middle">
                                    <Badge tone="danger">{{ t('relation.conflicts_with') }}</Badge>
                                    <span v-if="row.middle.relation.label">{{ row.middle.relation.label }}</span>
                                </p>
                                <p class="middle__badges">
                                    <Badge :tone="REVIEW_TONE[row.middle.relation.review_status]">{{
                                        t(`review.${row.middle.relation.review_status}`)
                                    }}</Badge>
                                    <Badge v-if="row.middle.relation.untranslated.length" tone="info">{{
                                        t('content.untranslated')
                                    }}</Badge>
                                </p>
                            </template>
                            <template v-else-if="row.middle.type === 'theory'">
                                <p class="middle">
                                    <button type="button" class="link u-link middle__name" @click="graph.openCard(row.middle.theory.slug)">
                                        {{ row.middle.theory.name }}
                                    </button>
                                </p>
                                <p class="middle__badges">
                                    <Badge :tone="EVIDENCE_TONE[row.middle.theory.evidence_status]">{{
                                        t(`theory.evidence.${row.middle.theory.evidence_status}`)
                                    }}</Badge>
                                    <Badge :tone="REVIEW_TONE[row.middle.theory.review_status]">{{
                                        t(`review.${row.middle.theory.review_status}`)
                                    }}</Badge>
                                    <Badge v-if="row.middle.theory.untranslated.length" tone="info">{{ t('content.untranslated') }}</Badge>
                                </p>
                            </template>
                            <template v-else>
                                <p class="middle middle__name">{{ row.middle.problem.name }}</p>
                                <p class="middle__badges">
                                    <Badge :tone="SEVERITY_TONE[row.middle.problem.severity]">{{
                                        t(`home.severity.${row.middle.problem.severity}`)
                                    }}</Badge>
                                    <Badge tone="info">{{ t(`home.problem_status.${row.middle.problem.status}`) }}</Badge>
                                    <Badge :tone="REVIEW_TONE[row.middle.problem.review_status]">{{
                                        t(`review.${row.middle.problem.review_status}`)
                                    }}</Badge>
                                    <Badge v-if="row.middle.problem.untranslated.length" tone="info">{{ t('content.untranslated') }}</Badge>
                                </p>
                            </template>
                        </div>

                        <div class="lane lane--qm">
                            <span class="lane__caption">{{ t('home.lane.qm') }}</span>
                            <ul class="entries">
                                <li v-for="entry in row.qm" :key="`${entry.theory.id}|${entry.note ?? ''}`" class="entry">
                                    <button type="button" class="link u-link" @click="graph.openCard(entry.theory.slug)">
                                        {{ entry.theory.name }}
                                    </button>
                                    <Badge v-if="entry.theory.review_status === 'unverified'" tone="warn">{{
                                        t('review.unverified')
                                    }}</Badge>
                                    <span v-if="entry.note" class="entry__note">{{ entry.note }}</span>
                                    <Badge v-if="entry.untranslated?.length || entry.theory.untranslated.length" tone="info">{{
                                        t('content.untranslated')
                                    }}</Badge>
                                </li>
                            </ul>
                        </div>
                    </li>
                </ul>
            </section>

            <section class="block" aria-labelledby="h2h-candidates">
                <h3 id="h2h-candidates" class="block__title">
                    {{ t('home.candidates.title') }}
                    <span class="block__count">{{ n(candidates.length) }}</span>
                </h3>
                <p class="block__hint">{{ t('home.candidates.hint') }}</p>

                <StateBlock v-if="!candidates.length" kind="empty" :message="t('home.candidates.empty')" />

                <ul v-else class="candidates">
                    <li v-for="row in candidates" :key="row.theory.id" class="candidate">
                        <button type="button" class="link u-link candidate__name" @click="graph.openCard(row.theory.slug)">
                            {{ row.theory.name }}
                        </button>
                        <p class="middle__badges">
                            <Badge :tone="EVIDENCE_TONE[row.theory.evidence_status]">{{
                                t(`theory.evidence.${row.theory.evidence_status}`)
                            }}</Badge>
                            <Badge :tone="REVIEW_TONE[row.theory.review_status]">{{ t(`review.${row.theory.review_status}`) }}</Badge>
                        </p>
                        <div class="candidate__score">
                            <span>{{ t('home.candidates.score') }}</span>
                            <IndexBar v-if="row.index" :index="row.index" compact />
                            <span v-else class="block__hint">{{ t('candidate.index.no_index') }}</span>
                        </div>
                    </li>
                </ul>

                <!-- Garis dasar fisika mapan (docs/06 P5): di bawah ambang kelengkapan bukan pembanding kandidat. -->
                <div class="baseline">
                    <p class="baseline__title">
                        {{ t('candidate.index.baseline_title') }}
                        <Badge v-if="baseline.insufficient" tone="warn">{{ t('toe_index.insufficient') }}</Badge>
                    </p>
                    <p v-if="baseline.insufficient" class="block__hint">{{ t('home.candidates.baseline_insufficient') }}</p>
                    <IndexBar v-if="baseline.index" :index="baseline.index" compact />
                    <StateBlock v-else kind="empty" :message="t('candidate.index.baseline_empty')" />
                </div>
            </section>
        </div>
    </AppShell>
</template>

<style scoped>
.h2h {
    display: grid;
    gap: var(--sp-5);
}
.h2h__head {
    display: grid;
    gap: var(--sp-2);
    /* Pita pembuka beranda (Jenkins hero-band): isian --card, judul tampilan Georgia. */
    padding: var(--sp-6) var(--sp-5);
    background: var(--card);
}
.h2h__brand {
    margin: 0;
    font-weight: var(--fw-title);
    font-size: var(--fs-display);
    line-height: var(--lh-title);
}
.h2h__tagline {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-3);
}
.h2h__title {
    margin: var(--sp-3) 0 0;
    font-size: var(--fs-5);
    line-height: var(--lh-title);
}
.h2h__title-lead {
    font-weight: var(--fw-title);
}
.h2h__title-rest {
    font-weight: var(--fw-regular);
}
.h2h__intro {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-2);
    line-height: var(--lh-body);
}
.lanes {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) minmax(0, 1fr);
    border: var(--bw);
    border-radius: var(--r-card);
    overflow: hidden;
}
.lanes--head {
    position: sticky;
    z-index: 1;
    top: 0;
}
.lanes__label {
    font-size: var(--fs-2);
    font-weight: var(--fw-semibold);
    text-align: center;
}
.lane {
    display: grid;
    align-content: start;
    gap: var(--sp-1);
    min-width: 0;
    padding: var(--sp-3);
    color: var(--ink);
}
.lane--gr {
    background: var(--band-gr);
}
.lane--shared {
    background: var(--band-shared);
}
.lane--qm {
    background: var(--band-qm);
}
.lane--middle {
    border-right: var(--bw);
    border-left: var(--bw);
}
.lane__caption {
    display: none;
    color: var(--mut);
    font-size: var(--fs-1);
    font-weight: var(--fw-semibold);
}
.block {
    display: grid;
    gap: var(--sp-2);
}
.block__title {
    display: flex;
    align-items: baseline;
    gap: var(--sp-2);
    margin: 0;
    font-size: var(--fs-4);
    font-weight: var(--fw-semibold);
}
.block__count {
    color: var(--mut);
    font-size: var(--fs-2);
    font-weight: var(--fw-regular);
}
.block__hint {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-2);
}
.rows,
.entries,
.candidates {
    display: grid;
    gap: var(--sp-2);
    margin: 0;
    padding: 0;
    list-style: none;
}
.entries {
    gap: var(--sp-1);
}
.entry {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: var(--sp-1) var(--sp-2);
    font-size: var(--fs-2);
}
.entry__note {
    flex-basis: 100%;
    color: var(--mut);
    font-size: var(--fs-1);
    line-height: var(--lh-body);
}
.middle {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    justify-content: center;
    gap: var(--sp-2);
    margin: 0;
    font-size: var(--fs-3);
    text-align: center;
}
.middle__name {
    font-weight: var(--fw-semibold);
}
.middle__badges {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: var(--sp-1);
    margin: 0;
}
.link {
    min-height: var(--hit);
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--acc);
    font: inherit;
    text-align: left;
    cursor: pointer;
}
.candidates {
    grid-template-columns: repeat(auto-fill, minmax(var(--node-w), 1fr));
}
.candidate {
    display: grid;
    align-content: start;
    gap: var(--sp-2);
    padding: var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.candidate__name {
    font-weight: var(--fw-semibold);
}
.candidate .middle__badges {
    justify-content: flex-start;
}
.candidate__score {
    display: grid;
    gap: var(--sp-1);
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-2);
}
.baseline {
    display: grid;
    gap: var(--sp-2);
    margin-top: var(--sp-4);
    padding: var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.baseline__title {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    margin: 0;
    font-weight: var(--fw-semibold);
}
@media (max-width: 600px) {
    .h2h__head {
        padding: var(--sp-5) var(--sp-4);
    }
    .h2h__brand {
        font-size: var(--fs-6);
    }
    .lanes {
        grid-template-columns: minmax(0, 1fr);
    }
    .lanes--head {
        display: none;
    }
    .lane__caption {
        display: block;
    }
    .lane--middle {
        border-right: 0;
        border-left: 0;
        border-top: var(--bw);
        border-bottom: var(--bw);
    }
}
</style>
