<script setup>
import { useI18n } from 'vue-i18n';

// Chip saring (docs/26 FilterBar). Tiap grup: pilihan kosong = semua lolos. Nilai disimpan sebagai
// daftar kode; label sudah diterjemahkan oleh pemanggil. Varian rentang tahun opsional menyimpan
// { from, to } (null = tanpa batas) di bawah `range.key`.
const props = defineProps({
    groups: { type: Array, required: true }, // [{ key, label, options: [{ value, label }] }]
    modelValue: { type: Object, required: true }, // { [key]: string[] | { from, to } }
    range: { type: Object, default: null }, // { key, label, min, max, hint }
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

function bound(end) {
    return props.modelValue[props.range.key]?.[end] ?? null;
}

function setBound(end, raw) {
    const value = raw === '' ? null : Number.parseInt(raw, 10);
    const current = props.modelValue[props.range.key] ?? { from: null, to: null };
    emit('update:modelValue', { ...props.modelValue, [props.range.key]: { ...current, [end]: Number.isNaN(value) ? null : value } });
}

function reset() {
    const next = Object.fromEntries(props.groups.map((g) => [g.key, []]));
    if (props.range) {
        next[props.range.key] = { from: null, to: null };
    }
    emit('update:modelValue', next);
}

const active = () =>
    props.groups.some((g) => (props.modelValue[g.key] ?? []).length > 0) ||
    (props.range !== null && (bound('from') !== null || bound('to') !== null));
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
        <fieldset v-if="range" class="filters__group">
            <legend class="filters__label">{{ range.label }}</legend>
            <div class="filters__range">
                <label class="filters__bound">
                    <span>{{ t('filter.year_from') }}</span>
                    <input
                        type="number"
                        step="1"
                        class="filters__input"
                        :min="range.min"
                        :max="range.max"
                        :placeholder="String(range.min ?? '')"
                        :value="bound('from') ?? ''"
                        @change="setBound('from', $event.target.value)"
                    />
                </label>
                <label class="filters__bound">
                    <span>{{ t('filter.year_to') }}</span>
                    <input
                        type="number"
                        step="1"
                        class="filters__input"
                        :min="range.min"
                        :max="range.max"
                        :placeholder="String(range.max ?? '')"
                        :value="bound('to') ?? ''"
                        @change="setBound('to', $event.target.value)"
                    />
                </label>
            </div>
            <p v-if="range.hint" class="filters__hint">{{ range.hint }}</p>
        </fieldset>
        <button v-if="active()" type="button" class="filters__reset u-link" @click="reset">{{ t('filter.reset') }}</button>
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
        background-color var(--t-hover),
        color var(--t-hover);
}
.chip:hover {
    border-color: var(--ink);
}
/* Chip aktif: isian --acc-tint, garis dan teks --acc, tebal 600 (docs/26 §Gaya Jenkins). */
.chip--on {
    border-color: var(--acc);
    background: var(--acc-tint);
    color: var(--acc);
    font-weight: var(--fw-semibold);
}
.filters__range {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-3);
}
.filters__bound {
    display: flex;
    align-items: center;
    gap: var(--sp-2);
    font-size: var(--fs-1);
    color: var(--mut);
}
.filters__input {
    width: calc(var(--node-w) / 2);
    min-height: var(--hit);
    padding: 0 var(--sp-2);
    border: var(--bw);
    border-radius: var(--r-control);
    background: var(--card);
    color: var(--ink);
    font: inherit;
    font-size: var(--fs-2);
}
.filters__input:focus-visible {
    outline: var(--focus-ring);
}
.filters__hint {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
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
    cursor: pointer;
}
</style>
