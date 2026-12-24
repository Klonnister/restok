<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import { useBreakpoints, breakpointsTailwind } from '@vueuse/core'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import type { ProductType } from '@/types'
import { usePermissions } from '@/composables/usePermissions'

defineOptions({ layout: AppLayout })

const toast = useToast()
const { can } = usePermissions()

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    productTypes: ProductType[]
}>()

// ─── Stats ────────────────────────────────────────────────────────────────────

const stats = computed(() => [
    { label: 'Tipos de producto', value: props.productTypes.length },
])

// ─── Vista ────────────────────────────────────────────────────────────────────

const STORAGE_KEY = 'restok:product-types:view'

const view = ref<'list' | 'cards'>(
    (localStorage.getItem(STORAGE_KEY) as 'list' | 'cards') ?? 'cards'
)

function setView(v: 'list' | 'cards') {
    view.value = v
    localStorage.setItem(STORAGE_KEY, v)
}

// ─── Responsive ───────────────────────────────────────────────────────────────

const breakpoints   = useBreakpoints(breakpointsTailwind)
const isMobile      = breakpoints.smaller('lg')
const slideoverSide = computed(() => isMobile.value ? 'bottom' as const : 'right' as const)
const slideoverUi   = computed(() => isMobile.value ? { content: 'rounded-t-2xl' } : {})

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

const createForm = useForm({ code: '', icon: '', accepts_orders: true, accepts_brand: true, accepts_category: true, accepts_dine_in: true, name: '' })

const createValid = computed(() => !!createForm.code && !!createForm.name)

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
        onError: () => {
            toast.add({ title: 'No se pudo crear el tipo de producto', description: 'Revisa la información ingresada e intenta de nuevo.', color: 'error' })
        },
    })
}

// ─── Editar ───────────────────────────────────────────────────────────────────

const editOpen  = ref(false)
const editingId = ref<number | null>(null)

const editForm = useForm({ code: '', icon: '', accepts_orders: true, accepts_brand: true, accepts_category: true, accepts_dine_in: true, name: '' })

const editValid = computed(() => !!editForm.code && !!editForm.name)

function openEdit(productType: ProductType) {
    editingId.value              = productType.id
    editForm.code                = productType.code
    editForm.icon                = productType.icon ?? ''
    editForm.accepts_orders      = productType.accepts_orders
    editForm.accepts_brand       = productType.accepts_brand
    editForm.accepts_category    = productType.accepts_category
    editForm.accepts_dine_in     = productType.accepts_dine_in
    editForm.name                = productType.name
    editOpen.value               = true
}

function update() {
    if (!editingId.value) return
    editForm.put(`/tipos-producto/${editingId.value}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false
            toast.add({ title: 'Tipo de producto actualizado exitosamente', color: 'success' })
        },
        onError: () => {
            toast.add({ title: 'No se pudo actualizar el tipo de producto', description: 'Revisa la información ingresada e intenta de nuevo.', color: 'error' })
        },
    })
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

const deleteOpen          = ref(false)
const deletingProductType = ref<ProductType | null>(null)

function confirmDelete(productType: ProductType) {
    deletingProductType.value = productType
    deleteOpen.value = true
}

function destroy() {
    if (!deletingProductType.value) return
    router.delete(`/tipos-producto/${deletingProductType.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteOpen.value = false
            deletingProductType.value = null
            toast.add({ title: 'Tipo de producto eliminado', color: 'neutral' })
        },
    })
}
</script>

