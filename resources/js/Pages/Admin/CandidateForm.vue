<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import Button from '../../Components/Button.vue';
import FormField from '../../Components/FormField.vue';
import StateBlock from '../../Components/StateBlock.vue';

// Admin kandidat: form skor (docs/08 F-13; docs/26 pola formulir). Satu baris per syarat S01–S13; hanya
// syarat bercentang yang dikirim (yang lain = tidak diketahui). Tiap baris membawa tingkat bukti, sumber,
// dan status tinjauan sendiri; aturan docs/07 #1, #2, #8 juga ditegakkan server.
const props = defineProps({
    theory: { type: Object, default: null },
    scores: { type: Array, default: () => [] },
    preset: { type: Number, default: null },
    theoryOptions: { type: Array, default: () => [] },
    criteria: { type: Array, default: () => [] },
    sourceOptions: { type: Array, default: () => [] },
});

const { t } = useI18n();
const BASES = ['author_claim', 'independent', 'experimental'];
const REVIEW = ['unverified', 'sourced', 'verified'];

const editing = computed(() => props.theory !== null);
const tr = (value) => ({ id: value?.id ?? '', en: value?.en ?? '' });
const byCriterion = Object.fromEntries(props.scores.map((s) => [s.criterion_id, s]));

const form = useForm({
    theory_id: props.preset ?? '',
    rows: Object.fromEntries(
        props.criteria.map((c) => {
            const s = byCriterion[c.id];
            return [
                c.id,
                {
                    recorded: Boolean(s),
                    achievement: s?.achievement ?? 1,
                    basis: s?.basis ?? 'author_claim',
                    source_id: s?.source_id ?? '',
                    review_status: s?.review_status ?? 'unverified',
                    note: tr(s?.note),
                },
            ];
        }),
    ),
});

const layers = computed(() =>
    [2, 3].map((layer) => ({ layer, criteria: props.criteria.filter((c) => c.layer === layer) })).filter((g) => g.criteria.length),
);
// Urutan kiriman = urutan syarat bercentang; galat server `scores.{i}.*` dipetakan balik lewat indeks ini.
const sentIndex = computed(() => {
    const index = {};
    props.criteria.filter((c) => form.rows[c.id].recorded).forEach((c, i) => (index[c.id] = i));
    return index;
});
const options = computed(() => ({
    theories: [{ value: '', label: t('admin.form.choose') }, ...props.theoryOptions.map((o) => ({ value: o.value, label: o.label }))],
    achieved: [0, 1].map((v) => ({ value: v, label: t(`admin.candidate.achieved.${v}`) })),
    bases: BASES.map((v) => ({ value: v, label: t(`basis.${v}`) })),
    review: REVIEW.map((v) => ({ value: v, label: t(`review.${v}`) })),
    sources: [{ value: '', label: t('admin.form.none') }, ...props.sourceOptions],
}));
const err = (key) => form.errors[key] ?? '';
const rowErr = (criterionId, field) => (criterionId in sentIndex.value ? err(`scores.${sentIndex.value[criterionId]}.${field}`) : '');

function submit() {
    const payload = (data) => ({
        ...(editing.value ? {} : { theory_id: data.theory_id }),
        scores: props.criteria
            .filter((c) => data.rows[c.id].recorded)
            .map((c) => {
                const row = data.rows[c.id];
                return {
                    criterion_id: c.id,
                    achievement: row.achievement,
                    basis: row.basis,
                    source_id: row.source_id === '' ? null : row.source_id,
                    review_status: row.review_status,
                    note: row.note,
                };
            }),
    });
    const opts = { preserveScroll: true };
    if (editing.value) {
        form.transform(payload).put(`/admin/kandidat/${props.theory.id}`, opts);
    } else {
        form.transform(payload).post('/admin/kandidat', opts);
    }
}
</script>

