<script setup lang="ts">
import { computed, onMounted } from 'vue'
import type { StepperItem } from '@nuxt/ui'
import { useToast } from '@nuxt/ui/composables/useToast'
import { useAiStore } from '@/stores/ai'

const store = useAiStore()
const toast = useToast()

const stepItems = computed<StepperItem[]>(() => [
    { title: 'Configuración', value: 0 },
    { title: 'Instrucción', value: 1 },
    { title: 'Resultado', value: 2, disabled: !store.response && !store.loading },
])

const currentStep = computed({
    get: () => store.currentStep,
    set: (val: number) => { store.currentStep = val },
})

onMounted(() => store.fetchConfig())

function paramItems(def: { options: { value: string | number; label: string }[] }) {
    return def.options
}

async function generate() {
    const prevStep = store.currentStep
    await store.generate()
    if (store.currentStep === 1 && prevStep === 1) {
        toast.add({ title: 'Error al generar el texto.', color: 'error' })
    }
}
</script>

<template>
    <!-- Spinner de carga de config -->
    <div v-if="store.configLoading" class="flex items-center justify-center py-16 gap-3 rk-text-muted">
        <UIcon name="i-lucide-loader-circle" class="h-5 w-5 animate-spin" />
        <span class="text-sm">Cargando configuración...</span>
    </div>

    <template v-else>
        <!-- Stepper Nuxt UI como indicador de navegación -->
        <UStepper
            v-model="currentStep"
            :items="stepItems"
            color="neutral"
            :linear="false"
            :disabled="store.loading"
            class="w-full"
        />

        <div class="mt-6">
            <Transition name="fade" mode="out-in">

                <!-- ── Step 1: Configuración ───────────────────────────────────── -->
                <div v-if="store.currentStep === 0" key="step-0" class="space-y-4">
                    <UFormField v-if="store.templates.length > 0" label="Cargar template">
                        <USelect
                            v-model="store.selectedTemplateId"
                            :items="store.templateItems"
                            placeholder="Selecciona un template..."
                            class="w-full"
                            @update:model-value="store.loadTemplate"
                        />
                    </UFormField>

                    <UFormField label="Modelo">
                        <USelect v-model="store.selectedModelId" :items="store.modelItems" class="w-full" />
                    </UFormField>

                    <template v-for="(def, key) in store.step1ParamDefs" :key="key">
                        <UFormField :label="def.label">
                            <USelect v-model="store.paramValues[key]" :items="paramItems(def)" class="w-full" />
                        </UFormField>
                    </template>

                    <div class="flex justify-end pt-2">
                        <UButton
                            label="Continuar"
                            icon="i-lucide-arrow-right"
                            trailing
                            :disabled="!store.selectedModelId"
                            @click="store.currentStep = 1"
                        />
                    </div>
                </div>

                <!-- ── Step 2: Instrucción ─────────────────────────────────────── -->
                <div v-else-if="store.currentStep === 1" key="step-1" class="space-y-4">
                    <template v-for="(def, key) in store.step2ParamDefs" :key="key">
                        <UFormField :label="def.label">
                            <USelect v-model="store.paramValues[key]" :items="paramItems(def)" class="w-full" />
                        </UFormField>
                    </template>

                    <UFormField label="Instrucción">
                        <UTextarea
                            v-model="store.prompt"
                            placeholder="Ej: Escribe una descripción atractiva para un platillo de pollo a la parrilla..."
                            :rows="6"
                            class="w-full"
                        />
                    </UFormField>

                    <div class="flex justify-between pt-2">
                        <UButton
                            label="Regresar"
                            icon="i-lucide-arrow-left"
                            color="neutral"
                            variant="outline"
                            @click="store.currentStep = 0"
                        />
                        <button
                            type="button"
                            :disabled="!store.prompt.trim()"
                            class="btn-ai-gradient inline-flex items-center gap-1.5 rounded-md px-3.5 py-2 text-sm font-medium text-white transition-opacity disabled:cursor-not-allowed disabled:opacity-50"
                            @click="generate"
                        >
                            <UIcon name="i-lucide-sparkles" class="h-4 w-4" />
                            Generar
                        </button>
                    </div>
                </div>

                <!-- ── Step 3: Resultado ───────────────────────────────────────── -->
                <div v-else key="step-2" class="space-y-4">
                    <Transition name="fade" mode="out-in">

                        <!-- Cargando -->
                        <div v-if="store.loading" key="loading" class="flex flex-col items-center gap-5 py-10">
                            <div class="relative flex items-center justify-center h-16 w-16">
                                <div class="ai-spinner absolute animate-spin [animation-duration:2s]" />
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                    stroke="url(#sparkles-grad)"
                                    class="relative z-10 size-6 animate-pulse">
                                    <defs>
                                        <linearGradient id="sparkles-grad" x1="0%" y1="0%" x2="100%" y2="100%">
                                            <stop offset="0%" stop-color="#60a5fa" />
                                            <stop offset="50%" stop-color="#8b5cf6" />
                                            <stop offset="100%" stop-color="#ec4899" />
                                        </linearGradient>
                                    </defs>
                                    <path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z" />
                                    <path d="M20 3v4" />
                                    <path d="M22 5h-4" />
                                    <path d="M4 17v2" />
                                    <path d="M5 18H3" />
                                </svg>
                            </div>
                            <div class="text-center space-y-1">
                                <p class="text-sm font-semibold rk-text-strong">Generando respuesta</p>
                                <p class="text-xs rk-text-muted">Esto puede tomar algunos segundos...</p>
                                <div class="flex justify-center gap-1 pt-1">
                                    <span class="h-1 w-1 rounded-full animate-bounce [animation-delay:-0.3s] bg-blue-400" />
                                    <span class="h-1 w-1 rounded-full animate-bounce [animation-delay:-0.15s] bg-violet-400" />
                                    <span class="h-1 w-1 rounded-full animate-bounce bg-pink-400" />
                                </div>
                            </div>
                        </div>

                        <!-- Respuesta -->
                        <div v-else key="result" class="space-y-4">
                            <div>
                                <div class="flex items-center justify-between mb-3">
                                    <p class="text-sm font-semibold ai-text-gradient">Respuesta generada</p>
                                    <UButton
                                        v-if="store.response"
                                        :icon="store.copied ? 'i-lucide-check' : 'i-lucide-copy'"
                                        :label="store.copied ? 'Copiado' : 'Copiar'"
                                        size="xs"
                                        color="neutral"
                                        variant="ghost"
                                        @click="store.copyResponse"
                                    />
                                </div>
                                <p class="text-sm whitespace-pre-wrap leading-relaxed rk-text-strong">{{ store.response }}</p>
                            </div>

                            <div class="flex justify-between pt-2">
                                <UButton
                                    label="Regresar"
                                    icon="i-lucide-arrow-left"
                                    color="neutral"
                                    variant="outline"
                                    @click="store.currentStep = 1"
                                />
                                <div class="flex gap-2">
                                    <UButton
                                        label="Intentar de nuevo"
                                        icon="i-lucide-refresh-cw"
                                        color="neutral"
                                        variant="outline"
                                        @click="store.currentStep = 1"
                                    />
                                    <UButton
                                        v-if="store.onSelectCallback && store.response"
                                        label="Usar texto"
                                        icon="i-lucide-check"
                                        @click="store.useText"
                                    />
                                </div>
                            </div>
                        </div>

                    </Transition>
                </div>

            </Transition>
        </div>
    </template>
</template>

<style scoped>
/* Anillo giratorio con gradiente — usa conic-gradient + mask para centro transparente */
.ai-spinner {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    border: 3px solid transparent;
    background: conic-gradient(from 0deg, #60a5fa, #8b5cf6, #ec4899, #60a5fa) border-box;
    -webkit-mask:
        linear-gradient(#fff 0 0) padding-box,
        linear-gradient(#fff 0 0);
    -webkit-mask-composite: destination-out;
    mask:
        linear-gradient(#fff 0 0) padding-box,
        linear-gradient(#fff 0 0);
    mask-composite: exclude;
}

/* Texto con gradiente (título de respuesta) */
.ai-text-gradient {
    background: linear-gradient(to right, #60a5fa, #8b5cf6, #ec4899);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

/* Botón Generar con gradiente */
.btn-ai-gradient {
    background: linear-gradient(135deg, #60a5fa, #8b5cf6, #ec4899) !important;
    border: none !important;
    color: white !important;
}

.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.18s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
