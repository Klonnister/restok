<script setup lang="ts">
import { reactive, ref, useTemplateRef, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import type { StepperItem } from '@nuxt/ui'
import { useToast } from '@nuxt/ui/composables/useToast'
import TurnstileWidget from '@/components/TurnstileWidget.vue'

const props = defineProps<{
    open: boolean
    phone: string
}>()

const emit = defineEmits<{
    'update:open': [value: boolean]
    'registered':  [customer: { id: number; name: string; email: string | null; pin: string }]
}>()

const page        = usePage()
const stepper     = useTemplateRef('stepper')
const currentStep = ref(0)

const steps: StepperItem[] = [
    { title: 'Mis datos', slot: 'info' },
    { title: 'Mi PIN',    slot: 'pin'  },
]

const form           = reactive({ name: '', email: '', phone: '', pin: [] as string[] })
const errors         = reactive<Record<string, string>>({})
const isLoading      = ref(false)
const toast          = useToast()
const turnstileToken = ref('')
const turnstileRef   = useTemplateRef<{ reset: () => void }>('turnstile')


function reset() {
    form.name         = ''
    form.email        = ''
    form.phone        = ''
    form.pin          = []
    currentStep.value = 0
    turnstileToken.value = ''
    Object.keys(errors).forEach(k => delete errors[k])
}

watch(() => props.open, (val) => {
    if (val) {
        reset()
        form.phone = props.phone
    }
})

function getCsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/)
    return match ? decodeURIComponent(match[1]) : ''
}

async function submit() {
    Object.keys(errors).forEach(k => delete errors[k])
    isLoading.value = true
    try {
        const digits = form.phone.replace(/\D/g, '')
        const res    = await fetch('/pedido/cliente', {
            method:  'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept':       'application/json',
                'X-XSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                name:                  form.name,
                phone:                 `+502${digits}`,
                email:                 form.email || null,
                pin:                   form.pin.join(''),
                cf_turnstile_response: turnstileToken.value,
            }),
        })

        const data = await res.json()

        if (res.ok) {
            emit('registered', { ...data.customer, pin: form.pin.join('') })
            emit('update:open', false)
        } else if (res.status === 422) {
            const errs = data.errors as Record<string, string[]>
            Object.entries(errs).forEach(([key, msgs]) => {
                errors[key] = msgs[0]
            })

            const step1Fields = ['name', 'phone', 'email']
            if (step1Fields.some(f => errors[f])) {
                currentStep.value = 0
            }
        } else {
            toast.add({ title: 'Error del servidor', description: 'Ocurrió un error. Intenta de nuevo.', color: 'error' })
        }
    } catch {
        toast.add({ title: 'Error de conexión', description: 'No se pudo conectar. Revisa tu internet e intenta de nuevo.', color: 'error' })
    } finally {
        isLoading.value      = false
        turnstileRef.value?.reset()
        turnstileToken.value = ''
    }
}
</script>

<template>
    <UModal :open="open" title="Regístrate" @update:open="emit('update:open', $event)">
        <template #description>
            Cuéntanos un poco sobre ti. Guarda tus datos para facilitar tus próximos pedidos y nuestra comunicación contigo. ¡Solo tendrás que hacerlo una vez!
        </template>
        <template #body>
            <form class="py-2" @submit.prevent="submit">
                <UStepper
                    ref="stepper"
                    v-model="currentStep"
                    :items="steps"
                    color="neutral"
                    class="gap-2"
                    size="sm"
                    :ui="{ header: 'mb-6', content: 'bg-transparent border-0 ring-0 shadow-none p-0 rounded-none' }"
                >

                    <!-- Step 1: Personal info -->
                    <template #info>
                        <div class="space-y-4">
                            <UFormField label="Nombre" :error="errors.name">
                                <UInput
                                    v-model="form.name"
                                    placeholder="Tu nombre completo"
                                    autofocus
                                    class="w-full"
                                />
                            </UFormField>

                            <UFormField label="Teléfono" :error="errors.phone">
                                <div class="relative flex w-full">
                                    <div class="flex items-center gap-1.5 px-3 border border-zinc-200 dark:border-zinc-700 rounded-l bg-transparent shrink-0 select-none">
                                        <span class="text-base leading-none">🇬🇹</span>
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">+502</span>
                                    </div>
                                    <input
                                        v-model="form.phone"
                                        type="tel"
                                        placeholder="1234 5678"
                                        maxlength="8"
                                        class="flex-1 min-w-0 px-3 py-2 text-sm border border-l-0 border-zinc-200 dark:border-zinc-700 rounded-r bg-transparent text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 dark:placeholder:text-zinc-500 focus:outline-none focus:ring-1 focus:ring-zinc-400 dark:focus:ring-zinc-500"
                                    />
                                </div>
                            </UFormField>

                            <UFormField label="Correo electrónico" :error="errors.email">
                                <template #hint>
                                    <span class="text-xs text-zinc-400">Opcional</span>
                                </template>
                                <UInput
                                    v-model="form.email"
                                    type="email"
                                    placeholder="correo@ejemplo.com"
                                    class="w-full"
                                />
                            </UFormField>

                            <UButton
                                type="button"
                                label="Continuar"
                                color="neutral"
                                trailing-icon="i-lucide-arrow-right"
                                block
                                :disabled="!form.name.trim() || form.phone.replace(/\D/g, '').length < 8"
                                @click="stepper?.next()"
                            />
                        </div>
                    </template>

                    <!-- Step 2: PIN -->
                    <template #pin>
                        <div class="flex flex-col items-center text-center space-y-6 py-2">
                            <div class="size-16 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center">
                                <UIcon name="i-lucide:square-asterisk" class="size-8 text-zinc-600 dark:text-zinc-400" />
                            </div>

                            <div class="space-y-1.5">
                                <h3 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Crea tu PIN</h3>
                                <p class="text-sm text-zinc-500 dark:text-zinc-400 max-w-xs">
                                    Este código de 4 dígitos te permitirá confirmar tus próximos pedidos de forma segura.
                                </p>
                            </div>

                            <UPinInput
                                v-model="form.pin"
                                :length="4"
                                mask
                                size="xl"
                                placeholder="○"
                            />

                            <p v-if="errors.pin || errors._global" class="text-sm text-red-500 dark:text-red-400">
                                {{ errors.pin || errors._global }}
                            </p>

                            <TurnstileWidget
                                ref="turnstile"
                                v-model="turnstileToken"
                                :site-key="(page.props as any).turnstileSiteKey"
                            />

                            <UButton
                                type="submit"
                                label="Registrarme"
                                color="neutral"
                                trailing-icon="i-lucide-check"
                                block
                                :loading="isLoading"
                                :disabled="form.pin.filter(Boolean).length < 4 || !turnstileToken"
                            />
                        </div>
                    </template>

                </UStepper>
            </form>
        </template>
    </UModal>
</template>
