<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import Button from '../../Components/Button.vue';
import FormField from '../../Components/FormField.vue';
import StateBlock from '../../Components/StateBlock.vue';

const props = defineProps({ profile: { type: Object, default: null } });

const { t } = useI18n();
const form = useForm({ name: props.profile?.name ?? '', locale: props.profile?.locale ?? 'id' });
const localeOptions = computed(() => [
    { value: 'id', label: t('locale.id_full') },
    { value: 'en', label: t('locale.en_full') },
]);

function reload() {
    router.reload({ only: ['profile'] });
}
</script>

<template>
    <Head :title="t('account.profile.title')" />
    <AppShell>
        <section class="auth-card">
            <h1 class="auth-card__title">{{ t('account.profile.title') }}</h1>
            <StateBlock v-if="!profile" kind="error" @retry="reload" />
            <form v-else class="auth-form" novalidate @submit.prevent="form.patch('/akun/profil', { preserveScroll: true })">
                <div class="email">
                    <FormField :model-value="profile.email" :label="t('field.email')" type="email" readonly />
                    <Badge tone="ok">{{ t('account.profile.verified') }}</Badge>
                </div>
                <FormField v-model="form.name" :label="t('field.name')" autocomplete="name" required :error="form.errors.name" />
                <FormField
                    v-model="form.locale"
                    as="select"
                    :label="t('field.locale')"
                    :options="localeOptions"
                    required
                    :error="form.errors.locale"
                />
                <StateBlock v-if="form.processing" kind="loading" />
                <Button type="submit" :busy="form.processing">{{ t('action.save') }}</Button>
            </form>
        </section>
    </AppShell>
</template>

<style scoped>
.email {
    display: grid;
    justify-items: start;
    gap: var(--sp-2);
}
.email > :first-child {
    justify-self: stretch;
}
</style>
