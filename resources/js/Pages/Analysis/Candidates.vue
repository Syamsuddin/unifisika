<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import StateBlock from '../../Components/StateBlock.vue';

// Kartu skor kandidat (docs/23 F-13; docs/26 pola daftar). Kandidat × syarat S01–S13 dihitung
// AnalysisService dari `candidate_scores` dan tiba bersama halaman; sel tanpa baris = tidak diketahui. Baris = syarat per lapis,
// kolom = kandidat; di bawah 600 px tabel menjadi kartu bertumpuk per kandidat (docs/26 §Responsif).
const props = defineProps({
    scorecard: { type: Object, required: true },
});

const BASIS_TONE = { experimental: 'ok', independent: 'info', author_claim: 'warn' };
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };
const EVIDENCE_TONE = { established: 'ok', partial: 'info', speculative: 'warn', refuted: 'danger' };

const { t, n, locale } = useI18n();

const layers = computed(() =>
    [2, 3]
        .map((layer) => ({ layer, criteria: props.scorecard.criteria.filter((c) => c.layer === layer) }))
        .filter((group) => group.criteria.length),
);
const recorded = computed(() => props.scorecard.candidates.reduce((sum, c) => sum + Object.keys(c.scores).length, 0));
const decimal = computed(() => new Intl.NumberFormat(locale.value, { maximumFractionDigits: 2 }));
</script>

