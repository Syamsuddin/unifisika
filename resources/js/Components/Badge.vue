<script setup>
// Nada mengikuti pemetaan makna → token docs/26; teks selalu ada (warna bukan satu-satunya pembeda).
// Penanda non-warna tambahan (docs/26 §Gaya jurnal riset): ikon Lucide per nada, dan garis tepi
// putus-putus untuk nada warn (unverified, speculative, author_claim, kurasi belum cukup) — sejalan
// dengan pola tepi graf putus-putus.
import { CircleCheck, CircleDashed, CircleX, Info } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps({
    tone: { type: String, default: 'info', validator: (v) => ['ok', 'info', 'warn', 'danger'].includes(v) },
});

const ICONS = { ok: CircleCheck, info: Info, warn: CircleDashed, danger: CircleX };
const icon = computed(() => ICONS[props.tone]);
</script>

<template>
    <span class="badge" :class="`badge--${tone}`">
        <component :is="icon" class="badge__icon" size="1em" :stroke-width="1.5" non-scaling-stroke aria-hidden="true" />
        <slot />
    </span>
</template>

<style scoped>
.badge {
    display: inline-flex;
    align-items: center;
    gap: var(--sp-1);
    padding: 0 var(--sp-2);
    border: var(--bw-size) solid currentColor;
    border-radius: var(--r-pill);
    font-size: var(--fs-1);
    font-weight: var(--fw-medium);
    line-height: var(--lh-body);
}
.badge__icon {
    flex: none;
}
.badge--ok {
    color: var(--ok);
}
.badge--info {
    color: var(--info);
}
.badge--warn {
    border-style: dashed;
    color: var(--warn);
}
.badge--danger {
    color: var(--danger);
}
</style>
