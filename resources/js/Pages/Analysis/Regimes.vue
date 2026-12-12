<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import RegimeChart from '../../Components/RegimeChart.vue';
import StateBlock from '../../Components/StateBlock.vue';
import { useGraphStore } from '../../stores/graph';

// Peta rezim (docs/23 F-10; docs/26 pola dasbor). Pita dan gap dihitung AnalysisService dari tabel
// `regimes`; mengganti sumbu memuat ulang prop `regimes` lewat `?sumbu=`. Store graf hanya untuk kartu
// teori (modal). Daftar di bawah grafik adalah padanan teks grafik (docs/26 §Aksesibilitas).
const props = defineProps({
    regimes: { type: Object, required: true },
});

const EVIDENCE_TONE = { established: 'ok', partial: 'info', speculative: 'warn', refuted: 'danger' };
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

const page = usePage();
const { t, n, locale } = useI18n();
const graph = useGraphStore();

const loading = ref(false);
const failed = ref(false);
const pending = ref(null);

onMounted(() => graph.ensure(page.props.locale));

const regimeCount = computed(() => props.regimes.bands.reduce((sum, band) => sum + band.regimes.length, 0));
const numberFormat = computed(() => new Intl.NumberFormat(locale.value, { maximumFractionDigits: 2 }));

function exp(v) {
    return numberFormat.value.format(v);
}

function selectAxis(axis) {
    pending.value = axis;
    let ok = false;
    router.get(
        '/rezim',
        { sumbu: axis },
        {
            only: ['regimes'],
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
        },
    );
}
</script>

<template>
    <Head :title="t('regime.title')" />
    <AppShell>
        <header class="head">
            <h1>{{ t('regime.title') }}</h1>
            <p class="muted">{{ t('regime.intro') }}</p>
            <div class="axes" role="group" :aria-label="t('regime.axes')">
                <span class="muted">{{ t('regime.axes') }}</span>
                <button
                    v-for="axis in props.regimes.axes"
                    :key="axis"
                    type="button"
                    class="axis"
                    :aria-pressed="axis === props.regimes.axis"
                    :disabled="loading"
                    @click="selectAxis(axis)"
                >
                    {{ t(`admin.axis.${axis}`) }}
                </button>
            </div>
        </header>

        <!-- Kartu teori bergantung pada store graf; gagal dimuat tidak menyembunyikan peta. -->
        <StateBlock v-if="graph.status === 'error'" kind="error" :message="t('regime.graph_error')" @retry="graph.retry()" />

        <StateBlock v-if="loading" kind="loading" />
        <StateBlock v-else-if="failed" kind="error" :message="t('regime.error')" @retry="selectAxis(pending)" />
        <StateBlock v-else-if="!props.regimes.bands.length" kind="empty" :message="t('regime.empty')" />
        <template v-else>
            <p class="muted" role="status">
                {{
                    t('regime.summary', {
                        theories: n(props.regimes.bands.length),
                        regimes: n(regimeCount),
                        gaps: n(props.regimes.gaps.length),
                    })
                }}
            </p>
            <p class="muted scale">{{ t('regime.scale', { axis: t(`admin.axis.${props.regimes.axis}`) }) }}</p>

            <RegimeChart
                :domain="props.regimes.domain"
                :bands="props.regimes.bands"
                :gaps="props.regimes.gaps"
                @select="graph.openCard($event)"
            />

            <section class="section" aria-labelledby="regime-gaps">
                <h2 id="regime-gaps" class="section__title">{{ t('regime.gap_title') }}</h2>
                <p v-if="!props.regimes.gaps.length" class="muted">{{ t('regime.gaps_empty') }}</p>
                <ul v-else class="list">
                    <li v-for="gap in props.regimes.gaps" :key="gap.min" class="list__item">
                        10<sup>{{ exp(gap.min) }}</sup> – 10<sup>{{ exp(gap.max) }}</sup>
                    </li>
                </ul>
            </section>

            <section class="section" aria-labelledby="regime-bands">
                <h2 id="regime-bands" class="section__title">{{ t('regime.bands_title') }}</h2>
                <ul class="list">
                    <li v-for="band in props.regimes.bands" :key="band.theory.id" class="theory">
                        <div class="theory__head">
                            <button type="button" class="link u-link" @click="graph.openCard(band.theory.slug)">
                                {{ band.theory.name }}
                            </button>
                            <Badge v-if="band.theory.pillar" tone="info">{{ t(`theory.pillar.${band.theory.pillar}`) }}</Badge>
                            <Badge :tone="EVIDENCE_TONE[band.theory.evidence_status]">{{
                                t(`theory.evidence.${band.theory.evidence_status}`)
                            }}</Badge>
                            <Badge v-if="band.theory.review_status !== 'verified'" :tone="REVIEW_TONE[band.theory.review_status]">
                                {{ t(`review.${band.theory.review_status}`) }}
                            </Badge>
                            <Badge v-if="band.theory.untranslated.includes('name')" tone="info">{{ t('content.untranslated') }}</Badge>
                        </div>
                        <ul class="regimes">
                            <li v-for="regime in band.regimes" :key="regime.id" class="regime">
                                <span
                                    >10<sup>{{ exp(regime.min_exp) }}</sup> – 10<sup>{{ exp(regime.max_exp) }}</sup></span
                                >
                                <Badge :tone="regime.tested ? 'ok' : 'warn'">{{
                                    t(regime.tested ? 'regime.tested' : 'regime.extrapolated')
                                }}</Badge>
                                <span class="muted">{{ t(regime.fuzzy ? 'regime.fuzzy' : 'regime.sharp') }}</span>
                                <Badge v-if="regime.review_status !== 'verified'" :tone="REVIEW_TONE[regime.review_status]">
                                    {{ t(`review.${regime.review_status}`) }}
                                </Badge>
                                <span v-if="regime.note" class="regime__note">{{ regime.note }}</span>
                                <Badge v-if="regime.untranslated.includes('note')" tone="info">{{ t('content.untranslated') }}</Badge>
                            </li>
                        </ul>
                    </li>
                </ul>
            </section>
        </template>
    </AppShell>
