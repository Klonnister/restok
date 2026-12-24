<script setup lang="ts">
import { usePage, useForm, router, Link } from '@inertiajs/vue3'
import { useColorMode } from '@vueuse/core'
import { useToast } from '@nuxt/ui/composables/useToast'
import { computed, ref, watch } from 'vue'
import { useProductTypeStore } from '@/stores/productType'

type ProductType = { id: number; code: string; icon: string | null; accepts_orders: boolean; accepts_brand: boolean; accepts_category: boolean; accepts_dine_in: boolean; name: string }

const page = usePage<{
    auth:         { user: { name: string; email: string }; permissions: string[] }
    productTypes: ProductType[]
    flash:        { error?: string; success?: string }
}>()

function can(permission: string): boolean {
    return (page.props.auth?.permissions ?? []).includes(permission)
}

const toast = useToast()

watch(() => page.props.flash?.error, (msg) => {
    if (msg) toast.add({ title: msg, color: 'error' })
}, { immediate: true })

watch(() => page.props.flash?.success, (msg) => {
    if (msg) toast.add({ title: msg, color: 'success' })
}, { immediate: true })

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

const typeStore = useProductTypeStore()

watch(() => page.props.productTypes, (types) => {
    if (types?.length) typeStore.initialize(types)
}, { immediate: true })

const productTypes  = computed(() => typeStore.types)
const currentTypeId = computed(() => typeStore.currentTypeId)
const currentType   = computed(() => typeStore.currentType)

const switcherOpen = ref(false)

function switchType(id: number) {
    typeStore.setType(id)
    switcherOpen.value = false
    const catalogPaths = ['/productos', '/categorias', '/marcas', '/pedidos', '/combos']
    if (catalogPaths.some(p => window.location.pathname.startsWith(p))) {
        router.visit(`${window.location.pathname}?tipo=${id}`, { preserveState: false })
    }
}

// ─── Nav ──────────────────────────────────────────────────────────────────────

const catalogItems = computed(() => [
    ...(can('bundles.read') ? [{ label: 'Combos', path: '/combos', href: '/combos', icon: 'i-lucide-boxes' }] : []),
])

const productChildren = computed(() => [
    ...(can('categories.read') && currentType.value?.accepts_category !== false
        ? [{ label: 'Categorías', path: '/categorias',     href: `/categorias?tipo=${currentTypeId.value}`,     icon: 'i-lucide-layers' }]
        : []),
    ...(can('brands.read') && currentType.value?.accepts_brand !== false
        ? [{ label: 'Marcas',     path: '/marcas',         href: `/marcas?tipo=${currentTypeId.value}`,         icon: 'i-lucide-tag'    }]
        : []),
    ...(can('types.read')
        ? [{ label: 'Tipos',      path: '/tipos-producto', href: '/tipos-producto', icon: 'i-lucide-folder' }]
        : []),
])

const staticGroups = computed(() => [
    {
        label: 'Operaciones',
        items: [
            ...(can('orders.read') && currentType.value?.accepts_orders !== false
                ? [{ label: 'Pedidos', path: '/pedidos', href: `/pedidos?tipo=${currentTypeId.value}`, icon: 'i-lucide-shopping-cart' }]
                : []),
            ...(can('customers.read') ? [{ label: 'Clientes', path: '/clientes', href: '/clientes', icon: 'i-lucide-users' }] : []),
            ...(can('coupons.read') ? [{ label: 'Cupones', path: '/cupones', href: '/cupones', icon: 'i-lucide-ticket-percent' }] : []),
        ],
    },
])

const visibleStaticGroups = computed(() => staticGroups.value.filter(g => g.items.length > 0))

const webChildren = computed(() => [
    ...(can('schedule.read') ? [{ label: 'Horario', path: '/horario', href: '/horario', icon: 'i-lucide-clock' }] : []),
])

const userChildren = [
    { label: 'Roles', path: '/usuarios/roles', href: '/usuarios/roles', icon: 'i-lucide-shield-check' },
]

function isActive(path: string) {
    return page.url.split('?')[0].startsWith(path)
}

