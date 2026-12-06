<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import DataTable from '../../Components/DataTable.vue';
import PersonAvatar from '../../Components/PersonAvatar.vue';

// Tokoh: daftar (docs/26 pola daftar; docs/23 F-04): cari menurut nama, dihalaman di server.
defineProps({
    people: { type: Object, default: null },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

const columns = computed(() => [
    { key: 'name', label: t('person.name') },
    { key: 'years', label: t('person.years') },
    { key: 'country', label: t('person.country') },
    { key: 'theories_count', label: t('person.theories_count') },
    { key: 'review_status', label: t('person.review_status') },
]);

const year = (y) => (y < 0 ? t('timeline.bce', { year: String(-y) }) : String(y));
const years = (row) =>
    row.born_year === null && row.died_year === null
        ? '—'
        : `${row.born_year === null ? '?' : year(row.born_year)} – ${row.died_year === null ? '' : year(row.died_year)}`;
</script>

<template>
    <Head :title="t('person.list_title')" />
    <AppShell>
        <header class="people__head">
            <h1 class="people__title">{{ t('person.list_title') }}</h1>
            <p class="people__intro">{{ t('person.intro') }}</p>
        </header>
        <DataTable
            :page="people"
            :columns="columns"
            url="/tokoh"
            :filters="filters"
            :label="t('person.list_title')"
            :empty-message="filters.cari ? t('person.filtered_empty') : t('person.empty')"
        >
            <template #cell-name="{ row }">
                <PersonAvatar :name="row.name" :photo="row.photo" size="sm">
                    <Link :href="`/tokoh/${row.slug}`" class="who__name">{{ row.name }}</Link>
                </PersonAvatar>
            </template>
            <template #cell-years="{ row }">{{ years(row) }}</template>
            <template #cell-review_status="{ row }">
                <Badge :tone="REVIEW_TONE[row.review_status]">{{ t(`review.${row.review_status}`) }}</Badge>
            </template>
            <template #actions="{ row }">
                <Link :href="`/tokoh/${row.slug}`" class="row-action">{{ t('person.open') }}</Link>
            </template>
        </DataTable>
    </AppShell>
</template>

<style scoped>
.people__head {
    display: grid;
    gap: var(--sp-2);
    margin-bottom: var(--sp-5);
}
.people__title {
    font-size: var(--fs-5);
}
.people__intro {
    margin: 0;
    color: var(--mut);
}
.who__name,
.row-action {
    display: inline-flex;
    align-items: center;
    min-height: var(--hit);
    color: var(--acc);
    font-weight: var(--fw-semibold);
}
.who__name:focus-visible,
.row-action:focus-visible {
    outline: var(--focus-ring);
}
</style>
