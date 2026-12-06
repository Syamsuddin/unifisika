<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import DataTable from '../../Components/DataTable.vue';

const props = defineProps({
    revisions: { type: Object, default: null },
    types: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const { t, locale } = useI18n();
const page = usePage();
const ACTION_TONE = { create: 'ok', update: 'info', delete: 'danger' };

const columns = computed(() => [
    { key: 'created_at', label: t('admin.revision.time') },
    { key: 'subject_type', label: t('admin.revision.type_label') },
    { key: 'label', label: t('admin.revision.subject') },
    { key: 'action', label: t('admin.revision.action_label') },
    { key: 'user', label: t('admin.revision.user') },
]);
const typeOptions = computed(() => [
    { value: '', label: t('admin.table.all') },
    ...props.types.map((type) => ({ value: type, label: t(`admin.revision.type.${type}`) })),
]);
const type = ref(props.filters.jenis ?? '');
const timeFormat = computed(() => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }));

// Penolakan dari Service (slug terpakai, sumber hilang, entitas sudah tidak ada) datang sebagai galat validasi.
const error = computed(() => Object.values(page.props.errors ?? {})[0] ?? '');

// Kembalikan revisi adalah aksi destruktif: selalu lewat ConfirmDialog (docs/26).
const target = ref(null);
const reverting = ref(false);
function revert() {
    reverting.value = true;
    router.post(
        `/admin/riwayat/${target.value.id}/kembalikan`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                reverting.value = false;
                target.value = null;
            },
        },
    );
}
</script>

<template>
    <Head :title="t('admin.revision.title')" />
    <AppShell>
        <header class="page-head">
            <h1>{{ t('admin.revision.title') }}</h1>
            <p class="page-head__intro">{{ t('admin.revision.intro') }}</p>
        </header>
        <p v-if="error" class="form-error" role="alert">{{ error }}</p>
        <DataTable
            :page="revisions"
            :columns="columns"
            url="/admin/riwayat"
            :filters="filters"
            :label="t('admin.revision.title')"
            :empty-message="filters.cari || filters.jenis ? t('admin.table.filtered_empty') : t('admin.revision.empty')"
        >
            <template #filters="{ visit }">
                <label class="filter">
                    <span class="filter__label">{{ t('admin.revision.type_label') }}</span>
                    <select v-model="type" class="filter__control" @change="visit({ jenis: type || undefined, page: undefined })">
                        <option v-for="o in typeOptions" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                </label>
            </template>
            <template #cell-created_at="{ row }">
                <time :datetime="row.created_at">{{ row.created_at ? timeFormat.format(new Date(row.created_at)) : '—' }}</time>
            </template>
            <template #cell-subject_type="{ row }">{{ t(`admin.revision.type.${row.subject_type}`) }}</template>
            <template #cell-action="{ row }">
                <Badge :tone="ACTION_TONE[row.action]">{{ t(`admin.revision.action.${row.action}`) }}</Badge>
                <span v-if="row.changed.length" class="changed">{{ t('admin.revision.changed', { fields: row.changed.join(', ') }) }}</span>
            </template>
            <template #cell-user="{ row }">{{ row.user ?? t('admin.revision.system') }}</template>
            <template #actions="{ row }">
                <button v-if="row.revertible" type="button" class="row-action row-action--danger" @click="target = row">
                    {{ t('admin.revision.revert') }}
                </button>
            </template>
        </DataTable>
        <ConfirmDialog
            :open="target !== null"
            :title="t('admin.revision.confirm_title')"
            :message="target ? t(`admin.revision.confirm_${target.action}`, { name: target.label }) : ''"
            :confirm-label="t('admin.revision.revert')"
            :busy="reverting"
            @confirm="revert"
            @cancel="target = null"
        />
    </AppShell>
</template>

<style scoped>
.page-head {
    display: grid;
    gap: var(--sp-2);
    margin-bottom: var(--sp-5);
}
.page-head__intro {
    margin: 0;
    color: var(--mut);
}
.form-error {
    margin: 0 0 var(--sp-4);
    color: var(--danger);
}
.changed {
    display: block;
    margin-top: var(--sp-1);
    font-size: var(--fs-1);
    color: var(--mut);
}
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
    cursor: pointer;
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