<template>
    <Head :title="editing ? t('admin.candidate.edit_title') : t('admin.candidate.new')" />
    <AppShell>
        <header class="page-head">
            <div>
                <Link href="/admin/kandidat" class="page-head__back">{{ t('admin.candidate.back') }}</Link>
                <h1>{{ editing ? t('admin.candidate.edit_title') : t('admin.candidate.new') }}</h1>
            </div>
        </header>

        <StateBlock v-if="!criteria.length" kind="empty" :message="t('admin.candidate.criteria_none')" />
        <StateBlock v-else-if="!editing && !theoryOptions.length" kind="empty" :message="t('admin.candidate.no_theories')" />
        <form v-else class="panel" novalidate @submit.prevent="submit">
            <div v-if="editing" class="stack">
                <h2 class="section-title">{{ theory.name }}</h2>
                <div class="row-card__head">
                    <Badge :tone="theory.is_candidate ? 'info' : 'warn'">
                        {{ theory.is_candidate ? t('candidate.candidate_badge') : t('candidate.not_candidate') }}
                    </Badge>
                    <Link :href="`/admin/teori/${theory.id}/ubah`">{{ t('admin.candidate.edit_theory') }}</Link>
                    <Link :href="`/kandidat/${theory.slug}`">{{ t('candidate.detail_link') }}</Link>
                </div>
                <p v-if="!theory.is_candidate" class="muted">{{ t('admin.candidate.not_candidate_hint') }}</p>
            </div>
            <div v-else class="grid">
                <FormField
                    v-model="form.theory_id"
                    as="select"
                    :label="t('admin.candidate.theory')"
                    :options="options.theories"
                    required
                    :error="err('theory_id')"
                />
            </div>

            <section class="stack" aria-labelledby="candidate-scores">
                <h2 id="candidate-scores" class="section-title">{{ t('admin.candidate.scores') }}</h2>
                <p class="muted">{{ t('admin.candidate.scores_hint') }}</p>
                <p class="muted">{{ t('admin.candidate.reproduction_hint') }}</p>
                <p v-if="err('scores')" class="form-error" role="alert">{{ err('scores') }}</p>

                <div v-for="group in layers" :key="group.layer" class="stack">
                    <h3 class="layer-title">{{ t(`candidate.layer.${group.layer}`) }}</h3>
                    <fieldset
                        v-for="criterion in group.criteria"
                        :key="criterion.id"
                        class="row-card"
                        :class="{ 'row-card--off': !form.rows[criterion.id].recorded }"
                    >
                        <legend class="visually-hidden">{{ criterion.code }} {{ criterion.name }}</legend>
                        <div class="row-card__head">
                            <span class="code">{{ criterion.code }}</span>
                            <span>{{ criterion.name }}</span>
                        </div>
                        <FormField v-model="form.rows[criterion.id].recorded" as="checkbox" :label="t('admin.candidate.recorded')" />
                        <template v-if="form.rows[criterion.id].recorded">
                            <div class="grid">
                                <FormField
                                    v-if="criterion.scale === 'fraction'"
                                    v-model="form.rows[criterion.id].achievement"
                                    type="number"
                                    step="0.01"
                                    :label="t('admin.candidate.achievement')"
                                    :hint="t('admin.candidate.achievement_hint')"
                                    required
                                    :error="rowErr(criterion.id, 'achievement')"
                                />
                                <FormField
                                    v-else
                                    v-model="form.rows[criterion.id].achievement"
                                    as="select"
                                    :label="t('admin.candidate.achievement')"
                                    :options="options.achieved"
                                    required
                                    :error="rowErr(criterion.id, 'achievement')"
                                />
                                <FormField
                                    v-model="form.rows[criterion.id].basis"
                                    as="select"
                                    :label="t('admin.candidate.basis')"
                                    :options="options.bases"
                                    required
                                    :error="rowErr(criterion.id, 'basis')"
                                />
                                <FormField
                                    v-model="form.rows[criterion.id].source_id"
                                    as="select"
                                    :label="t('admin.form.source')"
                                    :options="options.sources"
                                    :error="rowErr(criterion.id, 'source_id')"
                                />
                                <FormField
                                    v-model="form.rows[criterion.id].review_status"
                                    as="select"
                                    :label="t('admin.theory.review_status')"
                                    :options="options.review"
                                    required
                                    :error="rowErr(criterion.id, 'review_status')"
                                />
                            </div>
                            <FormField
                                v-model="form.rows[criterion.id].note"
                                bilingual
                                :label="t('admin.candidate.note')"
                                :error="rowErr(criterion.id, 'note.id')"
                                :error-en="rowErr(criterion.id, 'note.en')"
                            />
                        </template>
                    </fieldset>
                </div>
            </section>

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
.layer-title {
    color: var(--mut);
    font-size: var(--fs-2);
}
.row-card__head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
.code {
    color: var(--mut);
    font-size: var(--fs-1);
    font-weight: var(--fw-semibold);
}
.row-card--off {
    background: var(--grid);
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
