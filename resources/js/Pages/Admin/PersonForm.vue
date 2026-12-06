<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import Button from '../../Components/Button.vue';
import FormField from '../../Components/FormField.vue';
import PersonAvatar from '../../Components/PersonAvatar.vue';
import StateBlock from '../../Components/StateBlock.vue';

const props = defineProps({
    person: { type: Object, default: null },
    sourceOptions: { type: Array, default: () => [] },
    mediaOptions: { type: Array, default: () => [] },
});

const { t } = useI18n();
const REVIEW = ['unverified', 'sourced', 'verified'];
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

const editing = computed(() => props.person !== null);
const tr = (value) => ({ id: value?.id ?? '', en: value?.en ?? '' });
const p = props.person ?? {};

const form = useForm({
    slug: p.slug ?? '',
    name: p.name ?? '',
    born_year: p.born_year ?? '',
    died_year: p.died_year ?? '',
    country: p.country ?? '',
    bio: tr(p.bio),
    photo_media_id: p.photo_media_id ?? '',
    review_status: p.claim?.review_status ?? 'unverified',
    source_id: p.claim?.source_id ?? '',
});

const options = computed(() => ({
    review: REVIEW.map((v) => ({ value: v, label: t(`review.${v}`) })),
    sources: [{ value: '', label: t('admin.form.none') }, ...props.sourceOptions],
    media: [{ value: '', label: t('admin.person.photo_none') }, ...props.mediaOptions.map(({ value, label }) => ({ value, label }))],
}));
// Pratinjau memakai PersonAvatar agar kredit foto ikut tampil, sama seperti di halaman publik.
const photo = computed(() => props.mediaOptions.find((m) => m.value === form.photo_media_id)?.photo ?? null);
const err = (key) => form.errors[key] ?? '';

function submit() {
    const opts = { preserveScroll: true };
    if (editing.value) {
        form.put(`/admin/tokoh/${p.id}`, opts);
    } else {
        form.post('/admin/tokoh', opts);
    }
}
</script>

<template>
    <Head :title="editing ? t('admin.person.edit_title') : t('admin.person.new')" />
    <AppShell>
        <header class="page-head">
            <div>
                <Link href="/admin/tokoh" class="page-head__back">{{ t('admin.person.back') }}</Link>
                <h1>{{ editing ? t('admin.person.edit_title') : t('admin.person.new') }}</h1>
            </div>
            <Badge v-if="editing" :tone="REVIEW_TONE[form.review_status]">{{ t(`review.${form.review_status}`) }}</Badge>
        </header>

        <form class="panel" novalidate @submit.prevent="submit">
            <div class="grid">
                <FormField v-model="form.slug" :label="t('admin.form.slug')" required :error="err('slug')" />
                <FormField
                    v-model="form.name"
                    :label="t('admin.person.name')"
                    :hint="t('admin.person.name_hint')"
                    required
                    :error="err('name')"
                />
                <FormField
                    v-model="form.born_year"
                    type="number"
                    :label="t('admin.person.born_year')"
                    :hint="t('admin.person.years_hint')"
                    :error="err('born_year')"
                />
                <FormField v-model="form.died_year" type="number" :label="t('admin.person.died_year')" :error="err('died_year')" />
                <FormField v-model="form.country" :label="t('admin.person.country')" :error="err('country')" />
            </div>
            <FormField
                v-model="form.bio"
                bilingual
                as="textarea"
                :label="t('admin.person.bio')"
                :error="err('bio.id') || err('bio')"
                :error-en="err('bio.en')"
            />
            <div class="grid">
                <FormField
                    v-model="form.photo_media_id"
                    as="select"
                    :label="t('admin.person.photo')"
                    :options="options.media"
                    :hint="t('admin.person.photo_note')"
                    :error="err('photo_media_id')"
                />
                <PersonAvatar :name="form.name || '?'" :photo="photo" size="sm">{{ form.name }}</PersonAvatar>
            </div>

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
