<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Graph3D from '../../Components/Graph3D.vue';
import StateBlock from '../../Components/StateBlock.vue';
import { useGraphStore } from '../../stores/graph';

// Graf 3D (docs/23 F-25): proyeksi dari store graf; mode sumbu tegak divalidasi server lewat `?sumbu=`.
// Klik simpul teori membuka kartu teori yang sama dengan peta relasi (docs/06 P1.3).
const props = defineProps({
    axis: { type: String, required: true },
    axes: { type: Array, required: true },
});

const page = usePage();
const { t } = useI18n();
const graph = useGraphStore();

onMounted(() => graph.ensure(page.props.locale));

const nodes = computed(() => graph.data?.nodes ?? []);
const edges = computed(() => graph.data?.edges ?? []);
const hasTheories = computed(() => nodes.value.some((n) => n.kind === 'theory'));

function changeAxis(axis) {
    router.get('/graf-3d', { sumbu: axis }, { only: ['axis'], preserveState: true, preserveScroll: true, replace: true });
}
</script>

<template>
    <Head :title="t('graph3d.title')" />
    <AppShell>
        <div class="g3d-page">
            <header class="g3d-page__head">
                <h1 class="g3d-page__title">{{ t('graph3d.title') }}</h1>
                <p class="g3d-page__intro">{{ t('graph3d.intro') }}</p>
            </header>

            <StateBlock v-if="graph.status === 'loading' || graph.status === 'idle'" kind="loading" />
            <StateBlock v-else-if="graph.status === 'error'" kind="error" :message="t('map.error')" @retry="graph.retry()" />
            <StateBlock v-else-if="!hasTheories" kind="empty" :message="t('map.empty')" />
            <Graph3D
                v-else
                :nodes="nodes"
                :edges="edges"
                :axis="props.axis"
                :axes="props.axes"
                @update:axis="changeAxis"
                @open-card="graph.openCard"
            />
        </div>
    </AppShell>
</template>

<style scoped>
.g3d-page {
    display: grid;
    gap: var(--sp-5);
}
.g3d-page__head {
    display: grid;
    gap: var(--sp-2);
}
.g3d-page__title {
    font-size: var(--fs-5);
}
.g3d-page__intro {
    margin: 0;
    color: var(--mut);
}
</style>
