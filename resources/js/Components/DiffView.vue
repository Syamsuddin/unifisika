<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import Badge from './Badge.vue';

// Banding before/after usulan (docs/26 inventaris DiffView). Perubahan ditandai teks "Berubah", bukan
// hanya warna; teks dwibahasa ditampilkan per bahasa.
const props = defineProps({
    rows: { type: Array, required: true }, // [{ field, before, after, changed }]
    isNew: { type: Boolean, default: false },
    branches: { type: Object, default: () => ({}) },
    kind: { type: String, default: 'theory' }, // jenis subjek usulan (F-16): theory, experiment, open_problem, variable, relation, tautan pivot, regime
});

const { t } = useI18n();

const LABEL = {
    slug: 'admin.form.slug',
    branch: 'filter.branch',
    category: 'admin.theory.category',
    pillar: 'filter.pillar',
    evidence_status: 'filter.evidence',
    is_candidate: 'admin.theory.is_candidate',
    is_framework_root: 'admin.theory.is_framework_root',
    map_col: 'admin.theory.map_col',
    map_row: 'admin.theory.map_row',
    equation_text: 'theory.field.equations',
    sort_order: 'admin.form.sort_order',
};
// Label kolom yang maknanya bergantung pada jenis subjek.
const KIND_LABEL = {
    experiment: { summary: 'admin.experiment.summary', result: 'admin.experiment.result', precision: 'admin.experiment.precision' },
    open_problem: { description: 'admin.problem.description', severity: 'admin.problem.severity', status: 'admin.problem.status' },
    variable: {
        symbol: 'admin.variable.symbol',
        unit: 'admin.variable.unit',
        dimension: 'admin.variable.dimension',
        value: 'admin.variable.value',
        kind: 'admin.variable.kind',
        is_generic: 'admin.variable.is_generic',
        evolution: 'admin.variable.evolution',
    },
    relation: {
        from: 'import.field.from',
        to: 'admin.relation.target',
        type: 'admin.relation.type',
        basis: 'admin.relation.basis',
        label: 'admin.relation.label',
    },
    experiment_theory: {
        experiment: 'import.field.experiment',
        theory: 'admin.experiment.theory',
        outcome: 'admin.experiment.outcome',
        label: 'admin.experiment.label',
    },
    problem_theory: {
        problem: 'import.field.problem',
        theory: 'admin.problem.theory',
        role: 'admin.problem.role',
        label: 'admin.problem.label',
    },
    theory_person: {
        theory: 'admin.experiment.theory',
        person: 'admin.theory.person',
        role: 'admin.theory.person_role',
        sort_order: 'admin.form.sort_order',
    },
    theory_variable: {
        node: 'admin.experiment.theory',
        node_kind: 'import.field.node_kind',
        variable: 'import.field.variable',
        note: 'import.field.note',
    },
    person: {
        name: 'admin.person.name',
        full_name: 'admin.person.full_name',
        born_year: 'admin.person.born_year',
        died_year: 'admin.person.died_year',
        birth_date: 'admin.person.birth_date',
        death_date: 'admin.person.death_date',
        birth_place: 'admin.person.birth_place',
        country: 'admin.person.country',
        bio: 'admin.person.bio',
        fields: 'admin.person.fields',
        contributions: 'admin.person.contributions',
        affiliations: 'admin.person.affiliations',
        education: 'admin.person.education',
        doctoral_advisors: 'admin.person.doctoral_advisors',
        awards: 'admin.person.awards',
        website_url: 'admin.person.website_url',
        wikidata_qid: 'admin.person.wikidata_qid',
    },
    regime: {
        theory: 'admin.experiment.theory',
        axis: 'admin.theory.axis',
        min_exp: 'admin.theory.min_exp',
        max_exp: 'admin.theory.max_exp',
        tested: 'admin.theory.tested',
        fuzzy: 'admin.theory.fuzzy',
        note: 'admin.theory.regime_note',
    },
};
const ENUM = {
    category: 'theory.category',
    pillar: 'theory.pillar',
    evidence_status: 'theory.evidence',
    type: 'relation',
    basis: 'basis',
    outcome: 'outcome',
    role: 'problem_role',
    severity: 'home.severity',
    kind: 'admin.variable.kinds',
    node_kind: 'import.kind',
    axis: 'admin.axis',
};
// `status` hanya enum pada masalah terbuka; `role` tautan tokoh memakai peran tokoh, bukan peran masalah.
const KIND_ENUM = { open_problem: { status: 'home.problem_status' }, theory_person: { role: 'admin.person_role' } };

