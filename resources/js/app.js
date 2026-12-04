import { createInertiaApp } from '@inertiajs/vue3';
import { createPinia } from 'pinia';
import { createApp, h } from 'vue';
import { createAppI18n } from './i18n';

createInertiaApp({
    title: (title) => (title ? `${title} · UNIFISIKA` : 'UNIFISIKA'),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue');
        return pages[`./Pages/${name}.vue`]();
    },
    setup({ el, App, props, plugin }) {
        // Locale awal dari server; perubahan berikutnya diikuti AppShell dari props halaman.
        const i18n = createAppI18n(props.initialPage.props.locale);

        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(createPinia())
            .use(i18n)
            .mount(el);
    },
});
