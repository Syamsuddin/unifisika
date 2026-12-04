<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import StateBlock from '../../Components/StateBlock.vue';

const props = defineProps({
    stats: { type: Object, default: null },
    completeness: { type: Object, default: null },
    pendingProposals: { type: Number, default: null },
    lastBatch: { type: Object, default: null },
});

const { t, n, locale } = useI18n();
const STATUSES = ['verified', 'sourced', 'unverified'];
const INDICATORS = ['branch_coverage', 'connectedness', 'verification', 'criteria_recorded'];

const totalTheories = computed(() => props.stats?.branches.reduce((sum, b) => sum + b.theories, 0) ?? 0);
const isEmpty = computed(() => props.stats && totalTheories.value === 0 && props.stats.claims.length === 0);

function percent(value) {
    if (value === null || value === undefined) {
        return t('admin.dashboard.unavailable');
    }
    return new Intl.NumberFormat(locale.value, { style: 'percent', maximumFractionDigits: 1 }).format(value);
}

// State memuat selama kunjungan ulang (coba lagi, ganti bahasa); data awal datang bersama halaman.
const loading = ref(false);
const removeStart = router.on('start', () => (loading.value = true));
const removeFinish = router.on('finish', () => (loading.value = false));
onBeforeUnmount(() => {
    removeStart();
    removeFinish();
});

function reload() {
    router.reload();
}
</script>

<template>
    <Head :title="t('admin.dashboard.title')" />
    <AppShell>
        <header class="page-head">
            <h1>{{ t('admin.dashboard.title') }}</h1>
        </header>
        <StateBlock v-if="loading" kind="loading" />
        <StateBlock v-else-if="!stats || !completeness" kind="error" @retry="reload" />
        <StateBlock v-else-if="isEmpty" kind="empty" :message="t('admin.dashboard.empty')" />
        <div v-else class="dash">
            <section class="panel" aria-labelledby="dash-nodes">
                <h2 id="dash-nodes" class="panel__title">{{ t('admin.dashboard.nodes') }}</h2>
                <table class="mini">
                    <thead>
                        <tr>
                            <th scope="col">{{ t('filter.branch') }}</th>
                            <th scope="col" class="num">{{ t('admin.dashboard.theories') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="b in stats.branches" :key="b.slug">
                            <td>{{ b.name }}</td>
                            <td class="num">{{ n(b.theories) }}</td>
                        </tr>
                    </tbody>
                </table>
                <p class="panel__note">
                    {{ t('admin.dashboard.other_nodes', { experiments: n(stats.experiments), problems: n(stats.problems) }) }}
                </p>
            </section>

            <section class="panel" aria-labelledby="dash-claims">
                <h2 id="dash-claims" class="panel__title">{{ t('admin.dashboard.claims') }}</h2>
                <StateBlock v-if="stats.claims.length === 0" kind="empty" :message="t('admin.dashboard.claims_empty')" />
                <!-- Lima kolom tak muat di 360 px: tabel bergulir di wadahnya, halaman tidak (docs/26). -->
                <div v-else class="scroll">
                    <table class="mini">
                        <thead>
                            <tr>
                                <th scope="col">{{ t('locale.label') }}</th>
                                <th v-for="s in STATUSES" :key="s" scope="col" class="num">{{ t(`review.${s}`) }}</th>
                                <th scope="col" class="num">{{ t('admin.dashboard.total') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in stats.claims" :key="row.locale ?? 'all'">
                                <td>{{ row.locale ? t(`locale.${row.locale}`) : t('admin.dashboard.locale_all') }}</td>
                                <td v-for="s in STATUSES" :key="s" class="num">{{ percent(row.statuses[s]) }}</td>
                                <td class="num">{{ n(row.total) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel" aria-labelledby="dash-completeness">
                <h2 id="dash-completeness" class="panel__title">{{ t('admin.dashboard.completeness') }}</h2>
                <dl class="facts">
                    <template v-for="key in INDICATORS" :key="key">
                        <dt>{{ t(`admin.dashboard.indicator.${key}`) }}</dt>
                        <dd>{{ percent(completeness[key]) }}</dd>
                    </template>
                </dl>
            </section>

            <section class="panel" aria-labelledby="dash-intake">
                <h2 id="dash-intake" class="panel__title">{{ t('admin.dashboard.intake') }}</h2>
                <dl class="facts">
                    <dt>{{ t('admin.dashboard.pending') }}</dt>
                    <dd>{{ pendingProposals === null ? t('admin.dashboard.unavailable') : n(pendingProposals) }}</dd>
                    <dt>{{ t('admin.dashboard.last_batch') }}</dt>
                    <dd>{{ lastBatch === null ? t('admin.dashboard.unavailable') : lastBatch.status }}</dd>
                </dl>
            </section>
        </div>
    </AppShell>
</template>

<style scoped>
.page-head {
    margin-bottom: var(--sp-5);
}
.dash {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: var(--sp-4);
    align-items: start;
}
.panel {
    display: grid;
    min-width: 0;
    gap: var(--sp-3);
    padding: var(--sp-4);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.scroll {
    overflow-x: auto;
}
.panel__title {
    font-size: var(--fs-4);
}
.panel__note {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-2);
}
.mini {
    width: 100%;
    border-collapse: collapse;
    font-size: var(--fs-2);
}
.mini th,
.mini td {
    padding: var(--sp-1) var(--sp-2);
    border-bottom: var(--bw);
    text-align: left;
}
.mini th {
    color: var(--mut);
    font-weight: var(--fw-semibold);
}
.mini .num {
    text-align: right;
}
.facts {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: var(--sp-2) var(--sp-4);
    margin: 0;
}
.facts dt {
    color: var(--mut);
}
.facts dd {
    margin: 0;
    font-weight: var(--fw-semibold);
    text-align: right;
}
@media (max-width: 980px) {
    .dash {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