</template>

<style scoped>
.head {
    display: grid;
    gap: var(--sp-2);
    margin-bottom: var(--sp-5);
}
.head h1 {
    margin: 0;
    font-family: var(--font-title);
    font-weight: var(--fw-title);
    font-size: var(--fs-5);
    line-height: var(--lh-title);
}
.muted {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-2);
    line-height: var(--lh-body);
}
.axes {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
.axis {
    min-height: var(--hit);
    padding: var(--sp-1) var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-pill);
    background: var(--card);
    color: var(--ink);
    font: inherit;
    font-size: var(--fs-2);
    cursor: pointer;
    transition:
        border-color var(--t-hover),
        background-color var(--t-hover),
        color var(--t-hover);
}
.axis:hover:not(:disabled) {
    border-color: var(--ink);
}
.axis[aria-pressed='true'] {
    border-color: var(--ink);
    background: var(--ink);
    color: var(--bg);
    font-weight: var(--fw-semibold);
}
.axis:disabled {
    cursor: default;
}
.scale {
    margin: var(--sp-2) 0 var(--sp-4);
    font-size: var(--fs-1);
}
.section {
    display: grid;
    gap: var(--sp-2);
    margin-top: var(--sp-5);
}
.section__title {
    margin: 0;
    font-size: var(--fs-4);
    font-weight: var(--fw-semibold);
}
.list,
.regimes {
    display: grid;
    gap: var(--sp-2);
    margin: 0;
    padding: 0;
    list-style: none;
}
.list__item {
    font-size: var(--fs-2);
}
.theory {
    display: grid;
    gap: var(--sp-1);
    padding: var(--sp-3) var(--sp-4);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.theory__head,
.regime {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-1) var(--sp-2);
    font-size: var(--fs-2);
}
.regime__note {
    flex-basis: 100%;
    color: var(--ink);
    line-height: var(--lh-body);
}
.link {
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
@media (prefers-reduced-motion: reduce) {
    .axis {
        transition: none;
    }
}
</style>
