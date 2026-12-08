<script setup lang="ts">
import { router } from '@inertiajs/vue3'
</script>

<template>
    <UApp>
        <div class="min-h-screen flex flex-col items-center justify-center rk-bg-surface">
            <img src="/images/logos/logo-color.png" alt="Logo" class="h-16 w-auto mb-10 object-contain" />
            <div class="text-center">
                <p class="text-7xl font-bold rk-text-strong mb-3">403</p>
                <h1 class="text-xl font-semibold rk-text-strong mb-2">Acceso denegado</h1>
                <p class="text-sm rk-text-muted mb-8">No tienes permisos para ver esta sección.</p>
                <UButton color="neutral" variant="solid" @click="router.visit('/productos')">
                    Volver al inicio
                </UButton>
            </div>
        </div>
    </UApp>
</template>
