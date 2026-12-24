<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { usePage } from '@inertiajs/vue3'
import type { StepperItem } from '@nuxt/ui'
import { useToast } from '@nuxt/ui/composables/useToast'
import { useAiImageStore } from '@/stores/aiImage'
import AiHelpPopover from '@/components/AiHelpPopover.vue'
import type { AiHelpTip } from '@/components/AiHelpPopover.vue'

const page = usePage<{ auth: { permissions: string[] } }>()
function can(permission: string): boolean {
    return (page.props.auth?.permissions ?? []).includes(permission)
}

const store = useAiImageStore()
const toast = useToast()

const previewDimensions = computed(() => {
    const val = store.paramValues['size']
    if (!val || typeof val !== 'string') return null
    const [w, h] = val.split('x').map(Number)
    if (!w || !h) return null
    return { width: w, height: h }
})

const stepItems = computed<StepperItem[]>(() => [
    { title: 'Configuración', value: 0 },
    { title: 'Instrucción', value: 1 },
    { title: 'Resultado', value: 2, disabled: !store.imageUrl && !store.loading },
])

const currentStep = computed({
    get: () => store.currentStep,
    set: (val: number) => { store.currentStep = val },
})

onMounted(() => store.fetchConfig())

function paramItems(def: { options: { value: string | number; label: string }[] }) {
    return def.options
}

function formatBytes(bytes?: number): string {
    if (!bytes) return ''
    return bytes >= 1_048_576
        ? `${(bytes / 1_048_576).toFixed(1)} MB`
        : `${Math.round(bytes / 1024)} KB`
}

function handleFile(e: Event): void {
    const file = (e.target as HTMLInputElement).files?.[0] ?? null
    if (!file) return
    if (file.size > 2 * 1024 * 1024) {
        toast.add({ title: 'La imagen no puede exceder 2 MB.', color: 'error' })
        ;(e.target as HTMLInputElement).value = ''
        return
    }
    store.setReferenceImage(file)
}

const modelTips: AiHelpTip[] = [
    { title: 'Premium', text: 'Imágenes de alta fidelidad con más detalles y realismo fotográfico.' },
    { title: 'Estándar', text: 'Gran calidad para publicaciones en menú digital o redes sociales.' },
    { title: 'Económico', text: 'Generación más rápida. Ideal para bocetos o previsualizaciones.' },
]

const descripcionTips: AiHelpTip[] = [
    { title: 'Describe el platillo', text: 'Menciona ingredientes visibles, presentación, colores y texturas.' },
    { title: 'Estilo fotográfico', text: 'Indica el ángulo (cenital, lateral, primer plano) y la iluminación (natural, cálida, dramática).' },
    { title: 'Contexto visual', text: 'Describe el fondo o superficie: tabla de madera, plato blanco, servilleta de tela, fondo oscuro.' },
]
const descripcionExample = 'Un platillo de pollo a la parrilla con vegetales frescos sobre una tabla de madera rústica, iluminación natural, fotografía gastronómica profesional, vista ligeramente cenital.'

const referenciasTips: AiHelpTip[] = [
    { title: 'Guía visual', text: 'La IA usará tu imagen como referencia de estilo, composición y colores.' },
    { title: 'Consistencia', text: 'Útil para mantener el mismo look fotográfico en todas las fotos de tu menú.' },
    { title: 'Sin imagen', text: 'Si no adjuntas ninguna, la IA crea la imagen completamente desde tu descripción.' },
]

const paramHints: Record<string, { tips: AiHelpTip[]; example?: string }> = {
    size: {
        tips: [
            { title: 'Miniatura (256×256)', text: 'Para iconos, thumbnails o previsualizaciones pequeñas.' },
            { title: 'Pequeña (512×512)', text: 'Para imágenes de apoyo o uso en redes sociales.' },
            { title: 'Cuadrada (1024×1024)', text: 'El tamaño estándar. Ideal para Instagram o menú digital.' },
            { title: 'Horizontal / Vertical', text: 'Para banners o portadas según la orientación necesaria.' },
        ],
    },
    quality: {
        tips: [
            { title: 'Baja', text: 'Generación muy rápida. Útil solo para pruebas o bocetos.' },
            { title: 'Media', text: 'Buen balance entre velocidad y calidad visual para uso general.' },
            { title: 'Alta', text: 'Detalles más nítidos y colores más precisos. Recomendado para imágenes finales.' },
            { title: 'Muy alta / Máxima', text: 'La mejor calidad disponible. Ideal para impresión o presentaciones profesionales.' },
        ],
    },
}

