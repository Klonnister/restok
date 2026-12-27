<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import { useBreakpoints, breakpointsTailwind } from '@vueuse/core'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import ImageUpload from '@/components/ImageUpload.vue'
import { usePermissions } from '@/composables/usePermissions'
import { useProductTypeStore } from '@/stores/productType'
import CategoryController from '@/actions/App/Http/Controllers/CategoryController'

defineOptions({ layout: AppLayout })

const toast     = useToast()
const { can }   = usePermissions()
const typeStore = useProductTypeStore()

const statusOptions = [
    { label: 'Activa',   value: '1' },
    { label: 'Inactiva', value: '0' },
]

function updateStatus(category: Category, value: string) {
    router.patch(CategoryController.updateStatus.url(category.id), { is_active: value === '1' }, {
        preserveScroll: true,
        onSuccess: () => toast.add({ title: 'Estado actualizado', color: 'success' }),
    })
}

const confirmDisableOpen     = ref(false)
const pendingDisableCategory = ref<Category | null>(null)

function handleStatusChange(category: Category, value: string) {
    if (value === '0') {
        pendingDisableCategory.value = category
        confirmDisableOpen.value = true
    } else {
        updateStatus(category, '1')
    }
}

function confirmDisable() {
    if (!pendingDisableCategory.value) return
    updateStatus(pendingDisableCategory.value, '0')
    confirmDisableOpen.value = false
    pendingDisableCategory.value = null
}

// ─── Types ───────────────────────────────────────────────────────────────────

interface Category {
    id: number
    product_type_id: number
    name: string
    description: string | null
    is_active: boolean
    products_count: number
    image_url: string | null
    created_at: string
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
    filters:    { search?: string, is_active?: string, sort_by?: string, sort_dir?: string, date_from?: string, date_to?: string }
}>()

// ─── Vista ────────────────────────────────────────────────────────────────────

const STORAGE_KEY = 'restok:categories:view'

const view = ref<'list' | 'cards'>(
    (typeof window !== 'undefined' ? localStorage.getItem(STORAGE_KEY) as 'list' | 'cards' : null) ?? 'cards'
)

function setView(v: 'list' | 'cards') {
    view.value = v
    localStorage.setItem(STORAGE_KEY, v)
}

// ─── Responsive ───────────────────────────────────────────────────────────────

const breakpoints       = useBreakpoints(breakpointsTailwind)
const isMobile          = breakpoints.smaller('lg')
const slideoverSide     = computed(() => isMobile.value ? 'bottom' as const : 'right' as const)
const slideoverUi       = computed(() => isMobile.value ? { content: 'rounded-t-2xl max-h-[90vh] flex flex-col overflow-hidden' } : {})
const filterSlideoverUi = computed(() => isMobile.value ? { content: 'rounded-t-2xl max-h-[90vh] flex flex-col overflow-hidden' } : { width: 'max-w-xs' })

// ─── Filtros server-side ─────────────────────────────────────────────────────

const filterOpen     = ref(false)
const search         = ref(props.filters.search    ?? '')
const isActiveFilter = ref<string | null>(props.filters.is_active ?? null)
const sortBy         = ref(props.filters.sort_by  ?? 'created_at')
const sortDir        = ref(props.filters.sort_dir ?? 'desc')
const dateFrom       = ref(props.filters.date_from ?? '')
const dateTo         = ref(props.filters.date_to   ?? '')

const isActiveItems = [
    { label: 'Activas',   value: '1' },
    { label: 'Inactivas', value: '0' },
]

const sortByItems = [
    { label: 'Nombre',           value: 'name' },
    { label: 'Fecha de creación', value: 'created_at' },
]

const sortDirItems = [
    { label: 'Ascendente',  value: 'asc' },
    { label: 'Descendente', value: 'desc' },
]

const activeFiltersCount = computed(() => [
    isActiveFilter.value !== null,
    !!dateFrom.value,
    !!dateTo.value,
].filter(Boolean).length)

const hasActiveFilters = computed(() =>
    !!search.value || activeFiltersCount.value > 0
)

function clearFilters() {
    search.value         = ''
    isActiveFilter.value = null
    dateFrom.value       = ''
    dateTo.value         = ''
    applyFilters()
}

