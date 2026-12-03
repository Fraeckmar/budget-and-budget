import { createInertiaApp } from '@inertiajs/vue3';
import { createPinia } from 'pinia';
import { createApp, h } from 'vue';
import VueApexCharts from 'vue3-apexcharts';
import { ZiggyVue } from 'ziggy-js';
import vuetify from './plugins/vuetify';
import '../css/app.css';

createInertiaApp({
    title: (title) => (title ? `${title} | EFBAS` : 'EFBAS'),
    resolve: (name) => {
        const pages = import.meta.glob('./views/**/*.vue', { eager: true });
        return pages[`./views/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        const pinia = createPinia();

        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .use(vuetify)
            .use(pinia)
            .use(VueApexCharts)
            .mount(el);
    },
    progress: {
        color: '#1e88e5',
        showSpinner: true,
    },
});
