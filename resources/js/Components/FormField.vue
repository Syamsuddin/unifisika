<script setup>
import { useId } from 'vue';

const model = defineModel({ type: [String, Boolean, null], default: '' });

defineProps({
    label: { type: String, required: true },
    type: { type: String, default: 'text' },
    as: { type: String, default: 'input', validator: (v) => ['input', 'select', 'checkbox'].includes(v) },
    options: { type: Array, default: () => [] },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    autocomplete: { type: String, default: undefined },
    required: { type: Boolean, default: false },
    readonly: { type: Boolean, default: false },
});

const id = useId();
</script>

<template>
    <div class="field" :class="{ 'field--check': as === 'checkbox', 'field--invalid': error }">
        <template v-if="as === 'checkbox'">
            <input :id="id" v-model="model" type="checkbox" class="field__check" />
            <label :for="id" class="field__label">{{ label }}</label>
        </template>
        <template v-else>
            <label :for="id" class="field__label">{{ label }}</label>
            <select
                v-if="as === 'select'"
                :id="id"
                v-model="model"
                class="field__control"
                :required="required"
                :aria-invalid="!!error"
                :aria-describedby="error ? `${id}-error` : undefined"
            >
                <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
            </select>
            <input
                v-else
                :id="id"
                v-model="model"
                class="field__control"
                :type="type"
                :autocomplete="autocomplete"
                :required="required"
                :readonly="readonly"
                :aria-invalid="!!error"
                :aria-describedby="error ? `${id}-error` : hint ? `${id}-hint` : undefined"
            />
            <p v-if="hint && !error" :id="`${id}-hint`" class="field__hint">{{ hint }}</p>
        </template>
        <p v-if="error" :id="`${id}-error`" class="field__error" role="alert">{{ error }}</p>
    </div>
</template>

<style scoped>
.field {
    display: grid;
    gap: var(--sp-1);
}
.field--check {
    grid-template-columns: auto 1fr;
    align-items: center;
    gap: var(--sp-2);
}
.field__label {
    font-size: var(--fs-2);
    font-weight: var(--fw-medium);
}
.field__control {
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-control);
    background: var(--card);
    color: var(--ink);
    font: inherit;
}
.field__control[readonly] {
    color: var(--mut);
}
.field--invalid .field__control {
    border-color: var(--danger);
}
.field__check {
    width: var(--sp-4);
    height: var(--sp-4);
    accent-color: var(--acc);
}
.field__hint,
.field__error {
    margin: 0;
    font-size: var(--fs-1);
}
.field__hint {
    color: var(--mut);
}
.field__error {
    color: var(--danger);
    grid-column: 1 / -1;
}
</style>
