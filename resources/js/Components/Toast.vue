<script setup>
import { useI18n } from 'vue-i18n';

defineProps({
    kind: { type: String, default: 'success', validator: (v) => ['success', 'error'].includes(v) },
    message: { type: String, required: true },
});
defineEmits(['close']);

const { t } = useI18n();
</script>

<template>
    <div class="toast" :class="`toast--${kind}`" role="status" aria-live="polite">
        <strong class="toast__label">{{ t(`toast.${kind}`) }}</strong>
        <span>{{ message }}</span>
        <button type="button" class="toast__close" :aria-label="t('action.close')" @click="$emit('close')">×</button>
    </div>
</template>

<style scoped>
.toast {
    position: fixed;
    right: var(--sp-4);
    bottom: var(--sp-4);
    left: var(--sp-4);
    max-width: calc(var(--content-max) / 3);
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: var(--sp-3);
    padding: var(--sp-3) var(--sp-4);
    border: var(--bw);
    border-left: var(--sp-1) solid var(--ok);
    border-radius: var(--r-card);
    background: var(--card);
}
.toast--error {
    border-left-color: var(--danger);
}
.toast__label {
    font-weight: var(--fw-semibold);
}
.toast__close {
    margin-left: auto;
    min-width: var(--hit);
    min-height: var(--hit);
    border: 0;
    background: transparent;
    color: var(--mut);
    font: inherit;
    font-size: var(--fs-4);
    cursor: pointer;
}
</style>