async function generate() {
    const prevStep = store.currentStep
    await store.generate()
    if (store.currentStep === 1 && prevStep === 1) {
        toast.add({ title: 'Error al generar la imagen.', color: 'error' })
    }
}

async function saveTemplate() {
    const ok = await store.saveTemplate()
    if (ok) toast.add({ title: 'Plantilla guardada exitosamente.', color: 'success' })
    else    toast.add({ title: 'Error al guardar la plantilla.', color: 'error' })
}
</script>

<template>
    <!-- Spinner de carga de config -->
    <div v-if="store.configLoading" class="flex items-center justify-center py-16 gap-3 rk-text-muted">
        <UIcon name="i-lucide-loader-circle" class="h-5 w-5 animate-spin" />
        <span class="text-sm">Cargando configuración...</span>
    </div>

    <template v-else>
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
                    <UFormField v-if="store.templates.length > 0" label="Cargar plantilla">
                        <USelect
                            v-model="store.selectedTemplateId"
                            :items="store.templateItems"
                            placeholder="Selecciona una plantilla..."
                            :ui="{ content: 'z-[70]' }"
                            class="w-full"
                            @update:model-value="store.loadTemplate"
                        />
                    </UFormField>

                    <UFormField label="Modelo">
                        <template #label>
                            <span class="inline-flex items-center gap-1.5">
                                Modelo
                                <AiHelpPopover :tips="modelTips" />
                            </span>
                        </template>
                        <USelect v-model="store.selectedModelId" :items="store.modelItems" :ui="{ content: 'z-[70]' }" class="w-full" />
                    </UFormField>

                    <template v-for="(def, key) in store.paramDefs" :key="key">
                        <UFormField :label="def.label">
                            <template #label>
                                <span class="inline-flex items-center gap-1.5">
                                    {{ def.label }}
                                    <AiHelpPopover v-if="paramHints[key]" :tips="paramHints[key]?.tips ?? []" :example="paramHints[key]?.example" />
                                </span>
                            </template>
                            <USelect v-model="store.paramValues[key]" :items="paramItems(def)" :ui="{ content: 'z-[70]' }" class="w-full" />
                        </UFormField>
                    </template>

                    <!-- Preview del aspect ratio -->
                    <div v-if="previewDimensions" class="flex justify-center w-full pt-1">
                        <div
                            class="rounded-lg border-2 border-dashed rk-border-card bg-zinc-100 dark:bg-zinc-800/50 flex flex-col items-center justify-center gap-2 max-w-full transition-all duration-300"
                            :style="{ aspectRatio: `${previewDimensions.width} / ${previewDimensions.height}`, height: '10rem' }"
                        >
                            <UIcon name="i-lucide-image" class="h-7 w-7 rk-text-muted opacity-30" />
                            <span class="text-xs rk-text-muted opacity-50">{{ previewDimensions.width }} × {{ previewDimensions.height }}</span>
                        </div>
                    </div>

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

                    <!-- Imagen de referencia (opcional) -->
                    <UFormField label="Imagen de referencia" hint="Opcional · JPG, PNG, WebP · máx. 2 MB" :ui="{ hint: 'text-[10px] sm:text-xs' }">
                        <template #label>
                            <span class="inline-flex items-center gap-1.5">
                                Imagen de referencia
                                <AiHelpPopover :tips="referenciasTips" />
                            </span>
                        </template>
                        <label
                            v-if="!store.referenceImagePreview"
                            class="flex items-center gap-2 w-full cursor-pointer rounded-lg border border-dashed rk-border-card px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors"
                        >
                            <input
                                type="file"
                                accept="image/jpeg,image/jpg,image/png,image/webp"
                                class="sr-only"
                                @change="handleFile"
                            />
                            <UIcon name="i-lucide-image-plus" class="h-4 w-4 rk-text-muted shrink-0" />
                            <span class="text-sm rk-text-muted">Adjuntar imagen</span>
                        </label>

                        <div
                            v-else
                            class="flex items-center gap-3 rounded-lg border rk-border-card p-2"
                        >
                            <img
                                :src="store.referenceImagePreview"
                                alt="Vista previa"
                                class="h-12 w-12 rounded object-cover shrink-0"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-medium rk-text-strong truncate">{{ store.referenceImage?.name }}</p>
                                <p class="text-xs rk-text-muted">{{ formatBytes(store.referenceImage?.size) }}</p>
                            </div>
                            <UButton
                                icon="i-lucide-x"
                                size="xs"
                                color="neutral"
                                variant="ghost"
                                @click="store.clearReferenceImage()"
                            />
                        </div>
                    </UFormField>

                    <UFormField label="Descripción de la imagen">
                        <template #label>
                            <span class="inline-flex items-center gap-1.5">
                                Descripción de la imagen
                                <AiHelpPopover :tips="descripcionTips" :example="descripcionExample" />
                            </span>
                        </template>
                        <UTextarea
                            v-model="store.prompt"
                            placeholder="Ej: Un platillo de pollo a la parrilla con vegetales frescos sobre una tabla de madera rústica, iluminación natural, fotografía gastronómica..."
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
                        <div class="flex items-center gap-2">
                            <UButton
                                v-if="can('ai.templates.create')"
                                icon="i-lucide-bookmark"
                                label="Plantilla"
                                color="neutral"
                                variant="outline"
                                :disabled="!store.prompt.trim()"
                                @click="saveTemplate"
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
                </div>

                <!-- ── Step 3: Resultado ───────────────────────────────────────── -->
                <div v-else key="step-2" class="space-y-4">
                    <Transition name="fade" mode="out-in">

                        <!-- Cargando -->
                        <div v-if="store.loading" key="loading" class="flex flex-col items-center gap-6 py-10">
                            <div class="relative flex items-center justify-center h-20 w-20">
                                <div class="ai-spinner absolute animate-spin [animation-duration:2s]" />
                                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24"
                                    fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                    stroke="url(#image-grad)"
                                    class="relative z-10 size-8 ai-pulse">
                                    <defs>
                                        <linearGradient id="image-grad" x1="0%" y1="0%" x2="100%" y2="100%">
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
                                <p class="text-base font-semibold rk-text-strong">Generando imagen</p>
                                <p class="text-sm rk-text-muted">Esto puede tomar algunos segundos...</p>
                                <div class="flex justify-center gap-1.5 pt-1">
                                    <span class="h-1.5 w-1.5 rounded-full animate-bounce [animation-delay:-0.3s] bg-white" />
                                    <span class="h-1.5 w-1.5 rounded-full animate-bounce [animation-delay:-0.15s] bg-white" />
                                    <span class="h-1.5 w-1.5 rounded-full animate-bounce bg-white" />
                                </div>
                            </div>
                        </div>

                        <!-- Imagen resultante -->
                        <div v-else key="result" class="space-y-4">
                            <div>
                                <p class="text-sm font-semibold ai-text-gradient mb-3">Imagen generada</p>
                                <img
                                    :src="store.imageUrl"
                                    alt="Imagen generada"
                                    class="w-full rounded-lg border rk-border-card object-cover"
                                />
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
                                        label="Descargar"
                                        icon="i-lucide-download"
                                        color="neutral"
                                        variant="outline"
                                        @click="store.downloadImage"
                                    />
                                    <UButton
                                        v-if="store.onSelectCallback && store.imageUrl"
                                        label="Usar imagen"
                                        icon="i-lucide-check"
                                        @click="store.useImage"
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

.ai-text-gradient {
    background: linear-gradient(to right, #60a5fa, #8b5cf6, #ec4899);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.btn-ai-gradient {
    background: linear-gradient(135deg, #60a5fa, #8b5cf6, #ec4899) !important;
    border: none !important;
    color: white !important;
}

@keyframes ai-pulse {
    0%, 100% { opacity: 1; }
    50%       { opacity: 0.65; }
}
.ai-pulse {
    animation: ai-pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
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
