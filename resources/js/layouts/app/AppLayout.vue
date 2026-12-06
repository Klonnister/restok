<script setup lang="ts">
import { usePage, useForm, router, Link } from '@inertiajs/vue3'
import { useColorMode } from '@vueuse/core'
import { computed, ref } from 'vue'

type ProductType = { id: number; code: string; icon: string | null; accepts_orders: boolean; name: string }

const page = usePage<{
    auth:          { user: { name: string; email: string } }
    productTypes:  ProductType[]
    currentTypeId: number
}>()

const user = computed(() => page.props.auth?.user)

const logoutForm = useForm({})
function logout() {
    logoutForm.post('/logout')
}

const colorMode = useColorMode()
const isDark    = computed(() => colorMode.value === 'dark')

function toggleDark() {
    colorMode.value = isDark.value ? 'light' : 'dark'
    document.cookie = `appearance=${colorMode.value}; path=/; max-age=31536000; SameSite=Lax`
}

// ─── Type switcher ────────────────────────────────────────────────────────────

const productTypes  = computed(() => page.props.productTypes ?? [])
const currentTypeId = computed(() => page.props.currentTypeId ?? 1)
const currentType   = computed(() => productTypes.value.find(t => t.id === currentTypeId.value))

const switcherOpen = ref(false)

function switchType(typeId: number) {
    switcherOpen.value = false
    const path = window.location.pathname
    router.visit(`${path}?tipo=${typeId}`, { preserveState: false })
}

// ─── Nav ──────────────────────────────────────────────────────────────────────

const catalogItems = computed(() => [
    { label: 'Productos',  path: '/productos',      href: `/productos?tipo=${currentTypeId.value}`,      icon: 'i-lucide-package' },
    { label: 'Categorías', path: '/categorias',     href: `/categorias?tipo=${currentTypeId.value}`,     icon: 'i-lucide-layers' },
    { label: 'Tipos',      path: '/tipos-producto', href: '/tipos-producto',                              icon: 'i-lucide-folder' },
    { label: 'Marcas',     path: '/marcas',         href: `/marcas?tipo=${currentTypeId.value}`,         icon: 'i-lucide-tag' },
    { label: 'Combos',     path: '/combos',         href: `/combos?tipo=${currentTypeId.value}`,         icon: 'i-lucide-boxes' },
])

const staticGroups = computed(() => [
    {
        label: 'Operaciones',
        items: [
            ...(currentType.value?.accepts_orders !== false
                ? [{ label: 'Pedidos', path: '/pedidos', href: '/pedidos', icon: 'i-lucide-shopping-cart' }]
                : []),
            { label: 'Clientes', path: '/clientes', href: '/clientes', icon: 'i-lucide-users' },
        ],
    },
    {
        label: 'Configuración',
        items: [
            { label: 'Web',      path: '/web',      href: '/web',      icon: 'i-lucide-globe' },
            { label: 'Usuarios', path: '/usuarios', href: '/usuarios', icon: 'i-lucide-user-cog' },
            { label: 'Horario',  path: '/horario',  href: '/horario',  icon: 'i-lucide-clock' },
        ],
    },
])

function isActive(path: string) {
    return page.url.split('?')[0].startsWith(path)
}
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
                <img src="/images/logos/logo-color.png" alt="Logo" class="h-10 w-auto shrink-0 object-contain scale-115" />
                <div class="min-w-0">
                    <p class="text-sm font-medium truncate rk-text-strong">{{ user?.name ?? 'Usuario' }}</p>
                    <p class="text-xs truncate rk-text-muted">Administrador</p>
                </div>
            </Link>

            <!-- Nav -->
            <nav class="flex-1 px-2 py-2 space-y-5 overflow-y-auto">

                <!-- Catálogo -->
                <div>
                    <!-- Switcher de tipo -->
                    <div v-if="productTypes.length > 1" class="relative px-1 mb-4">
                        <button
                            type="button"
                            class="w-full flex items-center justify-between px-2 py-1.5 rounded rk-border-card border text-xs rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors"
                            @click="switcherOpen = !switcherOpen"
                        >
                            <span class="flex items-center gap-1.5 font-medium truncate">
                                <UIcon v-if="currentType?.icon" :name="`i-${currentType.icon}`" class="w-3.5 h-3.5 shrink-0" />
                                {{ currentType?.name ?? '—' }}
                            </span>
                            <UIcon
                                :name="switcherOpen ? 'i-lucide-chevron-up' : 'i-lucide-chevron-down'"
                                class="w-3 h-3 shrink-0 ml-1"
                            />
                        </button>

                        <!-- Dropdown tipos -->
                        <div
                            v-if="switcherOpen"
                            class="absolute left-0 right-0 top-full mt-1 z-20 rounded border rk-border-card rk-bg-elevated shadow-md overflow-hidden"
                        >
                            <button
                                v-for="type in productTypes"
                                :key="type.id"
                                type="button"
                                class="w-full text-left px-3 py-2 text-xs transition-colors flex items-center gap-2"
                                :class="type.id === currentTypeId
                                    ? 'rk-text-strong font-semibold bg-zinc-100 dark:bg-zinc-800'
                                    : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                @click="switchType(type.id)"
                            >
                                <UIcon v-if="type.icon" :name="`i-${type.icon}`" class="w-3.5 h-3.5 shrink-0" />
                                <span v-else class="w-3.5 h-3.5 shrink-0" />
                                {{ type.name }}
                            </button>
                        </div>
                    </div>

                    <p class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-wider rk-text-muted border-b rk-border-muted mb-1">
                        Catálogo
                    </p>

                    <div class="space-y-0.5">
                        <a
                            v-for="item in catalogItems"
                            :key="item.path"
                            :href="item.href"
                            class="flex items-center gap-2.5 px-3 py-2 rounded text-sm transition-colors"
                            :class="isActive(item.path)
                                ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                        >
                            <UIcon :name="item.icon" class="w-4 h-4 shrink-0" />
                            {{ item.label }}
                        </a>
                    </div>
                </div>

                <!-- Otros grupos -->
                <div v-for="group in staticGroups" :key="group.label">
                    <p class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-wider rk-text-muted border-b rk-border-muted mb-1">
                        {{ group.label }}
                    </p>
                    <div class="space-y-0.5">
                        <a
                            v-for="item in group.items"
                            :key="item.path"
                            :href="item.href"
                            class="flex items-center gap-2.5 px-3 py-2 rounded text-sm transition-colors"
                            :class="isActive(item.path)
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
