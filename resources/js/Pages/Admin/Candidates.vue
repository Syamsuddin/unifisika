<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import DataTable from '../../Components/DataTable.vue';

// Admin kandidat: daftar (docs/08 F-13). Teori kandidat dan teori lain yang sudah punya kartu skor;
// "Kosongkan" menghapus semua skor teori itu, teorinya tetap.
const props = defineProps({
    theories: { type: Object, default: null },
    criteriaCount: { type: Number, default: 0 },
    filters: { type: Object, default: () => ({}) },
});

const { t, n } = useI18n();
const EVIDENCE_TONE = { established: 'ok', partial: 'info', speculative: 'warn', refuted: 'danger' };

const columns = computed(() => [
    { key: 'name', label: t('admin.candidate.name') },
    { key: 'is_candidate', label: t('admin.candidate.is_candidate') },
    { key: 'evidence_status', label: t('admin.candidate.evidence_status') },
    { key: 'scores_count', label: t('admin.candidate.scores_count') },
]);

const target = ref(null);
const deleting = ref(false);
function destroy() {
    deleting.value = true;
    router.delete(`/admin/kandidat/${target.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            target.value = null;
        },
    });
}
</script>

<template>
    <Head :title="t('admin.candidate.list_title')" />
    <AppShell>
        <header class="page-head">
            <h1>{{ t('admin.candidate.list_title') }}</h1>
            <Link href="/admin/kandidat/buat" class="page-head__action">{{ t('admin.candidate.new') }}</Link>
        </header>
        <DataTable
            :page="theories"
            :columns="columns"
            url="/admin/kandidat"
            :filters="filters"
            :label="t('admin.candidate.list_title')"
            :empty-message="filters.cari ? t('admin.table.filtered_empty') : t('admin.candidate.empty')"
        >
            <template #cell-is_candidate="{ row }">
                <Badge v-if="row.is_candidate" tone="info">{{ t('candidate.candidate_badge') }}</Badge>
                <span v-else>{{ t('admin.form.none') }}</span>
            </template>
            <template #cell-evidence_status="{ row }">
                <Badge v-if="row.evidence_status" :tone="EVIDENCE_TONE[row.evidence_status]">
                    {{ t(`theory.evidence.${row.evidence_status}`) }}
                </Badge>
            </template>
            <template #cell-scores_count="{ row }">
                {{ t('admin.candidate.scores_of', { n: n(row.scores_count), total: n(props.criteriaCount) }) }}
            </template>
            <template #actions="{ row }">
                <Link :href="`/admin/kandidat/${row.id}/ubah`" class="row-action">{{ t('admin.action.edit') }}</Link>
                <button v-if="row.scores_count" type="button" class="row-action row-action--danger" @click="target = row">
                    {{ t('admin.candidate.delete') }}
                </button>
            </template>
        </DataTable>
        <ConfirmDialog
            :open="target !== null"
            :title="t('admin.candidate.delete_title')"
            :message="target ? t('admin.candidate.delete_message', { name: target.name, n: target.scores_count }) : ''"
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
</style>
