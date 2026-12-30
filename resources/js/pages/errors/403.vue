<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/app/AppLayout.vue'

defineOptions({ layout: AppLayout })

function goBack() { window.history.back() }
</script>

<template>
    <div class="flex flex-1 flex-col items-center justify-center p-8 text-center">
        <div class="mb-5 flex h-20 w-20 items-center justify-center rounded-full rk-bg-elevated">
            <UIcon name="i-lucide-shield" class="h-12 w-12 rk-text-muted" />
        </div>
        <h1 class="text-xl font-semibold rk-text-strong mb-2">Acceso denegado</h1>
        <p class="text-sm rk-text-muted mb-8 max-w-sm">
            No tienes permisos para acceder a este recurso. Si crees que es un error, contacta a un administrador.
        </p>
        <UButton
            color="neutral"
            variant="ghost"
            size="lg"
            leading-icon="i-lucide-arrow-left"
            @click="goBack()"
        >
            Regresar
        </UButton>
    </div>
</template>
