<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import { useBreakpoints, breakpointsTailwind } from '@vueuse/core'
import AppLayout from '@/layouts/app/AppLayout.vue'
import type { AiTemplate, AiModelOption, AiParamDefinition, AiParamOption } from '@/types'

defineOptions({ layout: AppLayout })

const toast = useToast()

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    templates:  AiTemplate[]
    textModels: AiModelOption[]
}>()

// ─── Responsive ───────────────────────────────────────────────────────────────

const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile    = breakpoints.smaller('lg')
const slideoverSide = computed(() => isMobile.value ? ('bottom' as const) : ('right' as const))
const slideoverUi   = computed(() => isMobile.value ? { content: 'rounded-t-2xl' } : {})

// ─── Model helpers ────────────────────────────────────────────────────────────

const modelItems = computed(() => props.textModels.map(m => ({ label: m.name, value: m.id })))

function paramDefs(modelId: number | null): Record<string, AiParamDefinition> {
    if (!modelId) return {}
    return props.textModels.find(m => m.id === modelId)?.config?.params ?? {}
}

function paramItems(def: AiParamDefinition): AiParamOption[] {
    return def.options
}

function defaultParams(modelId: number | null): Record<string, string | number> {
    const defs = paramDefs(modelId)
    const result: Record<string, string | number> = {}
    for (const [key, def] of Object.entries(defs)) {
        result[key] = def.default
    }
    return result
}

// ─── Create ───────────────────────────────────────────────────────────────────

const defaultModelId = computed(() => props.textModels.find(m => m.is_default)?.id ?? props.textModels[0]?.id ?? null)

const createOpen = ref(false)
const createForm = useForm({
    name:        '',
    ai_model_id: null as number | null,
    params:      {} as Record<string, string | number>,
    prompt:      '',
})

function openCreate() {
    createForm.reset()
    createForm.name        = ''
    createForm.ai_model_id = defaultModelId.value
    createForm.params      = defaultParams(defaultModelId.value)
    createForm.prompt      = ''
    createOpen.value       = true
}

watch(() => createForm.ai_model_id, (modelId) => {
    createForm.params = defaultParams(modelId)
})

function create() {
    createForm.post('/ia/templates', {
        onSuccess: () => {
            createOpen.value = false
            toast.add({ title: 'Template creado exitosamente', color: 'success' })
        },
    })
}

// ─── Edit ─────────────────────────────────────────────────────────────────────

const editOpen      = ref(false)
const editingId     = ref<number | null>(null)
const editForm      = useForm({
    name:        '',
    ai_model_id: null as number | null,
    params:      {} as Record<string, string | number>,
    prompt:      '',
})

function openEdit(template: AiTemplate) {
    editingId.value        = template.id
    editForm.name          = template.name
    editForm.ai_model_id   = template.ai_model_id
    editForm.params        = { ...template.params }
    editForm.prompt        = template.prompt
    editOpen.value         = true
}

watch(() => editForm.ai_model_id, (modelId) => {
    editForm.params = defaultParams(modelId)
})

function update() {
    if (!editingId.value) return
    editForm.put(`/ia/templates/${editingId.value}`, {
        onSuccess: () => {
            editOpen.value = false
            toast.add({ title: 'Template actualizado exitosamente', color: 'success' })
        },
    })
}

// ─── Delete ───────────────────────────────────────────────────────────────────

const deleteId    = ref<number | null>(null)
const deleteModal = ref(false)

function confirmDelete(id: number) {
    deleteId.value  = id
    deleteModal.value = true
}

function destroy() {
    if (!deleteId.value) return
    useForm({}).delete(`/ia/templates/${deleteId.value}`, {
        onSuccess: () => {
            deleteModal.value = false
            toast.add({ title: 'Template eliminado', color: 'neutral' })
        },
    })
}
</script>

