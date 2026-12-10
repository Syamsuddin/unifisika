<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, useId, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import Button from '../../Components/Button.vue';
import StateBlock from '../../Components/StateBlock.vue';

// Pengisian AI (F-15): jalankan batch draf (rumpun + jenis entitas + jumlah) → GenerateDraftsJob → usulan di
// antrean tinjauan. Satu halaman: form, status batch terpilih (/admin/ai/{id}), dan riwayat.
const props = defineProps({
    batches: { type: Array, default: () => [] },
    batch: { type: Object, default: null },
    branches: { type: Array, default: () => [] },
    tables: { type: Array, default: () => [] },
    maxCount: { type: Number, default: 20 },
});

const { t, locale } = useI18n();
const id = useId();
const STATUS_TONE = { queued: 'info', running: 'info', done: 'ok', failed: 'danger' };
const POLL_MS = 3000;

const form = useForm({ branch: props.branches[0]?.slug ?? '', table: props.tables[0] ?? '', count: 5 });
const branchName = computed(() => Object.fromEntries(props.branches.map((b) => [b.slug, b.name])));
const timeFormat = computed(() => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }));
const active = computed(() => ['queued', 'running'].includes(props.batch?.status));
const reloadFailed = ref(false);

function scopeLabel(scope) {
    if (!scope) return '—';
    return t('ai.scope', {
        n: scope.count,
        table: t(`import.tables.${scope.table}`),
        branch: branchName.value[scope.branch] ?? scope.branch,
    });
}

function when(iso) {
    return iso ? timeFormat.value.format(new Date(iso)) : '—';
}

function run() {
    form.post('/admin/ai', { preserveScroll: true });
}

