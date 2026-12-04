<script setup>
// Nada mengikuti pemetaan makna → token docs/26; teks selalu ada (warna bukan satu-satunya pembeda).
defineProps({
    tone: { type: String, default: 'info', validator: (v) => ['ok', 'info', 'warn', 'danger'].includes(v) },
});
</script>

<template>
    <span class="badge" :class="`badge--${tone}`"><slot /></span>
</template>

<style scoped>
.badge {
    display: inline-flex;
    align-items: center;
    padding: 0 var(--sp-2);
    border: var(--bw-size) solid currentColor;
    border-radius: var(--r-pill);
    font-size: var(--fs-1);
    font-weight: var(--fw-medium);
    line-height: var(--lh-body);
}
.badge--ok {
    color: var(--ok);
}
.badge--info {
    color: var(--info);
}
.badge--warn {
    color: var(--warn);
}
.badge--danger {
    color: var(--danger);
}
</style>
