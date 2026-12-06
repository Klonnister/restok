<script setup lang="ts">
import { usePage, useForm, Link } from '@inertiajs/vue3'
import { getInitials } from '@/composables/useInitials'
import { useColorMode } from '@vueuse/core'
import { computed } from 'vue'

const page = usePage<{ auth: { user: { name: string; email: string } } }>()
const user = computed(() => page.props.auth?.user)
const initials = computed(() => getInitials(user.value?.name))

const logoutForm = useForm({})
function logout() {
    logoutForm.post('/logout')
}

const colorMode = useColorMode()
const isDark = computed(() => colorMode.value === 'dark')

function toggleDark() {
    colorMode.value = isDark.value ? 'light' : 'dark'
    document.cookie = `appearance=${colorMode.value}; path=/; max-age=31536000; SameSite=Lax`
}

const navGroups = [
    {
        label: 'Catálogo',
        items: [
            { label: 'Productos',  href: '/productos',      icon: 'i-lucide-package' },
            { label: 'Categorías', href: '/categorias',     icon: 'i-lucide-layers' },
            { label: 'Tipos',      href: '/tipos-producto', icon: 'i-lucide-folder' },
            { label: 'Marcas',     href: '/marcas',         icon: 'i-lucide-tag' },
            { label: 'Combos',     href: '/combos',         icon: 'i-lucide-boxes' },
        ],
    },
    {
        label: 'Operaciones',
        items: [
            { label: 'Pedidos',  href: '/pedidos',  icon: 'i-lucide-shopping-cart' },
            { label: 'Clientes', href: '/clientes', icon: 'i-lucide-users' },
        ],
    },
    {
        label: 'Configuración',
        items: [
            { label: 'Web',      href: '/web',      icon: 'i-lucide-globe' },
            { label: 'Usuarios', href: '/usuarios', icon: 'i-lucide-user-cog' },
            { label: 'Horario',  href: '/horario',  icon: 'i-lucide-clock' },
        ],
    },
]
</script>

<template>
    <UApp :toaster="{ position: 'top-center' }">
    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <aside class="w-56 rk-bg-elevated flex flex-col fixed inset-y-0 left-0 z-10">
            <!-- Usuario -->
            <Link
                href="/configuraciones/perfil"
                class="p-4 flex items-center gap-3 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors"
            >
                <div class="w-9 h-9 rounded-full bg-zinc-200 dark:bg-zinc-700 flex items-center justify-center text-sm font-semibold shrink-0 rk-text-strong">
                    {{ initials }}
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-medium truncate rk-text-strong">{{ user?.name ?? 'Usuario' }}</p>
                    <p class="text-xs truncate rk-text-muted">Administrador</p>
                </div>
            </Link>

            <!-- Nav -->
            <nav class="flex-1 px-2 py-2 space-y-5">
                <div v-for="group in navGroups" :key="group.label">
                    <p class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-wider rk-text-muted border-b rk-border-muted mb-1">
                        {{ group.label }}
                    </p>
                    <div class="space-y-0.5">
                        <a
                            v-for="item in group.items"
                            :key="item.href"
                            :href="item.href"
                            class="flex items-center gap-2.5 px-3 py-2 rounded text-sm transition-colors"
                            :class="page.url.startsWith(item.href)
                                ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                        >
                            <UIcon :name="item.icon" class="w-4 h-4 shrink-0" />
                            {{ item.label }}
                        </a>
                    </div>
                </div>
            </nav>

            <!-- Dark mode toggle + Logout -->
            <div class="p-2 space-y-0.5">
                <button
                    type="button"
                    class="w-full flex items-center gap-2.5 px-3 py-2 rounded text-sm rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors"
                    @click="toggleDark"
                >
                    <UIcon :name="isDark ? 'i-lucide-sun' : 'i-lucide-moon'" class="w-4 h-4 shrink-0" />
                    {{ isDark ? 'Modo claro' : 'Modo oscuro' }}
                </button>

                <form @submit.prevent="logout">
                    <button
                        type="submit"
                        class="w-full flex items-center gap-2.5 px-3 py-2 rounded text-sm rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors"
                    >
                        <UIcon name="i-lucide-log-out" class="w-4 h-4 shrink-0" />
                        Cerrar sesión
                    </button>
                </form>
            </div>
        </aside>

        <!-- Contenido -->
        <main class="flex-1 ml-56 rk-bg-surface min-h-screen">
            <slot />
        </main>
    </div>
    </UApp>
</template>
