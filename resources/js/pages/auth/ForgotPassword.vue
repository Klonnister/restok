<script setup lang="ts">
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import ForgotPasswordController from '@/actions/App/Http/Controllers/Auth/ForgotPasswordController'
import AuthLayout from '@/layouts/auth/AuthLayout.vue'
import TurnstileWidget from '@/components/TurnstileWidget.vue'
import PageMeta from '@/components/PageMeta.vue'

defineOptions({ layout: AuthLayout })

const toast = useToast()
const turnstile = ref<InstanceType<typeof TurnstileWidget> | null>(null)
const sent = ref(false)

const form = useForm({
    email: '',
    cf_turnstile_response: '',
})

function submit() {
    form.post(ForgotPasswordController.store.url(), {
        onSuccess: () => {
            sent.value = true
        },
        onError: () => {
            turnstile.value?.reset()
        },
        onFinish: () => {
            form.reset('cf_turnstile_response')
        },
    })
}
</script>

<template>
    <PageMeta title="Recuperar contraseña" />

    <div class="space-y-6">
        <div>
            <h1 class="text-3xl font-bold rk-text-strong">
                Recuperar contraseña
            </h1>
            <p class="mt-2 text-sm rk-text-muted">
                Ingresa tu correo y te enviaremos un enlace para restablecer tu contraseña.
            </p>
        </div>

        <template v-if="sent">
            <div class="rounded-lg bg-green-50 dark:bg-green-950/30 border border-green-200 dark:border-green-800 p-4">
                <p class="text-sm text-green-800 dark:text-green-300">
                    Si el correo está registrado, recibirás un enlace para restablecer tu contraseña en breve.
                    Revisa también tu carpeta de spam.
                </p>
            </div>

            <UButton
                color="neutral"
                variant="outline"
                block
                :to="'/admin'"
            >
                Volver al inicio de sesión
            </UButton>
        </template>

        <form v-else class="space-y-4" @submit.prevent="submit">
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

            <TurnstileWidget
                ref="turnstile"
                v-model="form.cf_turnstile_response"
                :site-key="$page.props.turnstileSiteKey"
                :error="form.errors.cf_turnstile_response"
            />

            <UButton
                type="submit"
                color="neutral"
                variant="solid"
                block
                :loading="form.processing"
            >
                Enviar enlace de recuperación
            </UButton>

            <div>
                <a href="/admin" class="text-sm rk-text-muted underline hover:rk-text-strong">
                    Volver al inicio de sesión
                </a>
            </div>
        </form>
    </div>
</template>
