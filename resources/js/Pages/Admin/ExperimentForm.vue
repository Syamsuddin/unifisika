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
    experiment: { type: Object, default: null },
    theoryOptions: { type: Array, default: () => [] },
    sourceOptions: { type: Array, default: () => [] },
});

const { t } = useI18n();
const PILLARS = ['gr', 'qm', 'shared'];
const OUTCOMES = ['tests', 'refutes', 'motivates', 'enabled_by'];
const REVIEW = ['unverified', 'sourced', 'verified'];
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

const editing = computed(() => props.experiment !== null);
const tr = (value) => ({ id: value?.id ?? '', en: value?.en ?? '' });
const e = props.experiment ?? {};

const form = useForm({
    slug: e.slug ?? '',
    name: tr(e.name),
    summary: tr(e.summary),
    result: tr(e.result),
    precision: e.precision ?? '',
    year_label: e.year_label ?? '',
    year_sort: e.year_sort ?? '',
    pillar: e.pillar ?? '',
    map_col: e.map_col ?? '',
    map_row: e.map_row ?? '',
    review_status: e.claim?.review_status ?? 'unverified',
    source_id: e.claim?.source_id ?? '',
    theories: (e.theories ?? []).map((l) => ({ theory_id: l.theory_id, outcome: l.outcome, label: tr(l.label) })),
});

const options = computed(() => ({
    pillars: [{ value: '', label: t('admin.form.none') }, ...PILLARS.map((v) => ({ value: v, label: t(`theory.pillar.${v}`) }))],
    outcomes: OUTCOMES.map((v) => ({ value: v, label: t(`outcome.${v}`) })),
    theories: [
        { value: '', label: t('admin.form.choose') },
        ...props.theoryOptions.map((o) => ({
            value: o.value,
            label: o.deleted ? `${o.label} ${t('admin.experiment.theory_deleted')}` : o.label,
        })),
    ],
    review: REVIEW.map((v) => ({ value: v, label: t(`review.${v}`) })),
    sources: [{ value: '', label: t('admin.form.none') }, ...props.sourceOptions],
}));
const err = (key) => form.errors[key] ?? '';

function submit() {
    const opts = { preserveScroll: true };
    if (editing.value) {
        form.put(`/admin/eksperimen/${e.id}`, opts);
    } else {
        form.post('/admin/eksperimen', opts);
    }
}
</script>

<template>
    <Head :title="editing ? t('admin.experiment.edit_title') : t('admin.experiment.new')" />
    <AppShell>
        <header class="page-head">
            <div>
                <Link href="/admin/eksperimen" class="page-head__back">{{ t('admin.experiment.back') }}</Link>
                <h1>{{ editing ? t('admin.experiment.edit_title') : t('admin.experiment.new') }}</h1>
            </div>
            <Badge v-if="editing" :tone="REVIEW_TONE[form.review_status]">{{ t(`review.${form.review_status}`) }}</Badge>
        </header>

        <form class="panel" novalidate @submit.prevent="submit">
            <div class="grid">
                <FormField v-model="form.slug" :label="t('admin.form.slug')" required :error="err('slug')" />
                <FormField
                    v-model="form.pillar"
                    as="select"
                    :label="t('filter.pillar')"
                    :options="options.pillars"
                    :error="err('pillar')"
                />
                <FormField v-model="form.year_label" :label="t('theory.field.year_label')" :error="err('year_label')" />
                <FormField
                    v-model="form.year_sort"
                    type="number"
                    :label="t('admin.theory.year_sort')"
                    :hint="t('admin.theory.year_sort_hint')"
                    :error="err('year_sort')"
                />
                <FormField v-model="form.precision" :label="t('admin.experiment.precision')" :error="err('precision')" />
                <FormField v-model="form.map_col" type="number" :label="t('admin.theory.map_col')" :error="err('map_col')" />
                <FormField v-model="form.map_row" type="number" :label="t('admin.theory.map_row')" :error="err('map_row')" />
            </div>
            <FormField
                v-for="field in ['name', 'summary', 'result']"
                :key="field"
                v-model="form[field]"
                bilingual
                :as="field === 'name' ? 'input' : 'textarea'"
                :label="t(`admin.experiment.${field}`)"
                :required="field === 'name'"
                :error="err(`${field}.id`) || err(field)"
                :error-en="err(`${field}.en`)"
            />

            <!-- Tautan experiment_theory: tak punya rute sendiri (docs/08), disimpan bersama eksperimen. -->
            <section class="stack" aria-labelledby="experiment-theories">
                <h2 id="experiment-theories" class="section-title">{{ t('admin.experiment.theories') }}</h2>
                <p v-if="err('theories')" class="form-error" role="alert">{{ err('theories') }}</p>
                <StateBlock v-if="theoryOptions.length === 0" kind="empty" :message="t('admin.experiment.no_theories')" />
                <template v-else>
                    <StateBlock v-if="form.theories.length === 0" kind="empty" :message="t('admin.experiment.theories_empty')" />
                    <fieldset v-for="(row, i) in form.theories" :key="i" class="row-card">
                        <legend class="visually-hidden">{{ t('admin.experiment.theory') }} {{ i + 1 }}</legend>
                        <div class="grid">
                            <FormField
                                v-model="row.theory_id"
                                as="select"
                                :label="t('admin.experiment.theory')"
                                :options="options.theories"
                                required
                                :error="err(`theories.${i}.theory_id`)"
                            />
                            <FormField
                                v-model="row.outcome"
                                as="select"
                                :label="t('admin.experiment.outcome')"
                                :options="options.outcomes"
                                required
                                :error="err(`theories.${i}.outcome`)"
                            />
                        </div>
                        <FormField
                            v-model="row.label"
                            bilingual
                            :label="t('admin.experiment.label')"
                            :error="err(`theories.${i}.label.id`)"
                            :error-en="err(`theories.${i}.label.en`)"
                        />
                        <div>
                            <Button variant="danger" @click="form.theories.splice(i, 1)">{{ t('admin.form.remove_row') }}</Button>
                        </div>
                    </fieldset>
                    <div>
                        <Button variant="secondary" @click="form.theories.push({ theory_id: '', outcome: 'tests', label: tr(null) })">
                            {{ t('admin.experiment.add_theory') }}
                        </Button>
                    </div>
                </template>
            </section>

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
