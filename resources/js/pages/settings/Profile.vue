<script setup lang="ts">
import { ref } from 'vue'
import { useForm, usePage, Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/app/AppLayout.vue'
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController'
import PhoneInput from '@/components/PhoneInput.vue'
import ImageUpload from '@/components/ImageUpload.vue'

defineOptions({ layout: AppLayout })

const page = usePage<{
    auth: { user: { name: string; email: string; phone: string | null; avatar_url: string } }
    status: string | null
}>()

const clearAvatar = ref(false)

const form = useForm({
    name:   page.props.auth.user.name,
    email:  page.props.auth.user.email,
    phone:  page.props.auth.user.phone ?? '',
    avatar: null as File | null,
})

function submit() {
    form.transform(data => ({
        ...data,
        _method: 'patch',
        ...(clearAvatar.value && !data.avatar ? { remove_avatar: '1' } : {}),
    })).post(ProfileController.update.url())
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

        <!-- Alerta de éxito -->
        <div v-if="page.props.status" class="mb-4 text-sm text-green-600 dark:text-green-400">
            {{ page.props.status }}
        </div>

        <form class="space-y-4 max-w-lg" @submit.prevent="submit">
            <UFormField label="Foto de perfil" :error="form.errors.avatar">
                <ImageUpload
                    v-model="form.avatar"
                    v-model:cleared="clearAvatar"
                    :current-url="page.props.auth.user.avatar_url || null"
                    :height="220"
                />
            </UFormField>

            <UFormField label="Nombre" :error="form.errors.name">
                <UInput v-model="form.name" type="text" autocomplete="name" class="w-full" />
            </UFormField>

            <UFormField label="Correo electrónico" :error="form.errors.email">
                <UInput v-model="form.email" type="email" autocomplete="email" class="w-full" />
            </UFormField>

            <UFormField label="Teléfono" :error="form.errors.phone">
                <PhoneInput v-model="form.phone" />
            </UFormField>

            <div class="pt-2">
                <UButton
                    type="submit"
                    color="neutral"
                    variant="solid"
                    :loading="form.processing"
                >
                    Guardar cambios
                </UButton>
            </div>
        </form>
    </div>
</template>
