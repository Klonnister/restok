<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import AppLayout from '@/layouts/app/AppLayout.vue'

defineOptions({ layout: AppLayout })

const toast = useToast()

// ─── Types ────────────────────────────────────────────────────────────────────

interface ParamOption {
    value: string | number
    label: string
}

interface ParamDefinition {
    default: string | number
    options: ParamOption[]
    label:   string
}

interface AiModelOption {
    id:         number
    name:       string
    model_id:   string
    is_default: boolean
    config:     { params: Record<string, ParamDefinition> } | null
}

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    textModels: AiModelOption[]
}>()

// ─── Tabs ─────────────────────────────────────────────────────────────────────

type Tab = 'texto' | 'imagen'
const activeTab = ref<Tab>('texto')

// ─── Texto: estado ────────────────────────────────────────────────────────────

const defaultTextModel = computed(() => props.textModels.find(m => m.is_default) ?? props.textModels[0])
const selectedModelId  = ref<number | null>(defaultTextModel.value?.id ?? null)

const selectedModel = computed(() =>
    props.textModels.find(m => m.id === selectedModelId.value) ?? null
)

const paramDefs = computed(() =>
    selectedModel.value?.config?.params ?? {}
)

const paramValues = ref<Record<string, string | number>>({})

watch(selectedModel, (model) => {
    if (!model?.config?.params) {
        paramValues.value = {}
        return
    }
    const next: Record<string, string | number> = {}
    for (const [key, def] of Object.entries(model.config.params)) {
        next[key] = paramValues.value[key] !== undefined
            ? paramValues.value[key]
            : def.default
    }
    paramValues.value = next
}, { immediate: true })

const prompt    = ref('')
const response  = ref('')
const loading   = ref(false)
const copied    = ref(false)

const modelItems = computed(() =>
    props.textModels.map(m => ({ label: m.name, value: m.id }))
)

function paramItems(def: ParamDefinition) {
    return def.options
}

// ─── Generar texto ────────────────────────────────────────────────────────────

const page = usePage<{ auth: { permissions: string[] } }>()

async function generate() {
    if (!selectedModelId.value || !prompt.value.trim()) return

    loading.value  = true
    response.value = ''

    try {
        const csrfToken = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content ?? ''

        const res = await fetch('/ia/texto', {
            method:  'POST',
            headers: {
                'Content-Type':     'application/json',
                'Accept':           'application/json',
                'X-CSRF-TOKEN':     csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                model_id: selectedModelId.value,
                prompt:   prompt.value.trim(),
                params:   paramValues.value,
            }),
        })

        const data = await res.json()

        if (!res.ok) {
            toast.add({ title: data.error ?? 'Error al generar el texto.', color: 'error' })
            return
        }

        response.value = data.text
    } catch {
        toast.add({ title: 'Error de conexión. Intenta de nuevo.', color: 'error' })
    } finally {
        loading.value = false
    }
}

async function copyResponse() {
    if (!response.value) return
    await navigator.clipboard.writeText(response.value)
    copied.value = true
    setTimeout(() => { copied.value = false }, 2000)
}
</script>

<template>
    <div class="p-4 lg:p-8">

        <!-- Encabezado -->
        <div class="mb-6">
            <h1 class="text-2xl font-bold rk-text-strong">Inteligencia Artificial</h1>
            <p class="mt-1 text-sm rk-text-muted">Genera textos e imágenes con ayuda de IA</p>
        </div>

        <!-- Tabs -->
        <div class="mb-6 flex gap-1 border-b rk-border-muted">
            <button
                v-for="tab in [{ key: 'texto', label: 'Texto', icon: 'i-lucide-type' }, { key: 'imagen', label: 'Imagen', icon: 'i-lucide-image' }]"
                :key="tab.key"
                class="flex items-center gap-2 px-4 py-2.5 text-sm font-medium transition-colors border-b-2 -mb-px"
                :class="activeTab === tab.key
                    ? 'border-zinc-900 dark:border-white rk-text-strong'
                    : 'border-transparent rk-text-muted hover:rk-text-strong'"
                @click="activeTab = tab.key as Tab"
            >
                <UIcon :name="tab.icon" class="h-4 w-4" />
                {{ tab.label }}
            </button>
        </div>

        <!-- ── Tab: Texto ─────────────────────────────────────────────────── -->
        <div v-if="activeTab === 'texto'" class="grid gap-6 lg:grid-cols-2">

            <!-- Panel izquierdo: configuración -->
            <div class="space-y-4">
                <p class="text-sm font-semibold rk-text-strong">Configuración</p>

                <div class="rounded-lg border p-5 space-y-4 rk-border-card">
                    <!-- Selector de modelo -->
                    <UFormField label="Modelo">
                        <USelect
                            v-model="selectedModelId"
                            :items="modelItems"
                            class="w-full"
                        />
                    </UFormField>

                    <!-- Parámetros dinámicos del modelo -->
                    <template v-if="Object.keys(paramDefs).length > 0">
                        <UFormField
                            v-for="(def, key) in paramDefs"
                            :key="key"
                            :label="def.label"
                        >
                            <USelect
                                v-model="paramValues[key]"
                                :items="paramItems(def)"
                                class="w-full"
                            />
                        </UFormField>
                    </template>
                </div>

                <!-- Prompt -->
                <UFormField label="Instrucción">
                    <UTextarea
                        v-model="prompt"
                        placeholder="Ej: Escribe una descripción atractiva para un platillo de pollo a la parrilla con vegetales, resaltando su frescura y valor nutricional..."
                        :rows="6"
                        class="w-full"
                    />
                </UFormField>

                <UButton
                    color="neutral"
                    variant="solid"
                    icon="i-lucide-sparkles"
                    :loading="loading"
                    :disabled="!prompt.trim() || !selectedModelId"
                    class="w-full justify-center"
                    @click="generate"
                >
                    Generar
                </UButton>
            </div>

            <!-- Panel derecho: respuesta -->
            <div class="flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold rk-text-strong">Respuesta</p>
                    <UButton
                        v-if="response"
                        :icon="copied ? 'i-lucide-check' : 'i-lucide-copy'"
                        size="xs"
                        color="neutral"
                        variant="ghost"
                        @click="copyResponse"
                    >
                        {{ copied ? 'Copiado' : 'Copiar' }}
                    </UButton>
                </div>

                <div
                    class="min-h-64 flex-1 rounded-lg border p-4 text-sm rk-border-card"
                    :class="response ? 'rk-text-strong' : 'rk-text-muted'"
                >
                    <div v-if="loading" class="flex items-center gap-2">
                        <UIcon name="i-lucide-loader-circle" class="h-4 w-4 animate-spin" />
                        Generando respuesta...
                    </div>
                    <p v-else-if="response" class="whitespace-pre-wrap leading-relaxed">{{ response }}</p>
                    <p v-else class="italic">La respuesta aparecerá aquí...</p>
                </div>
            </div>
        </div>

        <!-- ── Tab: Imagen ────────────────────────────────────────────────── -->
        <div v-if="activeTab === 'imagen'" class="flex flex-col items-center justify-center py-20 gap-3 rk-text-muted">
            <UIcon name="i-lucide-image" class="h-12 w-12 opacity-30" />
            <p class="text-sm">Generación de imágenes — próximamente</p>
        </div>

    </div>
</template>
