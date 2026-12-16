<script setup>
import { Link } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useGraphStore } from '../stores/graph';
import Badge from './Badge.vue';
import Formula from './Formula.vue';
import PersonAvatar from './PersonAvatar.vue';
import StateBlock from './StateBlock.vue';
import TheoryFigure from './TheoryFigure.vue';
import VarSymbol from './VarSymbol.vue';

// Kartu teori, tujuh bagian berurutan tetap (docs/26). Data ringan dari store graf; bagian berat
// (isi panjang, persamaan, sumber, status tinjauan per isian) dari /teori/{slug} (docs/06 P1.3).
const props = defineProps({
    slug: { type: String, required: true },
    variant: { type: String, default: 'modal', validator: (v) => ['modal', 'page'].includes(v) },
    detail: { type: Object, default: null },
});

const VIA_VARIABLES_SHOWN = 12;
const EVIDENCE_TONE = { established: 'ok', partial: 'info', speculative: 'warn', refuted: 'danger' };
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };
const BASIS_TONE = { experimental: 'ok', independent: 'info', author_claim: 'warn' };
const REVIEWED_FIELDS = ['name', 'summary', 'year_label', 'problem', 'idea', 'postulates', 'gap', 'equations'];
const CONTENT_FIELDS = ['problem', 'idea', 'postulates'];
// Prosa bacaan .prose-read --fw-prose (docs/26 §Gaya Jenkins): ringkasan, ide inti, postulat.
const PROSE_FIELDS = ['idea', 'postulates'];

const { t, locale } = useI18n();
const graph = useGraphStore();
const expFormat = computed(() => new Intl.NumberFormat(locale.value, { maximumFractionDigits: 2 }));

const fetched = ref(null);
const detailState = ref('loading');

async function loadDetail() {
    if (props.detail) {
        detailState.value = 'ready';
        return;
    }
    detailState.value = 'loading';
    try {
        fetched.value = await graph.fetchDetail(props.slug);
        detailState.value = 'ready';
    } catch {
        detailState.value = 'error';
    }
}

watch(() => [props.slug, props.detail, graph.locale], loadDetail, { immediate: true });

const info = computed(() => props.detail ?? fetched.value);
const id = computed(() => `t:${props.slug}`);
const node = computed(() => graph.nodeById.get(id.value));
const branch = computed(() => graph.branchBySlug.get(node.value?.branch));
const edges = computed(() => graph.edgesByNode.get(id.value) ?? []);

const relations = computed(() => {
    const groups = { prerequisites: [], used_by: [], limits: [], conflicts: [] };
    for (const edge of edges.value) {
        if (edge.kind !== 'relation') {
            continue;
        }
        const outgoing = edge.source === id.value;
        const other = graph.nodeById.get(outgoing ? edge.target : edge.source);
        if (!other) {
            continue;
        }
        const item = { edge, other };
        if (edge.type === 'limit_of') {
            // limit_of: `to` adalah limit dari `from` (docs/07).
            groups.limits.push({ ...item, direction: outgoing ? 'reduces_to' : 'limit_of' });
        } else if (edge.type === 'conflicts_with') {
            groups.conflicts.push(item);
        } else {
            groups[outgoing ? 'used_by' : 'prerequisites'].push(item);
        }
    }
    return groups;
});

function pivotItems(kind) {
    return edges.value
        .filter((edge) => edge.kind === kind && edge.target === id.value)
        .map((edge) => ({ edge, other: graph.nodeById.get(edge.source) }))
        .filter((item) => item.other);
}

const experiments = computed(() => pivotItems('experiment'));
const problems = computed(() => pivotItems('problem'));

const variables = computed(() =>
    (graph.usagesByTheory.get(id.value) ?? [])
        .map((usage) => ({ usage, variable: graph.variableBySlug.get(usage.variable) }))
        .filter((item) => item.variable),
);
const constants = computed(() => variables.value.filter((item) => item.variable.kind === 'constant'));

