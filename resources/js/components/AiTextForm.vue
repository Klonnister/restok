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
            size="xs"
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
                            :ui="{ content: 'z-[70]' }"
                            class="w-full"
                            @update:model-value="store.loadTemplate"
                        />
                    </UFormField>

                    <UFormField label="Modelo">
                        <USelect v-model="store.selectedModelId" :items="store.modelItems" :ui="{ content: 'z-[70]' }" class="w-full" />
                    </UFormField>

                    <template v-for="(def, key) in store.step1ParamDefs" :key="key">
                        <UFormField :label="def.label">
                            <USelect v-model="store.paramValues[key]" :items="paramItems(def)" :ui="{ content: 'z-[70]' }" class="w-full" />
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
                            <USelect v-model="store.paramValues[key]" :items="paramItems(def)" :ui="{ content: 'z-[70]' }" class="w-full" />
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
                            <div class="relative flex items-center justify-center h-20 w-20">
                                <div class="ai-spinner absolute animate-spin [animation-duration:2s]" />
                                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24"
                                    fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                    stroke="url(#sparkles-grad)"
                                    class="relative z-10 size-8 ai-pulse">
                                    <defs>
                                        <linearGradient id="sparkles-grad" x1="0%" y1="0%" x2="100%" y2="100%">
                                            <stop offset="0%" stop-color="#60a5fa" />
                                            <stop offset="50%" stop-color="#8b5cf6" />
                                            <stop offset="100%" stop-color="#ec4899" />
                                        </linearGradient>
                                    </defs>
                                    <path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z" />
                                    <path d="M20 2v4m2-2h-4" />
                                    <circle cx="4" cy="20" r="2" />
                                </svg>
                            </div>
                            <div class="text-center space-y-1.5">
                                <p class="text-base font-semibold rk-text-strong">Generando respuesta</p>
                                <p class="text-sm rk-text-muted">Esto puede tomar algunos segundos...</p>
                                <div class="flex justify-center gap-1.5 pt-1">
                                    <span class="h-1.5 w-1.5 rounded-full animate-bounce [animation-delay:-0.3s] bg-blue-400" />
                                    <span class="h-1.5 w-1.5 rounded-full animate-bounce [animation-delay:-0.15s] bg-violet-400" />
                                    <span class="h-1.5 w-1.5 rounded-full animate-bounce bg-pink-400" />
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
@keyframes ai-pulse {
    0%, 100% { opacity: 1; }
    50%       { opacity: 0.65; }
}
.ai-pulse {
    animation: ai-pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

.ai-spinner {
    width: 80px;
    height: 80px;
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
