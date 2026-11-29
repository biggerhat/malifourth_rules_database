import AppLayout from '@/layouts/AppLayout.vue';
import { createInertiaApp, Head, Link } from '@inertiajs/vue3';
import createServer from '@inertiajs/vue3/server';
import { renderToString } from '@vue/server-renderer';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createSSRApp, DefineComponent, h } from 'vue';
import { route as ziggyRoute, ZiggyVue } from 'ziggy-js';

const appName = import.meta.env.VITE_APP_NAME || 'Malifaux 4th Edition Rules Compendium';

createServer(
    (page) => {
        const ziggy = {
            ...page.props.ziggy,
            location: new URL(page.props.ziggy.location),
        };

        // Components call `route()` from <script setup>, which expects the global the browser gets from
        // the @routes Blade tag. There is no such global in the SSR process, so every render threw
        // "route is not defined" and Inertia silently fell back to client-side rendering.
        // Safe as a shared global: the SSR server renders one request at a time per worker.
        (globalThis as any).route = (name?: any, params?: any, absolute?: boolean) => ziggyRoute(name, params, absolute, ziggy as any);

        return createInertiaApp({
            page,
            render: renderToString,
            title: (title) => (!title || title === appName ? appName : `${title} - ${appName}`),
            resolve: resolvePage,
            setup: ({ App, props, plugin }) =>
                createSSRApp({ render: () => h(App, props) })
                    .use(plugin)
                    .use(ZiggyVue, ziggy)
                    .component('Link', Link)
                    .component('Head', Head),
        });
    },
    { cluster: true },
);

async function resolvePage(name: string) {
    const pages = import.meta.glob<DefineComponent>('./pages/**/*.vue');
    const page: any = await resolvePageComponent<DefineComponent>(`./pages/${name}.vue`, pages);
    // Mirror app.ts so server and client render the same layout.
    page.default.layout = page.default.layout || AppLayout;

    return page;
}
