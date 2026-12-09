<script setup>
defineProps({
    variant: { type: String, default: 'primary', validator: (v) => ['primary', 'secondary', 'danger'].includes(v) },
    type: { type: String, default: 'button' },
    busy: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});
</script>

<template>
    <button :type="type" class="btn" :class="`btn--${variant}`" :disabled="disabled || busy" :aria-busy="busy">
        <slot />
    </button>
</template>

<style scoped>
.btn {
    min-height: var(--hit);
    padding: 0 var(--sp-4);
    border: var(--bw);
    border-radius: var(--r-control);
    font: inherit;
    font-weight: var(--fw-semibold);
    cursor: pointer;
    transition:
        background-color var(--t-hover),
        border-color var(--t-hover),
        color var(--t-hover);
}
.btn:disabled {
    cursor: not-allowed;
    color: var(--mut);
}
.btn--primary {
    color: var(--bg);
    background: var(--acc);
    border-color: var(--acc);
}
.btn--primary:hover:not(:disabled) {
    background: var(--mut);
    border-color: var(--mut);
}
.btn--primary:disabled {
    background: var(--line);
    border-color: var(--line);
}
.btn--secondary {
    color: var(--ink);
    background: var(--card);
}
.btn--secondary:hover:not(:disabled) {
    border-color: var(--acc);
}
.btn--danger {
    color: var(--danger);
    background: var(--card);
    border-color: var(--danger);
}
</style>
