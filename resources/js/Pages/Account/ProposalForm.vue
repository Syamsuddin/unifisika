<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Button from '../../Components/Button.vue';
import FormField from '../../Components/FormField.vue';
import StateBlock from '../../Components/StateBlock.vue';

// Form usulan (F-17): teori baru, atau koreksi teori yang ada (`?teori={slug}`, berisi isi saat ini).
// Usulan tidak langsung terbit: kurator meninjau banding before/after (docs/06 P2).
const props = defineProps({
    theory: { type: Object, default: null },
    branches: { type: Array, default: null },
    categories: { type: Array, default: () => [] },
    pillars: { type: Array, default: () => [] },
    evidenceStatuses: { type: Array, default: () => [] },
});

const { t } = useI18n();
const TEXT_FIELDS = ['name', 'summary', 'problem', 'idea', 'postulates', 'gap'];
const isUpdate = computed(() => props.theory !== null);

const tr = (value) => ({ id: value?.id ?? '', en: value?.en ?? '' });
const form = useForm({
    action: props.theory ? 'update' : 'create',
    theory: props.theory?.slug ?? null,
    row: {
        slug: props.theory?.slug ?? '',
        branch: props.theory?.branch ?? '',
        category: props.theory?.category ?? '',
        pillar: props.theory?.pillar ?? '',
        evidence_status: props.theory?.evidence_status ?? '',
        year_label: props.theory?.year_label ?? '',
        ...Object.fromEntries(TEXT_FIELDS.map((f) => [f, tr(props.theory?.[f])])),
    },
    sources: [],
});

const choose = computed(() => [{ value: '', label: t('admin.form.choose') }]);
const options = computed(() => ({
    branches: [...choose.value, ...(props.branches ?? []).map((b) => ({ value: b.slug, label: b.name }))],
    categories: [...choose.value, ...props.categories.map((v) => ({ value: v, label: t(`theory.category.${v}`) }))],
    pillars: [...choose.value, ...props.pillars.map((v) => ({ value: v, label: t(`theory.pillar.${v}`) }))],
    evidence: [...choose.value, ...props.evidenceStatuses.map((v) => ({ value: v, label: t(`theory.evidence.${v}`) }))],
}));

const err = (key) => form.errors[key] ?? '';
// Galat ImportValidator (seluruh baris) dan aturan basis data (slug terpakai, teori hilang, tanpa perubahan).
const formError = computed(() => err('payload') || err('row') || err('theory'));

function submit() {
    form.post('/akun/usulan', { preserveScroll: true });
}
</script>

<template>
    <Head :title="isUpdate ? t('proposal.update_title', { name: theory.display_name }) : t('proposal.create_title')" />
    <AppShell>
        <header class="page-head">
            <h1>{{ isUpdate ? t('proposal.update_title', { name: theory.display_name }) : t('proposal.create_title') }}</h1>
            <p class="page-head__intro">{{ t('proposal.form_intro') }}</p>
        </header>
        <StateBlock v-if="!branches" kind="error" @retry="$inertia.reload()" />
        <StateBlock v-else-if="!branches.length" kind="empty" :message="t('proposal.no_branches')" />
        <form v-else class="panel stack" novalidate @submit.prevent="submit">
            <p v-if="formError" class="form-error" role="alert">{{ formError }}</p>
            <div class="grid">
                <FormField
                    v-if="!isUpdate"
                    v-model="form.row.slug"
                    :label="t('admin.form.slug')"
                    :hint="t('proposal.slug_hint')"
                    required
                    :error="err('row.slug') || err('slug')"
                />
                <FormField
                    v-model="form.row.branch"
                    as="select"
                    :label="t('filter.branch')"
                    :options="options.branches"
                    required
                    :error="err('row.branch')"
                />
                <FormField
                    v-model="form.row.category"
                    as="select"
                    :label="t('admin.theory.category')"
                    :options="options.categories"
                    required
                    :error="err('row.category')"
                />
                <FormField
                    v-model="form.row.pillar"
                    as="select"
                    :label="t('filter.pillar')"
                    :options="options.pillars"
                    :error="err('row.pillar')"
                />
                <FormField
                    v-model="form.row.evidence_status"
                    as="select"
                    :label="t('filter.evidence')"
                    :options="options.evidence"
                    :error="err('row.evidence_status')"
                />
                <FormField v-model="form.row.year_label" :label="t('theory.field.year_label')" :error="err('row.year_label')" />
            </div>
            <FormField
                v-for="field in TEXT_FIELDS"
                :key="field"
                v-model="form.row[field]"
                bilingual
                :as="field === 'name' ? 'input' : 'textarea'"
                :label="t(`theory.field.${field}`)"
                :required="field === 'name' || field === 'summary'"
                :error="err(`row.${field}.id`) || err(`row.${field}`)"
                :error-en="err(`row.${field}.en`)"
            />

            <fieldset class="sources">
                <legend class="sources__title">{{ t('proposal.sources') }}</legend>
                <p class="sources__hint">{{ t('proposal.sources_hint') }}</p>
                <div v-for="(source, i) in form.sources" :key="i" class="sources__row">
                    <FormField v-model="source.title" :label="t('proposal.source_title')" required :error="err(`sources.${i}.title`)" />
                    <FormField
                        v-model="source.url"
                        type="url"
                        :label="t('proposal.source_url')"
                        required
                        :error="err(`sources.${i}.url`)"
                    />
                    <button type="button" class="u-link sources__remove" @click="form.sources.splice(i, 1)">
                        {{ t('action.delete') }}
                    </button>
                </div>
                <div>
                    <Button v-if="form.sources.length < 10" variant="secondary" @click="form.sources.push({ title: '', url: '' })">
                        {{ t('proposal.add_source') }}
                    </Button>
                </div>
            </fieldset>

            <StateBlock v-if="form.processing" kind="loading" />
            <div class="actions">
                <Button type="submit" :busy="form.processing">{{ t('proposal.submit') }}</Button>
                <Link href="/akun/usulan" class="u-link">{{ t('action.cancel') }}</Link>
            </div>
        </form>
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
    grid-template-columns: repeat(auto-fill, minmax(calc(var(--node-w) * 1.2), 1fr));
    gap: var(--sp-4);
}
.form-error {
    margin: 0;
    color: var(--danger);
}
.sources {
    display: grid;
    gap: var(--sp-3);
    margin: 0;
    padding: 0;
    border: 0;
}
.sources__title {
    padding: 0;
    font-weight: var(--fw-semibold);
}
.sources__hint {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
}
.sources__row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto;
    align-items: end;
    gap: var(--sp-3);
    padding-top: var(--sp-3);
    border-top: var(--bw);
}
.sources__remove {
    min-height: var(--hit);
    padding: 0;
    border: 0;
    background: transparent;
    font: inherit;
    cursor: pointer;
}
.actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-4);
}
@media (max-width: 600px) {
    .sources__row {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
