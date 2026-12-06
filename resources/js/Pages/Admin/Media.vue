<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref, useId } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Button from '../../Components/Button.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import DataTable from '../../Components/DataTable.vue';
import FormField from '../../Components/FormField.vue';

defineProps({
    media: { type: Object, default: null },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const fileId = useId();

// Lisensi, atribusi, dan URL sumber wajib (docs/20 #11); server tetap menolak dengan 422 bila kosong.
const form = useForm({ file: null, license: '', attribution: '', source_url: '' });
const fileKey = ref(0);
const err = (key) => form.errors[key] ?? '';

function upload() {
    form.post('/admin/media', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            fileKey.value += 1;
        },
    });
}

const columns = computed(() => [
    { key: 'preview', label: t('admin.media.preview') },
    { key: 'attribution', label: t('admin.media.attribution') },
    { key: 'license', label: t('admin.media.license') },
    { key: 'size', label: t('admin.media.dimensions') },
    { key: 'people_count', label: t('admin.media.used_by') },
]);

// docs/22: hapus media menyebut jumlah baris terdampak (tokoh yang kembali tampil inisial).
const target = ref(null);
const deleting = ref(false);
function destroy() {
    deleting.value = true;
    router.delete(`/admin/media/${target.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            target.value = null;
        },
    });
}
</script>

<template>
    <Head :title="t('admin.media.list_title')" />
    <AppShell>
        <header class="page-head">
            <h1>{{ t('admin.media.list_title') }}</h1>
        </header>

        <form class="panel" novalidate @submit.prevent="upload">
            <h2 class="section-title">{{ t('admin.media.upload_title') }}</h2>
            <div class="field" :class="{ 'field--invalid': err('file') }">
                <label :for="fileId" class="field__label">{{ t('admin.media.file') }}<span aria-hidden="true"> *</span></label>
                <input
                    :id="fileId"
                    :key="fileKey"
                    type="file"
                    class="field__control field__control--file"
                    accept="image/jpeg,image/png,image/webp"
                    required
                    :aria-invalid="!!err('file')"
                    :aria-describedby="err('file') ? `${fileId}-error` : `${fileId}-hint`"
                    @input="form.file = $event.target.files[0] ?? null"
                />
                <p v-if="err('file')" :id="`${fileId}-error`" class="field__error" role="alert">{{ err('file') }}</p>
                <p v-else :id="`${fileId}-hint`" class="field__hint">{{ t('admin.media.file_hint') }}</p>
            </div>
            <div class="grid">
                <FormField
                    v-model="form.license"
                    :label="t('admin.media.license')"
                    :hint="t('admin.media.license_hint')"
                    required
                    :error="err('license')"
                />
                <FormField v-model="form.attribution" :label="t('admin.media.attribution')" required :error="err('attribution')" />
                <FormField v-model="form.source_url" type="url" :label="t('admin.media.source_url')" required :error="err('source_url')" />
            </div>
            <p v-if="form.hasErrors" class="form-error" role="alert">{{ t('admin.form.check_errors') }}</p>
            <div>
                <Button type="submit" :busy="form.processing">{{ t('admin.media.upload') }}</Button>
            </div>
        </form>

        <DataTable
            :page="media"
            :columns="columns"
            url="/admin/media"
            :filters="filters"
            :label="t('admin.media.list_title')"
            :empty-message="filters.cari ? t('admin.table.filtered_empty') : t('admin.media.empty')"
        >
            <template #cell-preview="{ row }">
                <img class="thumb" :src="row.url" :alt="t('admin.media.preview_alt', { id: row.id })" loading="lazy" />
            </template>
            <template #cell-attribution="{ row }">
                <span>{{ row.attribution }}</span>
                <a :href="row.source_url" class="source" target="_blank" rel="noopener noreferrer">{{ t('person.photo_source') }}</a>
            </template>
            <template #cell-size="{ row }">{{ row.width && row.height ? `${row.width} × ${row.height}` : '' }}</template>
            <template #actions="{ row }">
                <button type="button" class="row-action row-action--danger" @click="target = row">{{ t('action.delete') }}</button>
            </template>
        </DataTable>
        <ConfirmDialog
            :open="target !== null"
            :title="t('admin.media.delete_title')"
            :message="target ? t('admin.media.delete_message', { n: target.people_count }) : ''"
            :busy="deleting"
            @confirm="destroy"
            @cancel="target = null"
        />
    </AppShell>
</template>

<style scoped>
.page-head {
    margin-bottom: var(--sp-5);
}
.panel {
    display: grid;
    gap: var(--sp-4);
    margin-bottom: var(--sp-5);
    padding: var(--sp-5);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.section-title {
    font-size: var(--fs-4);
}
.grid {
    display: grid;
    align-items: start;
    grid-template-columns: repeat(auto-fill, minmax(calc(var(--node-w) + var(--sp-5)), 1fr));
    gap: var(--sp-3) var(--sp-4);
}
.field {
    display: grid;
    gap: var(--sp-1);
}
.field__label {
    font-weight: var(--fw-semibold);
}
.field__control {
    min-height: var(--hit);
    padding: var(--sp-2) var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-control);
    background: var(--card);
    color: var(--ink);
    font: inherit;
}
.field--invalid .field__control {
    border-color: var(--danger);
}
.field__hint {
    margin: 0;
    font-size: var(--fs-1);
    color: var(--mut);
}
.field__error,
.form-error {
    margin: 0;
    color: var(--danger);
}
.thumb {
    display: block;
    width: var(--hit);
    height: var(--hit);
    object-fit: cover;
    border-radius: var(--r-control);
    background: var(--line);
}
.source {
    margin-left: var(--sp-2);
    font-size: var(--fs-1);
}
.row-action {
    display: inline-flex;
    align-items: center;
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-control);
    background: var(--card);
    font: inherit;
    font-weight: var(--fw-semibold);
    cursor: pointer;
}
.row-action--danger {
    color: var(--danger);
    border-color: var(--danger);
}
@media (max-width: 600px) {
    .panel {
        padding: var(--sp-4) var(--sp-3);
    }
    .grid {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
