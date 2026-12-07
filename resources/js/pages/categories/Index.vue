<script setup lang="ts">
import { ref, watch } from 'vue'
import { useForm, usePage, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'

defineOptions({ layout: AppLayout })

const toast = useToast()
const page  = usePage<{ currentTypeId: number }>()

// ─── Types ───────────────────────────────────────────────────────────────────

interface Category {
    id: number
    product_type_id: number
    name: string
    description: string | null
    is_active: boolean
    products_count: number
}

interface PaginationMeta {
    current_page: number
    last_page:    number
    per_page:     number
    total:        number
}

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    categories: { data: Category[], meta: PaginationMeta }
    stats:      { total: number, active: number, inactive: number }
    filters:    { search?: string, is_active?: string }
}>()

// ─── Vista ────────────────────────────────────────────────────────────────────

const STORAGE_KEY = 'restok:categories:view'

const view = ref<'list' | 'cards'>(
    (localStorage.getItem(STORAGE_KEY) as 'list' | 'cards') ?? 'list'
)

function setView(v: 'list' | 'cards') {
    view.value = v
    localStorage.setItem(STORAGE_KEY, v)
}

// ─── Filtros ──────────────────────────────────────────────────────────────────

const search         = ref(props.filters.search    ?? '')
const isActiveFilter = ref(props.filters.is_active ?? 'all')

let searchTimer: ReturnType<typeof setTimeout>

watch(search, () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(applyFilters, 350)
})

watch(isActiveFilter, applyFilters)