let searchTimer: ReturnType<typeof setTimeout>

watch(search, () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(applyFilters, 350)
})

watch(isActiveFilter, applyFilters)
watch(sortBy,         applyFilters)
watch(sortDir,        applyFilters)
watch(dateFrom,       applyFilters)
watch(dateTo,         applyFilters)

function applyFilters() {
    router.get(CategoryController.index.url(), {
        tipo:      typeStore.currentTypeId,
        search:    search.value || undefined,
        is_active: isActiveFilter.value ?? undefined,
        sort_by:   sortBy.value !== 'created_at' ? sortBy.value  : undefined,
        sort_dir:  sortDir.value !== 'desc'       ? sortDir.value : undefined,
        date_from: dateFrom.value || undefined,
        date_to:   dateTo.value   || undefined,
        page:      1,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

function goToPage(n: number) {
    router.get(CategoryController.index.url(), {
        tipo:      typeStore.currentTypeId,
        search:    search.value || undefined,
        is_active: isActiveFilter.value ?? undefined,
        sort_by:   sortBy.value !== 'created_at' ? sortBy.value  : undefined,
        sort_dir:  sortDir.value !== 'desc'       ? sortDir.value : undefined,
        date_from: dateFrom.value || undefined,
        date_to:   dateTo.value   || undefined,
        page:      n,
    }, { preserveState: true, preserveScroll: false })
}

// ─── Helpers ──────────────────────────────────────────────────────────────────

function formatDate(dateStr: string): string {
    return new Date(dateStr).toLocaleDateString('es-GT', { day: '2-digit', month: '2-digit', year: 'numeric' })
}

// ─── Crear ────────────────────────────────────────────────────────────────────

const createOpen = ref(false)

const createForm = useForm({
    name:        '',
    description: '',
    is_active:   true,
    image:       null as File | null,
})

const createValid = computed(() => !!createForm.name)

function openCreate() {
    createForm.reset()
    createOpen.value = true
}

function create() {
    createForm
        .transform(data => ({ ...data, product_type_id: typeStore.currentTypeId }))
        .post(CategoryController.store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                createOpen.value = false
                createForm.reset()
                toast.add({ title: 'Categoría creada exitosamente', color: 'success' })
            },
            onError: () => {
                toast.add({ title: 'No se pudo crear la categoría', description: 'Revisa la información ingresada e intenta de nuevo.', color: 'error' })
            },
        })
}

// ─── Editar ───────────────────────────────────────────────────────────────────

const editOpen       = ref(false)
const editingId      = ref<number | null>(null)
const editClearImage = ref(false)

const editForm = useForm({
    name:        '',
    description: '',
    is_active:   true,
    image:       null as File | null,
})

const editValid = computed(() => !!editForm.name)

function openEdit(category: Category) {
    editingId.value      = category.id
    editForm.name        = category.name
    editForm.description = category.description ?? ''
    editForm.is_active   = category.is_active
    editForm.image       = null
    editClearImage.value = false
    editOpen.value       = true
}

function update() {
    if (!editingId.value) return
    editForm.transform(data => ({
        ...data,
        _method: 'put',
    }))
        .post(CategoryController.update.url(editingId.value!), {
            preserveScroll: true,
            onSuccess: () => {
                editOpen.value = false
                toast.add({ title: 'Categoría actualizada exitosamente', color: 'success' })
            },
            onError: () => {
                toast.add({ title: 'No se pudo actualizar la categoría', description: 'Revisa la información ingresada e intenta de nuevo.', color: 'error' })
            },
        })
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

const deleteOpen       = ref(false)
const deletingCategory = ref<Category | null>(null)
const deleteError      = ref<string | null>(null)

function confirmDelete(category: Category) {
    deletingCategory.value = category
    deleteError.value      = null
    deleteOpen.value       = true
}

function destroy() {
    if (!deletingCategory.value) return
    router.delete(CategoryController.destroy.url(deletingCategory.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteOpen.value       = false
            deletingCategory.value = null
            deleteError.value      = null
            toast.add({ title: 'Categoría eliminada', color: 'neutral' })
        },
        onError: (errors) => {
            deleteError.value = errors.bundle_conflict ?? 'No se pudo eliminar la categoría.'
        },
    })
}
</script>

<template>
    <div class="p-4 lg:p-8">

        <!-- Encabezado -->
        <div class="mb-6 flex flex-col items-center gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="text-center sm:text-left">
                <h1 class="text-2xl font-bold rk-text-strong">Categorías</h1>
                <p class="mt-1 text-sm rk-text-muted">Organiza los productos por categoría</p>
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
                <UButton v-if="can('categories.create')" color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                    Nueva categoría
                </UButton>
            </div>
        </div>

        <!-- Stats -->
        <div class="mb-6 hidden grid-cols-3 gap-4 sm:grid">
            <StatCard label="Categorías" :value="props.stats.total" />
            <StatCard label="Activas"    :value="props.stats.active" />
            <StatCard label="Inactivas"  :value="props.stats.inactive" />
        </div>

        <!-- Barra de búsqueda + filtros -->
        <div class="mb-4 flex items-center gap-3">
            <UInput v-model="search" placeholder="Buscar categoría" icon="i-lucide-search" class="flex-1 max-w-sm" />
            <UButton
                icon="i-lucide-sliders-horizontal"
                color="neutral"
                variant="outline"
                @click="filterOpen = true"
            >
                Filtros
                <UBadge v-if="activeFiltersCount > 0" :label="String(activeFiltersCount)" color="neutral" size="xs" class="ml-1" />
            </UButton>
            <UButton
                v-if="hasActiveFilters"
                icon="i-lucide-filter-x"
                color="error"
                variant="soft"
                @click="clearFilters"
            />
        </div>

        <!-- Drawer de filtros -->
        <USlideover v-model:open="filterOpen" :side="slideoverSide" :ui="filterSlideoverUi">
            <template #content>
                <div class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Filtros y orden</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="filterOpen = false" />
                    </div>

                    <div class="flex-1 space-y-6 overflow-y-auto px-6 py-5">
                        <!-- Filtrar -->
                        <div>
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wide rk-text-muted">Filtrar</p>
                            <div class="space-y-3">
                                <UFormField label="Estado">
                                    <USelect v-model="isActiveFilter" :items="isActiveItems" placeholder="Todas" class="w-full" />
                                </UFormField>
                                <UFormField label="Fecha de registro">
                                    <div class="flex items-center gap-2">
                                        <UInput v-model="dateFrom" type="date" class="flex-1" />
                                        <span class="text-sm rk-text-muted">—</span>
                                        <UInput v-model="dateTo" type="date" class="flex-1" />
                                    </div>
                                </UFormField>
                            </div>
                        </div>

                        <USeparator />

                        <!-- Ordenar -->
                        <div>
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wide rk-text-muted">Ordenar</p>
                            <div class="space-y-3">
                                <UFormField label="Ordenar por">
                                    <USelect v-model="sortBy" :items="sortByItems" class="w-full" />
                                </UFormField>
                                <UFormField label="Dirección">
                                    <USelect v-model="sortDir" :items="sortDirItems" class="w-full" />
                                </UFormField>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between border-t px-6 py-4 rk-border-muted">
                        <UButton v-if="hasActiveFilters" color="error" variant="ghost" icon="i-lucide-filter-x" @click="clearFilters">
                            Limpiar
                        </UButton>
                        <span v-else />
                        <UButton color="neutral" variant="solid" @click="filterOpen = false">Cerrar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Vista: Lista ───────────────────────────────────────────────── -->
        <div v-if="view === 'list'" class="overflow-x-auto rounded rk-border-card">
            <table class="w-full min-w-120 text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="w-14 px-4 py-3 text-left font-normal rk-text-muted">#</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Nombre</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Descripción</th>
                        <th class="px-4 py-3 text-center font-normal rk-text-muted">Productos</th>
                        <th class="px-4 py-3 text-center font-normal rk-text-muted">Activa</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Registro</th>
                        <th class="px-4 py-3 text-right font-normal rk-text-muted">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="category in props.categories.data"
                        :key="category.id"
                        class="border-b last:border-0 rk-border-muted"
                    >
                        <td class="px-4 py-3 rk-text-muted tabular-nums">{{ category.id }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div class="h-8 w-8 shrink-0 overflow-hidden rounded rk-border-card flex items-center justify-center rk-bg-elevated">
                                    <img v-if="category.image_url" :src="category.image_url" :alt="category.name" class="h-full w-full object-cover" />
                                    <UIcon v-else name="i-lucide-layers" class="h-4 w-4 rk-text-muted" />
                                </div>
                                <span class="rk-text-strong">{{ category.name }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 rk-text-muted">{{ category.description ?? '—' }}</td>
                        <td class="px-4 py-3 text-center rk-text-muted">{{ category.products_count }}</td>
                        <td class="px-4 py-3 text-center">
                            <USelect
                                v-if="can('categories.update')"
                                :model-value="category.is_active ? '1' : '0'"
                                :items="statusOptions"
                                size="sm"
                                class="w-28"
                                @update:model-value="(v: string) => handleStatusChange(category, v)"
                            />
                            <UBadge v-else :color="category.is_active ? 'success' : 'neutral'" variant="subtle" size="sm">
                                {{ category.is_active ? 'Activa' : 'Inactiva' }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 rk-text-muted text-sm">{{ formatDate(category.created_at) }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton v-if="can('categories.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(category)" />
                                <UButton v-if="can('categories.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="confirmDelete(category)" />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="props.categories.data.length === 0">
                        <td colspan="7" class="px-4 py-8 text-center rk-text-muted">No se encontraron categorías.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- ── Vista: Cards ───────────────────────────────────────────────── -->
        <div v-else>
            <div
                v-if="props.categories.data.length > 0"
                class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5 gap-4"
            >
                <div
                    v-for="category in props.categories.data"
                    :key="category.id"
                    class="group relative flex flex-col overflow-hidden rounded-lg rk-border-card"
                >
                    <!-- Cabecera con imagen -->
                    <div class="relative aspect-5/3 overflow-hidden rk-bg-elevated flex items-center justify-center">
                        <img v-if="category.image_url" :src="category.image_url" :alt="category.name" class="h-full w-full object-cover" />
                        <UIcon v-else name="i-lucide-layers" class="h-10 w-10 rk-text-muted" />
                        <UBadge
                            :color="category.is_active ? 'info' : 'error'"
                            variant="solid"
                            size="xs"
                            class="absolute left-2 top-2"
                        >
                            {{ category.is_active ? 'Activa' : 'Inactiva' }}
                        </UBadge>
                        <div class="absolute right-2 top-2 z-10 flex gap-1 opacity-0 transition-opacity group-hover:opacity-100">
                            <UButton v-if="can('categories.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="solid" @click="openEdit(category)" />
                            <UButton v-if="can('categories.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="solid" @click="confirmDelete(category)" />
                        </div>
                    </div>
                    <!-- Info -->
                    <div class="flex flex-1 flex-col gap-1 p-3">
                        <p class="text-sm font-medium leading-snug rk-text-strong">{{ category.name }}</p>
                        <p v-if="category.description" class="line-clamp-2 text-xs rk-text-muted">{{ category.description }}</p>
                        <div class="mt-auto flex items-center justify-between pt-2">
                            <span class="text-[0.7rem] sm:text-xs rk-text-muted">{{ category.products_count }} producto{{ category.products_count !== 1 ? 's' : '' }}</span>
                            <USelect
                                v-if="can('categories.update')"
                                :model-value="category.is_active ? '1' : '0'"
                                :items="statusOptions"
                                size="xs"
                                class="w-20"
                                @update:model-value="(v: string) => handleStatusChange(category, v)"
                            />
                            <UBadge v-else :color="category.is_active ? 'success' : 'neutral'" variant="subtle" size="xs">
                                {{ category.is_active ? 'Activa' : 'Inactiva' }}
                            </UBadge>
                        </div>
                    </div>
                </div>
            </div>
            <p v-else class="py-8 text-center text-sm rk-text-muted">No se encontraron categorías.</p>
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
        <USlideover v-model:open="createOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nueva categoría</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Nombre" :error="createForm.errors.name">
                            <UInput v-model="createForm.name" placeholder="Nombre de la categoría" maxlength="120" class="w-full" />
                        </UFormField>
                        <UFormField label="Descripción" :error="createForm.errors.description">
                            <UTextarea v-model="createForm.description" placeholder="Descripción opcional" :rows="3" maxlength="2000" class="w-full" />
                        </UFormField>
                        <UFormField label="Imagen" :error="createForm.errors.image">
                            <ImageUpload v-model="createForm.image" />
                        </UFormField>
                        <UFormField label="Activa">
                            <USwitch v-model="createForm.is_active" />
                        </UFormField>
                    </div>
                    <div class="flex justify-end gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="createOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :disabled="!createValid" :loading="createForm.processing" @click="create">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Editar ──────────────────────────────────────────── -->
        <USlideover v-model:open="editOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar categoría</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Nombre" :error="editForm.errors.name">
                            <UInput v-model="editForm.name" placeholder="Nombre de la categoría" maxlength="120" class="w-full" />
                        </UFormField>
                        <UFormField label="Descripción" :error="editForm.errors.description">
                            <UTextarea v-model="editForm.description" placeholder="Descripción opcional" :rows="3" maxlength="2000" class="w-full" />
                        </UFormField>
                        <UFormField label="Imagen" :error="editForm.errors.image">
                            <ImageUpload v-model="editForm.image" v-model:cleared="editClearImage" :current-url="props.categories.data.find(c => c.id === editingId)?.image_url" />
                        </UFormField>
                        <UFormField label="Activa">
                            <USwitch v-model="editForm.is_active" />
                        </UFormField>
                    </div>
                    <div class="flex justify-end gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="editOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :disabled="!editValid" :loading="editForm.processing" @click="update">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Modal: Confirmar deshabilitar ────────────────────────────── -->
        <UModal v-model:open="confirmDisableOpen" title="Deshabilitar categoría">
            <template #body>
                <p class="text-sm rk-text-muted">
                    ¿Estás seguro de que deseas deshabilitar
                    <span class="font-medium rk-text-strong">{{ pendingDisableCategory?.name }}</span>?
                    <template v-if="pendingDisableCategory && pendingDisableCategory.products_count > 0">
                        También se deshabilitarán
                        <span class="font-medium rk-text-strong">{{ pendingDisableCategory.products_count }} producto{{ pendingDisableCategory.products_count !== 1 ? 's' : '' }}</span>
                        de esta categoría.
                    </template>
                </p>
            </template>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <UButton color="neutral" variant="ghost" @click="confirmDisableOpen = false">Cancelar</UButton>
                    <UButton color="error" variant="solid" @click="confirmDisable">Deshabilitar</UButton>
                </div>
            </template>
        </UModal>

        <!-- ── Modal: Eliminar ───────────────────────────────────────────── -->
        <UModal v-model:open="deleteOpen" title="Eliminar categoría" @update:open="(v) => { if (!v) deleteError = null }">
            <template #body>
                <div class="space-y-3">
                    <p class="text-sm rk-text-muted">
                        ¿Estás seguro de que deseas eliminar la categoría
                        <span class="font-medium rk-text-strong">{{ deletingCategory?.name }}</span>?
                        Esta acción no se puede deshacer.
                    </p>
                    <p v-if="deletingCategory && deletingCategory.products_count > 0" class="text-sm text-amber-600 dark:text-amber-400">
                        También se eliminarán
                        <span class="font-medium">{{ deletingCategory.products_count }} producto{{ deletingCategory.products_count !== 1 ? 's' : '' }}</span>
                        asociados a esta categoría.
                    </p>
                    <div v-if="deleteError" class="rounded-md bg-red-50 p-3 dark:bg-red-950/40">
                        <div class="flex items-start gap-2">
                            <UIcon name="i-lucide-circle-alert" class="mt-0.5 h-4 w-4 shrink-0 text-red-600 dark:text-red-400" />
                            <p class="text-sm text-red-700 dark:text-red-300">{{ deleteError }}</p>
                        </div>
                    </div>
                </div>
            </template>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <UButton color="neutral" variant="ghost" @click="deleteOpen = false">Cancelar</UButton>
                    <UButton v-if="can('categories.delete') && !deleteError" color="error" variant="solid" @click="destroy">Eliminar</UButton>
                </div>
            </template>
        </UModal>

    </div>
</template>
