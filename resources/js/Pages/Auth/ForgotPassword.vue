<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Button from '../../Components/Button.vue';
import FormField from '../../Components/FormField.vue';

defineProps({ status: { type: String, default: null } });

const { t } = useI18n();
const form = useForm({ email: '' });
</script>

<template>
    <Head :title="t('auth.forgot.title')" />
    <AppShell>
        <section class="auth-card">
            <h1 class="auth-card__title">{{ t('auth.forgot.title') }}</h1>
            <p class="auth-card__intro">{{ t('auth.forgot.intro') }}</p>
            <p v-if="status" class="auth-card__status" role="status">{{ status }}</p>
            <form class="auth-form" novalidate @submit.prevent="form.post('/sandi/lupa')">
                <FormField
                    v-model="form.email"
                    :label="t('field.email')"
                    type="email"
                    autocomplete="email"
                    required
                    :error="form.errors.email"
                />
                <Button type="submit" :busy="form.processing">{{ t('auth.forgot.submit') }}</Button>
            </form>
            <div class="auth-links">
                <Link href="/masuk">{{ t('auth.forgot.back') }}</Link>
            </div>
        </section>
    </AppShell>
</template>
