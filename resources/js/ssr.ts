import { createInertiaApp } from '@inertiajs/vue3'
import createServer from '@inertiajs/vue3/server'
import ui from '@nuxt/ui/vue-plugin'
import { createPinia } from 'pinia'
import { createSSRApp, h } from 'vue'
import { createMemoryHistory, createRouter } from 'vue-router'
import { renderToString } from 'vue/server-renderer'

const appName = import.meta.env.VITE_APP_NAME || 'Restok'

const pages = import.meta.glob('./pages/**/*.vue', { eager: true })

createServer(page =>
    createInertiaApp({
        page,
        render: renderToString,
        title: (title) => (title ? `${title} - ${appName}` : appName),
        resolve: (name) => {
            const parts = name.split('/')
            const filename = parts.pop()!
            const dir = parts.map((p) => p.toLowerCase()).join('/')
            const key = dir
                ? `./pages/${dir}/${filename}.vue`
                : `./pages/${filename}.vue`
            return pages[key] as any
        },
        setup({ App, props, plugin }) {
            const router = createRouter({
                history: createMemoryHistory(),
                routes: [{ path: '/:pathMatch(.*)*', component: {} }],
            })
            return createSSRApp({ render: () => h(App, props) })
                .use(plugin)
                .use(createPinia())
                .use(router)
                .use(ui)
        },
    }),
)
