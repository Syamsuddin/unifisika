<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import DataTable from '../../Components/DataTable.vue';

const props = defineProps({
    theories: { type: Object, default: null },
    filters: { type: Object, default: () => ({}) },
    branches: { type: Array, default: () => [] },
});

const { t } = useI18n();
const EVIDENCE_TONE = { established: 'ok', partial: 'info', speculative: 'warn', refuted: 'danger' };
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

const columns = computed(() => [
    { key: 'name', label: t('theory.field.name') },
    { key: 'branch', label: t('filter.branch') },
    { key: 'category', label: t('admin.theory.category') },
    { key: 'evidence_status', label: t('filter.evidence') },
    { key: 'review_status', label: t('admin.theory.review_status') },
    { key: 'year_label', label: t('theory.field.year_label') },
]);
const branchOptions = computed(() => [{ value: '', label: t('admin.table.all') }, ...props.branches]);
const branch = ref(props.filters.rumpun ?? '');

const target = ref(null);
const deleting = ref(false);
function destroy() {
    deleting.value = true;
    router.delete(`/admin/teori/${target.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            target.value = null;
        },
    });
}
</script>

<template>
    <Head :title="t('admin.theory.list_title')" />
    <AppShell>
        <header class="page-head">
            <h1>{{ t('admin.theory.list_title') }}</h1>
            <Link href="/admin/teori/buat" class="page-head__action">{{ t('admin.theory.new') }}</Link>
        </header>
        <DataTable
            :page="theories"
            :columns="columns"
            url="/admin/teori"
            :filters="filters"
            :label="t('admin.theory.list_title')"
            :empty-message="filters.cari || filters.rumpun ? t('admin.table.filtered_empty') : t('admin.theory.empty')"
        >
            <template #filters="{ visit }">
                <label class="filter">
                    <span class="filter__label">{{ t('filter.branch') }}</span>
                    <select v-model="branch" class="filter__control" @change="visit({ rumpun: branch || undefined, page: undefined })">
                        <option v-for="o in branchOptions" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                </label>
            </template>
            <template #cell-category="{ row }">{{ t(`theory.category.${row.category}`) }}</template>
            <template #cell-evidence_status="{ row }">
                <Badge :tone="EVIDENCE_TONE[row.evidence_status]">{{ t(`theory.evidence.${row.evidence_status}`) }}</Badge>
            </template>
            <template #cell-review_status="{ row }">
                <Badge :tone="REVIEW_TONE[row.review_status]">{{ t(`review.${row.review_status}`) }}</Badge>
            </template>
            <template #actions="{ row }">
                <Link :href="`/admin/teori/${row.id}/ubah`" class="row-action">{{ t('admin.action.edit') }}</Link>
                <button type="button" class="row-action row-action--danger" @click="target = row">{{ t('action.delete') }}</button>
            </template>
        </DataTable>
        <ConfirmDialog
            :open="target !== null"
            :title="t('admin.theory.delete_title')"
            :message="target ? t('admin.theory.delete_message', { name: target.name }) : ''"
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
