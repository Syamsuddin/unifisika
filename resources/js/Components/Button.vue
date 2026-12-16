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
/* Tombol berisi warna lembut, tanpa isian pekat dan tanpa bayangan (docs/26 §Gaya Jenkins):
   primary biru di atas --acc-tint, secondary tinta di atas --sec-tint, danger merah di atas --danger-tint. */
.btn {
    min-height: var(--hit);
    padding: 0 var(--sp-4);
    border: var(--bw-size) solid transparent;
    border-radius: var(--r-control);
    font: inherit;
    font-size: var(--fs-2);
    font-weight: var(--fw-medium);
    cursor: pointer;
    transition:
        background-color var(--t-hover),
        border-color var(--t-hover),
        color var(--t-hover);
}
.btn:disabled {
    cursor: not-allowed;
    color: var(--mut);
    background: var(--card);
    border-color: var(--line);
}
.btn--primary {
    color: var(--acc);
    background: var(--acc-tint);
}
.btn--primary:hover:not(:disabled) {
    border-color: var(--acc);
}
.btn--secondary {
    color: var(--ink);
    background: var(--sec-tint);
}
.btn--secondary:hover:not(:disabled) {
    border-color: var(--mut);
}
.btn--danger {
    color: var(--danger);
    background: var(--danger-tint);
}
.btn--danger:hover:not(:disabled) {
    border-color: var(--danger);
}
</style>
