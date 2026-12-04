<script setup>
import { nextTick, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import Button from './Button.vue';

// Semua aksi destruktif lewat dialog ini (docs/26 §Larangan UI; docs/22).
const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, required: true },
    message: { type: String, default: '' },
    confirmLabel: { type: String, default: '' },
    busy: { type: Boolean, default: false },
});
const emit = defineEmits(['confirm', 'cancel']);
const { t } = useI18n();
const dialog = ref(null);

watch(
    () => props.open,
    async (open) => {
        await nextTick();
        if (open && !dialog.value?.open) {
            dialog.value?.showModal();
        } else if (!open && dialog.value?.open) {
            dialog.value.close();
        }
    },
);
</script>

<template>
    <dialog ref="dialog" class="confirm" :aria-label="title" @close="emit('cancel')">
        <h2 class="confirm__title">{{ title }}</h2>
        <p v-if="message" class="confirm__message">{{ message }}</p>
        <div class="confirm__actions">
            <Button variant="secondary" @click="emit('cancel')">{{ t('action.cancel') }}</Button>
            <Button variant="danger" :busy="busy" @click="emit('confirm')">{{ confirmLabel || t('action.delete') }}</Button>
        </div>
    </dialog>
</template>

<style scoped>
.confirm {
    width: calc(100% - var(--sp-5));
    max-width: calc(var(--content-max) / 3);
    padding: var(--sp-5);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
    color: var(--ink);
}
.confirm::backdrop {
    background: var(--bg);
}
.confirm__title {
    font-size: var(--fs-4);
}
.confirm__message {
    margin: var(--sp-3) 0 0;
    color: var(--mut);
}
.confirm__actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: var(--sp-2);
    margin-top: var(--sp-5);
}
</style>