// Selama batch terpilih masih queued/running, muat ulang status tiap POLL_MS (hanya props batch + riwayat).
let timer = null;
function reload() {
    router.reload({
        only: ['batch', 'batches'],
        onSuccess: () => {
            reloadFailed.value = false;
        },
        onError: () => {
            reloadFailed.value = true;
        },
        onFinish: schedule,
    });
}
function schedule() {
    clearTimeout(timer);
    timer = active.value ? setTimeout(reload, POLL_MS) : null;
}
watch(active, schedule, { immediate: true });
onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <Head :title="t('ai.title')" />
    <AppShell>
        <header class="page-head">
            <h1>{{ t('ai.title') }}</h1>
            <p class="page-head__intro">{{ t('ai.intro') }}</p>
        </header>

        <form class="panel" novalidate @submit.prevent="run">
            <h2 class="section-title">{{ t('ai.run_title') }}</h2>
            <StateBlock v-if="!branches.length" kind="empty" :message="t('ai.no_branches')" />
            <template v-else>
                <div class="fields">
                    <div class="field" :class="{ 'field--invalid': form.errors.branch }">
                        <label :for="`${id}-branch`" class="field__label">{{ t('ai.branch') }}<span aria-hidden="true"> *</span></label>
                        <select
                            :id="`${id}-branch`"
                            v-model="form.branch"
                            class="field__control"
                            required
                            :aria-invalid="!!form.errors.branch"
                            :aria-describedby="form.errors.branch ? `${id}-branch-error` : undefined"
                        >
                            <option v-for="b in branches" :key="b.slug" :value="b.slug">{{ b.name }}</option>
                        </select>
                        <p v-if="form.errors.branch" :id="`${id}-branch-error`" class="field__error" role="alert">
                            {{ form.errors.branch }}
                        </p>
                    </div>
                    <div class="field" :class="{ 'field--invalid': form.errors.table }">
                        <label :for="`${id}-table`" class="field__label">{{ t('ai.table') }}<span aria-hidden="true"> *</span></label>
                        <select
                            :id="`${id}-table`"
                            v-model="form.table"
                            class="field__control"
                            required
                            :aria-invalid="!!form.errors.table"
                            :aria-describedby="form.errors.table ? `${id}-table-error` : undefined"
                        >
                            <option v-for="tb in tables" :key="tb" :value="tb">{{ t(`import.tables.${tb}`) }}</option>
                        </select>
                        <p v-if="form.errors.table" :id="`${id}-table-error`" class="field__error" role="alert">{{ form.errors.table }}</p>
                    </div>
                    <div class="field" :class="{ 'field--invalid': form.errors.count }">
                        <label :for="`${id}-count`" class="field__label">{{ t('ai.count') }}<span aria-hidden="true"> *</span></label>
                        <input
                            :id="`${id}-count`"
                            v-model.number="form.count"
                            type="number"
                            min="1"
                            :max="maxCount"
                            class="field__control"
                            required
                            :aria-invalid="!!form.errors.count"
                            :aria-describedby="form.errors.count ? `${id}-count-error` : `${id}-count-hint`"
                        />
                        <p v-if="form.errors.count" :id="`${id}-count-error`" class="field__error" role="alert">{{ form.errors.count }}</p>
                        <p v-else :id="`${id}-count-hint`" class="field__hint">{{ t('ai.count_hint', { max: maxCount }) }}</p>
                    </div>
                </div>
                <p class="muted">{{ t('ai.review_note') }}</p>
                <div>
                    <Button type="submit" :busy="form.processing">{{ t('ai.run') }}</Button>
                </div>
            </template>
        </form>

        <section v-if="batch" class="panel" aria-live="polite" :aria-busy="active">
            <h2 class="section-title">{{ t('ai.batch_title', { id: batch.id }) }}</h2>
            <p class="status">
                <Badge :tone="STATUS_TONE[batch.status]">{{ t(`ai.status.${batch.status}`) }}</Badge>
                <span>{{ scopeLabel(batch.scope) }}</span>
            </p>
            <StateBlock v-if="active" kind="loading" :message="t('ai.waiting')" />
            <StateBlock v-if="reloadFailed" kind="error" :message="t('ai.reload_failed')" @retry="reload" />
            <template v-if="batch.status === 'failed'">
                <p class="form-error" role="alert">{{ t(`ai.errors.${batch.error ?? 'job_failed'}`) }}</p>
                <ol v-if="batch.stats?.errors?.length" class="errors">
                    <li v-for="(error, i) in batch.stats.errors" :key="i">
                        <code>{{ error }}</code>
                    </li>
                </ol>
                <p class="muted">{{ t('ai.retry_hint') }}</p>
            </template>
            <dl class="stats">
                <div>
                    <dt>{{ t('ai.stat.received') }}</dt>
                    <dd>{{ batch.stats?.received ?? '—' }}</dd>
                </div>
                <div>
                    <dt>{{ t('ai.stat.proposals') }}</dt>
                    <dd>{{ batch.proposals }}</dd>
                </div>
                <div>
                    <dt>{{ t('ai.stat.pending') }}</dt>
                    <dd>{{ batch.pending }}</dd>
                </div>
                <div>
                    <dt>{{ t('ai.stat.unchanged') }}</dt>
                    <dd>{{ batch.stats?.unchanged ?? '—' }}</dd>
                </div>
                <div>
                    <dt>{{ t('ai.stat.model') }}</dt>
                    <dd>{{ batch.provider ?? '—' }} · {{ batch.model ?? '—' }}</dd>
                </div>
                <div>
                    <dt>{{ t('ai.stat.started') }}</dt>
                    <dd>
                        <time :datetime="batch.created_at">{{ when(batch.created_at) }}</time>
                    </dd>
                </div>
            </dl>
            <StateBlock v-if="batch.status === 'done' && !batch.proposals" kind="empty" :message="t('ai.no_proposals')" />
            <div v-if="batch.proposals">
                <Link href="/kurasi/tinjauan" class="u-link">{{ t('import.to_queue') }}</Link>
            </div>
        </section>

        <section class="panel">
            <h2 class="section-title">{{ t('ai.history_title') }}</h2>
            <StateBlock v-if="!batches.length" kind="empty" :message="t('ai.history_empty')" />
            <ul v-else class="history">
                <li v-for="b in batches" :key="b.id" :class="{ history__current: batch?.id === b.id }">
                    <Link :href="`/admin/ai/${b.id}`" class="u-link" :aria-current="batch?.id === b.id ? 'page' : undefined"
                        >#{{ b.id }}</Link
                    >
                    <Badge :tone="STATUS_TONE[b.status]">{{ t(`ai.status.${b.status}`) }}</Badge>
                    <span>{{ scopeLabel(b.scope) }}</span>
                    <span class="muted">{{ t('ai.history_row', { n: b.proposals, pending: b.pending, user: b.user ?? '—' }) }}</span>
                    <time class="muted" :datetime="b.created_at">{{ when(b.created_at) }}</time>
                </li>
            </ul>
        </section>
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
    margin: 0;
    color: var(--mut);
}
.fields {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, calc(var(--hit) * 5)), 1fr));
    gap: var(--sp-4);
}
.field {
    display: grid;
    gap: var(--sp-1);
    align-content: start;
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
.status {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    margin: 0;
}
.errors {
    display: grid;
    gap: var(--sp-1);
    margin: 0;
    padding-left: var(--sp-5);
}
.errors code {
    overflow-wrap: anywhere;
    font-size: var(--fs-1);
}
.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, calc(var(--hit) * 3.5)), 1fr));
    gap: var(--sp-3);
    margin: 0;
}
.stats dt {
    font-size: var(--fs-1);
    color: var(--mut);
}
.stats dd {
    margin: 0;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
}
.history {
    display: grid;
    gap: var(--sp-2);
    margin: 0;
    padding: 0;
    list-style: none;
}
.history li {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    overflow-wrap: anywhere;
}
.history__current {
    font-weight: var(--fw-semibold);
}
@media (max-width: 600px) {
    .panel {
        padding: var(--sp-4) var(--sp-3);
    }
}
</style>
