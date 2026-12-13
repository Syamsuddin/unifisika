<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import DataTable from '../../Components/DataTable.vue';

// Tinjauan: antrean (F-17). Bawaan menampilkan usulan pending, terlama lebih dulu. Usulan impor JSON (F-16)
// bisa berjenis selain teori; jenisnya ditulis di samping nama.
const props = defineProps({
    proposals: { type: Object, default: null },
    status: { type: String, default: 'pending' },
    statuses: { type: Array, default: () => [] },
    counts: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
});

const { t, locale } = useI18n();
const timeFormat = computed(() => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }));

const columns = computed(() => [
    { key: 'created_at', label: t('review_queue.submitted') },
    { key: 'name', label: t('review_queue.subject') },
    { key: 'action', label: t('review_queue.action_label') },
    { key: 'proposer', label: t('review_queue.proposer') },
]);

function showStatus(status) {
    router.get('/kurasi/tinjauan', { status, cari: props.filters.cari || undefined }, { preserveScroll: true, replace: true });
}
</script>

<template>
    <Head :title="t('review_queue.title')" />
    <AppShell>
        <header class="page-head">
            <h1>{{ t('review_queue.title') }}</h1>
            <p class="page-head__intro">{{ t('review_queue.intro') }}</p>
        </header>
        <div class="chips" role="group" :aria-label="t('review_queue.status_label')">
            <button
                v-for="s in statuses"
                :key="s"
                type="button"
                class="chip"
                :class="{ 'chip--on': s === status }"
                :aria-pressed="s === status"
                @click="showStatus(s)"
            >
                {{ t(`review_queue.status.${s}`) }} · {{ counts[s] ?? 0 }}
            </button>
        </div>
        <DataTable
            :page="proposals"
            :columns="columns"
            url="/kurasi/tinjauan"
            :filters="filters"
            :label="t('review_queue.title')"
            :empty-message="filters.cari ? t('admin.table.filtered_empty') : t(`review_queue.empty.${status}`)"
        >
            <template #cell-created_at="{ row }">
                <time :datetime="row.created_at">{{ row.created_at ? timeFormat.format(new Date(row.created_at)) : '—' }}</time>
            </template>
            <template #cell-name="{ row }">
                <span>{{ row.name }}</span>
                <span v-if="row.kind && row.kind !== 'theory'" class="kind">{{ t(`review_queue.kind.${row.kind}`) }}</span>
            </template>
            <template #cell-action="{ row }">{{
                row.kind && row.kind !== 'theory' ? t(`review_queue.action_generic.${row.action}`) : t(`review_queue.action.${row.action}`)
            }}</template>
            <template #cell-proposer="{ row }">
                <span class="who">
                    <span>{{ row.proposer ?? (row.batch ? t('review_queue.batch') : '—') }}</span>
                    <Badge v-if="row.batch && row.proposer" tone="info">{{ t('review_queue.batch') }}</Badge>
                    <Badge v-if="row.own" tone="info">{{ t('review_queue.own') }}</Badge>
                </span>
            </template>
            <template #actions="{ row }">
                <Link :href="`/kurasi/tinjauan/${row.id}`" class="admin-action">{{ t('review_queue.open') }}</Link>
            </template>
        </DataTable>
    </AppShell>
</template>

<style scoped>
.who {
    display: inline-flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
.kind {
    margin-left: var(--sp-2);
    font-size: var(--fs-1);
    color: var(--mut);
}
.page-head {
    display: grid;
    gap: var(--sp-2);
    margin-bottom: var(--sp-5);
}
.page-head__intro {
    margin: 0;
    color: var(--mut);
}
.chips {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-2);
    margin-bottom: var(--sp-4);
}
.chip {
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-pill);
    background: var(--card);
    color: var(--ink);
    font: inherit;
    font-size: var(--fs-1);
    font-weight: var(--fw-medium);
    cursor: pointer;
}
.chip:hover {
    border-color: var(--ink);
}
/* Chip aktif: isian --acc-tint, garis dan teks --acc, tebal 600 (docs/26 §Gaya Jenkins). */
.chip--on {
    border-color: var(--acc);
    background: var(--acc-tint);
    color: var(--acc);
    font-weight: var(--fw-semibold);
}
</style>
