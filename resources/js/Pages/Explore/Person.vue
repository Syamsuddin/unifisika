<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import PersonAvatar from '../../Components/PersonAvatar.vue';
import StateBlock from '../../Components/StateBlock.vue';

// Tokoh: detail (docs/26 pola detail; docs/23 F-04): profil, bio dwibahasa, teori terkait per peran.
defineProps({
    person: { type: Object, required: true },
});

const { t } = useI18n();
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };

const year = (y) => (y < 0 ? t('timeline.bce', { year: String(-y) }) : String(y));

function lifeYears(p) {
    if (p.born_year === null && p.died_year === null) {
        return null;
    }
    return `${p.born_year === null ? '?' : year(p.born_year)} – ${p.died_year === null ? '' : year(p.died_year)}`;
}
</script>

<template>
    <Head :title="person.name" />
    <AppShell>
        <article class="person">
            <Link href="/tokoh" class="person__back">{{ t('person.back') }}</Link>

            <header class="person__head">
                <PersonAvatar :name="person.name" :photo="person.photo" size="lg" />
                <div class="person__id">
                    <h1 class="person__title">{{ person.name }}</h1>
                    <p class="person__meta">
                        <span v-if="lifeYears(person)">{{ lifeYears(person) }}</span>
                        <span v-if="person.country">· {{ person.country }}</span>
                    </p>
                    <div class="badges">
                        <Badge :tone="REVIEW_TONE[person.review_status]">{{ t(`review.${person.review_status}`) }}</Badge>
                    </div>
                </div>
            </header>

            <section class="person__section">
                <h2 class="person__heading">
                    {{ t('person.bio') }}
                    <Badge v-if="person.untranslated.includes('bio')" tone="info">{{ t('content.untranslated') }}</Badge>
                </h2>
                <p v-if="person.bio" class="person__text">{{ person.bio }}</p>
                <p v-else class="person__muted">{{ t('person.bio_empty') }}</p>
            </section>

            <section class="person__section">
                <h2 class="person__heading">{{ t('person.theories') }}</h2>
                <StateBlock v-if="!person.roles.length" kind="empty" :message="t('person.theories_empty')" />
                <div v-for="group in person.roles" :key="group.role" class="group">
                    <h3 class="group__title">{{ t(`admin.person_role.${group.role}`) }}</h3>
                    <ul class="group__list">
                        <li v-for="theory in group.theories" :key="theory.slug" class="group__item">
                            <Link :href="`/teori/${theory.slug}`" class="group__link">{{ theory.name }}</Link>
                            <span v-if="theory.year_label" class="person__muted">{{ theory.year_label }}</span>
                            <Badge v-if="theory.untranslated.includes('name')" tone="info">{{ t('content.untranslated') }}</Badge>
                        </li>
                    </ul>
                </div>
            </section>
        </article>
    </AppShell>
</template>

<style scoped>
.person {
    display: grid;
    gap: var(--sp-5);
    max-width: calc(var(--content-max) * 2 / 3);
}
.person__back {
    justify-self: start;
    display: inline-flex;
    align-items: center;
    min-height: var(--hit);
    color: var(--acc);
}
.person__head {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    gap: var(--sp-5);
}
.person__id {
    display: grid;
    gap: var(--sp-2);
    min-width: 0;
}
.person__title {
    font-size: var(--fs-5);
}
.person__meta {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-1);
    margin: 0;
    color: var(--mut);
}
.badges {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-2);
}
.person__section {
    display: grid;
    gap: var(--sp-3);
    padding-top: var(--sp-4);
    border-top: var(--bw);
}
.person__heading {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
    font-size: var(--fs-4);
}
.person__text {
    margin: 0;
    line-height: var(--lh-body);
}
.person__muted {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-2);
}
.group {
    display: grid;
    gap: var(--sp-2);
}
.group__title {
    margin: 0;
    color: var(--mut);
    font-family: var(--font-body);
    font-size: var(--fs-2);
    font-weight: var(--fw-semibold);
}
.group__list {
    display: grid;
    gap: var(--sp-1);
    margin: 0;
    padding: 0;
    list-style: none;
}
.group__item {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
.group__link {
    display: inline-flex;
    align-items: center;
    min-height: var(--hit);
    color: var(--acc);
    font-weight: var(--fw-medium);
}
.group__link:focus-visible,
.person__back:focus-visible {
    outline: var(--focus-ring);
}
</style>