<template>
    <div class="p-4 lg:p-8">

        <!-- Encabezado -->
        <div class="mb-6 flex items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold rk-text-strong">Templates de IA</h1>
                <p class="text-sm rk-text-muted">{{ templates.length }} template{{ templates.length === 1 ? '' : 's' }}</p>
            </div>
            <UButton icon="i-lucide-plus" label="Nuevo template" @click="openCreate" />
        </div>

        <!-- Tabla -->
        <div class="overflow-x-auto rounded-lg border rk-border-card rk-bg-elevated">
            <table class="w-full min-w-140 text-sm">
                <thead>
                    <tr class="border-b rk-border-muted text-xs uppercase tracking-wider rk-text-muted">
                        <th class="px-4 py-3 text-left font-medium">Nombre</th>
                        <th class="px-4 py-3 text-left font-medium">Modelo</th>
                        <th class="px-4 py-3 text-left font-medium">Instrucción</th>
                        <th class="px-4 py-3 text-right font-medium">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y rk-divide-muted">
                    <tr v-if="templates.length === 0">
                        <td colspan="4" class="px-4 py-10 text-center rk-text-muted">
                            No hay templates. Crea uno para reutilizar configuraciones.
                        </td>
                    </tr>
                    <tr
                        v-for="template in templates"
                        :key="template.id"
                        class="transition-colors hover:rk-bg-card"
                    >
                        <td class="px-4 py-3 font-medium rk-text-strong">{{ template.name }}</td>
                        <td class="px-4 py-3 rk-text-muted">{{ template.ai_model.name }}</td>
                        <td class="px-4 py-3 max-w-xs rk-text-muted">
                            <span class="line-clamp-2">{{ template.prompt }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <UButton
                                    icon="i-lucide-pencil"
                                    size="xs"
                                    color="neutral"
                                    variant="ghost"
                                    @click="openEdit(template)"
                                />
                                <UButton
                                    icon="i-lucide-trash-2"
                                    size="xs"
                                    color="error"
                                    variant="ghost"
                                    @click="confirmDelete(template.id)"
                                />
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Slideover crear -->
        <USlideover v-model:open="createOpen" :side="slideoverSide" :ui="slideoverUi" title="Nuevo template">
            <template #body>
                <div class="space-y-5">
                    <UFormField label="Nombre" :error="createForm.errors.name">
                        <UInput v-model="createForm.name" placeholder="Ej. Descripción de platillo" class="w-full" />
                    </UFormField>

                    <UFormField label="Modelo" :error="createForm.errors.ai_model_id">
                        <USelect v-model="createForm.ai_model_id" :items="modelItems" class="w-full" />
                    </UFormField>

                    <template v-for="(def, key) in paramDefs(createForm.ai_model_id)" :key="key">
                        <UFormField :label="def.label">
                            <USelect
                                v-model="createForm.params[key]"
                                :items="paramItems(def)"
                                class="w-full"
                            />
                        </UFormField>
                    </template>

                    <UFormField label="Instrucción" :error="createForm.errors.prompt">
                        <UTextarea
                            v-model="createForm.prompt"
                            placeholder="Escribe la instrucción base para este template..."
                            :rows="6"
                            class="w-full"
                        />
                    </UFormField>
                </div>
            </template>
            <template #footer>
                <div class="flex justify-end gap-3">
                    <UButton label="Cancelar" color="neutral" variant="outline" @click="createOpen = false" />
                    <UButton label="Crear template" :loading="createForm.processing" @click="create" />
                </div>
            </template>
        </USlideover>

        <!-- Slideover editar -->
        <USlideover v-model:open="editOpen" :side="slideoverSide" :ui="slideoverUi" title="Editar template">
            <template #body>
                <div class="space-y-5 p-4">
                    <UFormField label="Nombre" :error="editForm.errors.name">
                        <UInput v-model="editForm.name" placeholder="Ej. Descripción de platillo" class="w-full" />
                    </UFormField>

                    <UFormField label="Modelo" :error="editForm.errors.ai_model_id">
                        <USelect v-model="editForm.ai_model_id" :items="modelItems" class="w-full" />
                    </UFormField>

                    <template v-for="(def, key) in paramDefs(editForm.ai_model_id)" :key="key">
                        <UFormField :label="def.label">
                            <USelect
                                v-model="editForm.params[key]"
                                :items="paramItems(def)"
                                class="w-full"
                            />
                        </UFormField>
                    </template>

                    <UFormField label="Instrucción" :error="editForm.errors.prompt">
                        <UTextarea
                            v-model="editForm.prompt"
                            placeholder="Escribe la instrucción base para este template..."
                            :rows="6"
                            class="w-full"
                        />
                    </UFormField>
                </div>
            </template>
            <template #footer>
                <div class="flex justify-end gap-3 p-4">
                    <UButton label="Cancelar" color="neutral" variant="outline" @click="editOpen = false" />
                    <UButton label="Guardar cambios" :loading="editForm.processing" @click="update" />
                </div>
            </template>
        </USlideover>

        <!-- Modal eliminar -->
        <UModal v-model:open="deleteModal" title="Eliminar template">
            <template #body>
                <p class="text-sm rk-text-muted">
                    ¿Estás seguro de que deseas eliminar este template? Esta acción no se puede deshacer.
                </p>
            </template>
            <template #footer>
                <div class="flex justify-end gap-3">
                    <UButton label="Cancelar" color="neutral" variant="outline" @click="deleteModal = false" />
                    <UButton label="Eliminar" color="error" @click="destroy" />
                </div>
            </template>
        </UModal>

    </div>
</template>
