import '../css/app.css'

import 'swiper/css'
import 'swiper/css/navigation'
import 'swiper/css/pagination'
import 'jsvectormap/dist/jsvectormap.css'
import 'flatpickr/dist/flatpickr.css'

import { createInertiaApp } from '@inertiajs/vue3'
import {
    createApp,
    h,
    type DefineComponent,
} from 'vue'

import ThemeProvider from '@/components/layout/ThemeProvider.vue'
import SidebarProvider from '@/components/layout/SidebarProvider.vue'

const appName =
    import.meta.env.VITE_APP_NAME ?? 'Repair Shop'

const pages = import.meta.glob<{
    default: DefineComponent
}>('./Pages/**/*.vue')

createInertiaApp({
    title: (title) => {
        return title
            ? `${title} | ${appName}`
            : appName
    },

    resolve: async (name) => {
        const path = `./Pages/${name}.vue`
        const pageImporter = pages[path]

        if (!pageImporter) {
            throw new Error(
                `Inertia page not found: ${path}`,
            )
        }

        const page = await pageImporter()

        return page.default
    },

    setup({ el, App, props, plugin }) {
        const application = createApp({
            render: () =>
                h(ThemeProvider, null, {
                    default: () =>
                        h(SidebarProvider, null, {
                            default: () => h(App, props),
                        }),
                }),
        })

        application.use(plugin)
        application.mount(el)
    },
})