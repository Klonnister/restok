<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'

defineOptions({ layout: AppLayout })

const toast = useToast()

// ─── Types ───────────────────────────────────────────────────────────────────

interface Category {
    id: number
    name: string
    description: string | null
    order_type: string
    order_type_label: string
    is_active: boolean
    products_count: number
}

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    categories: Category[]
}>()

// ─── Opciones para selects ────────────────────────────────────────────────────

const orderTypeItems = [
    { label: 'Comida', value: 'food' },
    { label: 'Productos', value: 'retail' },
]

// ─── Stats ────────────────────────────────────────────────────────────────────

const stats = computed(() => [
    { label: 'Categorías',   value: props.categories.length },
    { label: 'Activas',      value: props.categories.filter(c => c.is_active).length },
    { label: 'Inactivas',    value: props.categories.filter(c => !c.is_active).length },
])

// ─── Búsqueda ─────────────────────────────────────────────────────────────────

const search = ref('')

const filtered = computed(() => {
    const q = search.value.toLowerCase()
    if (!q) return props.categories
    return props.categories.filter(c =>
        c.name.toLowerCase().includes(q) ||
        c.order_type_label.toLowerCase().includes(q)
    )
})

// ─── Crear ────────────────────────────────────────────────────────────────────

const createOpen = ref(false)

const createForm = useForm({
    name:        '',
    description: '',
    order_type:  'food',
    is_active:   true,
})

function openCreate() {
    createForm.reset()
    createOpen.value = true
}

function create() {
    createForm.post('/categorias', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false
            createForm.reset()
            toast.add({ title: 'Categoría creada exitosamente', color: 'success' })
        },
    })
}

// ─── Editar ───────────────────────────────────────────────────────────────────

const editOpen = ref(false)
const editingId = ref<number | null>(null)

const editForm = useForm({
    name:        '',
    description: '',
    order_type:  'food',
    is_active:   true,
})

function openEdit(category: Category) {
    editingId.value = category.id
    editForm.name        = category.name
    editForm.description = category.description ?? ''
    editForm.order_type  = category.order_type
    editForm.is_active   = category.is_active
    editOpen.value = true
}

function update() {
    if (!editingId.value) return
    editForm.put(`/categorias/${editingId.value}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false
            toast.add({ title: 'Categoría actualizada exitosamente', color: 'success' })
        },
    })
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

function destroy(category: Category) {
    router.delete(`/categorias/${category.id}`, {
        preserveScroll: true,
        onSuccess: () => { toast.add({ title: 'Categoría eliminada', color: 'neutral' }) },
    })
}
</script>

<template>
    <div class="p-8">

        <!-- Encabezado -->
        <div class="flex items-start justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold rk-text-strong">Categorías</h1>
                <p class="text-sm rk-text-muted mt-1">Organiza los productos por categoría</p>
            </div>
            <UButton color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                Nueva categoría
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
                placeholder="Buscar categoría"
                icon="i-lucide-search"
                class="max-w-sm"
            />
        </div>

        <!-- Tabla -->
        <div class="rk-border-card rounded overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Nombre</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Tipo de orden</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Descripción</th>
                        <th class="text-center px-4 py-3 rk-text-muted font-normal">Productos</th>
                        <th class="text-center px-4 py-3 rk-text-muted font-normal">Activa</th>
                        <th class="text-right px-4 py-3 rk-text-muted font-normal">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="category in filtered"
                        :key="category.id"
                        class="border-b rk-border-muted last:border-0"
                    >
                        <td class="px-4 py-3 rk-text-strong">{{ category.name }}</td>
                        <td class="px-4 py-3 rk-text-muted">{{ category.order_type_label }}</td>
                        <td class="px-4 py-3 rk-text-muted">{{ category.description ?? '—' }}</td>
                        <td class="px-4 py-3 text-center rk-text-muted">{{ category.products_count }}</td>
                        <td class="px-4 py-3 text-center">
                            <UBadge
                                :color="category.is_active ? 'success' : 'neutral'"
                                variant="subtle"
                                size="sm"
                            >
                                {{ category.is_active ? 'Sí' : 'No' }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton
                                    icon="i-lucide-pencil"
                                    size="xs"
                                    color="neutral"
                                    variant="ghost"
                                    @click="openEdit(category)"
                                />
                                <UButton
                                    icon="i-lucide-trash-2"
                                    size="xs"
                                    color="error"
                                    variant="ghost"
                                    @click="destroy(category)"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="filtered.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center rk-text-muted">
                            No se encontraron categorías.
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
                        <h2 class="text-base font-semibold rk-text-strong">Nueva categoría</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                        <UFormField label="Nombre" :error="createForm.errors.name">
                            <UInput v-model="createForm.name" placeholder="Nombre de la categoría" class="w-full" />
                        </UFormField>

                        <UFormField label="Descripción" :error="createForm.errors.description">
                            <UTextarea v-model="createForm.description" placeholder="Descripción opcional" :rows="2" class="w-full" />
                        </UFormField>

                        <UFormField label="Tipo de orden" :error="createForm.errors.order_type">
                            <USelect v-model="createForm.order_type" :items="orderTypeItems" class="w-full" />
                        </UFormField>

                        <UFormField label="Activa">
                            <USwitch v-model="createForm.is_active" />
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
                        <h2 class="text-base font-semibold rk-text-strong">Editar categoría</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                        <UFormField label="Nombre" :error="editForm.errors.name">
                            <UInput v-model="editForm.name" placeholder="Nombre de la categoría" class="w-full" />
                        </UFormField>

                        <UFormField label="Descripción" :error="editForm.errors.description">
                            <UTextarea v-model="editForm.description" placeholder="Descripción opcional" :rows="2" class="w-full" />
                        </UFormField>

                        <UFormField label="Tipo de orden" :error="editForm.errors.order_type">
                            <USelect v-model="editForm.order_type" :items="orderTypeItems" class="w-full" />
                        </UFormField>

                        <UFormField label="Activa">
                            <USwitch v-model="editForm.is_active" />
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
