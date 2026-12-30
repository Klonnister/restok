<script setup lang="ts">
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import register from '@/routes/register-admin'
import PhoneInput from '@/components/PhoneInput.vue'
import AuthLayout from '@/layouts/auth/AuthLayout.vue'
import TurnstileWidget from '@/components/TurnstileWidget.vue'
import PageMeta from '@/components/PageMeta.vue'

defineOptions({ layout: AuthLayout });

const turnstile = ref<InstanceType<typeof TurnstileWidget> | null>(null)

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
    cf_turnstile_response: '',
});

function submit() {
    form.post(register.store.url(), {
        onFinish: () => {
            form.reset('password', 'password_confirmation')
            turnstile.value?.reset()
        },
    });
}
</script>

<template>
    <PageMeta title="Crear cuenta" description="Crea tu usuario para acceder al panel de administración." />

    <div class="space-y-6">
        <h1 class="text-3xl font-bold rk-text-strong">
            Crear cuenta
        </h1>

        <form class="space-y-4" @submit.prevent="submit">
            <UFormField label="Nombre" :error="form.errors.name">
                <UInput
                    v-model="form.name"
                    type="text"
                    placeholder="Tu nombre"
                    autocomplete="name"
                    autofocus
                    class="w-full"
                />
            </UFormField>

            <UFormField label="Correo electrónico" :error="form.errors.email">
                <UInput
                    v-model="form.email"
                    type="email"
                    placeholder="nombre@ejemplo.com"
                    autocomplete="email"
                    class="w-full"
                />
            </UFormField>

            <UFormField label="Teléfono" :error="form.errors.phone">
                <PhoneInput v-model="form.phone" />
            </UFormField>

            <UFormField label="Contraseña" :error="form.errors.password">
                <UInput
                    v-model="form.password"
                    type="password"
                    placeholder="••••••••"
                    autocomplete="new-password"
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
                Registrarse
            </UButton>

            <div>
                <a href="/login" class="text-sm rk-text-muted underline hover:rk-text-strong">
                    ¿Ya tienes cuenta? Inicia sesión
                </a>
            </div>
        </form>
    </div>
</template>
