<script setup>
import { useI18n } from 'vue-i18n';
import Button from './Button.vue';

defineProps({
    kind: { type: String, required: true, validator: (v) => ['empty', 'loading', 'error'].includes(v) },
    message: { type: String, default: '' },
});
defineEmits(['retry']);

const { t } = useI18n();
</script>

<template>
    <div v-if="kind === 'loading'" class="state state--loading" role="status" :aria-label="t('state.loading')">
        <span class="skeleton" />
        <span class="skeleton skeleton--short" />
        <span class="skeleton" />
    </div>
    <div v-else class="state" :role="kind === 'error' ? 'alert' : 'status'">
        <p class="state__message">{{ message || t(`state.${kind}`) }}</p>
        <Button v-if="kind === 'error'" variant="secondary" @click="$emit('retry')">{{ t('action.retry') }}</Button>
        <slot />
    </div>
</template>

<style scoped>
.state {
    display: grid;
    justify-items: start;
    gap: var(--sp-3);
    padding: var(--sp-5);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.state__message {
    margin: 0;
    color: var(--mut);
}
.state--loading {
    gap: var(--sp-2);
}
.skeleton {
    display: block;
    width: 100%;
    height: var(--sp-4);
    border-radius: var(--r-control);
    background: var(--line);
}
.skeleton--short {
    width: 60%;
}
</style>
