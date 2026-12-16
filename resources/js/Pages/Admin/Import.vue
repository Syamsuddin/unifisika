<script setup>
import { Head, Link, useForm, useHttp } from '@inertiajs/vue3';
import { computed, ref, useId } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import Button from '../../Components/Button.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import StateBlock from '../../Components/StateBlock.vue';

// Impor / Ekspor (F-16): unggah berkas unifisika.import.v1 → pratinjau (galat per baris, tanpa menulis) →
// konfirmasi (usulan masuk antrean tinjauan, tidak menulis entitas). Ekspor = unduh berkas yang lulus pratinjau.
defineProps({
    batches: { type: Array, default: () => [] },
});

const { t, locale } = useI18n();
const fileId = useId();
const TABLES = [
    'theories',
    'experiments',
    'open_problems',
    'variables',
    'people',
    'relations',
    'experiment_theory',
    'problem_theory',
    'theory_person',
    'theory_variables',
    'regimes',
];
const ACTIONS = ['create', 'update', 'unchanged', 'skipped'];
const ROW_LIMIT = 200;

const http = useHttp('post', '/admin/impor/pratinjau', { file: null });
const confirmForm = useForm({ file: null });
const fileKey = ref(0);
const preview = ref(null); // { errors: string[], rows: [], counts: {} } | null
const failure = ref(false);
const asking = ref(false);

const fileError = computed(() => http.errors.file || confirmForm.errors.file || '');
const changes = computed(() => (preview.value?.rows ?? []).filter((r) => r.action === 'create' || r.action === 'update'));
const shownChanges = computed(() => changes.value.slice(0, ROW_LIMIT));
const countRows = computed(() =>
    TABLES.filter((table) => preview.value?.counts?.[table]).map((table) => ({ table, ...preview.value.counts[table] })),
);
const canConfirm = computed(() => preview.value && !preview.value.errors.length && changes.value.length > 0);
const timeFormat = computed(() => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }));

function pick(event) {
    const file = event.target.files[0] ?? null;
    http.file = file;
    confirmForm.file = file;
    http.clearErrors();
    confirmForm.clearErrors();
    preview.value = null;
    failure.value = false;
}

// Unduhan berkas biasa (Content-Disposition: attachment), bukan kunjungan Inertia.
function download() {
    window.location.assign('/admin/ekspor');
}

function runPreview() {
    failure.value = false;
    preview.value = null;
    http.post('/admin/impor/pratinjau', {
        onSuccess: (data) => {
            preview.value = data;
        },
        onHttpException: () => {
            failure.value = true;
            return false;
        },
        onNetworkError: () => {
            failure.value = true;
        },
    }).catch(() => {});
}

function confirmImport() {
    confirmForm.post('/admin/impor/konfirmasi', {
        preserveScroll: true,
        onSuccess: () => {
            preview.value = null;
            http.file = null;
            confirmForm.reset();
            fileKey.value += 1;
        },
        onFinish: () => {
            asking.value = false;
        },
    });
}
</script>

