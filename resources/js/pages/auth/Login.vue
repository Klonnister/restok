<script setup lang="ts">
import { watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import login from '@/routes/login'
import AuthLayout from '@/layouts/auth/AuthLayout.vue'

defineOptions({ layout: AuthLayout })

const toast = useToast()

const form = useForm({
    email: '',
    password: '',
})

watch(() => form.errors.account, (msg) => {
    if (msg) {
        toast.add({ title: msg, color: 'error' })
    }
})

function submit() {
    form.post(login.store.url(), {
        onFinish: () => form.reset('password'),
    })
}
</script>

<template>
    <div class="space-y-6">
        <h1 class="text-3xl font-bold rk-text-strong">
            Inicia sesión
        </h1>

        <form class="space-y-4" @submit.prevent="submit">
            <UFormField label="Correo electrónico" :error="form.errors.email">
                <UInput
                    v-model="form.email"
                    type="email"
                    placeholder="nombre@ejemplo.com"
                    autocomplete="email"
                    autofocus
                    class="w-full"
                />
            </UFormField>

            <UFormField label="Contraseña" :error="form.errors.password">
                <UInput
                    v-model="form.password"
                    type="password"
                    placeholder="••••••••"
                    autocomplete="current-password"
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
                Iniciar sesión
            </UButton>

            <div>
                <a href="#" class="text-sm rk-text-muted underline hover:rk-text-strong">
                    Olvidé mi contraseña
                </a>
            </div>
        </form>
    </div>
</template>
