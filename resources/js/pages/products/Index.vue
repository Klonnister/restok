<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'

defineOptions({ layout: AppLayout })

// ─── Types ───────────────────────────────────────────────────────────────────

interface Category {
    id: number
    name: string
}

interface Product {
    id: number
    name: string
    description: string | null
    price: number
    type: string
    type_label: string
    order_type: string
    is_available: boolean
    sort_order: number
    category: Category
}

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    products: Product[]
    categories: Category[]
}>()

// ─── Options para selects ─────────────────────────────────────────────────────

const typeItems = [
    { label: 'Platillo', value: 'dish' },
    { label: 'Adicional', value: 'addon' },
    { label: 'Combo', value: 'combo' },
]

const orderTypeItems = [
    { label: 'Comida', value: 'food' },
    { label: 'Productos', value: 'retail' },
]

const categoryItems = computed(() =>
    props.categories.map(c => ({ label: c.name, value: c.id }))
)

// ─── Stats ────────────────────────────────────────────────────────────────────

const stats = computed(() => [
    { label: 'Productos',       value: props.products.length },
    { label: 'Disponibles',     value: props.products.filter(p => p.is_available).length },
    { label: 'No disponibles',  value: props.products.filter(p => !p.is_available).length },
])

// ─── Búsqueda ─────────────────────────────────────────────────────────────────

const search = ref('')

const filtered = computed(() => {
    const q = search.value.toLowerCase()
    if (!q) return props.products
    return props.products.filter(p =>
        p.name.toLowerCase().includes(q) ||
        p.category.name.toLowerCase().includes(q)
    )
})

// ─── Crear ────────────────────────────────────────────────────────────────────

const createOpen = ref(false)

const createForm = useForm({
    name: '',
    description: '',
    price: 0,
    category_id: null as number | null,
    type: 'dish',
    order_type: 'food',
    is_available: true,
    sort_order: 0,
})

function openCreate() {
    createForm.reset()
    createOpen.value = true
}

function create() {
    createForm.post('/productos', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false
            createForm.reset()
        },
    })
}

// ─── Editar ───────────────────────────────────────────────────────────────────

const editOpen = ref(false)
const editingId = ref<number | null>(null)

const editForm = useForm({
    name: '',
    description: '',
    price: 0,
    category_id: null as number | null,
    type: 'dish',
    order_type: 'food',
    is_available: true,
    sort_order: 0,
})

function openEdit(product: Product) {
    editingId.value = product.id
    editForm.name = product.name
    editForm.description = product.description ?? ''
    editForm.price = product.price
    editForm.category_id = product.category.id
    editForm.type = product.type
    editForm.order_type = product.order_type
    editForm.is_available = product.is_available
    editForm.sort_order = product.sort_order
    editOpen.value = true
}

