<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Button from '../../Components/Button.vue';

defineProps({ status: { type: String, default: null } });

const { t } = useI18n();
const form = useForm({});
</script>

<template>
    <Head :title="t('auth.verify.title')" />
    <AppShell>
        <section class="auth-card">
            <h1 class="auth-card__title">{{ t('auth.verify.title') }}</h1>
            <p class="auth-card__intro">{{ t('auth.verify.intro') }}</p>
            <p v-if="status" class="auth-card__status" role="status">{{ status }}</p>
            <form class="auth-form" @submit.prevent="form.post('/email/verifikasi/kirim')">
                <Button type="submit" variant="secondary" :busy="form.processing">{{ t('auth.verify.resend') }}</Button>
            </form>
        </section>
    </AppShell>
</template>
