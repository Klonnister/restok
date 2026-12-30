<script setup lang="ts">
import { watch, onMounted, ref } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import admin from '@/routes/admin'
import AuthLayout from '@/layouts/auth/AuthLayout.vue'
import TurnstileWidget from '@/components/TurnstileWidget.vue'
import PageMeta from '@/components/PageMeta.vue'

defineOptions({ layout: AuthLayout })

const toast = useToast()
const page  = usePage<{ flash: { success?: string } }>()

const turnstile = ref<InstanceType<typeof TurnstileWidget> | null>(null)

const form = useForm({
    email: '',
    password: '',
    cf_turnstile_response: '',
})

watch(() => form.errors.account, (msg) => {
    if (msg) {
        toast.add({ title: msg, color: 'error' })
    }
})

onMounted(() => {
    const msg = page.props.flash.success
    if (msg) {
        toast.add({ title: msg, color: 'success', duration: 8000 })
    }
})

function submit() {
    form.post(admin.store.url(), {
        onFinish: () => {
            form.reset('password')
            turnstile.value?.reset()
        },
    })
}
</script>

<template>
    <PageMeta title="Iniciar sesión" description="Inicia sesión para acceder al panel de administración." />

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
                Iniciar sesión
            </UButton>

            <div>
                <a href="/recuperar-contrasena" class="text-sm rk-text-muted underline hover:rk-text-strong">
                    Olvidé mi contraseña
                </a>
            </div>
        </form>
    </div>
</template>
