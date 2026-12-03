<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import login from '@/routes/login';
import AuthLayout from '@/layouts/auth/AuthLayout.vue';

defineOptions({ layout: AuthLayout });

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(login.store.url(), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <UCard class="shadow-sm">
        <template #header>
            <div class="text-center space-y-1">
                <h1 class="text-xl font-semibold text-gray-900 dark:text-white">
                    Bienvenido
                </h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Ingresa tus credenciales para continuar
                </p>
            </div>
        </template>

        <form class="space-y-4" @submit.prevent="submit">
            <UFormField label="Correo electrónico" :error="form.errors.email">
                <UInput
                    v-model="form.email"
                    type="email"
                    placeholder="correo@ejemplo.com"
                    icon="i-lucide-mail"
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
                    icon="i-lucide-lock"
                    autocomplete="current-password"
                    class="w-full"
                />
            </UFormField>

            <div class="flex items-center justify-between">
                <UCheckbox v-model="form.remember" label="Recordarme" />
            </div>

            <UButton
                type="submit"
                class="w-full justify-center"
                :loading="form.processing"
                icon="i-lucide-log-in"
            >
                Iniciar sesión
            </UButton>
        </form>
    </UCard>
</template>
