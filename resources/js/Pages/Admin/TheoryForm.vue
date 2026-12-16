<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import Button from '../../Components/Button.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import FormField from '../../Components/FormField.vue';
import Formula from '../../Components/Formula.vue';
import StateBlock from '../../Components/StateBlock.vue';
import TheoryFigure from '../../Components/TheoryFigure.vue';

const props = defineProps({
    theory: { type: Object, default: null },
    relations: { type: Array, default: () => [] },
    branches: { type: Array, default: () => [] },
    theoryOptions: { type: Array, default: () => [] },
    variableOptions: { type: Array, default: () => [] },
    personOptions: { type: Array, default: () => [] },
    sourceOptions: { type: Array, default: () => [] },
    mediaOptions: { type: Array, default: () => [] },
});

const { t } = useI18n();
const CATEGORIES = ['math', 'classical', 'old_quantum', 'core', 'extension'];
const PILLARS = ['gr', 'qm', 'shared'];
const EVIDENCE = ['established', 'partial', 'speculative', 'refuted'];
const REVIEW = ['unverified', 'sourced', 'verified'];
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };
const RELATION_TYPES = ['inherits', 'math_prerequisite', 'challenges', 'limit_of', 'unifies', 'conflicts_with'];
const BASES = ['author_claim', 'independent', 'experimental'];
const AXES = ['length_m', 'energy_ev', 'speed_c', 'gravity_phi'];
const PERSON_ROLES = ['founder', 'contributor', 'tester', 'critic'];
const TABS = ['content', 'relations', 'variables', 'equations', 'regimes', 'people'];

const editing = computed(() => props.theory !== null);
const tr = (value) => ({ id: value?.id ?? '', en: value?.en ?? '' });
const th = props.theory ?? {};

const form = useForm({
    branch_id: th.branch_id ?? '',
    slug: th.slug ?? '',
    name: tr(th.name),
    summary: tr(th.summary),
    problem: tr(th.problem),
    idea: tr(th.idea),
    postulates: tr(th.postulates),
    gap: tr(th.gap),
    year_label: th.year_label ?? '',
    year_sort: th.year_sort ?? '',
    category: th.category ?? '',
    pillar: th.pillar ?? '',
    evidence_status: th.evidence_status ?? 'established',
    is_candidate: th.is_candidate ?? false,
    is_framework_root: th.is_framework_root ?? false,
    map_col: th.map_col ?? '',
    map_row: th.map_row ?? '',
    image_media_id: th.image_media_id ?? '',
    review_status: th.claim?.review_status ?? 'unverified',
    source_id: th.claim?.source_id ?? '',
    variables: (th.variables ?? []).map((v) => ({ variable_id: v.variable_id, note: tr(v.note), sort_order: v.sort_order })),
    equations: (th.equations ?? []).map((e) => ({ name: tr(e.name), latex: e.latex, note: tr(e.note), sort_order: e.sort_order })),
    // Tiap rezim membawa status tinjauan dan sumbernya sendiri (klaim `regime`, docs/07).
    regimes: (th.regimes ?? []).map(({ claim, ...r }) => ({
        ...r,
        note: tr(r.note),
        review_status: claim?.review_status ?? 'unverified',
        source_id: claim?.source_id ?? '',
    })),
    people: (th.people ?? []).map((p) => ({ person_id: p.person_id, role: p.role, sort_order: p.sort_order })),
});

