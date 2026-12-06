<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import StateBlock from '../../Components/StateBlock.vue';
import TreeView from '../../Components/TreeView.vue';
import { useGraphStore } from '../../stores/graph';
import { buildUnificationForest } from '../../views/tree';

// Pohon penyatuan (docs/23 F-09): proyeksi tepi `unifies` dari store graf (docs/06 P1.1–2);
// tiap akar tampil sebagai pohon terpisah. Klik simpul membuka kartu teori (docs/06 P1.3).
const page = usePage();
const { t, locale } = useI18n();
const graph = useGraphStore();

onMounted(() => graph.ensure(page.props.locale));

const forest = computed(() => buildUnificationForest(graph.data?.nodes ?? [], graph.data?.edges ?? [], locale.value));

const selected = ref(null);

function select(slug) {
    selected.value = slug;
    graph.openCard(slug);
}
</script>

<template>
    <Head :title="t('tree.title')" />
    <AppShell>
        <div class="ut">
            <header class="ut__head">
                <h1 class="ut__title">{{ t('tree.title') }}</h1>
                <p class="ut__intro">{{ t('tree.intro') }}</p>
            </header>

            <StateBlock v-if="graph.status === 'loading' || graph.status === 'idle'" kind="loading" />
            <StateBlock v-else-if="graph.status === 'error'" kind="error" :message="t('tree.error')" @retry="graph.retry()" />
            <StateBlock v-else-if="!forest.trees.length" kind="empty" :message="t('tree.empty')" />

            <template v-else>
                <div class="ut__meta">
                    <p class="ut__count">
                        {{ t('tree.count', { trees: forest.trees.length, theories: forest.theoryCount, edges: forest.edgeCount }) }}
                    </p>
                    <Badge v-if="forest.unverifiedCount" tone="warn">
                        {{ t('tree.unverified_count', { n: forest.unverifiedCount, total: forest.edgeCount }) }}
                    </Badge>
                </div>

                <section
                    v-for="(tree, i) in forest.trees"
                    :key="tree.key"
                    class="ut__tree"
                    :aria-label="t('tree.branch', { n: i + 1, name: tree.node.name })"
                >
                    <h2 class="ut__lane">{{ t('tree.branch', { n: i + 1, name: tree.node.name }) }}</h2>
                    <TreeView :items="[tree]" :selected="selected" @select="select" />
                </section>
            </template>
        </div>
    </AppShell>
</template>

<style scoped>
.ut {
    display: grid;
    gap: var(--sp-5);
}
.ut__head {
    display: grid;
    gap: var(--sp-2);
}
.ut__title {
    font-size: var(--fs-5);
}
.ut__intro {
    margin: 0;
    color: var(--mut);
}
.ut__meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-3);
}
.ut__count {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
}
.ut__tree {
    display: grid;
    gap: var(--sp-3);
    padding-top: var(--sp-4);
    border-top: var(--bw);
}
.ut__lane {
    color: var(--mut);
    font-family: var(--font-body);
    font-size: var(--fs-2);
    font-weight: var(--fw-semibold);
}
</style>
