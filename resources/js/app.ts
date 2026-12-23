import { createInertiaApp } from '@inertiajs/vue3';
import ui from '@nuxt/ui/vue-plugin';
import { createPinia } from 'pinia';
import { createMemoryHistory, createRouter } from 'vue-router';

const appName = import.meta.env.VITE_APP_NAME || 'Restok';

const pages = import.meta.glob('./pages/**/*.vue', { eager: true });

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => {
        const parts = name.split('/');
        const filename = parts.pop()!;
        const dir = parts.map((p) => p.toLowerCase()).join('/');
        const key = dir
            ? `./pages/${dir}/${filename}.vue`
            : `./pages/${filename}.vue`;
        return pages[key] as any;
    },
    withApp: (app) => {
        const router = createRouter({
            history: createMemoryHistory(),
            routes: [{ path: '/:pathMatch(.*)*', component: {} }],
        });
        app.use(createPinia());
        app.use(router);
        app.use(ui);
    },
    progress: {
        color: '#4B5563',
    },
});
