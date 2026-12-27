<script setup lang="ts">
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import AppLayout from '@/layouts/app/AppLayout.vue'
import TemplateController from '@/actions/App/Http/Controllers/AI/TemplateController'

defineOptions({ layout: AppLayout })

const toast = useToast()

const props = defineProps<{
    templates: {
        id:        number
        name:      string
        ai_model:  { name: string; type: string }
        prompt:    string
        created_at: string
    }[]
}>()

const TYPE_LABELS: Record<string, string> = {
    text:  'Texto',
    image: 'Imagen',
}

const TYPE_COLORS: Record<string, string> = {
    text:  'info',
    image: 'secondary',
}

// ─── Delete ───────────────────────────────────────────────────────────────────

const deleteId    = ref<number | null>(null)
const deleteModal = ref(false)

function confirmDelete(id: number) {
    deleteId.value    = id
    deleteModal.value = true
}

function destroy() {
    if (!deleteId.value) return
    useForm({}).delete(TemplateController.destroy.url(deleteId.value!), {
        onSuccess: () => {
            deleteModal.value = false
            toast.add({ title: 'Plantilla eliminada', color: 'neutral' })
        },
    })
}
</script>

<template>
    <div class="p-4 lg:p-8">

        <!-- Encabezado -->
        <div class="mb-6">
            <h1 class="text-xl font-semibold rk-text-strong">Plantillas de IA</h1>
            <p class="text-sm rk-text-muted">{{ props.templates.length }} plantilla{{ props.templates.length === 1 ? '' : 's' }} guardadas</p>
        </div>

        <!-- Tabla -->
        <div class="overflow-x-auto rounded-xl border rk-border-card overflow-hidden">
            <table class="w-full min-w-140 text-sm">
                <thead class="border-b rk-border-card rk-bg-card">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium rk-text-muted">Tipo</th>
                        <th class="px-4 py-3 text-left font-medium rk-text-muted">Modelo</th>
                        <th class="px-4 py-3 text-left font-medium rk-text-muted">Instrucción</th>
                        <th class="px-4 py-3 text-left font-medium rk-text-muted">Creado</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y rk-divide-card">
                    <tr v-if="props.templates.length === 0">
                        <td colspan="5" class="px-4 py-10 text-center rk-text-muted">
                            No hay plantillas. Guarda una desde el modal de texto o imagen.
                        </td>
                    </tr>
                    <tr
                        v-for="template in props.templates"
                        :key="template.id"
                        class="rk-bg-surface hover:rk-bg-card transition-colors"
                    >
                        <td class="px-4 py-3">
                            <UBadge
                                :label="TYPE_LABELS[template.ai_model.type] ?? template.ai_model.type"
                                :color="TYPE_COLORS[template.ai_model.type] ?? 'neutral'"
                                variant="solid"
                                size="sm"
                            />
                        </td>
                        <td class="px-4 py-3 rk-text-muted whitespace-nowrap">{{ template.ai_model.name }}</td>
                        <td class="px-4 py-3 max-w-xs rk-text-muted">
                            <span class="line-clamp-2">{{ template.prompt }}</span>
                        </td>
                        <td class="px-4 py-3 rk-text-muted whitespace-nowrap text-xs">
                            {{ new Date(template.created_at).toLocaleString('es-GT', {
                                day: '2-digit', month: 'short', year: 'numeric',
                                hour: '2-digit', minute: '2-digit'
                            }) }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <UButton
                                icon="i-lucide-trash-2"
                                size="xs"
                                color="error"
                                variant="ghost"
                                @click="confirmDelete(template.id)"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal eliminar -->
        <UModal v-model:open="deleteModal" title="Eliminar plantilla">
            <template #body>
                <p class="text-sm rk-text-muted">
                    ¿Estás seguro de que deseas eliminar esta plantilla? Esta acción no se puede deshacer.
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
