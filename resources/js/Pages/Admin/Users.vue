<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import DataTable from '../../Components/DataTable.vue';

defineProps({
    users: { type: Object, default: null },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const ROLES = ['user', 'curator', 'admin'];
const columns = computed(() => [
    { key: 'name', label: t('field.name') },
    { key: 'email', label: t('field.email') },
    { key: 'verified', label: t('admin.user.verified') },
    { key: 'role', label: t('admin.user.role') },
]);

// Perubahan peran selalu dikonfirmasi; menjadikan admin wajib lewat dialog (docs/22).
const pending = ref(null);
const saving = ref(false);
function request(row, event) {
    if (event.target.value !== row.role) {
        pending.value = { row, role: event.target.value, select: event.target };
    }
}
// Select tak terikat model: kembalikan tampilannya ke peran tersimpan bila dibatalkan atau gagal.
function cancel() {
    if (pending.value) {
        pending.value.select.value = pending.value.row.role;
    }
    pending.value = null;
}
function confirm() {
    saving.value = true;
    router.patch(
        `/admin/pengguna/${pending.value.row.id}/peran`,
        { role: pending.value.role },
        {
            preserveScroll: true,
            onError: () => cancel(),
            onFinish: () => {
                saving.value = false;
                pending.value = null;
            },
        },
    );
}
</script>

<template>
    <Head :title="t('admin.user.title')" />
    <AppShell>
        <header class="page-head">
            <h1>{{ t('admin.user.title') }}</h1>
        </header>
        <DataTable
            :page="users"
            :columns="columns"
            url="/admin/pengguna"
            :filters="filters"
            :label="t('admin.user.title')"
            :empty-message="filters.cari ? t('admin.table.filtered_empty') : t('admin.user.empty')"
        >
            <template #cell-verified="{ row }">
                <Badge :tone="row.verified ? 'ok' : 'warn'">{{
                    row.verified ? t('admin.user.is_verified') : t('admin.user.not_verified')
                }}</Badge>
            </template>
            <template #cell-role="{ row }">
                <span v-if="row.is_self">{{ t(`admin.role.${row.role}`) }} · {{ t('admin.user.self') }}</span>
                <label v-else class="role">
                    <span class="visually-hidden">{{ t('admin.user.role_for', { name: row.name }) }}</span>
                    <select class="role__control" :value="row.role" @change="request(row, $event)">
                        <option v-for="r in ROLES" :key="r" :value="r">{{ t(`admin.role.${r}`) }}</option>
                    </select>
                </label>
            </template>
        </DataTable>
        <ConfirmDialog
            :open="pending !== null"
            :title="t('admin.user.confirm_title')"
            :message="
                pending
                    ? t(pending.role === 'admin' ? 'admin.user.confirm_admin' : 'admin.user.confirm_message', {
                          name: pending.row.name,
                          role: t(`admin.role.${pending.role}`),
                      })
                    : ''
            "
            :confirm-label="t('admin.user.confirm_action')"
            :busy="saving"
            @confirm="confirm"
            @cancel="cancel"
        />
    </AppShell>
</template>

<style scoped>
.page-head {
    margin-bottom: var(--sp-5);
}
.role__control {
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-control);
    background: var(--card);
    color: var(--ink);
    font: inherit;
}
</style>
