<script setup>
import { useId } from 'vue';
import { useI18n } from 'vue-i18n';

// Varian dwibahasa (docs/26 inventaris): model berupa objek {id, en}, dua kolom berdampingan.
const model = defineModel({ type: [String, Number, Boolean, Object, null], default: '' });

const props = defineProps({
    label: { type: String, required: true },
    type: { type: String, default: 'text' },
    as: { type: String, default: 'input', validator: (v) => ['input', 'textarea', 'select', 'checkbox'].includes(v) },
    bilingual: { type: Boolean, default: false },
    options: { type: Array, default: () => [] },
    error: { type: String, default: '' },
    errorEn: { type: String, default: '' },
    hint: { type: String, default: '' },
    autocomplete: { type: String, default: undefined },
    required: { type: Boolean, default: false },
    readonly: { type: Boolean, default: false },
    step: { type: String, default: undefined },
});

const id = useId();
const { t } = useI18n();

function setPart(key, value) {
    model.value = { ...(model.value ?? {}), [key]: value };
}

function describedBy(suffix, error) {
    if (error) {
        return `${id}${suffix}-error`;
    }
    return props.hint ? `${id}-hint` : undefined;
}
</script>

<template>
    <fieldset v-if="bilingual" class="field field--bi" :class="{ 'field--invalid': error || errorEn }">
        <legend class="field__label">{{ label }}<span v-if="required" aria-hidden="true"> *</span></legend>
        <div class="field__pair">
            <div v-for="key in ['id', 'en']" :key="key" class="field__part">
                <label :for="`${id}-${key}`" class="field__sub">{{ t(`locale.${key}`) }}</label>
                <component
                    :is="as === 'textarea' ? 'textarea' : 'input'"
                    :id="`${id}-${key}`"
                    class="field__control"
                    :class="{ 'field__control--area': as === 'textarea' }"
                    :value="model?.[key] ?? ''"
                    :required="required && key === 'id'"
                    :readonly="readonly"
                    :aria-invalid="key === 'id' ? !!error : !!errorEn"
                    :aria-describedby="describedBy(`-${key}`, key === 'id' ? error : errorEn)"
                    @input="setPart(key, $event.target.value)"
                />
                <p v-if="key === 'id' ? error : errorEn" :id="`${id}-${key}-error`" class="field__error" role="alert">
                    {{ key === 'id' ? error : errorEn }}
                </p>
            </div>
        </div>
        <p v-if="hint" :id="`${id}-hint`" class="field__hint">{{ hint }}</p>
    </fieldset>
    <div v-else class="field" :class="{ 'field--check': as === 'checkbox', 'field--invalid': error }">
        <template v-if="as === 'checkbox'">
            <input :id="id" v-model="model" type="checkbox" class="field__check" />
            <label :for="id" class="field__label">{{ label }}</label>
        </template>
        <template v-else>
            <label :for="id" class="field__label">{{ label }}<span v-if="required" aria-hidden="true"> *</span></label>
            <select
                v-if="as === 'select'"
                :id="id"
                v-model="model"
                class="field__control"
                :required="required"
                :aria-invalid="!!error"
                :aria-describedby="describedBy('', error)"
            >
                <option v-for="option in options" :key="option.value ?? 'none'" :value="option.value">{{ option.label }}</option>
            </select>
            <textarea
                v-else-if="as === 'textarea'"
                :id="id"
                v-model="model"
                class="field__control field__control--area"
                :required="required"
                :readonly="readonly"
                :aria-invalid="!!error"
                :aria-describedby="describedBy('', error)"
            />
            <input
                v-else
                :id="id"
                v-model="model"
                class="field__control"
                :type="type"
                :step="step"
                :autocomplete="autocomplete"
                :required="required"
                :readonly="readonly"
                :aria-invalid="!!error"
                :aria-describedby="describedBy('', error)"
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
    min-width: 0;
}
.field--bi {
    margin: 0;
    padding: 0;
    border: 0;
}
.field__pair {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: var(--sp-3);
}
.field__part {
    display: grid;
    gap: var(--sp-1);
    align-content: start;
}
.field__sub {
    color: var(--mut);
    font-size: var(--fs-1);
}
.field--check {
    grid-template-columns: auto 1fr;
    align-items: center;
    gap: var(--sp-2);
}
.field__label {
    padding: 0;
    font-size: var(--fs-2);
    font-weight: var(--fw-medium);
}
.field__control {
    width: 100%;
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: var(--bw);
    border-radius: var(--r-control);
    background: var(--card);
    color: var(--ink);
    font: inherit;
}
.field__control--area {
    min-height: calc(var(--hit) * 2);
    padding: var(--sp-2) var(--sp-3);
    resize: vertical;
}
.field__control[readonly] {
    color: var(--mut);
}
.field--invalid .field__control[aria-invalid='true'] {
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
@media (max-width: 600px) {
    .field__pair {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
