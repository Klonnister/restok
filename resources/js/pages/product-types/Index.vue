<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import type { ProductType } from '@/types'

defineOptions({ layout: AppLayout })

const toast = useToast()

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    productTypes: ProductType[]
}>()

// ─── Stats ────────────────────────────────────────────────────────────────────

const stats = computed(() => [
    { label: 'Tipos de producto', value: props.productTypes.length },
])

// ─── Búsqueda ─────────────────────────────────────────────────────────────────

const search = ref('')

const filtered = computed(() => {
    const q = search.value.toLowerCase()
    if (!q) return props.productTypes
    return props.productTypes.filter(pt =>
        pt.name.toLowerCase().includes(q) ||
        pt.code.toLowerCase().includes(q)
    )
})

// ─── Crear ────────────────────────────────────────────────────────────────────

const createOpen = ref(false)

const createForm = useForm({ code: '', name: '' })

function openCreate() {
    createForm.reset()
    createOpen.value = true
}

function create() {
    createForm.post('/tipos-producto', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false
            createForm.reset()
            toast.add({ title: 'Tipo de producto creado exitosamente', color: 'success' })
        },
    })
}

// ─── Editar ───────────────────────────────────────────────────────────────────

const editOpen = ref(false)
const editingId = ref<number | null>(null)

const editForm = useForm({ code: '', name: '' })

function openEdit(productType: ProductType) {
    editingId.value = productType.id
    editForm.code = productType.code
    editForm.name = productType.name
    editOpen.value = true
}

function update() {
    if (!editingId.value) return
    editForm.put(`/tipos-producto/${editingId.value}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false
            toast.add({ title: 'Tipo de producto actualizado exitosamente', color: 'success' })
        },
    })
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

function destroy(productType: ProductType) {
    router.delete(`/tipos-producto/${productType.id}`, {
        preserveScroll: true,
        onSuccess: () => { toast.add({ title: 'Tipo de producto eliminado', color: 'neutral' }) },
    })
}
</script>

<template>
    <div class="p-8">

        <!-- Encabezado -->
        <div class="flex items-start justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold rk-text-strong">Tipos de producto</h1>
                <p class="text-sm rk-text-muted mt-1">Clasifica tus productos por tipo</p>
            </div>
            <UButton color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                Nuevo tipo
            </UButton>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-3 gap-4 mb-6">
            <StatCard
                v-for="stat in stats"
                :key="stat.label"
                :label="stat.label"
                :value="stat.value"
            />
        </div>

        <!-- Buscador -->
        <div class="mb-4">
            <UInput
                v-model="search"
                placeholder="Buscar tipo"
                icon="i-lucide-search"
                class="max-w-sm"
            />
        </div>

        <!-- Tabla -->
        <div class="rk-border-card rounded overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Código</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Nombre</th>
                        <th class="text-right px-4 py-3 rk-text-muted font-normal">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="pt in filtered"
                        :key="pt.id"
                        class="border-b rk-border-muted last:border-0"
                    >
                        <td class="px-4 py-3 rk-text-muted font-mono text-xs">{{ pt.code }}</td>
                        <td class="px-4 py-3 rk-text-strong">{{ pt.name }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton
                                    icon="i-lucide-pencil"
                                    size="xs"
                                    color="neutral"
                                    variant="ghost"
                                    @click="openEdit(pt)"
                                />
                                <UButton
                                    icon="i-lucide-trash-2"
                                    size="xs"
                                    color="error"
                                    variant="ghost"
                                    @click="destroy(pt)"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="filtered.length === 0">
                        <td colspan="3" class="px-4 py-8 text-center rk-text-muted">
                            No se encontraron tipos de producto.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- ── Slideover: Crear ──────────────────────────────────────────── -->
        <USlideover v-model:open="createOpen">
            <template #content>
                <div class="flex flex-col h-full">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo tipo de producto</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                        <UFormField label="Código" :error="createForm.errors.code">
                            <UInput v-model="createForm.code" placeholder="Ej. dishes, miscellaneous..." class="w-full font-mono" />
                        </UFormField>

                        <UFormField label="Nombre" :error="createForm.errors.name">
                            <UInput v-model="createForm.name" placeholder="Ej. Platillos, Misceláneos..." class="w-full" />
                        </UFormField>
                    </div>

                    <div class="flex justify-end gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="createOpen = false">
                            Cancelar
                        </UButton>
                        <UButton color="neutral" variant="solid" :loading="createForm.processing" @click="create">
                            Guardar
                        </UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Editar ──────────────────────────────────────────── -->
        <USlideover v-model:open="editOpen">
            <template #content>
                <div class="flex flex-col h-full">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar tipo de producto</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                        <UFormField label="Código" :error="editForm.errors.code">
                            <UInput v-model="editForm.code" placeholder="Ej. dishes, miscellaneous..." class="w-full font-mono" />
                        </UFormField>

                        <UFormField label="Nombre" :error="editForm.errors.name">
                            <UInput v-model="editForm.name" placeholder="Ej. Platillos, Misceláneos..." class="w-full" />
                        </UFormField>
                    </div>

                    <div class="flex justify-end gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="editOpen = false">
                            Cancelar
                        </UButton>
                        <UButton color="neutral" variant="solid" :loading="editForm.processing" @click="update">
                            Guardar
                        </UButton>
                    </div>
                </div>
            </template>
        </USlideover>

    </div>
</template>
