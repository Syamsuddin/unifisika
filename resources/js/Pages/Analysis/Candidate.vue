<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import IndexBar from '../../Components/IndexBar.vue';
import StateBlock from '../../Components/StateBlock.vue';
import { useGraphStore } from '../../stores/graph';

// Kandidat: detail skor (docs/23 F-13; docs/26 pola detail). Skor per syarat beserta catatan dan sumbernya,
// lalu reproduksi teori mapan = relasi `limit_of` dari teori ini (docs/07: bukan baris syarat). Nama teori
// membuka kartu teori (modal milik AppShell, dibaca dari store graf). Rincian Indeks ToE teori ini sendirian
// (docs/06 P5 "Satu teori"); `?profil=` selain `inti` menambah angka kedua.
const props = defineProps({
    detail: { type: Object, required: true },
    index: { type: Object, required: true },
});

const BASIS_TONE = { experimental: 'ok', independent: 'info', author_claim: 'warn' };
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };
const EVIDENCE_TONE = { established: 'ok', partial: 'info', speculative: 'warn', refuted: 'danger' };

const page = usePage();
const { t, locale } = useI18n();
const graph = useGraphStore();

onMounted(() => graph.ensure(page.props.locale));

const theory = computed(() => props.detail.theory);
const layers = computed(() =>
    [2, 3]
        .map((layer) => ({ layer, criteria: props.detail.criteria.filter((c) => c.layer === layer) }))
        .filter((group) => group.criteria.length),
);
const anyScore = computed(() => props.detail.criteria.some((c) => c.score));
const decimal = computed(() => new Intl.NumberFormat(locale.value, { maximumFractionDigits: 2 }));
</script>

<template>
    <Head :title="theory.name" />
    <AppShell>
        <article class="detail">
            <Link href="/kandidat" class="detail__back">{{ t('candidate.detail.back') }}</Link>

            <header class="detail__head">
                <h1 class="detail__title name-serif">{{ theory.name }}</h1>
                <div class="badges">
                    <Badge :tone="theory.is_candidate ? 'info' : 'warn'">
                        {{ theory.is_candidate ? t('candidate.candidate_badge') : t('candidate.not_candidate') }}
                    </Badge>
                    <Badge v-if="theory.evidence_status" :tone="EVIDENCE_TONE[theory.evidence_status]">
                        {{ t(`theory.evidence.${theory.evidence_status}`) }}
                    </Badge>
                    <Badge :tone="REVIEW_TONE[theory.review_status]">{{ t(`review.${theory.review_status}`) }}</Badge>
                    <Badge v-if="theory.untranslated.includes('name')" tone="info">{{ t('content.untranslated') }}</Badge>
                </div>
                <StateBlock v-if="graph.status === 'error'" kind="error" :message="t('candidate.graph_error')" @retry="graph.retry()" />
                <div v-else>
                    <button
                        type="button"
                        class="link-button u-link"
                        :disabled="graph.status !== 'ready'"
                        :aria-busy="graph.status !== 'ready'"
                        @click="graph.openCard(theory.slug)"
                    >
                        {{ t('candidate.open_card') }}
                    </button>
                </div>
            </header>

            <section class="detail__section">
                <h2 class="detail__heading">{{ t('toe_index.title') }}</h2>
                <nav class="profiles" :aria-label="t('candidate.index.profile_picker')">
                    <span class="muted">{{ t('candidate.index.profile_picker') }}</span>
                    <Link
                        v-for="profile in index.profiles"
                        :key="profile"
                        :href="profile === 'inti' ? `/kandidat/${theory.slug}` : `/kandidat/${theory.slug}?profil=${profile}`"
                        class="profile-link"
                        :aria-current="profile === index.profile ? 'true' : undefined"
                        preserve-scroll
                    >
                        {{ t(`toe_index.profile.${profile}`) }}
                    </Link>
                </nav>
                <IndexBar v-if="index.inti" :index="index.inti" :compare="index.selected" />
                <p v-else class="muted">{{ t('candidate.index.no_index') }}</p>
            </section>

            <section class="detail__section">
                <h2 class="detail__heading">{{ t('candidate.detail.scores') }}</h2>
                <StateBlock v-if="!detail.criteria.length" kind="empty" :message="t('candidate.criteria_empty')" />
                <template v-else>
                    <p v-if="!anyScore" class="muted">{{ t('candidate.detail.scores_empty') }}</p>
                    <div v-for="group in layers" :key="group.layer" class="layer">
                        <h3 class="layer__title">{{ t(`candidate.layer.${group.layer}`) }}</h3>
                        <ul class="list">
                            <li v-for="criterion in group.criteria" :key="criterion.code" class="item">
                                <div class="item__head">
                                    <span class="code">{{ criterion.code }}</span>
                                    <span class="item__name">{{ criterion.name }}</span>
                                    <Badge v-if="criterion.untranslated.length" tone="info">{{ t('content.untranslated') }}</Badge>
                                </div>
                                <template v-if="criterion.score">
                                    <div class="badges">
                                        <span class="value">{{
                                            t('candidate.achievement', { value: decimal.format(criterion.score.achievement) })
                                        }}</span>
                                        <Badge :tone="BASIS_TONE[criterion.score.basis]">{{ t(`basis.${criterion.score.basis}`) }}</Badge>
                                        <Badge :tone="REVIEW_TONE[criterion.score.review_status]">
                                            {{ t(`review.${criterion.score.review_status}`) }}
                                        </Badge>
                                    </div>
                                    <p v-if="criterion.score.note" class="item__note">
                                        <span class="muted">{{ t('candidate.detail.note') }}:</span>
                                        {{ criterion.score.note }}
                                        <Badge v-if="criterion.score.untranslated.includes('note')" tone="info">
                                            {{ t('content.untranslated') }}
                                        </Badge>
                                    </p>
                                    <p class="item__note item__source">
                                        <span class="muted">{{ t('candidate.detail.source') }}:</span>
                                        <template v-if="criterion.score.source">
                                            <a
                                                v-if="criterion.score.source.url"
                                                :href="criterion.score.source.url"
                                                rel="noopener noreferrer"
                                                target="_blank"
                                                >{{ criterion.score.source.title }}</a
                                            >
                                            <span v-else>{{ criterion.score.source.title }}</span>
                                            <span v-if="criterion.score.source.authors || criterion.score.source.year" class="muted">
                                                {{
                                                    [criterion.score.source.authors, criterion.score.source.year].filter(Boolean).join(', ')
                                                }}
                                            </span>
                                        </template>
                                        <span v-else class="muted">{{ t('candidate.detail.source_none') }}</span>
                                    </p>
                                </template>
                                <span v-else class="unknown">{{ t('candidate.unknown') }}</span>
                            </li>
                        </ul>
                    </div>
                </template>
            </section>

            <section class="detail__section">
                <h2 class="detail__heading">{{ t('candidate.detail.reproductions') }}</h2>
                <p class="muted">{{ t('candidate.detail.reproductions_hint') }}</p>
                <StateBlock v-if="!detail.reproductions.length" kind="empty" :message="t('candidate.detail.reproductions_empty')" />
                <ul v-else class="list">
                    <li v-for="r in detail.reproductions" :key="r.id" class="item">
                        <div class="item__head">
                            <button
                                type="button"
                                class="link-button u-link"
                                :disabled="graph.status !== 'ready'"
                                :aria-busy="graph.status !== 'ready'"
                                @click="graph.openCard(r.theory.slug)"
                            >
                                {{ r.theory.name }}
                            </button>
                            <Badge v-if="r.theory.evidence_status" :tone="EVIDENCE_TONE[r.theory.evidence_status]">
                                {{ t(`theory.evidence.${r.theory.evidence_status}`) }}
                            </Badge>
                        </div>
                        <div class="badges">
                            <Badge :tone="BASIS_TONE[r.basis]">{{ t(`basis.${r.basis}`) }}</Badge>
                            <Badge :tone="REVIEW_TONE[r.review_status]">{{ t(`review.${r.review_status}`) }}</Badge>
                            <Badge v-if="r.untranslated.length || r.theory.untranslated.length" tone="info">
                                {{ t('content.untranslated') }}
                            </Badge>
                        </div>
                        <p v-if="r.label" class="item__note">{{ r.label }}</p>
                    </li>
                </ul>
            </section>
        </article>
    </AppShell>
