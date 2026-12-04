import { createI18n } from 'vue-i18n';
import en from './en.json';
import id from './id.json';

export const SUPPORTED_LOCALES = ['id', 'en'];

export function createAppI18n(locale) {
    return createI18n({
        legacy: false,
        locale: SUPPORTED_LOCALES.includes(locale) ? locale : 'id',
        fallbackLocale: 'id',
        messages: { id, en },
    });
}

// `localeRef` = ref locale komposer global vue-i18n (useI18n().locale).
export function applyLocale(localeRef, locale) {
    if (!SUPPORTED_LOCALES.includes(locale)) {
        return;
    }
    localeRef.value = locale;
    document.documentElement.lang = locale;
}
