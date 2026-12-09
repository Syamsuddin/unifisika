<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import DataTable from '../../Components/DataTable.vue';

const props = defineProps({
    variables: { type: Object, default: null },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const KINDS = ['constant', 'quantity', 'tensor', 'operator', 'dimensionless'];
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

const columns = computed(() => [
    { key: 'symbol', label: t('admin.variable.symbol') },
    { key: 'name', label: t('admin.variable.name') },
    { key: 'slug', label: t('admin.form.slug') },
    { key: 'kind', label: t('admin.variable.kind') },
    { key: 'unit', label: t('admin.variable.unit') },
    { key: 'theories_count', label: t('admin.variable.theories_count') },
    { key: 'review_status', label: t('admin.theory.review_status') },
]);
const kindOptions = computed(() => [
    { value: '', label: t('admin.table.all') },
    ...KINDS.map((v) => ({ value: v, label: t(`admin.variable.kinds.${v}`) })),
]);
const kind = ref(props.filters.jenis ?? '');

const target = ref(null);
const deleting = ref(false);
function destroy() {
    deleting.value = true;
    router.delete(`/admin/variabel/${target.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            target.value = null;
        },
    });
}
</script>

<template>
    <Head :title="t('admin.variable.list_title')" />
    <AppShell>
        <header class="page-head">
            <h1>{{ t('admin.variable.list_title') }}</h1>
            <Link href="/admin/variabel/buat" class="page-head__action">{{ t('admin.variable.new') }}</Link>
        </header>
        <DataTable
            :page="variables"
            :columns="columns"
            url="/admin/variabel"
            :filters="filters"
            :label="t('admin.variable.list_title')"
            :empty-message="filters.cari || filters.jenis ? t('admin.table.filtered_empty') : t('admin.variable.empty')"
        >
            <template #filters="{ visit }">
                <label class="filter">
                    <span class="filter__label">{{ t('admin.variable.kind') }}</span>
                    <select v-model="kind" class="filter__control" @change="visit({ jenis: kind || undefined, page: undefined })">
                        <option v-for="o in kindOptions" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                </label>
            </template>
            <template #cell-kind="{ row }">
                {{ t(`admin.variable.kinds.${row.kind}`) }}
                <Badge v-if="row.is_generic" tone="info">{{ t('admin.variable.generic') }}</Badge>
            </template>
            <template #cell-review_status="{ row }">
                <Badge :tone="REVIEW_TONE[row.review_status]">{{ t(`review.${row.review_status}`) }}</Badge>
            </template>
            <template #actions="{ row }">
                <Link :href="`/admin/variabel/${row.id}/ubah`" class="row-action">{{ t('admin.action.edit') }}</Link>
                <button type="button" class="row-action row-action--danger" @click="target = row">{{ t('action.delete') }}</button>
            </template>
        </DataTable>
        <ConfirmDialog
            :open="target !== null"
            :title="t('admin.variable.delete_title')"
            :message="
                target ? t('admin.variable.delete_message', { name: `${target.symbol} · ${target.name}`, n: target.theories_count }) : ''
            "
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
