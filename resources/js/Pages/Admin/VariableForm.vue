<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import Button from '../../Components/Button.vue';
import FormField from '../../Components/FormField.vue';
import StateBlock from '../../Components/StateBlock.vue';

const props = defineProps({
    variable: { type: Object, default: null },
    sourceOptions: { type: Array, default: () => [] },
});

const { t } = useI18n();
const KINDS = ['constant', 'quantity', 'tensor', 'operator', 'dimensionless'];
const REVIEW = ['unverified', 'sourced', 'verified'];
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

const editing = computed(() => props.variable !== null);
const tr = (value) => ({ id: value?.id ?? '', en: value?.en ?? '' });
const v = props.variable ?? {};

const form = useForm({
    slug: v.slug ?? '',
    symbol: v.symbol ?? '',
    name: tr(v.name),
    unit: v.unit ?? '',
    dimension: v.dimension ?? '',
    value: v.value ?? '',
    kind: v.kind ?? '',
    is_generic: v.is_generic ?? false,
    evolution: tr(v.evolution),
    review_status: v.claim?.review_status ?? 'unverified',
    source_id: v.claim?.source_id ?? '',
});

const options = computed(() => ({
    kinds: [{ value: '', label: t('admin.form.choose') }, ...KINDS.map((k) => ({ value: k, label: t(`admin.variable.kinds.${k}`) }))],
    review: REVIEW.map((r) => ({ value: r, label: t(`review.${r}`) })),
    sources: [{ value: '', label: t('admin.form.none') }, ...props.sourceOptions],
}));
const err = (key) => form.errors[key] ?? '';

function submit() {
    const opts = { preserveScroll: true };
    if (editing.value) {
        form.put(`/admin/variabel/${v.id}`, opts);
    } else {
        form.post('/admin/variabel', opts);
    }
}
</script>

<template>
    <Head :title="editing ? t('admin.variable.edit_title') : t('admin.variable.new')" />
    <AppShell>
        <header class="page-head">
            <div>
                <Link href="/admin/variabel" class="page-head__back">{{ t('admin.variable.back') }}</Link>
                <h1>{{ editing ? t('admin.variable.edit_title') : t('admin.variable.new') }}</h1>
            </div>
            <Badge v-if="editing" :tone="REVIEW_TONE[form.review_status]">{{ t(`review.${form.review_status}`) }}</Badge>
        </header>

        <form class="panel" novalidate @submit.prevent="submit">
            <div class="grid">
                <FormField
                    v-model="form.slug"
                    :label="t('admin.form.slug')"
                    :hint="t('admin.variable.slug_hint')"
                    required
                    :error="err('slug')"
                />
                <FormField v-model="form.symbol" :label="t('admin.variable.symbol')" required :error="err('symbol')" />
                <FormField
                    v-model="form.kind"
                    as="select"
                    :label="t('admin.variable.kind')"
                    :options="options.kinds"
                    required
                    :error="err('kind')"
                />
                <FormField v-model="form.unit" :label="t('admin.variable.unit')" required :error="err('unit')" />
                <FormField v-model="form.dimension" :label="t('admin.variable.dimension')" required :error="err('dimension')" />
                <FormField v-model="form.value" :label="t('admin.variable.value')" :error="err('value')" />
            </div>
            <FormField v-model="form.is_generic" as="checkbox" :label="t('admin.variable.is_generic')" />
            <FormField
                v-model="form.name"
                bilingual
                :label="t('admin.variable.name')"
                required
                :error="err('name.id') || err('name')"
                :error-en="err('name.en')"
            />
            <FormField
                v-model="form.evolution"
                bilingual
                as="textarea"
                :label="t('admin.variable.evolution')"
                :error="err('evolution.id') || err('evolution')"
                :error-en="err('evolution.en')"
            />
            <p class="muted">{{ t('admin.variable.usage_note') }}</p>

            <!-- Status tinjauan klaim seluruh baris: `verified` wajib bersumber (docs/07 #1). -->
            <div class="review grid">
                <FormField
                    v-model="form.review_status"
                    as="select"
                    :label="t('admin.theory.review_status')"
                    :options="options.review"
                    required
                    :error="err('review_status')"
                />
                <FormField
                    v-model="form.source_id"
                    as="select"
                    :label="t('admin.form.source')"
                    :options="options.sources"
                    :hint="t('admin.form.source_hint')"
                    :error="err('source_id')"
                />
            </div>
            <p v-if="form.hasErrors" class="form-error" role="alert">{{ t('admin.form.check_errors') }}</p>
            <StateBlock v-if="form.processing" kind="loading" />
            <div>
                <Button type="submit" :busy="form.processing">{{ t('action.save') }}</Button>
            </div>
        </form>
    </AppShell>
</template>

<style scoped>
.page-head {
    display: flex;
    flex-wrap: wrap;
    align-items: end;
    justify-content: space-between;
    gap: var(--sp-3);
    margin-bottom: var(--sp-4);
}
.page-head__back {
    display: inline-flex;
    align-items: center;
    min-height: var(--hit);
    font-size: var(--fs-2);
}
.panel {
    display: grid;
    gap: var(--sp-5);
    padding: var(--sp-5);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.stack {
    display: grid;
    gap: var(--sp-4);
}
.grid {
    display: grid;
    align-items: start;
    grid-template-columns: repeat(auto-fill, minmax(calc(var(--node-w) + var(--sp-5)), 1fr));
    gap: var(--sp-3) var(--sp-4);
}
.row-card {
    display: grid;
    gap: var(--sp-3);
    margin: 0;
    padding: var(--sp-4);
    border: var(--bw);
    border-radius: var(--r-card);
}
.review {
    padding-top: var(--sp-4);
    border-top: var(--bw);
}
.form-error {
    margin: 0;
    color: var(--danger);
}
.muted {
    margin: 0;
    color: var(--mut);
}
.section-title {
    font-size: var(--fs-4);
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
