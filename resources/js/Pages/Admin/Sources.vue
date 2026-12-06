<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import Button from '../../Components/Button.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import DataTable from '../../Components/DataTable.vue';
import FormField from '../../Components/FormField.vue';
import Modal from '../../Components/Modal.vue';

const props = defineProps({
    sources: { type: Object, default: null },
    kinds: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const page = usePage();

const columns = computed(() => [
    { key: 'title', label: t('admin.source.title') },
    { key: 'authors', label: t('admin.source.authors') },
    { key: 'year', label: t('admin.source.year') },
    { key: 'kind', label: t('admin.source.kind_label') },
    { key: 'claims_count', label: t('admin.source.claims_count') },
]);
const kindOptions = computed(() => props.kinds.map((kind) => ({ value: kind, label: t(`admin.source.kind.${kind}`) })));

// Dialog tambah/ubah (docs/26: "daftar + dialog"). `editing` null = tambah.
const editing = ref(null);
const open = ref(false);
const form = useForm({ title: '', authors: '', year: '', url: '', kind: 'web' });
const err = (key) => form.errors[key] ?? '';

function openForm(row = null) {
    editing.value = row;
    form.clearErrors();
    form.defaults({
        title: row?.title ?? '',
        authors: row?.authors ?? '',
        year: row?.year ?? '',
        url: row?.url ?? '',
        kind: row?.kind ?? 'web',
    });
    form.reset();
    open.value = true;
}
function submit() {
    const options = { preserveScroll: true, onSuccess: () => (open.value = false) };
    if (editing.value) {
        form.put(`/admin/sumber/${editing.value.id}`, options);
    } else {
        form.post('/admin/sumber', options);
    }
}

// Sumber yang masih dirujuk klaim tidak bisa dihapus (docs/23 F-21); server tetap menolak dengan 422.
const target = ref(null);
const deleting = ref(false);
const deleteError = computed(() => page.props.errors?.source ?? '');
function destroy() {
    deleting.value = true;
    router.delete(`/admin/sumber/${target.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            target.value = null;
        },
    });
}
</script>

<template>
    <Head :title="t('admin.source.list_title')" />
    <AppShell>
        <header class="page-head">
            <h1>{{ t('admin.source.list_title') }}</h1>
            <Button type="button" @click="openForm()">{{ t('admin.source.new') }}</Button>
        </header>
        <p v-if="deleteError" class="form-error" role="alert">{{ deleteError }}</p>
        <DataTable
            :page="sources"
            :columns="columns"
            url="/admin/sumber"
            :filters="filters"
            :label="t('admin.source.list_title')"
            :empty-message="filters.cari ? t('admin.table.filtered_empty') : t('admin.source.empty')"
        >
            <template #cell-title="{ row }">
                <span>{{ row.title }}</span>
                <a v-if="row.url" :href="row.url" class="source-link" target="_blank" rel="noopener noreferrer">{{
                    t('admin.source.open')
                }}</a>
            </template>
            <template #cell-kind="{ row }">
                <Badge tone="info">{{ t(`admin.source.kind.${row.kind}`) }}</Badge>
            </template>
            <template #actions="{ row }">
                <button type="button" class="row-action" @click="openForm(row)">{{ t('admin.action.edit') }}</button>
                <button type="button" class="row-action row-action--danger" @click="target = row">{{ t('action.delete') }}</button>
            </template>
        </DataTable>

        <Modal :open="open" :label="editing ? t('admin.source.edit_title') : t('admin.source.create_title')" @close="open = false">
            <form class="dialog-form" novalidate @submit.prevent="submit">
                <h2 class="section-title">{{ editing ? t('admin.source.edit_title') : t('admin.source.create_title') }}</h2>
                <FormField v-model="form.title" :label="t('admin.source.title')" required :error="err('title')" />
                <FormField v-model="form.authors" :label="t('admin.source.authors')" :error="err('authors')" />
                <div class="grid">
                    <FormField v-model="form.year" type="number" :label="t('admin.source.year')" :error="err('year')" />
                    <FormField
                        v-model="form.kind"
                        as="select"
                        :label="t('admin.source.kind_label')"
                        :options="kindOptions"
                        required
                        :error="err('kind')"
                    />
                </div>
                <FormField
                    v-model="form.url"
                    type="url"
                    :label="t('admin.source.url')"
                    :hint="t('admin.source.url_hint')"
                    :error="err('url')"
                />
                <p v-if="form.hasErrors" class="form-error" role="alert">{{ t('admin.form.check_errors') }}</p>
                <div class="dialog-form__actions">
                    <Button type="button" variant="secondary" @click="open = false">{{ t('action.cancel') }}</Button>
                    <Button type="submit" :busy="form.processing">{{ t('action.save') }}</Button>
                </div>
            </form>
        </Modal>

        <ConfirmDialog
            :open="target !== null"
            :title="t('admin.source.delete_title')"
            :message="
                target
                    ? target.claims_count > 0
                        ? t('admin.source.delete_blocked', { title: target.title, n: target.claims_count })
                        : t('admin.source.delete_message', { title: target.title })
                    : ''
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
.form-error {
    margin: 0 0 var(--sp-4);
    color: var(--danger);
}
.source-link {
    display: block;
    margin-top: var(--sp-1);
    font-size: var(--fs-1);
    color: var(--acc);
}
.dialog-form {
    display: grid;
    gap: var(--sp-4);
}
.dialog-form .form-error {
    margin: 0;
}
.dialog-form__actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: var(--sp-2);
}
.section-title {
    margin: 0;
}
.grid {
    display: grid;
    align-items: start;
    grid-template-columns: repeat(auto-fill, minmax(calc(var(--node-w) + var(--sp-5)), 1fr));
    gap: var(--sp-3) var(--sp-4);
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
.row-action + .row-action {
    margin-left: var(--sp-2);
}
.row-action--danger {
    color: var(--danger);
    border-color: var(--danger);
}
</style>
