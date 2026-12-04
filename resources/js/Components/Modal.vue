<script setup>
import { nextTick, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    open: { type: Boolean, default: false },
    label: { type: String, required: true },
});
const emit = defineEmits(['close']);
const { t } = useI18n();
const dialog = ref(null);

// <dialog> bawaan peramban: fokus terkunci di dalam, Esc menutup, fokus kembali ke pemicu.
async function sync(open) {
    await nextTick();
    if (!dialog.value) {
        return;
    }
    if (open && !dialog.value.open) {
        dialog.value.showModal();
    } else if (!open && dialog.value.open) {
        dialog.value.close();
    }
}

watch(() => props.open, sync);
onMounted(() => sync(props.open));
</script>

<template>
    <dialog ref="dialog" class="modal" :aria-label="label" @close="emit('close')" @click.self="emit('close')">
        <div class="modal__body">
            <div class="modal__bar">
                <button type="button" class="modal__close" @click="emit('close')">{{ t('action.close') }}</button>
            </div>
            <slot />
        </div>
    </dialog>
</template>

<style scoped>
.modal {
    width: 100%;
    max-width: var(--content-max);
    max-height: calc(100dvh - var(--sp-6) * 2);
    padding: 0;
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
    color: var(--ink);
}
/* Tanpa bayangan dan transparansi (docs/26): latar kertas penuh menutup halaman di belakang. */
.modal::backdrop {
    background: var(--bg);
}
.modal__body {
    padding: var(--sp-4) var(--sp-5) var(--sp-5);
}
.modal__bar {
    display: flex;
    justify-content: flex-end;
}
.modal__close {
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-control);
    background: transparent;
    color: var(--ink);
    font: inherit;
    font-weight: var(--fw-medium);
    cursor: pointer;
}
.modal__close:hover {
    color: var(--acc);
}
.modal__close:focus-visible {
    outline: var(--focus-ring);
}
@media (max-width: 600px) {
    .modal {
        max-height: 100dvh;
    }
    .modal__body {
        padding: var(--sp-3);
    }
}
</style>
