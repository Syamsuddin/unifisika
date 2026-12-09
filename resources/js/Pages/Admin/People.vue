<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import DataTable from '../../Components/DataTable.vue';

defineProps({
    people: { type: Object, default: null },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

const columns = computed(() => [
    { key: 'name', label: t('admin.person.name') },
    { key: 'years', label: t('admin.person.years') },
    { key: 'country', label: t('admin.person.country') },
    { key: 'theories_count', label: t('admin.person.theories_count') },
    { key: 'review_status', label: t('admin.theory.review_status') },
]);
const years = (row) => (row.born_year === null && row.died_year === null ? '' : `${row.born_year ?? '?'} – ${row.died_year ?? ''}`);

const target = ref(null);
const deleting = ref(false);
function destroy() {
    deleting.value = true;
    router.delete(`/admin/tokoh/${target.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            target.value = null;
        },
    });
}
</script>

<template>
    <Head :title="t('admin.person.list_title')" />
    <AppShell>
        <header class="page-head">
            <h1>{{ t('admin.person.list_title') }}</h1>
            <Link href="/admin/tokoh/buat" class="page-head__action">{{ t('admin.person.new') }}</Link>
        </header>
        <DataTable
            :page="people"
            :columns="columns"
            url="/admin/tokoh"
            :filters="filters"
            :label="t('admin.person.list_title')"
            :empty-message="filters.cari ? t('admin.table.filtered_empty') : t('admin.person.empty')"
        >
            <template #cell-years="{ row }">{{ years(row) }}</template>
            <template #cell-review_status="{ row }">
                <Badge :tone="REVIEW_TONE[row.review_status]">{{ t(`review.${row.review_status}`) }}</Badge>
            </template>
            <template #actions="{ row }">
                <Link :href="`/admin/tokoh/${row.id}/ubah`" class="row-action">{{ t('admin.action.edit') }}</Link>
                <button type="button" class="row-action row-action--danger" @click="target = row">{{ t('action.delete') }}</button>
            </template>
        </DataTable>
        <ConfirmDialog
            :open="target !== null"
            :title="t('admin.person.delete_title')"
            :message="target ? t('admin.person.delete_message', { name: target.name, n: target.theories_count }) : ''"
            :busy="deleting"
            @confirm="destroy"
            @cancel="target = null"
        />
    </AppShell>
</template>

<style scoped>
.page-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--sp-3);
    margin-bottom: var(--sp-5);
}
.page-head__action,
.row-action {
    display: inline-flex;
    align-items: center;
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-control);
    background: var(--card);
    color: var(--ink);
    font: inherit;
    font-weight: var(--fw-semibold);
    text-decoration: none;
    cursor: pointer;
}
.page-head__action {
    color: var(--bg);
    background: var(--acc);
    border-color: var(--acc);
}
.page-head__action:hover {
    background: var(--mut);
    border-color: var(--mut);
}
.row-action + .row-action {
    margin-left: var(--sp-2);
}
.row-action--danger {
    color: var(--danger);
    border-color: var(--danger);
}
.filter {
    display: grid;
    gap: var(--sp-1);
}
.filter__label {
    font-size: var(--fs-1);
    color: var(--mut);
}
.filter__control {
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-control);
    background: var(--card);
    color: var(--ink);
    font: inherit;
}
</style>