const changedCount = computed(() => props.rows.filter((r) => r.changed).length);

function label(field) {
    return t(KIND_LABEL[props.kind]?.[field] ?? LABEL[field] ?? `theory.field.${field}`);
}

function isTranslation(value) {
    return value !== null && typeof value === 'object' && 'id' in value;
}

function display(field, value) {
    if (value === null || value === undefined || value === '') {
        return '—';
    }
    if (typeof value === 'boolean') {
        return value ? t('review_queue.yes') : t('review_queue.no');
    }
    // Daftar teks tokoh (institusi, penghargaan, ...): satu butir dipisah titik koma.
    if (Array.isArray(value)) {
        return value.length ? value.join('; ') : '—';
    }
    if (field === 'branch') {
        return props.branches[value] ?? value;
    }
    const prefix = KIND_ENUM[props.kind]?.[field] ?? ENUM[field];
    if (prefix) {
        return t(`${prefix}.${value}`);
    }
    return String(value);
}
</script>

<template>
    <section class="diff" :aria-label="t('review_queue.diff_title')">
        <p class="diff__summary">
            {{
                isNew
                    ? t(kind === 'theory' ? 'review_queue.diff_new' : 'review_queue.diff_new_generic', { n: rows.length })
                    : t('review_queue.diff_changed', { n: changedCount, total: rows.length })
            }}
        </p>
        <div class="diff__head" aria-hidden="true">
            <span>{{ t('review_queue.field') }}</span>
            <span>{{ t('review_queue.before') }}</span>
            <span>{{ t('review_queue.after') }}</span>
        </div>
        <dl class="diff__list">
            <div v-for="row in rows" :key="row.field" class="diff__row" :class="{ 'diff__row--same': !row.changed }">
                <dt class="diff__field">
                    {{ label(row.field) }}
                    <Badge v-if="row.changed && !isNew" tone="info">{{ t('review_queue.changed') }}</Badge>
                </dt>
                <dd class="diff__cell">
                    <span class="diff__cell-label">{{ t('review_queue.before') }}</span>
                    <template v-if="isTranslation(row.before)">
                        <span class="diff__lang">ID</span> {{ display(row.field, row.before.id) }}
                        <br />
                        <span class="diff__lang">EN</span> {{ display(row.field, row.before.en) }}
                    </template>
                    <template v-else>{{ display(row.field, row.before) }}</template>
                </dd>
                <dd class="diff__cell diff__cell--after">
                    <span class="diff__cell-label">{{ t('review_queue.after') }}</span>
                    <template v-if="isTranslation(row.after)">
                        <span class="diff__lang">ID</span> {{ display(row.field, row.after.id) }}
                        <br />
                        <span class="diff__lang">EN</span> {{ display(row.field, row.after.en) }}
                    </template>
                    <template v-else>{{ display(row.field, row.after) }}</template>
                </dd>
            </div>
        </dl>
    </section>
</template>

<style scoped>
.diff {
    display: grid;
    gap: var(--sp-2);
}
.diff__summary {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
}
.diff__head,
.diff__row {
    display: grid;
    grid-template-columns: calc(var(--node-w) * 0.9) minmax(0, 1fr) minmax(0, 1fr);
    gap: var(--sp-3);
}
.diff__head {
    color: var(--mut);
    font-size: var(--fs-1);
    font-weight: var(--fw-semibold);
}
.diff__list {
    margin: 0;
}
/* Daftar bergaris atas tanpa kotak (docs/26 §Gaya Jenkins). */
.diff__row {
    padding: var(--sp-3) 0;
    border-top: var(--bw);
}
.diff__row--same {
    color: var(--mut);
}
.diff__field {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    gap: var(--sp-2);
    font-size: var(--fs-1);
    font-weight: var(--fw-semibold);
}
.diff__cell {
    margin: 0;
    font-size: var(--fs-2);
    overflow-wrap: anywhere;
}
.diff__row:not(.diff__row--same) .diff__cell--after {
    font-weight: var(--fw-medium);
}
.diff__cell-label {
    display: none;
    color: var(--mut);
    font-size: var(--fs-1);
}
.diff__lang {
    color: var(--mut);
    font-size: var(--fs-1);
    font-weight: var(--fw-semibold);
}
@media (max-width: 600px) {
    .diff__head {
        display: none;
    }
    .diff__row {
        grid-template-columns: minmax(0, 1fr);
        gap: var(--sp-1);
    }
    .diff__cell-label {
        display: block;
    }
}
</style>