const isProductChildActive = computed(() =>
    isActive('/categorias') || isActive('/marcas') || isActive('/tipos-producto')
)

const isUserChildActive = computed(() => isActive('/usuarios/roles'))
const isWebChildActive  = computed(() => isActive('/horario'))
const isIaActive        = computed(() => isActive('/ia'))

const iaChildren = computed(() => [
    ...(can('ai.usage.read')     ? [{ label: 'Uso',       path: '/ia/uso',       href: '/ia/uso',       icon: 'i-lucide-activity'        }] : []),
    { label: 'Plantillas', path: '/ia/templates', href: '/ia/templates', icon: 'i-lucide-layout-template' },
])

const productsOpen    = ref(isProductChildActive.value)
const mobileProdOpen  = ref(isProductChildActive.value)
const usersOpen       = ref(isUserChildActive.value)
const mobileUsersOpen = ref(isUserChildActive.value)
const webOpen         = ref(isWebChildActive.value)
const mobileWebOpen   = ref(isWebChildActive.value)
const iaOpen          = ref(isIaActive.value)
const mobileIaOpen    = ref(isIaActive.value)

function toggleProducts() {
    productsOpen.value = !productsOpen.value
}

function toggleUsers() {
    usersOpen.value = !usersOpen.value
}

function toggleWeb() {
    webOpen.value = !webOpen.value
}

function toggleIa() {
    iaOpen.value = !iaOpen.value
}

const mobileMenuOpen = ref(false)

watch(() => page.url, () => { mobileMenuOpen.value = false })
</script>

