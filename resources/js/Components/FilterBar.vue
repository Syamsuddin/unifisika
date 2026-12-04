<script setup>
import { useI18n } from 'vue-i18n';

// Chip saring (docs/26 FilterBar). Tiap grup: pilihan kosong = semua lolos. Nilai disimpan sebagai
// daftar kode; label sudah diterjemahkan oleh pemanggil.
const props = defineProps({
    groups: { type: Array, required: true }, // [{ key, label, options: [{ value, label }] }]
    modelValue: { type: Object, required: true }, // { [key]: string[] }
});
const emit = defineEmits(['update:modelValue']);

const { t } = useI18n();

function isOn(key, value) {
    return (props.modelValue[key] ?? []).includes(value);
}

function toggle(key, value) {
    const current = props.modelValue[key] ?? [];
    const next = current.includes(value) ? current.filter((v) => v !== value) : [...current, value];
    emit('update:modelValue', { ...props.modelValue, [key]: next });
}

function reset() {
    emit('update:modelValue', Object.fromEntries(props.groups.map((g) => [g.key, []])));
}

const active = () => props.groups.some((g) => (props.modelValue[g.key] ?? []).length > 0);
</script>

<template>
    <div class="filters">
        <fieldset v-for="group in groups" :key="group.key" class="filters__group">
            <legend class="filters__label">{{ group.label }}</legend>
            <div class="filters__chips">
                <button
                    v-for="option in group.options"
                    :key="option.value"
                    type="button"
                    class="chip"
                    :class="{ 'chip--on': isOn(group.key, option.value) }"
                    :aria-pressed="isOn(group.key, option.value)"
                    @click="toggle(group.key, option.value)"
                >
                    {{ option.label }}
                </button>
            </div>
        </fieldset>
        <button v-if="active()" type="button" class="filters__reset" @click="reset">{{ t('filter.reset') }}</button>
    </div>
</template>

<style scoped>
.filters {
    display: grid;
    gap: var(--sp-3);
}
.filters__group {
    display: grid;
    gap: var(--sp-1);
    margin: 0;
    padding: 0;
    border: 0;
    min-width: 0;
}
.filters__label {
    padding: 0;
    color: var(--mut);
    font-size: var(--fs-1);
    font-weight: var(--fw-semibold);
}
.filters__chips {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-2);
}
.chip {
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-pill);
    background: var(--card);
    color: var(--ink);
    font: inherit;
    font-size: var(--fs-1);
    font-weight: var(--fw-medium);
    cursor: pointer;
    transition:
        border-color var(--t-hover),
        color var(--t-hover);
}
.chip:hover {
    border-color: var(--acc);
}
.chip--on {
    border-color: var(--acc);
    color: var(--acc);
    font-weight: var(--fw-semibold);
}
.filters__reset {
    justify-self: start;
    min-height: var(--hit);
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--acc);
    font: inherit;
    font-size: var(--fs-2);
    text-decoration: underline;
    cursor: pointer;
}
</style>
