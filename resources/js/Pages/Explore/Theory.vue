<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { onMounted } from 'vue';
import AppShell from '../../Components/AppShell.vue';
import TheoryCard from '../../Components/TheoryCard.vue';
import { useGraphStore } from '../../stores/graph';

// Kartu teori halaman penuh: isi sama dengan modal (docs/23 F-01); bagian berat datang sebagai props.
defineProps({ detail: { type: Object, required: true } });

const page = usePage();
const graph = useGraphStore();

onMounted(() => graph.ensure(page.props.locale));
</script>

<template>
    <Head :title="detail.name" />
    <AppShell>
        <TheoryCard :slug="detail.slug" :detail="detail" variant="page" />
    </AppShell>
</template>
