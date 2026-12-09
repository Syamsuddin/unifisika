<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import Button from '../../Components/Button.vue';
import FormField from '../../Components/FormField.vue';
import IndexBar from '../../Components/IndexBar.vue';
import StateBlock from '../../Components/StateBlock.vue';
import { useGraphStore } from '../../stores/graph';

// Kartu skor kandidat (docs/23 F-13; docs/26 pola daftar). Kandidat × syarat S01–S13 dihitung
// AnalysisService dari `candidate_scores` dan tiba bersama halaman; sel tanpa baris = tidak diketahui. Baris = syarat per lapis,
// kolom = kandidat; di bawah 600 px tabel menjadi kartu bertumpuk per kandidat (docs/26 §Responsif).
// Indeks ToE (docs/23 F-22; rumus docs/06 P5) dihitung ToeIndexService: indeks tiap kandidat, garis dasar +
// kelengkapan kurasi, himpunan pilihan (`?himpunan=`), dan kepekaan per profil (`?profil=`). Pilihan teori
// himpunan dibaca dari store graf; ganti profil/himpunan memuat ulang hanya prop `index`.
const props = defineProps({
    scorecard: { type: Object, required: true },
    index: { type: Object, required: true },
});

const BASIS_TONE = { experimental: 'ok', independent: 'info', author_claim: 'warn' };
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };
const EVIDENCE_TONE = { established: 'ok', partial: 'info', speculative: 'warn', refuted: 'danger' };

const INDICATORS = ['branch_coverage', 'connectedness', 'verification', 'criteria_recorded'];

const page = usePage();
const { t, n, locale } = useI18n();
const graph = useGraphStore();

onMounted(() => graph.ensure(page.props.locale));

const layers = computed(() =>
    [2, 3]
        .map((layer) => ({ layer, criteria: props.scorecard.criteria.filter((c) => c.layer === layer) }))
        .filter((group) => group.criteria.length),
);
const recorded = computed(() => props.scorecard.candidates.reduce((sum, c) => sum + Object.keys(c.scores).length, 0));
const decimal = computed(() => new Intl.NumberFormat(locale.value, { maximumFractionDigits: 2 }));