<template>
    <UApp :toaster="{ position: 'top-center' }">
    <div class="min-h-screen flex">
        <!-- ── Top bar mobile ─────────────────────────────────────────── -->
        <div class="lg:hidden fixed top-0 inset-x-0 z-40 h-14 rk-bg-elevated border-b rk-border-muted flex items-center justify-between px-4">
            <img src="/images/logos/logo-color.png" alt="Logo" class="h-8 w-auto object-contain" />
            <button
                type="button"
                class="p-2 rounded rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors"
                @click="mobileMenuOpen = !mobileMenuOpen"
            >
                <UIcon :name="mobileMenuOpen ? 'i-lucide-x' : 'i-lucide-menu'" class="w-5 h-5" />
            </button>
        </div>

        <!-- Menú mobile -->
        <USlideover
            v-model:open="mobileMenuOpen"
            side="top"
            :ui="{ content: 'top-14 max-h-[calc(100dvh-56px)] rounded-b-2xl', overlay: 'top-14' }"
        >
            <template #content>
                <nav class="px-3 py-4 space-y-5 overflow-y-auto h-full">

                    <!-- Switcher de tipo -->
                    <div v-if="productTypes.length > 1" class="relative">
                        <button
                            type="button"
                            class="w-full flex items-center justify-between px-3 py-2.5 rounded border rk-border-card text-sm rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors"
                            @click="switcherOpen = !switcherOpen"
                        >
                            <span class="flex items-center gap-2 font-medium truncate">
                                <UIcon v-if="currentType?.icon" :name="`i-${currentType.icon}`" class="w-4 h-4 shrink-0" />
                                {{ currentType?.name ?? '—' }}
                            </span>
                            <UIcon :name="switcherOpen ? 'i-lucide-chevron-up' : 'i-lucide-chevron-down'" class="w-4 h-4 shrink-0 ml-1" />
                        </button>
                        <div v-if="switcherOpen" class="mt-1 rounded border rk-border-card rk-bg-elevated shadow-md overflow-hidden">
                            <button
                                v-for="type in productTypes"
                                :key="type.id"
                                type="button"
                                class="w-full text-left px-4 py-2.5 text-sm transition-colors flex items-center gap-2"
                                :class="type.id === currentTypeId
                                    ? 'rk-text-strong font-semibold bg-zinc-100 dark:bg-zinc-800'
                                    : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                @click="switchType(type.id)"
                            >
                                <UIcon v-if="type.icon" :name="`i-${type.icon}`" class="w-4 h-4 shrink-0" />
                                <span v-else class="w-4 h-4 shrink-0" />
                                {{ type.name }}
                            </button>
                        </div>
                    </div>

                    <!-- Catálogo -->
                    <div>
                        <p class="px-2 pb-1.5 text-[10px] font-semibold uppercase tracking-wider rk-text-muted border-b rk-border-muted mb-1.5">Catálogo</p>
                        <div class="space-y-0.5">
                            <!-- Productos expandible -->
                            <div v-if="can('products.read')">
                                <div class="relative">
                                    <a
                                        :href="`/productos?tipo=${currentTypeId}`"
                                        class="flex items-center gap-3 px-3 py-2.5 pr-10 rounded text-sm transition-colors"
                                        :class="isActive('/productos')
                                            ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                            : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                    >
                                        <UIcon name="i-lucide-package" class="w-5 h-5 shrink-0" />
                                        Productos
                                    </a>
                                    <button
                                        v-if="productChildren.length > 0"
                                        type="button"
                                        class="absolute right-0 top-0 h-full px-3 flex items-center rounded-r transition-colors"
                                        :class="isActive('/productos')
                                            ? 'text-white dark:text-zinc-900 hover:bg-white/10 dark:hover:bg-black/10'
                                            : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                        @click="mobileProdOpen = !mobileProdOpen"
                                    >
                                        <UIcon :name="mobileProdOpen ? 'i-lucide-chevron-up' : 'i-lucide-chevron-down'" class="w-4 h-4" />
                                    </button>
                                </div>
                                <div v-if="mobileProdOpen" class="mt-0.5 ml-4 pl-3 border-l rk-border-muted space-y-0.5">
                                    <a
                                        v-for="child in productChildren"
                                        :key="child.path"
                                        :href="child.href"
                                        class="flex items-center gap-3 px-2 py-2 rounded text-sm transition-colors"
                                        :class="isActive(child.path)
                                            ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                            : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                    >
                                        <UIcon :name="child.icon" class="w-4 h-4 shrink-0" />
                                        {{ child.label }}
                                    </a>
                                </div>
                            </div>
                            <!-- Resto catálogo (Combos) -->
                            <a
                                v-for="item in catalogItems"
                                :key="item.path"
                                :href="item.href"
                                class="flex items-center gap-3 px-3 py-2.5 rounded text-sm transition-colors"
                                :class="isActive(item.path)
                                    ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                    : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                            >
                                <UIcon :name="item.icon" class="w-5 h-5 shrink-0" />
                                {{ item.label }}
                            </a>
                        </div>
                    </div>

                    <!-- Operaciones -->
                    <div>
                        <p class="px-2 pb-1.5 text-[10px] font-semibold uppercase tracking-wider rk-text-muted border-b rk-border-muted mb-1.5">Operaciones</p>
                        <div class="space-y-0.5">
                            <a
                                v-for="item in visibleStaticGroups[0]?.items ?? []"
                                :key="item.path"
                                :href="item.href"
                                class="flex items-center gap-3 px-3 py-2.5 rounded text-sm transition-colors"
                                :class="isActive(item.path)
                                    ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                    : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                            >
                                <UIcon :name="item.icon" class="w-5 h-5 shrink-0" />
                                {{ item.label }}
                            </a>

                            <!-- IA expandible -->
                            <div v-if="can('ai.text.create') || can('ai.image.create')">
                                <div class="relative">
                                    <a
                                        href="/ia"
                                        class="flex items-center gap-3 px-3 py-2.5 pr-10 rounded text-sm transition-colors"
                                        :class="isIaActive
                                            ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                            : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                    >
                                        <UIcon name="i-lucide-sparkles" class="w-5 h-5 shrink-0" />
                                        IA
                                    </a>
                                    <button
                                        type="button"
                                        class="absolute right-0 top-0 h-full px-3 flex items-center rounded-r transition-colors"
                                        :class="isIaActive
                                            ? 'text-white dark:text-zinc-900 hover:bg-white/10 dark:hover:bg-black/10'
                                            : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                        @click="mobileIaOpen = !mobileIaOpen"
                                    >
                                        <UIcon :name="mobileIaOpen ? 'i-lucide-chevron-up' : 'i-lucide-chevron-down'" class="w-4 h-4" />
                                    </button>
                                </div>
                                <div v-if="mobileIaOpen" class="mt-0.5 ml-4 pl-3 border-l rk-border-muted space-y-0.5">
                                    <a
                                        v-for="child in iaChildren"
                                        :key="child.path"
                                        :href="child.href"
                                        class="flex items-center gap-3 px-2 py-2 rounded text-sm transition-colors"
                                        :class="page.url.split('?')[0] === child.path
                                            ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                            : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                    >
                                        <UIcon :name="child.icon" class="w-4 h-4 shrink-0" />
                                        {{ child.label }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Configuración -->
                    <div>
                        <p class="px-2 pb-1.5 text-[10px] font-semibold uppercase tracking-wider rk-text-muted border-b rk-border-muted mb-1.5">Configuración</p>
                        <div class="space-y-0.5">

                            <!-- Web (expandible con Horario) -->
                            <div v-if="can('web.read')">
                                <div class="relative">
                                    <a
                                        href="/web"
                                        class="flex items-center gap-3 px-3 py-2.5 pr-10 rounded text-sm transition-colors"
                                        :class="isActive('/web')
                                            ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                            : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                    >
                                        <UIcon name="i-lucide-globe" class="w-5 h-5 shrink-0" />
                                        Web
                                    </a>
                                    <button
                                        v-if="webChildren.length > 0"
                                        type="button"
                                        class="absolute right-0 top-0 h-full px-3 flex items-center rounded-r transition-colors"
                                        :class="isActive('/web')
                                            ? 'text-white dark:text-zinc-900 hover:bg-white/10 dark:hover:bg-black/10'
                                            : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                        @click="mobileWebOpen = !mobileWebOpen"
                                    >
                                        <UIcon :name="mobileWebOpen ? 'i-lucide-chevron-up' : 'i-lucide-chevron-down'" class="w-4 h-4" />
                                    </button>
                                </div>
                                <div v-if="mobileWebOpen" class="mt-0.5 ml-4 pl-3 border-l rk-border-muted space-y-0.5">
                                    <a
                                        v-for="child in webChildren"
                                        :key="child.path"
                                        :href="child.href"
                                        class="flex items-center gap-3 px-2 py-2 rounded text-sm transition-colors"
                                        :class="isActive(child.path)
                                            ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                            : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                    >
                                        <UIcon :name="child.icon" class="w-4 h-4 shrink-0" />
                                        {{ child.label }}
                                    </a>
                                </div>
                            </div>

                            <!-- Usuarios -->
                            <template v-if="can('users.read')">
                                <div>
                                    <div class="relative">
                                        <a
                                            href="/usuarios"
                                            class="flex items-center gap-3 px-3 py-2.5 pr-10 rounded text-sm transition-colors"
                                            :class="isActive('/usuarios')
                                                ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                                : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                        >
                                            <UIcon name="i-lucide-user-cog" class="w-5 h-5 shrink-0" />
                                            Usuarios
                                        </a>
                                        <button
                                            v-if="can('roles.read')"
                                            type="button"
                                            class="absolute right-0 top-0 h-full px-3 flex items-center rounded-r transition-colors"
                                            :class="isActive('/usuarios')
                                                ? 'text-white dark:text-zinc-900 hover:bg-white/10 dark:hover:bg-black/10'
                                                : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                            @click="mobileUsersOpen = !mobileUsersOpen"
                                        >
                                            <UIcon :name="mobileUsersOpen ? 'i-lucide-chevron-up' : 'i-lucide-chevron-down'" class="w-4 h-4" />
                                        </button>
                                    </div>
                                    <div v-if="mobileUsersOpen && can('roles.read')" class="mt-0.5 ml-4 pl-3 border-l rk-border-muted space-y-0.5">
                                        <a
                                            v-for="child in userChildren"
                                            :key="child.path"
                                            :href="child.href"
                                            class="flex items-center gap-3 px-2 py-2 rounded text-sm transition-colors"
                                            :class="isActive(child.path)
                                                ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                                : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                        >
                                            <UIcon :name="child.icon" class="w-4 h-4 shrink-0" />
                                            {{ child.label }}
                                        </a>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Dark mode + logout -->
                    <div class="border-t rk-border-muted pt-3 space-y-0.5">
                        <button
                            type="button"
                            class="w-full flex items-center gap-3 px-3 py-2.5 rounded text-sm rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors"
                            @click="toggleDark"
                        >
                            <UIcon :name="isDark ? 'i-lucide-sun' : 'i-lucide-moon'" class="w-5 h-5 shrink-0" />
                            {{ isDark ? 'Modo claro' : 'Modo oscuro' }}
                        </button>
                        <form @submit.prevent="logout">
                            <button
                                type="submit"
                                class="w-full flex items-center gap-3 px-3 py-2.5 rounded text-sm rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors"
                            >
                                <UIcon name="i-lucide-log-out" class="w-5 h-5 shrink-0" />
                                Cerrar sesión
                            </button>
                        </form>
                    </div>
                </nav>
            </template>
        </USlideover>

        <!-- Sidebar (solo desktop) -->
        <aside class="w-56 rk-bg-elevated flex-col fixed inset-y-0 left-0 z-10 hidden lg:flex">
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

                        <!-- Productos (expandible) -->
                        <div v-if="can('products.read')">
                            <div class="relative">
                                <a
                                    :href="`/productos?tipo=${currentTypeId}`"
                                    class="flex items-center gap-2.5 px-3 py-2 pr-8 rounded text-sm transition-colors"
                                    :class="isActive('/productos')
                                        ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                        : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                >
                                    <UIcon name="i-lucide-package" class="w-4 h-4 shrink-0" />
                                    Productos
                                </a>
                                <button
                                    v-if="productChildren.length > 0"
                                    type="button"
                                    class="absolute right-0 top-0 h-full px-2.5 flex items-center rounded-r transition-colors"
                                    :class="isActive('/productos')
                                        ? 'text-white dark:text-zinc-900 hover:bg-white/10 dark:hover:bg-black/10'
                                        : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                    @click="toggleProducts"
                                >
                                    <UIcon
                                        :name="productsOpen ? 'i-lucide-chevron-up' : 'i-lucide-chevron-down'"
                                        class="w-3 h-3"
                                    />
                                </button>
                            </div>

                            <!-- Hijos -->
                            <div v-if="productsOpen" class="mt-0.5 ml-3 pl-2.5 border-l rk-border-muted space-y-0.5">
                                <a
                                    v-for="child in productChildren"
                                    :key="child.path"
                                    :href="child.href"
                                    class="flex items-center gap-2 px-2 py-1.5 rounded text-sm transition-colors"
                                    :class="isActive(child.path)
                                        ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                        : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                >
                                    <UIcon :name="child.icon" class="w-3.5 h-3.5 shrink-0" />
                                    {{ child.label }}
                                </a>
                            </div>
                        </div>

                        <!-- Resto del catálogo (Combos) -->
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

                <!-- Operaciones -->
                <div>
                    <p class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-wider rk-text-muted border-b rk-border-muted mb-1">
                        Operaciones
                    </p>
                    <div class="space-y-0.5">
                        <a
                            v-for="item in visibleStaticGroups[0]?.items ?? []"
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

                        <!-- IA expandible -->
                        <div v-if="can('ai.text.create') || can('ai.image.create')">
                            <div class="relative">
                                <a
                                    href="/ia"
                                    class="flex items-center gap-2.5 px-3 py-2 pr-8 rounded text-sm transition-colors"
                                    :class="isIaActive
                                        ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                        : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                >
                                    <UIcon name="i-lucide-sparkles" class="w-4 h-4 shrink-0" />
                                    IA
                                </a>
                                <button
                                    type="button"
                                    class="absolute right-0 top-0 h-full px-2.5 flex items-center rounded-r transition-colors"
                                    :class="isIaActive
                                        ? 'text-white dark:text-zinc-900 hover:bg-white/10 dark:hover:bg-black/10'
                                        : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                    @click="toggleIa"
                                >
                                    <UIcon :name="iaOpen ? 'i-lucide-chevron-up' : 'i-lucide-chevron-down'" class="w-3 h-3" />
                                </button>
                            </div>
                            <div v-if="iaOpen" class="mt-0.5 ml-3 pl-2.5 border-l rk-border-muted space-y-0.5">
                                <a
                                    v-for="child in iaChildren"
                                    :key="child.path"
                                    :href="child.href"
                                    class="flex items-center gap-2 px-2 py-1.5 rounded text-sm transition-colors"
                                    :class="page.url.split('?')[0] === child.path
                                        ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                        : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                >
                                    <UIcon :name="child.icon" class="w-3.5 h-3.5 shrink-0" />
                                    {{ child.label }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Configuración -->
                <div>
                    <p class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-wider rk-text-muted border-b rk-border-muted mb-1">
                        Configuración
                    </p>
                    <div class="space-y-0.5">

                        <!-- Web (expandible con Horario) -->
                        <div v-if="can('web.read')">
                            <div class="relative">
                                <a
                                    href="/web"
                                    class="flex items-center gap-2.5 px-3 py-2 pr-8 rounded text-sm transition-colors"
                                    :class="isActive('/web')
                                        ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                        : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                >
                                    <UIcon name="i-lucide-globe" class="w-4 h-4 shrink-0" />
                                    Web
                                </a>
                                <button
                                    v-if="webChildren.length > 0"
                                    type="button"
                                    class="absolute right-0 top-0 h-full px-2.5 flex items-center rounded-r transition-colors"
                                    :class="isActive('/web')
                                        ? 'text-white dark:text-zinc-900 hover:bg-white/10 dark:hover:bg-black/10'
                                        : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                    @click="toggleWeb"
                                >
                                    <UIcon :name="webOpen ? 'i-lucide-chevron-up' : 'i-lucide-chevron-down'" class="w-3 h-3" />
                                </button>
                            </div>
                            <div v-if="webOpen" class="mt-0.5 ml-3 pl-2.5 border-l rk-border-muted space-y-0.5">
                                <a
                                    v-for="child in webChildren"
                                    :key="child.path"
                                    :href="child.href"
                                    class="flex items-center gap-2 px-2 py-1.5 rounded text-sm transition-colors"
                                    :class="isActive(child.path)
                                        ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                        : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                >
                                    <UIcon :name="child.icon" class="w-3.5 h-3.5 shrink-0" />
                                    {{ child.label }}
                                </a>
                            </div>
                        </div>

                        <!-- Usuarios -->
                        <template v-if="can('users.read')">
                            <div>
                                <div class="relative">
                                    <a
                                        href="/usuarios"
                                        class="flex items-center gap-2.5 px-3 py-2 pr-8 rounded text-sm transition-colors"
                                        :class="isActive('/usuarios')
                                            ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                            : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                    >
                                        <UIcon name="i-lucide-user-cog" class="w-4 h-4 shrink-0" />
                                        Usuarios
                                    </a>
                                    <button
                                        v-if="can('roles.read')"
                                        type="button"
                                        class="absolute right-0 top-0 h-full px-2.5 flex items-center rounded-r transition-colors"
                                        :class="isActive('/usuarios')
                                            ? 'text-white dark:text-zinc-900 hover:bg-white/10 dark:hover:bg-black/10'
                                            : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                        @click="toggleUsers"
                                    >
                                        <UIcon :name="usersOpen ? 'i-lucide-chevron-up' : 'i-lucide-chevron-down'" class="w-3 h-3" />
                                    </button>
                                </div>
                                <div v-if="usersOpen && can('roles.read')" class="mt-0.5 ml-3 pl-2.5 border-l rk-border-muted space-y-0.5">
                                    <a
                                        v-for="child in userChildren"
                                        :key="child.path"
                                        :href="child.href"
                                        class="flex items-center gap-2 px-2 py-1.5 rounded text-sm transition-colors"
                                        :class="isActive(child.path)
                                            ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                            : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                    >
                                        <UIcon :name="child.icon" class="w-3.5 h-3.5 shrink-0" />
                                        {{ child.label }}
                                    </a>
                                </div>
                            </div>
                        </template>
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
        <main class="flex-1 min-w-0 lg:ml-56 rk-bg-surface min-h-screen pt-14 lg:pt-0">
            <slot />
        </main>
    </div>
    </UApp>
</template>