// Teori lain yang memakai variabel non-generik yang sama, diurutkan menurut jumlah variabel bersama.
const viaVariables = computed(() => {
    const shared = new Map();
    for (const { variable } of variables.value) {
        if (variable.is_generic) {
            continue;
        }
        for (const usage of graph.theoriesByVariable.get(variable.slug) ?? []) {
            if (usage.theory === id.value) {
                continue;
            }
            if (!shared.has(usage.theory)) {
                shared.set(usage.theory, []);
            }
            shared.get(usage.theory).push(variable.symbol);
        }
    }
    return [...shared.entries()]
        .map(([theoryId, symbols]) => ({ other: graph.nodeById.get(theoryId), symbols }))
        .filter((item) => item.other)
        .sort((a, b) => b.symbols.length - a.symbols.length || a.other.name.localeCompare(b.other.name));
});

const review = computed(() => info.value?.review ?? null);
const headReview = computed(() => review.value?.['*'] ?? node.value?.review_status ?? 'unverified');

function fieldReview(field) {
    return review.value?.[field] ?? headReview.value;
}

function untranslated(list, field) {
    return Array.isArray(list) && list.includes(field);
}
</script>

<template>
    <StateBlock v-if="graph.status === 'loading' || graph.status === 'idle'" kind="loading" />
    <StateBlock v-else-if="graph.status === 'error'" kind="error" :message="t('theory.card.graph_error')" @retry="graph.retry()" />
    <StateBlock v-else-if="!node" kind="empty" :message="t('theory.card.not_found')" />

    <article v-else class="card" :class="`card--${variant}`" :aria-labelledby="`card-title-${slug}`">
        <!-- 1. Kepala -->
        <header class="card__head" :class="`cat--${node.category === 'core' ? `core-${node.pillar ?? 'gr'}` : node.category}`">
            <p class="card__meta">
                <span>{{ t(`theory.category.${node.category}`) }}</span>
                <span v-if="branch">· {{ branch.name }}</span>
                <span v-if="node.pillar">· {{ t(`theory.pillar.${node.pillar}`) }}</span>
                <span v-if="node.year_label">· {{ node.year_label }}</span>
            </p>
            <component :is="variant === 'page' ? 'h1' : 'h2'" :id="`card-title-${slug}`" class="card__title">{{ node.name }}</component>
            <div class="badges">
                <Badge :tone="EVIDENCE_TONE[node.evidence_status]">{{ t(`theory.evidence.${node.evidence_status}`) }}</Badge>
                <Badge v-if="node.is_candidate" tone="warn">{{ t('theory.card.candidate') }}</Badge>
                <Badge :tone="REVIEW_TONE[headReview]">{{ t(`review.${headReview}`) }}</Badge>
                <Badge v-if="untranslated(node.untranslated, 'name') || untranslated(branch?.untranslated, 'name')" tone="info">{{
                    t('content.untranslated')
                }}</Badge>
            </div>
            <div v-if="constants.length" class="card__constants">
                <span class="card__label">{{ t('theory.card.constants') }}</span>
                <Badge v-for="item in constants" :key="item.variable.slug" tone="info">
                    <span class="math" :title="item.variable.name">{{ item.variable.symbol }}</span>
                </Badge>
            </div>
            <Link v-if="variant === 'modal'" :href="`/teori/${slug}`" class="card__page-link u-link" @click="graph.closeCard()">{{
                t('theory.card.open_page')
            }}</Link>
        </header>

        <!-- 2. Tokoh (F-04): dari /teori/{slug}, urutan theory_person.sort_order -->
        <section class="card__section">
            <h3 class="card__heading">{{ t('theory.card.people') }}</h3>
            <StateBlock v-if="detailState === 'loading'" kind="loading" />
            <StateBlock v-else-if="detailState === 'error'" kind="error" :message="t('theory.card.detail_error')" @retry="loadDetail" />
            <p v-else-if="!info.people?.length" class="card__empty">{{ t('theory.card.people_empty') }}</p>
            <ul v-else class="list">
                <li v-for="person in info.people" :key="person.slug" class="list__item list__item--person">
                    <PersonAvatar :name="person.name" :photo="person.photo" size="sm">
                        <Link :href="`/tokoh/${person.slug}`" class="link u-link" @click="graph.closeCard()">{{ person.name }}</Link>
                    </PersonAvatar>
                    <span class="list__muted">{{ t(`admin.person_role.${person.role}`) }}</span>
                    <Badge :tone="REVIEW_TONE[person.review_status]">{{ t(`review.${person.review_status}`) }}</Badge>
                </li>
            </ul>
        </section>

        <!-- 3. Isi -->
        <section class="card__section">
            <h3 class="card__heading">{{ t('theory.card.content') }}</h3>
            <!-- Gambar berlisensi (docs/07 theories.image_media_id): tampil hanya bila ada, selalu dengan kredit. -->
            <TheoryFigure v-if="detailState === 'ready' && info?.image" :name="node.name" :image="info.image" />
            <div class="field">
                <h4 class="field__label">
                    {{ t('theory.field.summary') }}
                    <Badge :tone="REVIEW_TONE[fieldReview('summary')]">{{ t(`review.${fieldReview('summary')}`) }}</Badge>
                    <Badge v-if="untranslated(node.untranslated, 'summary')" tone="info">{{ t('content.untranslated') }}</Badge>
                </h4>
                <p class="field__text field__text--lead prose-read">{{ node.summary }}</p>
            </div>
            <StateBlock v-if="detailState === 'loading'" kind="loading" />
            <StateBlock v-else-if="detailState === 'error'" kind="error" :message="t('theory.card.detail_error')" @retry="loadDetail" />
            <template v-else>
                <template v-for="field in CONTENT_FIELDS" :key="field">
                    <div v-if="info.content[field]" class="field">
                        <h4 class="field__label">
                            {{ t(`theory.field.${field}`) }}
                            <Badge :tone="REVIEW_TONE[fieldReview(field)]">{{ t(`review.${fieldReview(field)}`) }}</Badge>
                            <Badge v-if="untranslated(info.untranslated, field)" tone="info">{{ t('content.untranslated') }}</Badge>
                        </h4>
                        <p class="field__text" :class="{ 'prose-read': PROSE_FIELDS.includes(field) }">{{ info.content[field] }}</p>
                    </div>
                </template>
                <div class="field">
                    <h4 class="field__label">
                        {{ t('theory.field.equations') }}
                        <Badge :tone="REVIEW_TONE[fieldReview('equations')]">{{ t(`review.${fieldReview('equations')}`) }}</Badge>
                    </h4>
                    <p v-if="!info.equations.length" class="card__empty">{{ t('theory.card.equations_empty') }}</p>
                    <div v-for="(equation, index) in info.equations" :key="index" class="equation">
                        <p v-if="equation.name" class="equation__name">{{ equation.name }}</p>
                        <Formula :latex="equation.latex" />
                        <p v-if="equation.note" class="field__text">{{ equation.note }}</p>
                    </div>
                </div>
            </template>
        </section>

        <!-- 4. Variabel -->
        <section class="card__section">
            <h3 class="card__heading">{{ t('theory.card.variables') }}</h3>
            <p v-if="!variables.length" class="card__empty">{{ t('theory.card.variables_empty') }}</p>
            <table v-else class="vars">
                <thead>
                    <tr>
                        <th scope="col">{{ t('variable.symbol') }}</th>
                        <th scope="col">{{ t('variable.name') }}</th>
                        <th scope="col">{{ t('variable.unit') }}</th>
                        <th scope="col">{{ t('variable.role') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="{ usage, variable } in variables" :key="variable.slug">
                        <td :data-label="t('variable.symbol')"><VarSymbol :variable="variable" /></td>
                        <td :data-label="t('variable.name')">
                            {{ variable.name }}
                            <Badge v-if="variable.is_generic" tone="info">{{ t('variable.generic') }}</Badge>
                        </td>
                        <td :data-label="t('variable.unit')" class="list__muted">{{ variable.unit }}</td>
                        <td :data-label="t('variable.role')">
                            <span v-if="usage.note">{{ usage.note }}</span>
                            <span v-else class="list__muted">{{ t('variable.role_empty') }}</span>
                            <Badge
                                v-if="untranslated(variable.untranslated, 'name') || untranslated(usage.untranslated, 'note')"
                                tone="info"
                            >
                                {{ t('content.untranslated') }}
                            </Badge>
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>

        <!-- 5. Relasi -->
        <section class="card__section">
            <h3 class="card__heading">{{ t('theory.card.relations') }}</h3>
            <div v-for="group in ['prerequisites', 'used_by', 'limits', 'conflicts']" :key="group" class="field">
                <h4 class="field__label">{{ t(`theory.card.${group}`) }}</h4>
                <p v-if="!relations[group].length" class="card__empty">{{ t('theory.card.none') }}</p>
                <ul v-else class="list">
                    <li v-for="{ edge, other, direction } in relations[group]" :key="edge.id" class="list__item">
                        <span v-if="direction" class="list__muted">{{ t(`theory.card.${direction}`) }}</span>
                        <button v-if="variant === 'modal'" type="button" class="link u-link" @click="graph.openCard(other.slug)">
                            {{ other.name }}
                        </button>
                        <Link v-else :href="`/teori/${other.slug}`" class="link u-link">{{ other.name }}</Link>
                        <span class="list__muted">{{ t(`relation.${edge.type}`) }}</span>
                        <span v-if="edge.label">— {{ edge.label }}</span>
                        <Badge v-if="edge.basis" :tone="BASIS_TONE[edge.basis]">{{ t(`basis.${edge.basis}`) }}</Badge>
                        <Badge v-if="untranslated(edge.untranslated, 'label')" tone="info">{{ t('content.untranslated') }}</Badge>
                    </li>
                </ul>
            </div>
            <div class="field">
                <h4 class="field__label">{{ t('theory.card.via_variables') }}</h4>
                <p v-if="!viaVariables.length" class="card__empty">{{ t('theory.card.none') }}</p>
                <ul v-else class="list">
                    <li v-for="{ other, symbols } in viaVariables.slice(0, VIA_VARIABLES_SHOWN)" :key="other.id" class="list__item">
                        <button v-if="variant === 'modal'" type="button" class="link u-link" @click="graph.openCard(other.slug)">
                            {{ other.name }}
                        </button>
                        <Link v-else :href="`/teori/${other.slug}`" class="link u-link">{{ other.name }}</Link>
                        <span class="math list__muted">{{ symbols.join(', ') }}</span>
                    </li>
                </ul>
                <p v-if="viaVariables.length > VIA_VARIABLES_SHOWN" class="card__empty">
                    {{ t('theory.card.more', { n: viaVariables.length - VIA_VARIABLES_SHOWN }) }}
                </p>
            </div>
        </section>

        <!-- 6. Bukti -->
        <section class="card__section">
            <h3 class="card__heading">{{ t('theory.card.evidence') }}</h3>
            <div class="field">
                <h4 class="field__label">{{ t('theory.card.experiments') }}</h4>
                <p v-if="!experiments.length" class="card__empty">{{ t('theory.card.none') }}</p>
                <ul v-else class="list">
                    <li v-for="{ edge, other } in experiments" :key="edge.id" class="list__item">
                        <span>{{ other.name }}</span>
                        <span v-if="other.year_label" class="list__muted">{{ other.year_label }}</span>
                        <span class="list__muted">{{ t(`outcome.${edge.type}`) }}</span>
                        <span v-if="edge.label">— {{ edge.label }}</span>
                        <Badge :tone="REVIEW_TONE[other.review_status]">{{ t(`review.${other.review_status}`) }}</Badge>
                        <Badge v-if="untranslated(other.untranslated, 'name') || untranslated(edge.untranslated, 'label')" tone="info">
                            {{ t('content.untranslated') }}
                        </Badge>
                    </li>
                </ul>
            </div>
            <!-- Wilayah berlaku (F-10): dari /teori/{slug}; status tinjauan per rezim, lencana bila belum terverifikasi. -->
            <div class="field">
                <h4 class="field__label">{{ t('theory.card.regimes') }}</h4>
                <StateBlock v-if="detailState === 'loading'" kind="loading" />
                <StateBlock v-else-if="detailState === 'error'" kind="error" :message="t('theory.card.detail_error')" @retry="loadDetail" />
                <p v-else-if="!info.regimes?.length" class="card__empty">{{ t('theory.card.regimes_empty') }}</p>
                <ul v-else class="list">
                    <li v-for="regime in info.regimes" :key="regime.id" class="list__item">
                        <span class="list__muted">{{ t(`admin.axis.${regime.axis}`) }}</span>
                        <span
                            >10<sup>{{ expFormat.format(regime.min_exp) }}</sup> – 10<sup>{{ expFormat.format(regime.max_exp) }}</sup></span
                        >
                        <Badge :tone="regime.tested ? 'ok' : 'warn'">{{
                            t(regime.tested ? 'regime.tested' : 'regime.extrapolated')
                        }}</Badge>
                        <span class="list__muted">{{ t(regime.fuzzy ? 'regime.fuzzy' : 'regime.sharp') }}</span>
                        <Badge v-if="regime.review_status !== 'verified'" :tone="REVIEW_TONE[regime.review_status]">
                            {{ t(`review.${regime.review_status}`) }}
                        </Badge>
                        <Badge v-if="regime.untranslated.includes('note')" tone="info">{{ t('content.untranslated') }}</Badge>
                        <span v-if="regime.note" class="regime__note">{{ regime.note }}</span>
                    </li>
                </ul>
                <Link
                    v-if="info?.regimes?.length"
                    :href="`/rezim?sumbu=${info.regimes[0].axis}`"
                    class="card__page-link u-link"
                    @click="variant === 'modal' && graph.closeCard()"
                    >{{ t('theory.card.regimes_map') }}</Link
                >
            </div>
        </section>

        <!-- 7. Batas dan sumber -->
        <section class="card__section">
            <h3 class="card__heading">{{ t('theory.card.limits_sources') }}</h3>
            <StateBlock v-if="detailState === 'loading'" kind="loading" />
            <StateBlock v-else-if="detailState === 'error'" kind="error" :message="t('theory.card.detail_error')" @retry="loadDetail" />
            <template v-else>
                <div class="field">
                    <h4 class="field__label">
                        {{ t('theory.field.gap') }}
                        <Badge v-if="info.content.gap" :tone="REVIEW_TONE[fieldReview('gap')]">{{
                            t(`review.${fieldReview('gap')}`)
                        }}</Badge>
                        <Badge v-if="untranslated(info.untranslated, 'gap')" tone="info">{{ t('content.untranslated') }}</Badge>
                    </h4>
                    <p v-if="info.content.gap" class="field__text">{{ info.content.gap }}</p>
                    <p v-else class="card__empty">{{ t('theory.card.none') }}</p>
                </div>
                <div class="field">
                    <h4 class="field__label">{{ t('theory.card.problems') }}</h4>
                    <p v-if="!problems.length" class="card__empty">{{ t('theory.card.none') }}</p>
                    <ul v-else class="list">
                        <li v-for="{ edge, other } in problems" :key="edge.id" class="list__item">
                            <span>{{ other.name }}</span>
                            <span class="list__muted">{{ t(`problem_role.${edge.type}`) }}</span>
                            <span v-if="edge.label">— {{ edge.label }}</span>
                            <Badge :tone="REVIEW_TONE[other.review_status]">{{ t(`review.${other.review_status}`) }}</Badge>
                        </li>
                    </ul>
                </div>
                <div class="field">
                    <h4 class="field__label">{{ t('theory.card.sources') }}</h4>
                    <p v-if="!info.sources.length" class="card__empty">{{ t('theory.card.sources_empty') }}</p>
                    <ul v-else class="list">
                        <li v-for="(source, index) in info.sources" :key="index" class="list__item">
                            <a v-if="source.url" :href="source.url" class="link u-link" rel="noopener noreferrer" target="_blank">{{
                                source.title
                            }}</a>
                            <span v-else>{{ source.title }}</span>
                            <span v-if="source.authors" class="list__muted">{{ source.authors }}</span>
                            <span v-if="source.year" class="list__muted">{{ source.year }}</span>
                        </li>
                    </ul>
                </div>
                <div class="field">
                    <h4 class="field__label">{{ t('theory.card.review') }}</h4>
                    <dl class="review">
                        <template v-for="field in REVIEWED_FIELDS" :key="field">
                            <dt>{{ t(`theory.field.${field}`) }}</dt>
                            <dd>
                                <Badge :tone="REVIEW_TONE[fieldReview(field)]">{{ t(`review.${fieldReview(field)}`) }}</Badge>
                            </dd>
                        </template>
                    </dl>
                </div>
            </template>
        </section>

        <!-- Aksi kartu (docs/26 kartu bagian 7): usulan koreksi masuk antrean tinjauan (F-17). -->
        <footer class="card__actions">
            <Link :href="`/akun/usulan/buat?teori=${slug}`" class="link u-link" @click="graph.closeCard()">{{
                t('theory.card.propose')
            }}</Link>
        </footer>
    </article>
</template>

<style scoped>
.card {
    display: grid;
    gap: var(--sp-5);
    color: var(--ink);
}
.card--page {
    padding: var(--sp-5);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.card__head {
    display: grid;
    gap: var(--sp-2);
    padding-left: var(--sp-3);
    border-left: var(--bw-size) solid var(--cat-color);
}
.cat--math {
    --cat-color: var(--cat-math);
}
.cat--classical {
    --cat-color: var(--cat-classical);
}
.cat--old_quantum {
    --cat-color: var(--cat-old-quantum);
}
.cat--extension {
    --cat-color: var(--cat-extension);
}
.cat--core-gr,
.cat--core-shared {
    --cat-color: var(--cat-core-gr);
}
.cat--core-qm {
    --cat-color: var(--cat-core-qm);
}
.card__meta {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-1);
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
}
.card__title {
    margin: 0;
    font-family: var(--font-title);
    font-weight: var(--fw-title);
    font-size: var(--fs-5);
    line-height: var(--lh-title);
}
.badges,
.card__constants {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
.card__label {
    color: var(--mut);
    font-size: var(--fs-1);
}
.card__actions {
    padding-top: var(--sp-3);
    border-top: var(--bw);
}
.card__page-link,
.link {
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--acc);
    font: inherit;
    text-align: left;
    cursor: pointer;
}
.card__page-link {
    justify-self: start;
    font-size: var(--fs-2);
}
.link:focus-visible,
.card__page-link:focus-visible {
    outline: var(--focus-ring);
}
.card__section {
    display: grid;
    gap: var(--sp-3);
    padding-top: var(--sp-4);
    border-top: var(--bw);
}
.card__heading {
    margin: 0;
    font-weight: var(--fw-title);
    font-size: var(--fs-4);
    line-height: var(--lh-title);
}
.card__empty {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-2);
}
.field {
    display: grid;
    gap: var(--sp-1);
}
.field__label {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    margin: 0;
    font-size: var(--fs-2);
    font-weight: var(--fw-semibold);
}
.field__text {
    margin: 0;
    line-height: var(--lh-body);
}
.field__text--lead {
    font-size: var(--fs-4);
}
.equation {
    display: grid;
    gap: var(--sp-1);
    max-width: 100%;
    overflow-x: auto;
}
.equation__name {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
}
.list {
    display: grid;
    margin: 0;
    padding: 0;
    list-style: none;
}
/* Daftar bergaris atas tanpa kotak (docs/26 §Gaya Jenkins). */
.list__item {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    padding: var(--sp-2) 0;
    border-top: var(--bw);
    line-height: var(--lh-body);
}
.regime__note {
    flex-basis: 100%;
    line-height: var(--lh-body);
}
.list__item--person {
    align-items: flex-start;
}
.list__muted {
    color: var(--mut);
    font-size: var(--fs-2);
}
.math {
    font-family: var(--font-math);
}
.review {
    display: grid;
    grid-template-columns: max-content 1fr;
    align-items: center;
    gap: var(--sp-2) var(--sp-4);
    margin: 0;
}
.review dt {
    color: var(--mut);
    font-size: var(--fs-2);
}
.review dd {
    margin: 0;
}
.vars {
    width: 100%;
    border-collapse: collapse;
    font-size: var(--fs-2);
}
.vars th {
    padding: var(--sp-2);
    border-bottom: var(--bw);
    color: var(--mut);
    font-size: var(--fs-1);
    font-weight: var(--fw-medium);
    text-align: left;
}
.vars td {
    padding: var(--sp-1) var(--sp-2);
    border-bottom: var(--bw);
    line-height: var(--lh-body);
    vertical-align: middle;
}
@media (max-width: 600px) {
    .vars thead {
        display: none;
    }
    .vars,
    .vars tbody,
    .vars tr,
    .vars td {
        display: block;
        width: 100%;
    }
    .vars tr {
        padding: var(--sp-2) 0;
        border-bottom: var(--bw);
    }
    .vars td {
        border-bottom: 0;
    }
    .vars td[data-label]::before {
        content: attr(data-label);
        display: block;
        color: var(--mut);
        font-size: var(--fs-1);
    }
}
@media (max-width: 600px) {
    .card--page {
        padding: var(--sp-3);
    }
    .card__title {
        font-size: var(--fs-4);
    }
}
</style>
