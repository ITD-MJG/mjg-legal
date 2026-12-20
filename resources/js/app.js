import 'basecoat-css/all';
import { createInertiaApp } from '@inertiajs/vue3';
import { createApp, h } from 'vue';
import AppLayout from './Layouts/AppLayout.vue';
import GuestLayout from './Layouts/GuestLayout.vue';

const appName = 'Medquest Legal';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => (name.startsWith('Auth/') ? GuestLayout : AppLayout),
    progress: { color: '#4B5563' },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
});