</template>

<style scoped>
.detail {
    display: grid;
    gap: var(--sp-5);
    min-width: 0;
}
.detail__back {
    justify-self: start;
    display: inline-flex;
    align-items: center;
    min-height: var(--hit);
    color: var(--acc);
}
.detail__head {
    display: grid;
    gap: var(--sp-2);
    padding-left: var(--sp-3);
    border-left: var(--bw-size) solid var(--data-emph);
}
.detail__title {
    font-size: var(--fs-5);
    overflow-wrap: anywhere;
}
.detail__section {
    display: grid;
    gap: var(--sp-3);
    min-width: 0;
}
.detail__heading {
    font-size: var(--fs-4);
}
.badges,
.item__head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-1) var(--sp-2);
}
.profiles {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
.profile-link {
    display: inline-flex;
    align-items: center;
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-pill);
    color: var(--ink);
    text-decoration: none;
    transition: border-color var(--t-hover);
}
.profile-link:hover {
    border-color: var(--ink);
}
.profile-link[aria-current='true'] {
    border-color: var(--acc);
    background: var(--acc-tint);
    color: var(--acc);
    font-weight: var(--fw-semibold);
}
.muted {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-2);
}
.layer {
    display: grid;
    gap: var(--sp-2);
}
.layer__title {
    color: var(--mut);
    font-size: var(--fs-2);
}
.list {
    display: grid;
    gap: var(--sp-3);
    margin: 0;
    padding: 0;
    list-style: none;
}
.item {
    display: grid;
    gap: var(--sp-2);
    min-width: 0;
    padding: var(--sp-3) var(--sp-4);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.item__name {
    overflow-wrap: anywhere;
}
.item__note {
    margin: 0;
    line-height: var(--lh-body);
    overflow-wrap: anywhere;
}
.item__source {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: var(--sp-1) var(--sp-2);
}
.code {
    color: var(--mut);
    font-size: var(--fs-1);
    font-weight: var(--fw-semibold);
}
.value {
    font-weight: var(--fw-medium);
}
.unknown {
    color: var(--mut);
    font-size: var(--fs-1);
}
.link-button {
    min-height: var(--hit);
    padding: 0;
    border: 0;
    background: none;
    color: var(--acc);
    font: inherit;
    text-align: left;
    overflow-wrap: anywhere;
    cursor: pointer;
}
.link-button:disabled {
    color: var(--mut);
    cursor: progress;
}
</style>
