<script setup lang="ts">
import { router } from '@inertiajs/vue3'

defineProps<{
    logoUrl: string
    companyName: string
}>()

function goBack() { window.history.back() }
</script>

<template>
    <UApp>
        <div class="min-h-screen flex flex-col items-center justify-center bg-zinc-50 dark:bg-zinc-950 px-6">

            <img
                :src="logoUrl"
                :alt="companyName"
                class="h-16 w-auto object-contain mb-12"
            />

            <div class="text-center max-w-sm">
                <p class="text-6xl font-black text-zinc-900 dark:text-zinc-100 leading-none tracking-tight mb-5">
                    500
                </p>
                <h1 class="text-2xl font-bold text-zinc-900 dark:text-zinc-100 mb-3">
                    Error
                </h1>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 leading-relaxed mb-10">
                    Algo salió mal de nuestro lado. Intenta de nuevo en unos momentos o infórmanos si el error persiste.    
                </p>

                <div class="flex flex-col sm:flex-row gap-4 justify-center items-center">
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
                        Inicio
                    </UButton>
                </div>

            </div>

        </div>
    </UApp>
</template>