function applyFilters() {
    router.get('/categorias', {
        tipo:      page.props.currentTypeId,
        search:    search.value || undefined,
        is_active: isActiveFilter.value !== 'all' ? isActiveFilter.value : undefined,
        page:      1,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

function goToPage(n: number) {
    router.get('/categorias', {
        tipo:      page.props.currentTypeId,
        search:    search.value || undefined,
        is_active: isActiveFilter.value !== 'all' ? isActiveFilter.value : undefined,
        page:      n,
    }, { preserveState: true, preserveScroll: false })
}

// ─── Crear ────────────────────────────────────────────────────────────────────

const createOpen = ref(false)

const createForm = useForm({
    name:        '',
    description: '',
    is_active:   true,
})

function openCreate() {
    createForm.reset()
    createOpen.value = true
}

function create() {
    createForm.post(`/categorias?tipo=${page.props.currentTypeId}`, {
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
    is_active:   true,
})

function openEdit(category: Category) {
    editingId.value      = category.id
    editForm.name        = category.name
    editForm.description = category.description ?? ''
    editForm.is_active   = category.is_active
    editOpen.value       = true
}

function update() {
    if (!editingId.value) return
    editForm.put(`/categorias/${editingId.value}?tipo=${page.props.currentTypeId}`, {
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
            <div class="flex items-center gap-2">
                <div class="flex rk-border-card rounded overflow-hidden">
                    <button
                        class="px-2.5 py-2 transition-colors"
                        :class="view === 'list' ? 'rk-bg-elevated rk-text-strong' : 'rk-text-muted hover:rk-text-strong'"
                        @click="setView('list')"
                    >
                        <UIcon name="i-lucide-list" class="w-4 h-4" />
                    </button>
                    <button
                        class="px-2.5 py-2 border-l rk-border-muted transition-colors"
                        :class="view === 'cards' ? 'rk-bg-elevated rk-text-strong' : 'rk-text-muted hover:rk-text-strong'"
                        @click="setView('cards')"
                    >
                        <UIcon name="i-lucide-layout-grid" class="w-4 h-4" />
                    </button>
                </div>
                <UButton color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                    Nueva categoría
                </UButton>
            </div>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-3 gap-4 mb-6">
            <StatCard label="Categorías" :value="props.stats.total" />
            <StatCard label="Activas"    :value="props.stats.active" />
            <StatCard label="Inactivas"  :value="props.stats.inactive" />
        </div>

        <!-- Filtros -->
        <div class="flex items-center gap-3 mb-4">
            <UInput v-model="search" placeholder="Buscar..." icon="i-lucide-search" class="max-w-xs" />
            <USelect
                v-model="isActiveFilter"
                :items="[
                    { label: 'Todos',     value: 'all' },
                    { label: 'Activas',   value: '1' },
                    { label: 'Inactivas', value: '0' },
                ]"
                class="w-36"
            />
        </div>

        <!-- ── Vista: Lista ───────────────────────────────────────────────── -->
        <div v-if="view === 'list'" class="rk-border-card rounded overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Nombre</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Descripción</th>
                        <th class="text-center px-4 py-3 rk-text-muted font-normal">Productos</th>
                        <th class="text-center px-4 py-3 rk-text-muted font-normal">Activa</th>
                        <th class="text-right px-4 py-3 rk-text-muted font-normal">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="category in props.categories.data" :key="category.id" class="border-b rk-border-muted last:border-0">
                        <td class="px-4 py-3 rk-text-strong">{{ category.name }}</td>
                        <td class="px-4 py-3 rk-text-muted">{{ category.description ?? '—' }}</td>
                        <td class="px-4 py-3 text-center rk-text-muted">{{ category.products_count }}</td>
                        <td class="px-4 py-3 text-center">
                            <UBadge :color="category.is_active ? 'success' : 'neutral'" variant="subtle" size="sm">
                                {{ category.is_active ? 'Sí' : 'No' }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(category)" />
                                <UButton icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="destroy(category)" />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="props.categories.data.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center rk-text-muted">No se encontraron categorías.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- ── Vista: Cards ───────────────────────────────────────────────── -->
        <div v-else>
            <div v-if="props.categories.data.length > 0" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
                <div v-for="category in props.categories.data" :key="category.id" class="rk-border-card rounded-lg overflow-hidden flex flex-col relative group">
                    <!-- Cabecera con icono -->
                    <div class="p-5 rk-bg-elevated flex items-center justify-center relative">
                        <UIcon name="i-lucide-folder" class="w-10 h-10 rk-text-muted" />
                        <div class="absolute top-2 right-2 flex gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                            <UButton icon="i-lucide-pencil" size="xs" color="neutral" variant="solid" @click="openEdit(category)" />
                            <UButton icon="i-lucide-trash-2" size="xs" color="error" variant="solid" @click="destroy(category)" />
                        </div>
                    </div>
                    <!-- Info -->
                    <div class="p-3 flex flex-col gap-1 flex-1">
                        <p class="text-sm font-medium rk-text-strong leading-snug">{{ category.name }}</p>
                        <p v-if="category.description" class="text-xs rk-text-muted line-clamp-2">{{ category.description }}</p>
                        <div class="flex items-center justify-between mt-auto pt-2">
                            <span class="text-xs rk-text-muted">{{ category.products_count }} producto{{ category.products_count !== 1 ? 's' : '' }}</span>
                            <UBadge :color="category.is_active ? 'success' : 'neutral'" variant="subtle" size="xs">
                                {{ category.is_active ? 'Activa' : 'Inactiva' }}
                            </UBadge>
                        </div>
                    </div>
                </div>
            </div>
            <p v-else class="py-8 text-center rk-text-muted text-sm">No se encontraron categorías.</p>
        </div>

        <!-- Paginación -->
        <div v-if="props.categories.meta.last_page > 1" class="mt-4 flex justify-center">
            <UPagination
                :page="props.categories.meta.current_page"
                :total="props.categories.meta.total"
                :items-per-page="props.categories.meta.per_page"
                active-color="neutral"
                @update:page="goToPage"
            />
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
                        <UFormField label="Activa">
                            <USwitch v-model="createForm.is_active" />
                        </UFormField>
                    </div>
                    <div class="flex justify-end gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="createOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="createForm.processing" @click="create">Guardar</UButton>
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
                        <UFormField label="Activa">
                            <USwitch v-model="editForm.is_active" />
                        </UFormField>
                    </div>
                    <div class="flex justify-end gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="editOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="editForm.processing" @click="update">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

    </div>
</template>
