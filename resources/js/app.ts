import '../css/app.css';

import { createInertiaApp, Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from 'ziggy-js';
import { initializeTheme } from './composables/useAppearance';

const appName = import.meta.env.VITE_APP_NAME || 'Malifaux 4th Edition Rules Compendium';

createInertiaApp({
    title: (title) => {
        if (!title || title === appName) {
            return appName;
        }

        return `${title} - ${appName}`;
    },
    // Lazy: each page (and the whole Admin area) is its own chunk instead of one 1.2MB bundle.
    resolve: async (name) => {
        const page: any = await resolvePageComponent(`./pages/${name}.vue`, import.meta.glob('./pages/**/*.vue'));
        page.default.layout = page.default.layout || AppLayout;
        return page;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .component("Link", Link)
            .component("Head", Head)
            .mount(el);
    },
    progress: {
        color: '#dab667',
    },
});

// This will set light / dark mode on page load...
initializeTheme();
