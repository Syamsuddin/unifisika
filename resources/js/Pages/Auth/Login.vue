<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Button from '../../Components/Button.vue';
import FormField from '../../Components/FormField.vue';

defineProps({ status: { type: String, default: null } });

const { t } = useI18n();
const form = useForm({ email: '', password: '', remember: false });

function submit() {
    form.post('/masuk', { onFinish: () => form.reset('password') });
}
</script>

<template>
    <Head :title="t('auth.login.title')" />
    <AppShell>
        <section class="auth-card">
            <header class="identity">
                <h1 class="identity__name">{{ t('app.name') }}</h1>
                <p class="identity__tagline">{{ t('app.tagline') }}</p>
            </header>
            <h2 class="auth-card__title">{{ t('auth.login.title') }}</h2>
            <p v-if="status" class="auth-card__status" role="status">{{ status }}</p>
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
                    autocomplete="current-password"
                    required
                    :error="form.errors.password"
                />
                <FormField v-model="form.remember" as="checkbox" :label="t('field.remember')" />
                <Button type="submit" :busy="form.processing">{{ t('auth.login.submit') }}</Button>
            </form>
            <p class="divider">{{ t('auth.login.or') }}</p>
            <a href="/masuk/google" class="google">{{ t('auth.login.google') }}</a>
            <div class="auth-links">
                <Link href="/sandi/lupa">{{ t('auth.login.forgot') }}</Link>
                <span
                    >{{ t('auth.login.no_account') }} <Link href="/daftar">{{ t('nav.register') }}</Link></span
                >
            </div>
        </section>
    </AppShell>
</template>

<style scoped>
.identity {
    display: grid;
    gap: var(--sp-2);
    padding-bottom: var(--sp-4);
    border-bottom: var(--bw);
}
.identity__name {
    font-size: var(--fs-6);
}
.identity__tagline {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-2);
}
.divider {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
    text-align: center;
}
.google {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: var(--hit);
    border: var(--bw);
    border-radius: var(--r-control);
    color: var(--ink);
    font-weight: var(--fw-semibold);
    text-decoration: none;
    transition: border-color var(--t-hover);
}
.google:hover {
    border-color: var(--acc);
}
</style>