const percent = (v) => n(v, { style: 'percent', maximumFractionDigits: 0 });
const fixed = (v) => n(v, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

// Himpunan pilihan: chip teori dari URL; pilihan baru dari daftar teori bukan matematika di store graf.
const chosen = ref([]);
const toAdd = ref('');
watch(
    () => props.index.selection,
    (selection) => {
        chosen.value = selection ? [...selection.slugs] : [];
    },
    { immediate: true },
);
const nameOf = (slug) => graph.nodeById.get(`t:${slug}`)?.name ?? slug;
const theoryOptions = computed(() =>
    (graph.data?.nodes ?? [])
        .filter((node) => node.kind === 'theory' && node.category !== 'math' && !chosen.value.includes(node.slug))
        .map((node) => ({ value: node.slug, label: node.name }))
        .sort((a, b) => a.label.localeCompare(b.label, locale.value)),
);
const atMax = computed(() => chosen.value.length >= props.index.max_selection);

function addChosen() {
    if (toAdd.value && !atMax.value) {
        chosen.value = [...chosen.value, toAdd.value];
    }
    toAdd.value = '';
}

function removeChosen(slug) {
    chosen.value = chosen.value.filter((s) => s !== slug);
}

// Muat ulang prop `index` dengan profil/himpunan baru; gagal jaringan → state gagal dengan coba lagi.
const loading = ref(false);
const failed = ref(false);
let lastQuery = null;

function reload(query) {
    lastQuery = query;
    let ok = false;
    router.get('/kandidat', Object.fromEntries(Object.entries(query).filter(([, v]) => v)), {
        only: ['index'],
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => {
            loading.value = true;
            failed.value = false;
        },
        onSuccess: () => {
            ok = true;
        },
        onHttpException: () => false,
        onNetworkError: () => false,
        onFinish: () => {
            loading.value = false;
            failed.value = !ok;
        },
    });
}

const currentSet = computed(() => props.index.selection?.slugs.join(',') ?? '');
const selectProfile = (profile) => reload({ profil: profile === 'inti' ? '' : profile, himpunan: currentSet.value });
const compute = () => reload({ profil: props.index.profile === 'inti' ? '' : props.index.profile, himpunan: chosen.value.join(',') });
const clearSet = () => {
    chosen.value = [];
    compute();
};
</script>

<template>
    <Head :title="t('candidate.title')" />
    <AppShell>
        <header class="head">
            <h1>{{ t('candidate.title') }}</h1>
            <p class="muted">{{ t('candidate.intro') }}</p>
        </header>

        <!-- Indeks ToE (F-22): profil, indeks per kandidat, garis dasar, himpunan pilihan, kepekaan. -->
        <nav class="profiles" :aria-label="t('candidate.index.profile_picker')">
            <span class="muted">{{ t('candidate.index.profile_picker') }}</span>
            <Button
                v-for="profile in props.index.profiles"
                :key="profile"
                :variant="profile === props.index.profile ? 'primary' : 'secondary'"
                :aria-pressed="profile === props.index.profile"
                :disabled="loading"
                @click="selectProfile(profile)"
            >
                {{ t(`toe_index.profile.${profile}`) }}
            </Button>
        </nav>

        <StateBlock v-if="loading" kind="loading" />
        <StateBlock v-else-if="failed" kind="error" :message="t('candidate.index.error')" @retry="reload(lastQuery)" />
        <div v-else class="index">
            <section class="panel" aria-labelledby="ix-candidates">
                <h2 id="ix-candidates" class="panel__title">{{ t('candidate.index.candidates_title') }}</h2>
                <p class="muted">{{ t('candidate.index.candidates_intro') }}</p>
                <StateBlock v-if="!props.scorecard.candidates.length" kind="empty" :message="t('candidate.empty')" />
                <ul v-else class="ix-list">
                    <li v-for="c in props.scorecard.candidates" :key="c.theory.slug" class="ix-item">
                        <Link :href="`/kandidat/${c.theory.slug}`" class="theory-link">{{ c.theory.name }}</Link>
                        <IndexBar
                            v-if="props.index.candidates[c.theory.slug]?.inti"
                            :index="props.index.candidates[c.theory.slug].inti"
                            :compare="props.index.candidates[c.theory.slug].selected"
                            compact
                        />
                        <p v-else class="muted">{{ t('candidate.index.no_index') }}</p>
                    </li>
                </ul>
            </section>

            <section class="panel" aria-labelledby="ix-baseline">
                <h2 id="ix-baseline" class="panel__title">{{ t('candidate.index.baseline_title') }}</h2>
                <p v-if="props.index.baseline.insufficient" class="warn-line">
                    <Badge tone="warn">{{ t('toe_index.insufficient') }}</Badge>
                    <span class="muted">{{
                        t('candidate.index.baseline_insufficient', {
                            connectedness: percent(props.index.thresholds.connectedness),
                            branch_coverage: percent(props.index.thresholds.branch_coverage),
                        })
                    }}</span>
                </p>
                <IndexBar v-if="props.index.baseline.inti" :index="props.index.baseline.inti" :compare="props.index.baseline.selected" />
                <StateBlock v-else kind="empty" :message="t('candidate.index.baseline_empty')" />

                <h3 class="panel__subtitle">{{ t('candidate.index.completeness_title') }}</h3>
                <dl class="completeness">
                    <div v-for="key in INDICATORS" :key="key" class="completeness__row">
                        <dt>{{ t(`toe_index.indicator.${key}`) }}</dt>
                        <dd>
                            {{
                                props.index.completeness[key] === null
                                    ? t('toe_index.not_available')
                                    : percent(props.index.completeness[key])
                            }}
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="panel" aria-labelledby="ix-selection">
                <h2 id="ix-selection" class="panel__title">{{ t('candidate.index.selection_title') }}</h2>
                <p class="muted">{{ t('candidate.index.selection_hint', { max: n(props.index.max_selection) }) }}</p>

                <StateBlock v-if="graph.status === 'error'" kind="error" :message="t('candidate.graph_error')" @retry="graph.retry()" />
                <StateBlock v-else-if="graph.status !== 'ready'" kind="loading" />
                <form v-else class="picker" @submit.prevent="compute">
                    <ul v-if="chosen.length" class="chips">
                        <li v-for="slug in chosen" :key="slug" class="chip">
                            <span>{{ nameOf(slug) }}</span>
                            <button
                                type="button"
                                class="chip__remove"
                                :aria-label="t('candidate.index.selection_remove', { name: nameOf(slug) })"
                                @click="removeChosen(slug)"
                            >
                                ×
                            </button>
                        </li>
                    </ul>
                    <div class="picker__row">
                        <FormField
                            v-model="toAdd"
                            as="select"
                            :label="t('candidate.index.selection_label')"
                            :options="[{ value: '', label: t('candidate.index.selection_placeholder') }, ...theoryOptions]"
                            :hint="atMax ? t('candidate.index.selection_full', { max: n(props.index.max_selection) }) : ''"
                            @update:model-value="addChosen"
                        />
                    </div>
                    <div class="picker__actions">
                        <Button type="submit" :disabled="!chosen.length">{{ t('candidate.index.selection_submit') }}</Button>
                        <Button v-if="props.index.selection" variant="secondary" @click="clearSet">{{
                            t('candidate.index.selection_clear')
                        }}</Button>
                    </div>
                </form>

                <template v-if="props.index.selection">
                    <p v-if="props.index.selection.unknown.length" class="muted">
                        {{ t('candidate.index.selection_unknown', { slugs: props.index.selection.unknown.join(', ') }) }}
                    </p>
                    <p v-if="props.index.selection.excluded.length" class="muted">
                        {{ t('candidate.index.selection_excluded', { slugs: props.index.selection.excluded.map(nameOf).join(', ') }) }}
                    </p>
                    <StateBlock
                        v-if="props.index.selection.error === 'too_many'"
                        kind="empty"
                        :message="
                            t('candidate.index.selection_too_many', {
                                count: n(props.index.selection.slugs.length),
                                max: n(props.index.selection.max),
                            })
                        "
                    />
                    <StateBlock
                        v-else-if="props.index.selection.error === 'empty'"
                        kind="empty"
                        :message="t('candidate.index.selection_empty')"
                    />
                    <IndexBar v-else :index="props.index.selection.inti" :compare="props.index.selection.selected" />
                </template>
            </section>

            <section class="panel" aria-labelledby="ix-sensitivity">
                <h2 id="ix-sensitivity" class="panel__title">{{ t('candidate.index.sensitivity_title') }}</h2>
                <p class="muted">{{ t('candidate.index.sensitivity_intro') }}</p>
                <StateBlock v-if="!props.index.sensitivity.rows.length" kind="empty" :message="t('candidate.empty')" />
                <div v-else class="sens-wrap">
                    <table class="sensitivity">
                        <caption class="visually-hidden">
                            {{
                                t('candidate.index.sensitivity_title')
                            }}
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col">{{ t('candidate.index.candidate') }}</th>
                                <th v-for="profile in props.index.sensitivity.profiles" :key="profile" scope="col">
                                    {{ t('toe_index.profile_label', { profile: t(`toe_index.profile.${profile}`) }) }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in props.index.sensitivity.rows" :key="row.theory.slug">
                                <th scope="row">{{ row.theory.name }}</th>
                                <td v-for="profile in props.index.sensitivity.profiles" :key="profile">
                                    {{
                                        t('candidate.index.rank', {
                                            rank: n(row.ranks[profile].rank),
                                            value: fixed(row.ranks[profile].value),
                                        })
                                    }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <h2 class="panel__title scorecard-title">{{ t('candidate.scorecard_title') }}</h2>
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
.profiles {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    margin-bottom: var(--sp-4);
}
.index {
    display: grid;
    gap: var(--sp-4);
    margin-bottom: var(--sp-6);
}
.panel {
    display: grid;
    gap: var(--sp-3);
    min-width: 0;
    padding: var(--sp-4);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.panel__title {
    margin: 0;
    font-family: var(--font-title);
    font-size: var(--fs-4);
    font-weight: var(--fw-title);
}
.panel__subtitle {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-2);
    font-weight: var(--fw-semibold);
}
.scorecard-title {
    margin-bottom: var(--sp-3);
}
.warn-line {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    margin: 0;
}
.ix-list {
    display: grid;
    gap: var(--sp-3);
    margin: 0;
    padding: 0;
    list-style: none;
}
.ix-item {
    display: grid;
    gap: var(--sp-2);
    min-width: 0;
    padding-top: var(--sp-3);
    border-top: var(--bw);
}
.ix-item:first-child {
    padding-top: 0;
    border-top: 0;
}
.completeness {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(var(--node-w), 1fr));
    gap: var(--sp-2) var(--sp-4);
    margin: 0;
}
.completeness__row {
    display: grid;
    gap: var(--sp-1);
}
.completeness__row dt {
    color: var(--mut);
    font-size: var(--fs-1);
}
.completeness__row dd {
    margin: 0;
    font-weight: var(--fw-semibold);
}
.picker {
    display: grid;
    gap: var(--sp-3);
}
.picker__actions {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-2);
}
.chips {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-2);
    margin: 0;
    padding: 0;
    list-style: none;
}
.chip {
    display: inline-flex;
    align-items: center;
    gap: var(--sp-1);
    padding-left: var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-pill);
    font-size: var(--fs-2);
    overflow-wrap: anywhere;
}
.chip__remove {
    min-width: var(--hit);
    min-height: var(--hit);
    border: 0;
    background: none;
    color: var(--mut);
    font: inherit;
    cursor: pointer;
}
.sens-wrap {
    max-width: 100%;
    overflow-x: auto;
}
.sensitivity {
    width: 100%;
    border-collapse: collapse;
    font-size: var(--fs-2);
}
.sensitivity th,
.sensitivity td {
    padding: var(--sp-2) var(--sp-3);
    border-bottom: var(--bw);
    text-align: left;
}
.sensitivity td {
    font-variant-numeric: tabular-nums;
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