function update() {
    if (!editingId.value) return
    editForm.put(`/productos/${editingId.value}`, {
        preserveScroll: true,
        onSuccess: () => { editOpen.value = false },
    })
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

function destroy(product: Product) {
    router.delete(`/productos/${product.id}`, { preserveScroll: true })
}

// ─── Helpers ──────────────────────────────────────────────────────────────────

function availabilityColor(available: boolean) {
    return available ? 'success' : 'neutral'
}
</script>

<template>
    <div class="p-8">

        <!-- Encabezado -->
        <div class="flex items-start justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold rk-text-strong">Productos</h1>
                <p class="text-sm rk-text-muted mt-1">Catálogo, precios y existencias</p>
            </div>
            <UButton color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                Nuevo producto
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
                placeholder="Buscar producto o categoría"
                icon="i-lucide-search"
                class="max-w-sm"
            />
        </div>

        <!-- Tabla -->
        <div class="rk-border-card rounded overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Producto</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Categoría</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Tipo</th>
                        <th class="text-right px-4 py-3 rk-text-muted font-normal">Precio</th>
                        <th class="text-center px-4 py-3 rk-text-muted font-normal">Disponible</th>
                        <th class="text-right px-4 py-3 rk-text-muted font-normal">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="product in filtered"
                        :key="product.id"
                        class="border-b rk-border-muted last:border-0"
                    >
                        <td class="px-4 py-3 rk-text-strong">{{ product.name }}</td>
                        <td class="px-4 py-3 rk-text-muted">{{ product.category.name }}</td>
                        <td class="px-4 py-3 rk-text-muted">{{ product.type_label }}</td>
                        <td class="px-4 py-3 text-right rk-text-strong">
                            Q{{ product.price.toFixed(2) }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <UBadge
                                :color="availabilityColor(product.is_available)"
                                variant="subtle"
                                size="sm"
                            >
                                {{ product.is_available ? 'Sí' : 'No' }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton
                                    icon="i-lucide-pencil"
                                    size="xs"
                                    color="neutral"
                                    variant="ghost"
                                    @click="openEdit(product)"
                                />
                                <UButton
                                    icon="i-lucide-trash-2"
                                    size="xs"
                                    color="error"
                                    variant="ghost"
                                    @click="destroy(product)"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="filtered.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center rk-text-muted">
                            No se encontraron productos.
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
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo producto</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                        <UFormField label="Nombre" :error="createForm.errors.name">
                            <UInput v-model="createForm.name" placeholder="Nombre del producto" class="w-full" />
                        </UFormField>

                        <UFormField label="Descripción" :error="createForm.errors.description">
                            <UTextarea v-model="createForm.description" placeholder="Descripción opcional" :rows="2" class="w-full" />
                        </UFormField>

                        <UFormField label="Precio (Q)" :error="createForm.errors.price">
                            <UInput v-model.number="createForm.price" type="number" step="0.01" min="0" class="w-full" />
                        </UFormField>

                        <UFormField label="Categoría" :error="createForm.errors.category_id">
                            <USelect v-model="createForm.category_id" :items="categoryItems" placeholder="Selecciona una categoría" class="w-full" />
                        </UFormField>

                        <UFormField label="Tipo" :error="createForm.errors.type">
                            <USelect v-model="createForm.type" :items="typeItems" class="w-full" />
                        </UFormField>

                        <UFormField label="Tipo de orden" :error="createForm.errors.order_type">
                            <USelect v-model="createForm.order_type" :items="orderTypeItems" class="w-full" />
                        </UFormField>

                        <UFormField label="Disponible">
                            <USwitch v-model="createForm.is_available" />
                        </UFormField>

                        <UFormField label="Orden" :error="createForm.errors.sort_order">
                            <UInput v-model.number="createForm.sort_order" type="number" min="0" class="w-full" />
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
                        <h2 class="text-base font-semibold rk-text-strong">Editar producto</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                        <UFormField label="Nombre" :error="editForm.errors.name">
                            <UInput v-model="editForm.name" placeholder="Nombre del producto" class="w-full" />
                        </UFormField>

                        <UFormField label="Descripción" :error="editForm.errors.description">
                            <UTextarea v-model="editForm.description" placeholder="Descripción opcional" :rows="2" class="w-full" />
                        </UFormField>

                        <UFormField label="Precio (Q)" :error="editForm.errors.price">
                            <UInput v-model.number="editForm.price" type="number" step="0.01" min="0" class="w-full" />
                        </UFormField>

                        <UFormField label="Categoría" :error="editForm.errors.category_id">
                            <USelect v-model="editForm.category_id" :items="categoryItems" class="w-full" />
                        </UFormField>

                        <UFormField label="Tipo" :error="editForm.errors.type">
                            <USelect v-model="editForm.type" :items="typeItems" class="w-full" />
                        </UFormField>

                        <UFormField label="Tipo de orden" :error="editForm.errors.order_type">
                            <USelect v-model="editForm.order_type" :items="orderTypeItems" class="w-full" />
                        </UFormField>

                        <UFormField label="Disponible">
                            <USwitch v-model="editForm.is_available" />
                        </UFormField>

                        <UFormField label="Orden" :error="editForm.errors.sort_order">
                            <UInput v-model.number="editForm.sort_order" type="number" min="0" class="w-full" />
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
