<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/web/WebLayout.vue'

defineOptions({ layout: WebLayout })

defineProps<{
    logoUrl: string
    companyName: string
}>()

function goBack() { window.history.back() }
</script>

<template>
    <div class="flex flex-1 flex-col items-center justify-center px-6 py-20">

        <img
            :src="logoUrl"
            :alt="companyName"
            class="h-40 w-auto object-contain mb-12"
        />

        <div class="text-center max-w-sm">
            <p class="text-6xl font-black text-zinc-900 dark:text-zinc-100 leading-none tracking-tight mb-5">
                404
            </p>
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-zinc-100 mb-3">
                Página no encontrada
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 leading-relaxed mb-10">
                La página que buscas no existe o fue movida a otro lugar.
            </p>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                <UButton
                    color="neutral"
                    variant="ghost"
                    size="lg"
                    leading-icon="i-lucide-arrow-left"
                    @click="goBack()"
                >
                    Regresar
                </UButton>
                <UButton
                    color="neutral"
                    variant="solid"
                    size="lg"
                    leading-icon="i-lucide-house"
                    @click="router.visit('/')"
                >
                    Ir al inicio
                </UButton>
                <UButton
                    color="neutral"
                    variant="outline"
                    size="lg"
                    leading-icon="i-lucide-shopping-bag"
                    @click="router.visit('/catalogo')"
                >
                    Ver catálogo
                </UButton>
            </div>
        </div>

    </div>
</template>