<template>
    <div class="p-4 lg:p-8">

        <!-- Encabezado -->
        <div class="mb-6 flex flex-col items-center gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="text-center sm:text-left">
                <h1 class="text-2xl font-bold rk-text-strong">Tipos de producto</h1>
                <p class="mt-1 text-sm rk-text-muted">Clasifica tus productos por tipo</p>
            </div>
            <div class="flex items-center gap-2">
                <div class="flex overflow-hidden rounded rk-border-card">
                    <button
                        class="px-2.5 py-2 transition-colors"
                        :class="view === 'list' ? 'rk-bg-elevated rk-text-strong' : 'rk-text-muted hover:rk-text-strong'"
                        @click="setView('list')"
                    >
                        <UIcon name="i-lucide-list" class="h-4 w-4" />
                    </button>
                    <button
                        class="border-l px-2.5 py-2 transition-colors rk-border-muted"
                        :class="view === 'cards' ? 'rk-bg-elevated rk-text-strong' : 'rk-text-muted hover:rk-text-strong'"
                        @click="setView('cards')"
                    >
                        <UIcon name="i-lucide-layout-grid" class="h-4 w-4" />
                    </button>
                </div>
                <UButton v-if="can('types.create')" color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                    Nuevo tipo
                </UButton>
            </div>
        </div>

        <!-- Stats -->
        <div class="mb-6 hidden grid-cols-3 gap-4 sm:grid">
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
                class="w-full sm:max-w-sm"
            />
        </div>

        <!-- ── Vista: Lista ───────────────────────────────────────────────── -->
        <div v-if="view === 'list'" class="overflow-x-auto rounded rk-border-card">
            <table class="w-full min-w-140 text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Nombre</th>
                        <th class="w-10 px-4 py-3 text-left font-normal rk-text-muted">Icono</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Código</th>
                        <th class="px-4 py-3 text-center font-normal rk-text-muted">Pedidos</th>
                        <th class="px-4 py-3 text-center font-normal rk-text-muted">Marcas</th>
                        <th class="px-4 py-3 text-center font-normal rk-text-muted">Categorías</th>
                        <th class="px-4 py-3 text-center font-normal rk-text-muted">Comer aquí</th>
                        <th class="px-4 py-3 text-right font-normal rk-text-muted">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="pt in filtered"
                        :key="pt.id"
                        class="border-b last:border-0 rk-border-muted"
                    >
                        <td class="px-4 py-3 rk-text-strong">{{ pt.name }}</td>
                        <td class="px-4 py-3">
                            <UIcon v-if="pt.icon" :name="`i-${pt.icon}`" class="h-4 w-4 rk-text-muted" />
                            <span v-else class="rk-text-muted">—</span>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs rk-text-muted">{{ pt.code }}</td>
                        <td class="px-4 py-3 text-center">
                            <UBadge :color="pt.accepts_orders ? 'success' : 'neutral'" variant="subtle" size="sm">
                                {{ pt.accepts_orders ? 'Sí' : 'No' }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <UBadge :color="pt.accepts_brand ? 'success' : 'neutral'" variant="subtle" size="sm">
                                {{ pt.accepts_brand ? 'Sí' : 'No' }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <UBadge :color="pt.accepts_category ? 'success' : 'neutral'" variant="subtle" size="sm">
                                {{ pt.accepts_category ? 'Sí' : 'No' }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <UBadge :color="pt.accepts_dine_in ? 'success' : 'neutral'" variant="subtle" size="sm">
                                {{ pt.accepts_dine_in ? 'Sí' : 'No' }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton v-if="can('types.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(pt)" />
                                <UButton v-if="can('types.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="confirmDelete(pt)" />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="filtered.length === 0">
                        <td colspan="8" class="px-4 py-8 text-center rk-text-muted">
                            No se encontraron tipos de producto.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- ── Vista: Cards ───────────────────────────────────────────────── -->
        <div v-else>
            <div
                v-if="filtered.length > 0"
                class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5"
            >
                <div
                    v-for="pt in filtered"
                    :key="pt.id"
                    class="group relative flex flex-col overflow-hidden rounded-lg rk-border-card"
                >
                    <!-- Icono + acciones -->
                    <div class="relative flex items-center justify-center p-6 rk-bg-elevated">
                        <UIcon v-if="pt.icon" :name="`i-${pt.icon}`" class="h-10 w-10 rk-text-muted" />
                        <UIcon v-else name="i-lucide-box" class="h-10 w-10 rk-text-muted" />
                        <div class="absolute right-2 top-2 flex gap-1 opacity-0 transition-opacity group-hover:opacity-100">
                            <UButton v-if="can('types.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="solid" @click="openEdit(pt)" />
                            <UButton v-if="can('types.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="solid" @click="confirmDelete(pt)" />
                        </div>
                    </div>
                    <!-- Info -->
                    <div class="flex flex-1 flex-col gap-1 p-3">
                        <p class="text-sm font-medium leading-snug rk-text-strong">{{ pt.name }}</p>
                        <p class="font-mono text-xs rk-text-muted">{{ pt.code }}</p>
                        <div class="mt-auto flex flex-wrap gap-1 pt-2">
                            <UBadge :color="pt.accepts_orders ? 'success' : 'neutral'" variant="subtle" size="xs">
                                {{ pt.accepts_orders ? 'Pedidos' : 'Sin pedidos' }}
                            </UBadge>
                            <UBadge :color="pt.accepts_brand ? 'success' : 'neutral'" variant="subtle" size="xs">
                                {{ pt.accepts_brand ? 'Marcas' : 'Sin marcas' }}
                            </UBadge>
                            <UBadge :color="pt.accepts_category ? 'success' : 'neutral'" variant="subtle" size="xs">
                                {{ pt.accepts_category ? 'Categorías' : 'Sin categorías' }}
                            </UBadge>
                            <UBadge :color="pt.accepts_dine_in ? 'success' : 'neutral'" variant="subtle" size="xs">
                                {{ pt.accepts_dine_in ? 'Comer aquí' : 'Solo llevar' }}
                            </UBadge>
                        </div>
                    </div>
                </div>
            </div>
            <p v-else class="py-8 text-center text-sm rk-text-muted">No se encontraron tipos de producto.</p>
        </div>

        <!-- ── Slideover: Crear ──────────────────────────────────────────── -->
        <USlideover v-model:open="createOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo tipo de producto</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Código" required :error="createForm.errors.code">
                            <UInput v-model="createForm.code" placeholder="Ej. dishes, miscellaneous..." maxlength="60" class="w-full font-mono" />
                        </UFormField>

                        <UFormField label="Nombre" required :error="createForm.errors.name">
                            <UInput v-model="createForm.name" placeholder="Ej. Platillos, Misceláneos..." maxlength="120" class="w-full" />
                        </UFormField>

                        <UFormField label="Icono" :error="createForm.errors.icon" hint="Nombre del icono Lucide, ej: lucide-utensils">
                            <div class="flex items-center gap-2">
                                <UInput v-model="createForm.icon" placeholder="lucide-utensils" maxlength="80" class="flex-1 font-mono" />
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded border rk-border-card">
                                    <UIcon v-if="createForm.icon" :name="`i-${createForm.icon}`" class="h-4 w-4 rk-text-strong" />
                                    <UIcon v-else name="i-lucide-image" class="h-4 w-4 rk-text-muted" />
                                </div>
                            </div>
                        </UFormField>

                        <UFormField label="Acepta pedidos">
                            <USwitch v-model="createForm.accepts_orders" />
                        </UFormField>

                        <UFormField label="Acepta marcas">
                            <USwitch v-model="createForm.accepts_brand" />
                        </UFormField>

                        <UFormField label="Acepta categorías">
                            <USwitch v-model="createForm.accepts_category" />
                        </UFormField>

                        <UFormField label="Acepta consumo en el lugar">
                            <USwitch v-model="createForm.accepts_dine_in" />
                        </UFormField>
                    </div>

                    <div class="flex justify-end gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="createOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="createForm.processing" :disabled="!createValid" @click="create">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Editar ──────────────────────────────────────────── -->
        <USlideover v-model:open="editOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar tipo de producto</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Código" required :error="editForm.errors.code">
                            <UInput v-model="editForm.code" placeholder="Ej. dishes, miscellaneous..." maxlength="60" class="w-full font-mono" />
                        </UFormField>

                        <UFormField label="Nombre" required :error="editForm.errors.name">
                            <UInput v-model="editForm.name" placeholder="Ej. Platillos, Misceláneos..." maxlength="120" class="w-full" />
                        </UFormField>

                        <UFormField label="Icono" :error="editForm.errors.icon" hint="Nombre del icono Lucide, ej: lucide-utensils">
                            <div class="flex items-center gap-2">
                                <UInput v-model="editForm.icon" placeholder="lucide-utensils" maxlength="80" class="flex-1 font-mono" />
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded border rk-border-card">
                                    <UIcon v-if="editForm.icon" :name="`i-${editForm.icon}`" class="h-4 w-4 rk-text-strong" />
                                    <UIcon v-else name="i-lucide-image" class="h-4 w-4 rk-text-muted" />
                                </div>
                            </div>
                        </UFormField>

                        <UFormField label="Acepta pedidos">
                            <USwitch v-model="editForm.accepts_orders" />
                        </UFormField>

                        <UFormField label="Acepta marcas">
                            <USwitch v-model="editForm.accepts_brand" />
                        </UFormField>

                        <UFormField label="Acepta categorías">
                            <USwitch v-model="editForm.accepts_category" />
                        </UFormField>

                        <UFormField label="Acepta consumo en el lugar">
                            <USwitch v-model="editForm.accepts_dine_in" />
                        </UFormField>
                    </div>

                    <div class="flex justify-end gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="editOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="editForm.processing" :disabled="!editValid" @click="update">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Modal: Eliminar ───────────────────────────────────────────── -->
        <UModal v-model:open="deleteOpen" title="Eliminar tipo de producto">
            <template #body>
                <p class="text-sm rk-text-muted">
                    ¿Estás seguro de que deseas eliminar
                    <span class="font-medium rk-text-strong">{{ deletingProductType?.name }}</span>?
                    Esta acción no se puede deshacer.
                </p>
            </template>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <UButton color="neutral" variant="ghost" @click="deleteOpen = false">Cancelar</UButton>
                    <UButton v-if="can('types.delete')" color="error" variant="solid" @click="destroy">Eliminar</UButton>
                </div>
            </template>
        </UModal>

    </div>
</template>
