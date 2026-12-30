<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { useColorMode } from '@vueuse/core'
import { Link, usePage } from '@inertiajs/vue3'
import { useCartStore } from '@/stores/cart'
import SearchOverlay from '@/components/web/SearchOverlay.vue'
import CartDrawer from '@/components/web/CartDrawer.vue'

const navLinks = [
    { label: 'Inicio', href: '/' },
    { label: 'Productos', href: '/catalogo' },
    { label: 'Combos', href: '/combos' },
    { label: 'Nosotros', href: '/nosotros' },
]

const page        = usePage()
const companyMeta = computed(() => (page.props as any).companyMeta as { name: string; logo: string | null })
const colorMode   = useColorMode()
const isDark      = computed(() => colorMode.value === 'dark')
const cart        = useCartStore()

onMounted(() => cart.hydrate())

function toggleDark() {
    colorMode.value = isDark.value ? 'light' : 'dark'
    document.cookie = `appearance=${colorMode.value}; path=/; max-age=31536000; SameSite=Lax`
}
</script>

<template>
    <UApp :toaster="{ position: 'top-center' }">
        <div class="min-h-screen flex flex-col">
            <header class="border-b border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-950">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                    <Link href="/" class="shrink-0">
                        <img
                            :src="companyMeta.logo ?? '/images/logos/logo-color.png'"
                            alt="Logo"
                            class="h-12 w-auto object-contain"
                        />
                    </Link>

                    <nav class="flex items-center gap-6">
                        <Link
                            v-for="link in navLinks"
                            :key="link.href"
                            :href="link.href"
                            class="text-sm font-medium text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100 transition-colors"
                        >
                            {{ link.label }}
                        </Link>
                        <SearchOverlay />
                        <CartDrawer />
                        <UButton
                            :icon="isDark ? 'i-lucide-sun' : 'i-lucide-moon'"
                            variant="ghost"
                            color="neutral"
                            size="sm"
                            @click="toggleDark"
                        />
                    </nav>
                </div>
            </header>

            <main class="flex-1 max-w-7xl w-full mx-auto">
                <slot />
            </main>

            <footer class="border-t border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-950">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-center">
                    <p class="text-xs text-zinc-400 dark:text-zinc-600">
                        &copy; {{ new Date().getFullYear() }} Restok
                    </p>
                </div>
            </footer>
        </div>
    </UApp>
</template>
