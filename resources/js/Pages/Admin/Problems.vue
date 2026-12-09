<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import DataTable from '../../Components/DataTable.vue';

const props = defineProps({
    problems: { type: Object, default: null },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const SEVERITIES = ['low', 'medium', 'high'];
const SEVERITY_TONE = { low: 'info', medium: 'warn', high: 'danger' };
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

const columns = computed(() => [
    { key: 'name', label: t('admin.problem.name') },
    { key: 'severity', label: t('admin.problem.severity') },
    { key: 'status', label: t('admin.problem.status') },
    { key: 'theories_count', label: t('admin.problem.theories_count') },
    { key: 'review_status', label: t('admin.theory.review_status') },
]);
const severityOptions = computed(() => [
    { value: '', label: t('admin.table.all') },
    ...SEVERITIES.map((v) => ({ value: v, label: t(`home.severity.${v}`) })),
]);
const severity = ref(props.filters.keparahan ?? '');

const target = ref(null);
const deleting = ref(false);
function destroy() {
    deleting.value = true;
    router.delete(`/admin/masalah/${target.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            target.value = null;
        },
    });
}
</script>

<template>
    <Head :title="t('admin.problem.list_title')" />
    <AppShell>
        <header class="page-head">
            <h1>{{ t('admin.problem.list_title') }}</h1>
            <Link href="/admin/masalah/buat" class="page-head__action">{{ t('admin.problem.new') }}</Link>
        </header>
        <DataTable
            :page="problems"
            :columns="columns"
            url="/admin/masalah"
            :filters="filters"
            :label="t('admin.problem.list_title')"
            :empty-message="filters.cari || filters.keparahan ? t('admin.table.filtered_empty') : t('admin.problem.empty')"
        >
            <template #filters="{ visit }">
                <label class="filter">
                    <span class="filter__label">{{ t('admin.problem.severity') }}</span>
                    <select
                        v-model="severity"
                        class="filter__control"
                        @change="visit({ keparahan: severity || undefined, page: undefined })"
                    >
                        <option v-for="o in severityOptions" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                </label>
            </template>
            <template #cell-severity="{ row }">
                <Badge :tone="SEVERITY_TONE[row.severity]">{{ t(`home.severity.${row.severity}`) }}</Badge>
            </template>
            <template #cell-status="{ row }">{{ t(`home.problem_status.${row.status}`) }}</template>
            <template #cell-review_status="{ row }">
                <Badge :tone="REVIEW_TONE[row.review_status]">{{ t(`review.${row.review_status}`) }}</Badge>
            </template>
            <template #actions="{ row }">
                <Link :href="`/admin/masalah/${row.id}/ubah`" class="row-action">{{ t('admin.action.edit') }}</Link>
                <button type="button" class="row-action row-action--danger" @click="target = row">{{ t('action.delete') }}</button>
            </template>
        </DataTable>
        <ConfirmDialog
            :open="target !== null"
            :title="t('admin.problem.delete_title')"
            :message="target ? t('admin.problem.delete_message', { name: target.name, n: target.theories_count }) : ''"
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
