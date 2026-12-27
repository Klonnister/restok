<script setup lang="ts">
import { useForm, Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/app/AppLayout.vue'
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController'

defineOptions({ layout: AppLayout })

const form = useForm({
    current_password:      '',
    password:              '',
    password_confirmation: '',
})

function submit() {
    form.put(SecurityController.update.url(), {
        onFinish: () => form.reset(),
    })
}
</script>

<template>
    <div class="w-full p-8">
        <div class="mb-6">
            <h1 class="text-2xl font-bold rk-text-strong">Mi cuenta</h1>
            <p class="text-sm rk-text-muted mt-1">Administra tu información personal</p>
        </div>

        <!-- Tabs -->
        <div class="flex gap-1 mb-8 border-b rk-border-muted">
            <Link
                href="/configuraciones/perfil"
                class="px-4 py-2 text-sm font-medium transition-colors border-b-2 -mb-px"
                :class="$page.url.startsWith('/configuraciones/perfil')
                    ? 'border-zinc-900 dark:border-white rk-text-strong'
                    : 'border-transparent rk-text-muted hover:rk-text-strong'"
            >
                Perfil
            </Link>
            <Link
                href="/configuraciones/seguridad"
                class="px-4 py-2 text-sm font-medium transition-colors border-b-2 -mb-px"
                :class="$page.url.startsWith('/configuraciones/seguridad')
                    ? 'border-zinc-900 dark:border-white rk-text-strong'
                    : 'border-transparent rk-text-muted hover:rk-text-strong'"
            >
                Seguridad
            </Link>
        </div>

        <form class="space-y-4 max-w-lg" @submit.prevent="submit">
            <UFormField label="Contraseña actual" :error="form.errors.current_password">
                <UInput
                    v-model="form.current_password"
                    type="password"
                    autocomplete="current-password"
                    class="w-full"
                />
            </UFormField>

            <UFormField label="Nueva contraseña" :error="form.errors.password">
                <UInput
                    v-model="form.password"
                    type="password"
                    autocomplete="new-password"
                    class="w-full"
                />
            </UFormField>

            <UFormField label="Confirmar nueva contraseña" :error="form.errors.password_confirmation">
                <UInput
                    v-model="form.password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    class="w-full"
                />
            </UFormField>

            <div class="pt-2">
                <UButton
                    type="submit"
                    color="neutral"
                    variant="solid"
                    :loading="form.processing"
                >
                    Actualizar contraseña
                </UButton>
            </div>
        </form>
    </div>
</template>
