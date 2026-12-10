<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import DataTable from '../../Components/DataTable.vue';

// Usulan saya (F-17): daftar usulan milik pengguna beserta status tinjauan dan catatan penolakan.
defineProps({
    proposals: { type: Object, default: null },
    filters: { type: Object, default: () => ({}) },
});

const { t, locale } = useI18n();
const STATUS_TONE = { pending: 'warn', approved: 'ok', rejected: 'danger' };
const timeFormat = computed(() => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }));

const columns = computed(() => [
    { key: 'created_at', label: t('review_queue.submitted') },
    { key: 'name', label: t('review_queue.theory') },
    { key: 'action', label: t('review_queue.action_label') },
    { key: 'status', label: t('review_queue.status_label') },
]);
</script>

<template>
    <Head :title="t('proposal.mine_title')" />
    <AppShell>
        <header class="page-head">
            <div class="page-head__text">
                <h1>{{ t('proposal.mine_title') }}</h1>
                <p class="page-head__intro">{{ t('proposal.mine_intro') }}</p>
            </div>
            <Link href="/akun/usulan/buat" class="admin-action admin-action--primary">{{ t('proposal.new') }}</Link>
        </header>
        <DataTable
            :page="proposals"
            :columns="columns"
            url="/akun/usulan"
            :filters="filters"
            :label="t('proposal.mine_title')"
            :empty-message="filters.cari ? t('admin.table.filtered_empty') : t('proposal.mine_empty')"
        >
            <template #cell-created_at="{ row }">
                <time :datetime="row.created_at">{{ row.created_at ? timeFormat.format(new Date(row.created_at)) : '—' }}</time>
            </template>
            <template #cell-action="{ row }">{{ t(`review_queue.action.${row.action}`) }}</template>
            <template #cell-status="{ row }">
                <Badge :tone="STATUS_TONE[row.status]">{{ t(`review_queue.status.${row.status}`) }}</Badge>
                <span v-if="row.review_note" class="note">{{ t('review_queue.note_label') }}: {{ row.review_note }}</span>
            </template>
        </DataTable>
    </AppShell>
</template>

<style scoped>
.page-head {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: var(--sp-3);
    margin-bottom: var(--sp-5);
}
.page-head__text {
    display: grid;
    gap: var(--sp-2);
}
.page-head__intro {
    margin: 0;
    color: var(--mut);
}
.note {
    display: block;
    margin-top: var(--sp-1);
    color: var(--mut);
    font-size: var(--fs-1);
}
</style>
