<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Button from '../../Components/Button.vue';
import FormField from '../../Components/FormField.vue';

const { t } = useI18n();
const form = useForm({ name: '', email: '', password: '', password_confirmation: '' });

function submit() {
    form.post('/daftar', { onFinish: () => form.reset('password', 'password_confirmation') });
}
</script>

<template>
    <Head :title="t('auth.register.title')" />
    <AppShell>
        <section class="auth-card">
            <h1 class="auth-card__title">{{ t('auth.register.title') }}</h1>
            <form class="auth-form" novalidate @submit.prevent="submit">
                <FormField v-model="form.name" :label="t('field.name')" autocomplete="name" required :error="form.errors.name" />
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
                <Button type="submit" :busy="form.processing">{{ t('auth.register.submit') }}</Button>
            </form>
            <div class="auth-links">
                <span
                    >{{ t('auth.register.has_account') }} <Link href="/masuk">{{ t('nav.login') }}</Link></span
                >
            </div>
        </section>
    </AppShell>
</template>