const tab = ref('content');
const pick = (label) => [{ value: '', label }];
const options = computed(() => ({
    branches: [...pick(t('admin.form.choose')), ...props.branches],
    categories: [...pick(t('admin.form.choose')), ...CATEGORIES.map((v) => ({ value: v, label: t(`theory.category.${v}`) }))],
    pillars: [...pick(t('admin.form.none')), ...PILLARS.map((v) => ({ value: v, label: t(`theory.pillar.${v}`) }))],
    evidence: EVIDENCE.map((v) => ({ value: v, label: t(`theory.evidence.${v}`) })),
    review: REVIEW.map((v) => ({ value: v, label: t(`review.${v}`) })),
    sources: [...pick(t('admin.form.none')), ...props.sourceOptions],
    variables: [...pick(t('admin.form.choose')), ...props.variableOptions],
    people: [...pick(t('admin.form.choose')), ...props.personOptions],
    personRoles: PERSON_ROLES.map((v) => ({ value: v, label: t(`admin.person_role.${v}`) })),
    axes: AXES.map((v) => ({ value: v, label: t(`admin.axis.${v}`) })),
    relationTypes: RELATION_TYPES.map((v) => ({ value: v, label: t(`relation.${v}`) })),
    bases: [...pick(t('admin.form.none')), ...BASES.map((v) => ({ value: v, label: t(`basis.${v}`) }))],
    targets: [...pick(t('admin.form.choose')), ...props.theoryOptions.filter((o) => o.value !== th.id)],
    media: [...pick(t('admin.theory.image_none')), ...props.mediaOptions.map(({ value, label }) => ({ value, label }))],
}));
const image = computed(() => props.mediaOptions.find((m) => m.value === form.image_media_id)?.photo ?? null);

// Tab yang memuat galat diberi tanda teks agar admin tahu ke mana harus pindah.
const TAB_PREFIX = { variables: 'variables.', equations: 'equations.', regimes: 'regimes.', people: 'people.' };
function tabHasError(name) {
    const keys = Object.keys(form.errors);
    if (name === 'content') {
        return keys.some((k) => !Object.values(TAB_PREFIX).some((p) => k.startsWith(p)));
    }
    return TAB_PREFIX[name] ? keys.some((k) => k.startsWith(TAB_PREFIX[name])) : false;
}
const err = (key) => form.errors[key] ?? '';

function addRow(list, row) {
    form[list].push(row);
}
function removeRow(list, index) {
    form[list].splice(index, 1);
}

function submit() {
    const opts = { preserveScroll: true };
    if (editing.value) {
        form.put(`/admin/teori/${th.id}`, opts);
    } else {
        form.post('/admin/teori', opts);
    }
}