<template>
    <Head :title="t('candidate.title')" />
    <AppShell>
        <header class="head">
            <h1>{{ t('candidate.title') }}</h1>
            <p class="muted">{{ t('candidate.intro') }}</p>
        </header>

        <StateBlock v-if="!props.scorecard.candidates.length" kind="empty" :message="t('candidate.empty')" />
        <StateBlock v-else-if="!props.scorecard.criteria.length" kind="empty" :message="t('candidate.criteria_empty')" />
        <template v-else>
            <p class="muted summary" role="status">
                {{
                    t('candidate.count', {
                        candidates: n(props.scorecard.candidates.length),
                        criteria: n(props.scorecard.criteria.length),
                        recorded: n(recorded),
                    })
                }}
            </p>
            <p class="legend">
                <Badge v-for="basis in ['experimental', 'independent', 'author_claim']" :key="basis" :tone="BASIS_TONE[basis]">
                    {{ t(`basis.${basis}`) }}
                </Badge>
                <span class="muted">{{ t('candidate.legend') }}</span>
            </p>

            <!-- Lebar ≥ 600 px: tabel; tabel lebar bergulir di dalam wadahnya, bukan halaman. -->
            <div class="table-wrap">
                <table class="scorecard">
                    <caption class="visually-hidden">
                        {{
                            t('candidate.title')
                        }}
                    </caption>
                    <thead>
                        <tr>
                            <th scope="col" class="scorecard__corner">{{ t('candidate.criterion') }}</th>
                            <th v-for="c in props.scorecard.candidates" :key="c.theory.slug" scope="col" class="scorecard__theory">
                                <Link :href="`/kandidat/${c.theory.slug}`" class="theory-link">{{ c.theory.name }}</Link>
                                <div class="badges">
                                    <Badge v-if="c.theory.review_status !== 'verified'" :tone="REVIEW_TONE[c.theory.review_status]">
                                        {{ t(`review.${c.theory.review_status}`) }}
                                    </Badge>
                                    <Badge v-if="c.theory.untranslated.includes('name')" tone="info">{{ t('content.untranslated') }}</Badge>
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody v-for="group in layers" :key="group.layer">
                        <tr>
                            <th :colspan="props.scorecard.candidates.length + 1" scope="colgroup" class="scorecard__layer">
                                {{ t(`candidate.layer.${group.layer}`) }}
                            </th>
                        </tr>
                        <tr v-for="criterion in group.criteria" :key="criterion.code">
                            <th scope="row" class="scorecard__criterion">
                                <span class="code">{{ criterion.code }}</span>
                                {{ criterion.name }}
                                <Badge v-if="criterion.untranslated.length" tone="info">{{ t('content.untranslated') }}</Badge>
                            </th>
                            <td v-for="c in props.scorecard.candidates" :key="c.theory.slug" class="scorecard__cell">
                                <div v-if="c.scores[criterion.code]" class="score">
                                    <span class="score__value">{{
                                        t('candidate.achievement', { value: decimal.format(c.scores[criterion.code].achievement) })
                                    }}</span>
                                    <Badge :tone="BASIS_TONE[c.scores[criterion.code].basis]">
                                        {{ t(`basis.${c.scores[criterion.code].basis}`) }}
                                    </Badge>
                                    <Badge
                                        v-if="c.scores[criterion.code].review_status !== 'verified'"
                                        :tone="REVIEW_TONE[c.scores[criterion.code].review_status]"
                                    >
                                        {{ t(`review.${c.scores[criterion.code].review_status}`) }}
                                    </Badge>
                                </div>
                                <span v-else class="unknown">{{ t('candidate.unknown') }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Lebar < 600 px: kartu bertumpuk per kandidat dengan isi yang sama. -->
            <ul class="cards">
                <li v-for="c in props.scorecard.candidates" :key="c.theory.slug" class="card">
                    <header class="card__head">
                        <Link :href="`/kandidat/${c.theory.slug}`" class="theory-link">{{ c.theory.name }}</Link>
                        <div class="badges">
                            <Badge v-if="c.theory.evidence_status" :tone="EVIDENCE_TONE[c.theory.evidence_status]">
                                {{ t(`theory.evidence.${c.theory.evidence_status}`) }}
                            </Badge>
                            <Badge v-if="c.theory.review_status !== 'verified'" :tone="REVIEW_TONE[c.theory.review_status]">
                                {{ t(`review.${c.theory.review_status}`) }}
                            </Badge>
                            <Badge v-if="c.theory.untranslated.includes('name')" tone="info">{{ t('content.untranslated') }}</Badge>
                        </div>
                    </header>
                    <section v-for="group in layers" :key="group.layer" class="card__layer">
                        <h2 class="card__heading">{{ t(`candidate.layer.${group.layer}`) }}</h2>
                        <dl class="card__rows">
                            <div v-for="criterion in group.criteria" :key="criterion.code" class="card__row">
                                <dt>
                                    <span class="code">{{ criterion.code }}</span> {{ criterion.name }}
                                </dt>
                                <dd>
                                    <div v-if="c.scores[criterion.code]" class="score">
                                        <span class="score__value">{{
                                            t('candidate.achievement', { value: decimal.format(c.scores[criterion.code].achievement) })
                                        }}</span>
                                        <Badge :tone="BASIS_TONE[c.scores[criterion.code].basis]">
                                            {{ t(`basis.${c.scores[criterion.code].basis}`) }}
                                        </Badge>
                                        <Badge
                                            v-if="c.scores[criterion.code].review_status !== 'verified'"
                                            :tone="REVIEW_TONE[c.scores[criterion.code].review_status]"
                                        >
                                            {{ t(`review.${c.scores[criterion.code].review_status}`) }}
                                        </Badge>
                                    </div>
                                    <span v-else class="unknown">{{ t('candidate.unknown') }}</span>
                                </dd>
                            </div>
                        </dl>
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
    margin-bottom: var(--sp-3);
}
.legend {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    margin: 0 0 var(--sp-4);
}
.badges,
.score {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-1) var(--sp-2);
}
.table-wrap {
    max-width: 100%;
    overflow-x: auto;
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.scorecard {
    width: 100%;
    border-collapse: collapse;
    font-size: var(--fs-2);
}
.scorecard th,
.scorecard td {
    padding: var(--sp-2) var(--sp-3);
    border-bottom: var(--bw);
    text-align: left;
    vertical-align: top;
}
.scorecard__corner,
.scorecard__theory {
    min-width: var(--node-w);
    font-weight: var(--fw-semibold);
}
.scorecard__theory .badges {
    margin-top: var(--sp-1);
}
.scorecard__layer {
    background: var(--grid);
    color: var(--mut);
    font-size: var(--fs-1);
    font-weight: var(--fw-semibold);
}
.scorecard__criterion {
    font-weight: var(--fw-regular);
    overflow-wrap: anywhere;
}
.code {
    color: var(--mut);
    font-size: var(--fs-1);
    font-weight: var(--fw-semibold);
}
.theory-link {
    color: var(--acc);
    font-family: var(--font-title);
    font-size: var(--fs-3);
    overflow-wrap: anywhere;
}
.score__value {
    font-weight: var(--fw-medium);
}
.unknown {
    color: var(--mut);
    font-size: var(--fs-1);
}
.cards {
    display: none;
    gap: var(--sp-4);
    margin: 0;
    padding: 0;
    list-style: none;
}
.card {
    display: grid;
    gap: var(--sp-3);
    min-width: 0;
    padding: var(--sp-4) var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.card__head {
    display: grid;
    gap: var(--sp-2);
}
.card__layer {
    display: grid;
    gap: var(--sp-2);
    padding-top: var(--sp-3);
    border-top: var(--bw);
}
.card__heading {
    color: var(--mut);
    font-size: var(--fs-1);
}
.card__rows {
    display: grid;
    gap: var(--sp-2);
    margin: 0;
}
.card__row {
    display: grid;
    gap: var(--sp-1);
    min-width: 0;
}
.card__row dt {
    font-size: var(--fs-2);
    overflow-wrap: anywhere;
}
.card__row dd {
    margin: 0;
}
@media (max-width: 600px) {
    .table-wrap {
        display: none;
    }
    .cards {
        display: grid;
    }
}
</style>
