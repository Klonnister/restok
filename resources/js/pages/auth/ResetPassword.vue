<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import ResetPasswordController from '@/actions/App/Http/Controllers/Auth/ResetPasswordController'
import AuthLayout from '@/layouts/auth/AuthLayout.vue'
import PageMeta from '@/components/PageMeta.vue'

defineOptions({ layout: AuthLayout })

const props = defineProps<{
    token: string
    email: string
}>()

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
})

function submit() {
    form.post(ResetPasswordController.store.url(), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    })
}
</script>

<template>
    <PageMeta title="Restablecer contraseña" />

    <div class="space-y-6">
        <div>
            <h1 class="text-3xl font-bold rk-text-strong">
                Nueva contraseña
            </h1>
            <p class="mt-2 text-sm rk-text-muted">
                Elige una contraseña segura para tu cuenta.
            </p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <UFormField label="Correo electrónico" :error="form.errors.email">
                <UInput
                    v-model="form.email"
                    type="email"
                    autocomplete="email"
                    class="w-full"
                    readonly
                />
            </UFormField>

            <UFormField label="Nueva contraseña" :error="form.errors.password">
                <UInput
                    v-model="form.password"
                    type="password"
                    placeholder="••••••••"
                    autocomplete="new-password"
                    autofocus
                    class="w-full"
                />
            </UFormField>

            <UFormField label="Confirmar contraseña" :error="form.errors.password_confirmation">
                <UInput
                    v-model="form.password_confirmation"
                    type="password"
                    placeholder="••••••••"
                    autocomplete="new-password"
                    class="w-full"
                />
            </UFormField>

            <UButton
                type="submit"
                color="neutral"
                variant="solid"
                block
                :loading="form.processing"
            >
                Restablecer contraseña
            </UButton>
        </form>
    </div>
</template>
