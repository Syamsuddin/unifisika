<script setup>
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, ref, useId } from 'vue';
import { useI18n } from 'vue-i18n';
import Button from './Button.vue';
import StateBlock from './StateBlock.vue';

/**
 * Daftar dengan cari, saring, dan halaman (docs/26 inventaris). Data dihalaman di server: `page`
 * adalah paginator Laravel; cari/saring/halaman adalah kunjungan Inertia yang mempertahankan state.
 * Empat state: gagal bila `page` null, memuat selama kunjungan, kosong, sukses.
 */
const props = defineProps({
    page: { type: Object, default: null },
    columns: { type: Array, required: true },
    url: { type: String, required: true },
    filters: { type: Object, default: () => ({}) },
    label: { type: String, required: true },
    emptyMessage: { type: String, default: '' },
});

const { t, n } = useI18n();
const searchId = useId();
const term = ref(props.filters.cari ?? '');
const loading = ref(false);
const removeStart = router.on('start', () => (loading.value = true));
const removeFinish = router.on('finish', () => (loading.value = false));
onBeforeUnmount(() => {
    removeStart();
    removeFinish();
});

function visit(params) {
    router.get(props.url, { ...props.filters, ...params }, { preserveState: true, preserveScroll: true, replace: true });
}

function goto(pageUrl) {
    router.visit(pageUrl, { preserveState: true, preserveScroll: true });
}

function reload() {
    router.reload();
}

defineExpose({ visit });
</script>

<template>
    <div class="table">
        <form class="table__tools" role="search" @submit.prevent="visit({ cari: term, page: undefined })">
            <label class="table__search-label" :for="searchId">{{ t('admin.table.search') }}</label>
            <input :id="searchId" v-model="term" type="search" class="table__search" />
            <Button type="submit" variant="secondary">{{ t('admin.table.search_action') }}</Button>
            <slot name="filters" :visit="visit" />
        </form>

        <StateBlock v-if="!page" kind="error" @retry="reload" />
        <StateBlock v-else-if="loading" kind="loading" />
        <StateBlock v-else-if="page.data.length === 0" kind="empty" :message="emptyMessage" />
        <template v-else>
            <div class="table__scroll">
                <table class="table__grid" :aria-label="label">
                    <thead>
                        <tr>
                            <th v-for="col in columns" :key="col.key" scope="col">{{ col.label }}</th>
                            <th scope="col">
                                <span class="visually-hidden">{{ t('admin.table.actions') }}</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in page.data" :key="row.id">
                            <td v-for="col in columns" :key="col.key" :data-label="col.label">
                                <slot :name="`cell-${col.key}`" :row="row">{{ row[col.key] ?? '—' }}</slot>
                            </td>
                            <td class="table__actions"><slot name="actions" :row="row" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <nav class="table__pager" :aria-label="t('admin.table.pages')">
                <Button variant="secondary" :disabled="!page.prev_page_url" @click="goto(page.prev_page_url)">
                    {{ t('admin.table.prev') }}
                </Button>
                <span class="table__count">
                    {{ t('admin.table.page_of', { page: n(page.current_page), last: n(page.last_page), total: n(page.total) }) }}
                </span>
                <Button variant="secondary" :disabled="!page.next_page_url" @click="goto(page.next_page_url)">
                    {{ t('admin.table.next') }}
                </Button>
            </nav>
        </template>
    </div>
</template>

<style scoped>
.table {
    display: grid;
    gap: var(--sp-4);
}
.table__tools {
    display: flex;
    flex-wrap: wrap;
    align-items: end;
    gap: var(--sp-2);
}
.table__search-label {
    flex-basis: 100%;
    font-size: var(--fs-2);
    font-weight: var(--fw-medium);
}
.table__search {
    flex: 1 1 calc(var(--node-w) + var(--sp-6));
    min-width: 0;
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-control);
    background: var(--card);
    color: var(--ink);
    font: inherit;
}
.table__scroll {
    overflow-x: auto;
    min-width: 0;
}
.table__grid {
    width: 100%;
    border-collapse: collapse;
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.table__grid th,
.table__grid td {
    padding: var(--sp-2) var(--sp-3);
    border-bottom: var(--bw);
    text-align: left;
    vertical-align: middle;
}
.table__grid th {
    color: var(--mut);
    font-size: var(--fs-1);
    font-weight: var(--fw-semibold);
}
.table__actions {
    text-align: right;
    white-space: nowrap;
}
.table__pager {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--sp-2);
}
.table__count {
    color: var(--mut);
    font-size: var(--fs-2);
}
/* docs/26 §Perangkat: di bawah 600 px tabel menjadi kartu bertumpuk. */
@media (max-width: 600px) {
    .table__grid thead {
        display: none;
    }
    .table__grid,
    .table__grid tbody,
    .table__grid tr,
    .table__grid td {
        display: block;
        width: 100%;
    }
    .table__grid tr {
        padding: var(--sp-2) 0;
        border-bottom: var(--bw);
    }
    .table__grid td {
        border-bottom: 0;
    }
    .table__grid td[data-label]::before {
        content: attr(data-label);
        display: block;
        color: var(--mut);
        font-size: var(--fs-1);
    }
    .table__actions {
        text-align: left;
        white-space: normal;
    }
}
</style>
