<script setup lang="ts">
import { computed } from 'vue'
import { useColorMode } from '@vueuse/core'
import { usePage } from '@inertiajs/vue3'

const page = usePage()
const companyMeta = computed(() => (page.props as any).companyMeta as { name: string; logo: string | null })
const colorMode = useColorMode()
const isDark = computed(() => colorMode.value === 'dark')

function toggleDark() {
    colorMode.value = isDark.value ? 'light' : 'dark'
    document.cookie = `appearance=${colorMode.value}; path=/; max-age=31536000; SameSite=Lax`
}
</script>

<template>
    <UApp :toaster="{ position: 'top-center' }">
    <div class="min-h-screen flex">
        <div class="w-full flex">
            <div
                class="hidden lg:block w-1/2 bg-cover bg-center relative dark:brightness-80"
                style="background-image: url('/images/decoration/login.jpg')"
            >
                <div class="absolute top-5 left-5">
                    <img :src="companyMeta.logo ?? '/images/logos/logo-color.png'" alt="Logo" class="h-24" />
                </div>

                <button
                    type="button"
                    class="absolute bottom-5 left-5 flex items-center gap-2 px-3 py-1.5 rounded-full text-sm text-white backdrop-blur-md bg-white/10 hover:bg-white/20 transition-colors"
                    @click="toggleDark"
                >
                    <UIcon :name="isDark ? 'i-lucide-sun' : 'i-lucide-moon'" class="w-4 h-4" />
                    {{ isDark ? 'Modo claro' : 'Modo oscuro' }}
                </button>
            </div>

            <div class="w-full lg:w-1/2 rk-bg-surface flex items-center justify-center px-12 py-10 min-h-screen">
                <div class="w-full max-w-xs">
                    <img
                        :src="companyMeta.logo ?? '/images/logos/logo-color.png'"
                        alt="Logo"
                        class="h-32 mb-8 mx-auto lg:hidden"
                    />
                    <slot />
                </div>
            </div>
        </div>
    </div>
    </UApp>
</template>
