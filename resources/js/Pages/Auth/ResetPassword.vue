<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Button from '../../Components/Button.vue';
import FormField from '../../Components/FormField.vue';

const props = defineProps({
    token: { type: String, required: true },
    email: { type: String, default: '' },
});

const { t } = useI18n();
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });

function submit() {
    form.post('/sandi/reset', { onFinish: () => form.reset('password', 'password_confirmation') });
}
</script>

<template>
    <Head :title="t('auth.reset.title')" />
    <AppShell>
        <section class="auth-card">
            <h1 class="auth-card__title">{{ t('auth.reset.title') }}</h1>
            <form class="auth-form" novalidate @submit.prevent="submit">
                <FormField
                    v-model="form.email"
                    :label="t('field.email')"
                    type="email"
                    autocomplete="email"
                    required
                    :error="form.errors.email"
                />
                <FormField
                    v-model="form.password"
                    :label="t('field.password')"
                    type="password"
                    autocomplete="new-password"
                    required
                    :hint="t('auth.register.password_hint')"
                    :error="form.errors.password"
                />
                <FormField
                    v-model="form.password_confirmation"
                    :label="t('field.password_confirmation')"
                    type="password"
                    autocomplete="new-password"
                    required
                    :error="form.errors.password_confirmation"
                />
                <Button type="submit" :busy="form.processing">{{ t('auth.reset.submit') }}</Button>
            </form>
        </section>
    </AppShell>
</template>
