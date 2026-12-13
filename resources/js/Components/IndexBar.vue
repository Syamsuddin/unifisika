<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import Badge from './Badge.vue';

// Indeks ToE (docs/26 inventaris; docs/06 P5 aturan tampil 1–3). Angka selalu bersama profil, tanggal hitung,
// keempat komponen, dan daftar k kerangka mandiri; `compare` = angka profil pilihan di samping `inti`.
// Varian ringkas (kartu) menuliskan komponen sebagai teks dan melipat daftar kerangka.
const props = defineProps({
    index: { type: Object, required: true },
    compare: { type: Object, default: null },
    compact: { type: Boolean, default: false },
});

const COMPONENTS = ['G', 'U', 'R', 'P'];

const { t, n, locale } = useI18n();

const figures = computed(() => [props.index, props.compare].filter(Boolean));
const frameworks = computed(() => props.index.frameworks);
const fixed = (value) => n(value, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const date = (iso) => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium' }).format(new Date(`${iso}T00:00:00`));
</script>

<template>
    <div class="ix" :class="{ 'ix--compact': compact }">
        <div class="ix__figures">
            <section v-for="f in figures" :key="f.profile" class="ix__figure">
                <p class="ix__head">
                    <strong class="ix__value">{{ fixed(f.value) }}</strong>
                    <span class="ix__meta">
                        {{ t('toe_index.profile_label', { profile: t(`toe_index.profile.${f.profile}`) }) }} ·
                        {{ t('toe_index.date', { date: date(f.date) }) }}
                    </span>
                </p>

                <p v-if="compact" class="ix__inline">
                    <span v-for="c in COMPONENTS" :key="c">{{ t(`toe_index.component.${c}`) }} {{ fixed(f.components[c]) }}</span>
                </p>
                <dl v-else class="ix__bars">
                    <div v-for="c in COMPONENTS" :key="c" class="ix__row">
                        <dt>{{ t(`toe_index.component.${c}`) }}</dt>
                        <dd>
                            <span class="ix__track" aria-hidden="true">
                                <span class="ix__fill" :style="{ width: `${f.components[c] * 100}%` }" />
                            </span>
                            <span class="ix__num">{{ fixed(f.components[c]) }}</span>
                        </dd>
                    </div>
                </dl>
            </section>
        </div>

        <component :is="compact ? 'details' : 'div'" class="ix__frameworks">
            <component :is="compact ? 'summary' : 'p'" class="ix__frameworks-title">
                {{ t('toe_index.frameworks', { k: n(frameworks.length) }) }}
            </component>
            <ul class="ix__list">
                <li v-for="fw in frameworks" :key="fw.slug">
                    <Link :href="`/teori/${fw.slug}`" class="ix__link">{{ fw.name }}</Link>
                    <Badge v-if="!fw.is_framework_root" tone="warn">{{ t('toe_index.uncurated') }}</Badge>
                    <Badge v-if="fw.untranslated.includes('name')" tone="info">{{ t('content.untranslated') }}</Badge>
                </li>
            </ul>
        </component>
    </div>
</template>

<style scoped>
.ix {
    display: grid;
    gap: var(--sp-3);
    min-width: 0;
}
.ix__figures {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-3) var(--sp-5);
}
.ix__figure {
    display: grid;
    flex: 1 1 var(--node-w);
    gap: var(--sp-2);
    min-width: 0;
}
.ix__head {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: var(--sp-1) var(--sp-2);
    margin: 0;
}
.ix__value {
    /* Angka skor: sans sistem tabular (docs/26 §Gaya Jenkins). */
    font-family: var(--font-body);
    font-size: var(--fs-5);
    font-weight: var(--fw-semibold);
    font-variant-numeric: tabular-nums;
    line-height: var(--lh-title);
}
.ix--compact .ix__value {
    font-size: var(--fs-4);
}
.ix__meta,
.ix__inline {
    color: var(--mut);
    font-size: var(--fs-1);
}
.ix__inline {
    display: flex;
    font-variant-numeric: tabular-nums;
    flex-wrap: wrap;
    gap: var(--sp-1) var(--sp-3);
    margin: 0;
}
.ix__bars {
    display: grid;
    grid-template-columns: max-content minmax(0, 1fr);
    align-items: center;
    gap: var(--sp-1) var(--sp-2);
    margin: 0;
    font-size: var(--fs-1);
}
.ix__row {
    display: contents;
}
.ix__row dd {
    display: flex;
    align-items: center;
    gap: var(--sp-2);
    margin: 0;
}
.ix__track {
    flex: 1;
    height: var(--sp-2);
    border-radius: var(--r-pill);
    background: var(--line);
    overflow: hidden;
}
.ix__fill {
    display: block;
    height: 100%;
    background: var(--data-emph);
}
.ix__num {
    font-variant-numeric: tabular-nums;
}
.ix__frameworks {
    font-size: var(--fs-2);
}
.ix__frameworks-title {
    margin: 0 0 var(--sp-1);
    color: var(--mut);
    font-size: var(--fs-1);
    font-weight: var(--fw-semibold);
}
/* list-item (bukan flex) agar penanda buka-tutup bawaan <summary> tetap tampil. */
summary.ix__frameworks-title {
    display: list-item;
    min-height: var(--hit);
    padding-top: var(--sp-3);
    cursor: pointer;
}
.ix__list {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-1) var(--sp-3);
    margin: 0;
    padding: 0;
    list-style: none;
}
.ix__list li {
    display: inline-flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-1);
    min-width: 0;
}
.ix__link {
    color: var(--acc);
    overflow-wrap: anywhere;
}
</style>