<template>
    <Head :title="t('import.title')" />
    <AppShell>
        <header class="page-head">
            <h1>{{ t('import.title') }}</h1>
            <p class="page-head__intro">{{ t('import.intro') }}</p>
        </header>

        <section class="panel" :aria-labelledby="`${fileId}-export`">
            <h2 :id="`${fileId}-export`" class="section-title">{{ t('import.export_title') }}</h2>
            <p class="muted">{{ t('import.export_hint') }}</p>
            <div>
                <Button variant="secondary" @click="download">{{ t('import.export_action') }}</Button>
            </div>
        </section>

        <form class="panel" novalidate @submit.prevent="runPreview">
            <h2 class="section-title">{{ t('import.import_title') }}</h2>
            <div class="field" :class="{ 'field--invalid': fileError }">
                <label :for="fileId" class="field__label">{{ t('import.file') }}<span aria-hidden="true"> *</span></label>
                <input
                    :id="fileId"
                    :key="fileKey"
                    type="file"
                    class="field__control field__control--file"
                    accept="application/json,.json"
                    required
                    :aria-invalid="!!fileError"
                    :aria-describedby="fileError ? `${fileId}-error` : `${fileId}-hint`"
                    @input="pick"
                />
                <p v-if="fileError" :id="`${fileId}-error`" class="field__error" role="alert">{{ fileError }}</p>
                <p v-else :id="`${fileId}-hint`" class="field__hint">{{ t('import.file_hint') }}</p>
            </div>
            <div>
                <Button type="submit" :busy="http.processing" :disabled="!http.file">{{ t('import.preview') }}</Button>
            </div>
        </form>

        <section class="panel" aria-live="polite" :aria-busy="http.processing">
            <h2 class="section-title">{{ t('import.preview_title') }}</h2>
            <StateBlock v-if="http.processing" kind="loading" />
            <StateBlock v-else-if="failure" kind="error" :message="t('import.preview_failed')" @retry="runPreview" />
            <StateBlock v-else-if="!preview" kind="empty" :message="t('import.preview_empty')" />
            <template v-else-if="preview.errors.length">
                <p class="form-error" role="alert">{{ t('import.errors_title', { n: preview.errors.length }) }}</p>
                <ol class="errors">
                    <li v-for="(error, i) in preview.errors" :key="i">
                        <code>{{ error }}</code>
                    </li>
                </ol>
            </template>
            <template v-else>
                <div class="table-wrap">
                    <table class="counts" :aria-label="t('import.counts_caption')">
                        <thead>
                            <tr>
                                <th scope="col">{{ t('import.table') }}</th>
                                <th v-for="a in ACTIONS" :key="a" scope="col" class="num">{{ t(`import.action.${a}`) }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in countRows" :key="row.table">
                                <th scope="row">{{ t(`import.tables.${row.table}`) }}</th>
                                <td v-for="a in ACTIONS" :key="a" class="num">{{ row[a] ?? 0 }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <StateBlock v-if="!changes.length" kind="empty" :message="t('import.nothing')" />
                <template v-else>
                    <p>{{ t('import.changes', { n: changes.length }) }}</p>
                    <ul class="changes">
                        <li v-for="row in shownChanges" :key="`${row.table}-${row.index}`">
                            <Badge :tone="row.action === 'create' ? 'ok' : 'info'">{{ t(`import.action.${row.action}`) }}</Badge>
                            <span class="muted">{{ t(`import.tables.${row.table}`) }}</span>
                            <span>{{ row.label }}</span>
                            <span v-if="row.changed.length" class="muted"
                                >· {{ t('import.changed_fields', { n: row.changed.length }) }}</span
                            >
                        </li>
                    </ul>
                    <p v-if="changes.length > ROW_LIMIT" class="muted">{{ t('import.more', { n: changes.length - ROW_LIMIT }) }}</p>
                    <div>
                        <Button type="button" :disabled="!canConfirm" :busy="confirmForm.processing" @click="asking = true">{{
                            t('import.confirm')
                        }}</Button>
                    </div>
                </template>
            </template>
        </section>

        <section class="panel">
            <h2 class="section-title">{{ t('import.history_title') }}</h2>
            <StateBlock v-if="!batches.length" kind="empty" :message="t('import.history_empty')" />
            <ul v-else class="history">
                <li v-for="b in batches" :key="b.id">
                    <time :datetime="b.created_at">{{ b.created_at ? timeFormat.format(new Date(b.created_at)) : '—' }}</time>
                    <span>{{ b.file ?? t('import.no_file_name') }}</span>
                    <span class="muted">{{ t('import.history_row', { n: b.proposals, pending: b.pending, user: b.user ?? '—' }) }}</span>
                </li>
            </ul>
            <div>
                <Link href="/kurasi/tinjauan" class="u-link">{{ t('import.to_queue') }}</Link>
            </div>
        </section>

        <ConfirmDialog
            :open="asking"
            :title="t('import.confirm_title')"
            :message="t('import.confirm_message', { n: changes.length })"
            :confirm-label="t('import.confirm')"
            :busy="confirmForm.processing"
            @confirm="confirmImport"
            @cancel="asking = false"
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
.panel {
    display: grid;
    gap: var(--sp-4);
    margin-bottom: var(--sp-5);
    padding: var(--sp-5);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
    min-width: 0;
}
.section-title {
    font-size: var(--fs-4);
}
.muted {
    color: var(--mut);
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
    max-width: 100%;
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
.errors {
    display: grid;
    gap: var(--sp-1);
    margin: 0;
    padding-left: var(--sp-5);
    max-height: calc(var(--hit) * 10);
    overflow: auto;
}
.errors code {
    overflow-wrap: anywhere;
    font-size: var(--fs-1);
}
.table-wrap {
    overflow-x: auto;
}
.counts {
    border-collapse: collapse;
    min-width: 100%;
}
.counts th,
.counts td {
    padding: var(--sp-2) var(--sp-3);
    border-bottom: var(--bw);
    text-align: left;
}
.counts .num {
    text-align: right;
    font-variant-numeric: tabular-nums;
}
.changes,
.history {
    display: grid;
    gap: var(--sp-2);
    margin: 0;
    padding: 0;
    list-style: none;
}
.changes {
    max-height: calc(var(--hit) * 10);
    overflow: auto;
}
.changes li,
.history li {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    overflow-wrap: anywhere;
}
@media (max-width: 600px) {
    .panel {
        padding: var(--sp-4) var(--sp-3);
    }
}
</style>