// Tab relasi: rute sendiri (docs/08), hanya setelah teori tersimpan.
const relForm = useForm({ to_theory_id: '', type: 'inherits', basis: '', label: tr(null), review_status: 'unverified', source_id: '' });
function addRelation() {
    relForm.post(`/admin/teori/${th.id}/relasi`, { preserveScroll: true, onSuccess: () => relForm.reset() });
}
const relTarget = ref(null);
const relDeleting = ref(false);
function deleteRelation() {
    relDeleting.value = true;
    router.delete(`/admin/relasi/${relTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            relDeleting.value = false;
            relTarget.value = null;
        },
    });
}
</script>

<template>
    <Head :title="editing ? t('admin.theory.edit_title') : t('admin.theory.new')" />
    <AppShell>
        <header class="page-head">
            <div>
                <Link href="/admin/teori" class="page-head__back">{{ t('admin.theory.back') }}</Link>
                <h1>{{ editing ? t('admin.theory.edit_title') : t('admin.theory.new') }}</h1>
            </div>
            <Badge v-if="editing" :tone="REVIEW_TONE[form.review_status]">{{ t(`review.${form.review_status}`) }}</Badge>
        </header>

        <StateBlock v-if="branches.length === 0" kind="empty" :message="t('admin.theory.no_branches')" />
        <template v-else>
            <div class="tabs" role="tablist" :aria-label="t('admin.theory.tabs')">
                <button
                    v-for="name in TABS"
                    :id="`tab-${name}`"
                    :key="name"
                    type="button"
                    role="tab"
                    class="tabs__tab"
                    :aria-selected="tab === name"
                    :aria-controls="`panel-${name}`"
                    @click="tab = name"
                >
                    {{ t(`admin.theory.tab.${name}`) }}
                    <span v-if="tabHasError(name)" class="tabs__error">{{ t('admin.form.has_error') }}</span>
                </button>
            </div>

            <!-- Tab relasi berdiri sendiri: punya form dan rute tulis sendiri. -->
            <section v-if="tab === 'relations'" id="panel-relations" role="tabpanel" aria-labelledby="tab-relations" class="panel">
                <StateBlock v-if="!editing" kind="empty" :message="t('admin.relation.save_first')" />
                <template v-else>
                    <StateBlock v-if="relations.length === 0" kind="empty" :message="t('admin.relation.empty')" />
                    <ul v-else class="rows">
                        <li v-for="r in relations" :key="r.id" class="rows__item">
                            <span>
                                <strong>{{ t(`relation.${r.type}`) }}</strong> → {{ r.to.name }}
                                <span v-if="r.to.deleted" class="muted">({{ t('admin.relation.target_deleted') }})</span>
                                <span v-if="r.basis" class="muted">· {{ t(`basis.${r.basis}`) }}</span>
                                <span v-if="r.label?.id" class="muted">· {{ r.label.id }}</span>
                            </span>
                            <span class="rows__end">
                                <Badge :tone="REVIEW_TONE[r.review_status]">{{ t(`review.${r.review_status}`) }}</Badge>
                                <Button variant="danger" @click="relTarget = r">{{ t('action.delete') }}</Button>
                            </span>
                        </li>
                    </ul>
                    <form class="subform" novalidate @submit.prevent="addRelation">
                        <h2 class="subform__title">{{ t('admin.relation.add') }}</h2>
                        <div class="grid">
                            <FormField
                                v-model="relForm.to_theory_id"
                                as="select"
                                :label="t('admin.relation.target')"
                                :options="options.targets"
                                required
                                :error="relForm.errors.to_theory_id"
                            />
                            <FormField
                                v-model="relForm.type"
                                as="select"
                                :label="t('admin.relation.type')"
                                :options="options.relationTypes"
                                required
                                :error="relForm.errors.type"
                            />
                            <FormField
                                v-if="relForm.type === 'limit_of'"
                                v-model="relForm.basis"
                                as="select"
                                :label="t('admin.relation.basis')"
                                :options="options.bases"
                                :error="relForm.errors.basis"
                            />
                            <FormField
                                v-model="relForm.review_status"
                                as="select"
                                :label="t('admin.theory.review_status')"
                                :options="options.review"
                                required
                                :error="relForm.errors.review_status"
                            />
                            <FormField
                                v-model="relForm.source_id"
                                as="select"
                                :label="t('admin.form.source')"
                                :options="options.sources"
                                :error="relForm.errors.source_id"
                            />
                        </div>
                        <FormField
                            v-model="relForm.label"
                            bilingual
                            :label="t('admin.relation.label')"
                            :error="relForm.errors['label.id']"
                            :error-en="relForm.errors['label.en']"
                        />
                        <div>
                            <Button type="submit" :busy="relForm.processing">{{ t('admin.relation.add') }}</Button>
                        </div>
                    </form>
                </template>
            </section>

            <form v-else class="panel" novalidate @submit.prevent="submit">
                <section v-show="tab === 'content'" id="panel-content" role="tabpanel" aria-labelledby="tab-content" class="stack">
                    <div class="grid">
                        <FormField v-model="form.slug" :label="t('admin.form.slug')" required :error="err('slug')" />
                        <FormField
                            v-model="form.branch_id"
                            as="select"
                            :label="t('filter.branch')"
                            :options="options.branches"
                            required
                            :error="err('branch_id')"
                        />
                        <FormField
                            v-model="form.category"
                            as="select"
                            :label="t('admin.theory.category')"
                            :options="options.categories"
                            required
                            :error="err('category')"
                        />
                        <FormField
                            v-model="form.pillar"
                            as="select"
                            :label="t('filter.pillar')"
                            :options="options.pillars"
                            :error="err('pillar')"
                        />
                        <FormField
                            v-model="form.evidence_status"
                            as="select"
                            :label="t('filter.evidence')"
                            :options="options.evidence"
                            required
                            :error="err('evidence_status')"
                        />
                        <FormField v-model="form.year_label" :label="t('theory.field.year_label')" :error="err('year_label')" />
                        <FormField
                            v-model="form.year_sort"
                            type="number"
                            :label="t('admin.theory.year_sort')"
                            :hint="t('admin.theory.year_sort_hint')"
                            :error="err('year_sort')"
                        />
                        <FormField v-model="form.map_col" type="number" :label="t('admin.theory.map_col')" :error="err('map_col')" />
                        <FormField v-model="form.map_row" type="number" :label="t('admin.theory.map_row')" :error="err('map_row')" />
                    </div>
                    <div class="checks">
                        <FormField v-model="form.is_candidate" as="checkbox" :label="t('admin.theory.is_candidate')" />
                        <FormField v-model="form.is_framework_root" as="checkbox" :label="t('admin.theory.is_framework_root')" />
                    </div>
                    <div class="grid">
                        <FormField
                            v-model="form.image_media_id"
                            as="select"
                            :label="t('admin.theory.image')"
                            :options="options.media"
                            :hint="t('admin.theory.image_note')"
                            :error="err('image_media_id')"
                        />
                        <TheoryFigure v-if="image" :name="form.name.id || form.slug || '?'" :image="image" size="sm" />
                    </div>
                    <FormField
                        v-for="field in ['name', 'summary', 'problem', 'idea', 'postulates', 'gap']"
                        :key="field"
                        v-model="form[field]"
                        bilingual
                        :as="field === 'name' ? 'input' : 'textarea'"
                        :label="t(`theory.field.${field}`)"
                        :required="field === 'name' || field === 'summary'"
                        :error="err(`${field}.id`) || err(field)"
                        :error-en="err(`${field}.en`)"
                    />
                </section>

                <section v-show="tab === 'variables'" id="panel-variables" role="tabpanel" aria-labelledby="tab-variables" class="stack">
                    <StateBlock v-if="form.variables.length === 0" kind="empty" :message="t('admin.theory.variables_empty')" />
                    <fieldset v-for="(row, i) in form.variables" :key="i" class="row-card">
                        <legend class="visually-hidden">{{ t('admin.theory.tab.variables') }} {{ i + 1 }}</legend>
                        <div class="grid">
                            <FormField
                                v-model="row.variable_id"
                                as="select"
                                :label="t('admin.theory.variable')"
                                :options="options.variables"
                                required
                                :error="err(`variables.${i}.variable_id`)"
                            />
                            <FormField
                                v-model="row.sort_order"
                                type="number"
                                :label="t('admin.form.sort_order')"
                                :error="err(`variables.${i}.sort_order`)"
                            />
                        </div>
                        <FormField
                            v-model="row.note"
                            bilingual
                            :label="t('admin.theory.variable_note')"
                            :error="err(`variables.${i}.note.id`)"
                        />
                        <div>
                            <Button variant="danger" @click="removeRow('variables', i)">{{ t('admin.form.remove_row') }}</Button>
                        </div>
                    </fieldset>
                    <div>
                        <Button
                            variant="secondary"
                            @click="addRow('variables', { variable_id: '', note: tr(null), sort_order: form.variables.length })"
                        >
                            {{ t('admin.theory.add_variable') }}
                        </Button>
                    </div>
                </section>

                <section v-show="tab === 'equations'" id="panel-equations" role="tabpanel" aria-labelledby="tab-equations" class="stack">
                    <StateBlock v-if="form.equations.length === 0" kind="empty" :message="t('theory.card.equations_empty')" />
                    <fieldset v-for="(row, i) in form.equations" :key="i" class="row-card">
                        <legend class="visually-hidden">{{ t('admin.theory.tab.equations') }} {{ i + 1 }}</legend>
                        <FormField
                            v-model="row.latex"
                            as="textarea"
                            :label="t('admin.theory.latex')"
                            required
                            :error="err(`equations.${i}.latex`)"
                        />
                        <Formula v-if="row.latex" :latex="row.latex" />
                        <FormField
                            v-model="row.name"
                            bilingual
                            :label="t('admin.theory.equation_name')"
                            :error="err(`equations.${i}.name.id`)"
                        />
                        <FormField
                            v-model="row.note"
                            bilingual
                            :label="t('admin.theory.equation_note')"
                            :error="err(`equations.${i}.note.id`)"
                        />
                        <FormField
                            v-model="row.sort_order"
                            type="number"
                            :label="t('admin.form.sort_order')"
                            :error="err(`equations.${i}.sort_order`)"
                        />
                        <div>
                            <Button variant="danger" @click="removeRow('equations', i)">{{ t('admin.form.remove_row') }}</Button>
                        </div>
                    </fieldset>
                    <div>
                        <Button
                            variant="secondary"
                            @click="addRow('equations', { name: tr(null), latex: '', note: tr(null), sort_order: form.equations.length })"
                        >
                            {{ t('admin.theory.add_equation') }}
                        </Button>
                    </div>
                </section>

                <section v-show="tab === 'regimes'" id="panel-regimes" role="tabpanel" aria-labelledby="tab-regimes" class="stack">
                    <StateBlock v-if="form.regimes.length === 0" kind="empty" :message="t('theory.card.regimes_empty')" />
                    <fieldset v-for="(row, i) in form.regimes" :key="i" class="row-card">
                        <legend class="visually-hidden">{{ t('admin.theory.tab.regimes') }} {{ i + 1 }}</legend>
                        <div class="grid">
                            <FormField
                                v-model="row.axis"
                                as="select"
                                :label="t('admin.theory.axis')"
                                :options="options.axes"
                                required
                                :error="err(`regimes.${i}.axis`)"
                            />
                            <FormField
                                v-model="row.min_exp"
                                type="number"
                                step="0.01"
                                :label="t('admin.theory.min_exp')"
                                required
                                :error="err(`regimes.${i}.min_exp`)"
                            />
                            <FormField
                                v-model="row.max_exp"
                                type="number"
                                step="0.01"
                                :label="t('admin.theory.max_exp')"
                                required
                                :error="err(`regimes.${i}.max_exp`)"
                            />
                        </div>
                        <div class="checks">
                            <FormField v-model="row.tested" as="checkbox" :label="t('admin.theory.tested')" />
                            <FormField v-model="row.fuzzy" as="checkbox" :label="t('admin.theory.fuzzy')" />
                        </div>
                        <FormField
                            v-model="row.note"
                            bilingual
                            :label="t('admin.theory.regime_note')"
                            :error="err(`regimes.${i}.note.id`)"
                        />
                        <div class="grid">
                            <FormField
                                v-model="row.review_status"
                                as="select"
                                :label="t('admin.theory.regime_review_status')"
                                :options="options.review"
                                required
                                :error="err(`regimes.${i}.review_status`)"
                            />
                            <FormField
                                v-model="row.source_id"
                                as="select"
                                :label="t('admin.form.source')"
                                :options="options.sources"
                                :hint="t('admin.form.source_hint')"
                                :error="err(`regimes.${i}.source_id`)"
                            />
                        </div>
                        <div>
                            <Button variant="danger" @click="removeRow('regimes', i)">{{ t('admin.form.remove_row') }}</Button>
                        </div>
                    </fieldset>
                    <div>
                        <Button
                            variant="secondary"
                            @click="
                                addRow('regimes', {
                                    axis: 'length_m',
                                    min_exp: '',
                                    max_exp: '',
                                    tested: false,
                                    fuzzy: true,
                                    note: tr(null),
                                    review_status: 'unverified',
                                    source_id: '',
                                })
                            "
                        >
                            {{ t('admin.theory.add_regime') }}
                        </Button>
                    </div>
                </section>

                <section v-show="tab === 'people'" id="panel-people" role="tabpanel" aria-labelledby="tab-people" class="stack">
                    <StateBlock v-if="personOptions.length === 0" kind="empty" :message="t('admin.theory.people_none')" />
                    <template v-else>
                        <StateBlock v-if="form.people.length === 0" kind="empty" :message="t('theory.card.people_empty')" />
                        <fieldset v-for="(row, i) in form.people" :key="i" class="row-card">
                            <legend class="visually-hidden">{{ t('admin.theory.tab.people') }} {{ i + 1 }}</legend>
                            <div class="grid">
                                <FormField
                                    v-model="row.person_id"
                                    as="select"
                                    :label="t('admin.theory.person')"
                                    :options="options.people"
                                    required
                                    :error="err(`people.${i}.person_id`)"
                                />
                                <FormField
                                    v-model="row.role"
                                    as="select"
                                    :label="t('admin.theory.person_role')"
                                    :options="options.personRoles"
                                    required
                                    :error="err(`people.${i}.role`)"
                                />
                                <FormField
                                    v-model="row.sort_order"
                                    type="number"
                                    :label="t('admin.form.sort_order')"
                                    :error="err(`people.${i}.sort_order`)"
                                />
                            </div>
                            <div>
                                <Button variant="danger" @click="removeRow('people', i)">{{ t('admin.form.remove_row') }}</Button>
                            </div>
                        </fieldset>
                        <div>
                            <Button
                                variant="secondary"
                                @click="addRow('people', { person_id: '', role: 'founder', sort_order: form.people.length })"
                            >
                                {{ t('admin.theory.add_person') }}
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
        </template>

        <ConfirmDialog
            :open="relTarget !== null"
            :title="t('admin.relation.delete_title')"
            :message="
                relTarget ? t('admin.relation.delete_message', { type: t(`relation.${relTarget.type}`), name: relTarget.to.name }) : ''
            "
            :busy="relDeleting"
            @confirm="deleteRelation"
            @cancel="relTarget = null"
        />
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
.tabs {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-1);
    border-bottom: var(--bw);
}
.tabs__tab {
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: var(--bw);
    border-bottom: 0;
    border-radius: var(--r-control) var(--r-control) 0 0;
    background: transparent;
    color: var(--mut);
    font: inherit;
    font-weight: var(--fw-medium);
    cursor: pointer;
}
/* Tab terpilih: garis atas --line-strong --acc + isian --card + tinta tebal (docs/26 §Gaya Jenkins). */
.tabs__tab[aria-selected='true'] {
    border-top: var(--line-strong) solid var(--acc);
    background: var(--card);
    color: var(--ink);
    font-weight: var(--fw-semibold);
}
.tabs__error {
    margin-left: var(--sp-1);
    color: var(--danger);
    font-size: var(--fs-1);
}
.panel {
    display: grid;
    gap: var(--sp-5);
    padding: var(--sp-5);
    border: var(--bw);
    border-top: 0;
    border-radius: 0 0 var(--r-card) var(--r-card);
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
.checks {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-5);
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
.rows {
    display: grid;
    margin: 0;
    padding: 0;
    list-style: none;
}
.rows__item {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--sp-2);
    padding: var(--sp-2) 0;
    border-bottom: var(--bw);
}
.rows__end {
    display: inline-flex;
    align-items: center;
    gap: var(--sp-2);
}
.muted {
    color: var(--mut);
}
.subform {
    display: grid;
    gap: var(--sp-3);
    padding-top: var(--sp-4);
    border-top: var(--bw);
}
.subform__title {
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
