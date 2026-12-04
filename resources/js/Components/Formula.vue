<script setup>
import katex from 'katex';
import 'katex/dist/katex.min.css';
import { computed } from 'vue';

const props = defineProps({
    latex: { type: String, required: true },
    display: { type: Boolean, default: true },
});

// Rumus yang tak terurai KaTeX tampil apa adanya dengan --font-math, tidak disembunyikan.
const html = computed(() => {
    try {
        return katex.renderToString(props.latex, {
            displayMode: props.display,
            throwOnError: true,
            strict: 'ignore',
            trust: false,
        });
    } catch {
        return null;
    }
});
</script>

<template>
    <!-- eslint-disable-next-line vue/no-v-html -- keluaran KaTeX (trust: false) sudah meloloskan masukan -->
    <div v-if="html" class="formula" v-html="html" />
    <code v-else class="formula formula--raw">{{ latex }}</code>
</template>

<style scoped>
.formula {
    display: block;
    max-width: 100%;
    overflow-x: auto;
    color: var(--ink);
}
.formula--raw {
    font-family: var(--font-math);
    font-size: var(--fs-3);
}
</style>
