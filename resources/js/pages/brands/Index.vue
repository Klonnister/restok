<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import { useBreakpoints, breakpointsTailwind } from '@vueuse/core'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import ImageUpload from '@/components/ImageUpload.vue'
import type { Brand } from '@/types'
import { usePermissions } from '@/composables/usePermissions'
import { useProductTypeStore } from '@/stores/productType'
import BrandController from '@/actions/App/Http/Controllers/BrandController'

defineOptions({ layout: AppLayout })

const toast     = useToast()
const { can }   = usePermissions()
const typeStore = useProductTypeStore()

const statusOptions = [
    { label: 'Activa',   value: '1' },
    { label: 'Inactiva', value: '0' },
]

function updateStatus(brand: Brand, value: string) {
    router.patch(BrandController.updateStatus.url(brand.id), { is_active: value === '1' }, {
        preserveScroll: true,
        onSuccess: () => toast.add({ title: 'Estado actualizado', color: 'success' }),
    })
}

const confirmDisableOpen = ref(false)
const pendingDisableBrand = ref<Brand | null>(null)

function handleStatusChange(brand: Brand, value: string) {
    if (value === '0') {
        pendingDisableBrand.value = brand
        confirmDisableOpen.value = true
    } else {
        updateStatus(brand, '1')
    }
}

function confirmDisable() {
    if (!pendingDisableBrand.value) return
    updateStatus(pendingDisableBrand.value, '0')
    confirmDisableOpen.value = false
    pendingDisableBrand.value = null
}

// ─── Types ───────────────────────────────────────────────────────────────────

interface PaginationMeta {
    current_page: number
    last_page:    number
    per_page:     number
    total:        number
}

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    brands:  { data: Brand[], meta: PaginationMeta }
    stats:   { total: number, active: number, inactive: number }
    filters: { search?: string, is_active?: string, sort_by?: string, sort_dir?: string, date_from?: string, date_to?: string }
}>()

// ─── Vista ────────────────────────────────────────────────────────────────────

const STORAGE_KEY = 'restok:brands:view'

const view = ref<'list' | 'cards'>(
    (typeof window !== 'undefined' ? localStorage.getItem(STORAGE_KEY) as 'list' | 'cards' : null) ?? 'cards'
)

function setView(v: 'list' | 'cards') {
    view.value = v
    localStorage.setItem(STORAGE_KEY, v)
}

// ─── Responsive ───────────────────────────────────────────────────────────────

const breakpoints   = useBreakpoints(breakpointsTailwind)
const isMobile      = breakpoints.smaller('lg')
const slideoverSide = computed(() => isMobile.value ? 'bottom' as const : 'right' as const)
const slideoverUi        = computed(() => isMobile.value ? { content: 'rounded-t-2xl max-h-[90vh] flex flex-col overflow-hidden' } : {})
const filterSlideoverUi  = computed(() => isMobile.value ? { content: 'rounded-t-2xl max-h-[90vh] flex flex-col overflow-hidden' } : { width: 'max-w-xs' })

// ─── Filtros ──────────────────────────────────────────────────────────────────

const search         = ref(props.filters.search    ?? '')
const isActiveFilter = ref<string | null>(props.filters.is_active ?? null)
const filterOpen     = ref(false)
const sortBy         = ref(props.filters.sort_by  ?? 'created_at')
const sortDir        = ref(props.filters.sort_dir ?? 'desc')
const dateFrom       = ref(props.filters.date_from ?? '')
const dateTo         = ref(props.filters.date_to   ?? '')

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
    router.get(BrandController.index.url(), {
        tipo:      typeStore.currentTypeId,
        search:    search.value || undefined,
        is_active: isActiveFilter.value ?? undefined,
        sort_by:   sortBy.value !== 'created_at' ? sortBy.value : undefined,
        sort_dir:  sortDir.value !== 'desc' ? sortDir.value : undefined,
        date_from: dateFrom.value || undefined,
        date_to:   dateTo.value   || undefined,
        page:      1,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

function goToPage(n: number) {
    router.get(BrandController.index.url(), {
        tipo:      typeStore.currentTypeId,
        search:    search.value || undefined,
        is_active: isActiveFilter.value ?? undefined,
        sort_by:   sortBy.value !== 'created_at' ? sortBy.value : undefined,
        sort_dir:  sortDir.value !== 'desc' ? sortDir.value : undefined,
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
    name:      '',
    is_active: true,
    image:     null as File | null,
})

const createValid = computed(() => !!createForm.name && !!createForm.image)

function openCreate() {
    createForm.reset()
    createOpen.value = true
}

function create() {
    createForm
        .transform(data => ({ ...data, product_type_id: typeStore.currentTypeId }))
        .post(BrandController.store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                createOpen.value = false
                createForm.reset()
                toast.add({ title: 'Marca creada exitosamente', color: 'success' })
            },
            onError: () => {
                toast.add({ title: 'No se pudo crear la marca', description: 'Revisa la información ingresada e intenta de nuevo.', color: 'error' })
            },
        })
}

// ─── Editar ───────────────────────────────────────────────────────────────────

const editOpen  = ref(false)
const editingId = ref<number | null>(null)
const editClearImage = ref(false)

const editForm = useForm({
    name:      '',
    is_active: true,
    image:     null as File | null,
})

const editValid = computed(() => !!editForm.name)

function openEdit(brand: Brand) {
    editingId.value    = brand.id
    editForm.name      = brand.name
    editForm.is_active = brand.is_active
    editForm.image     = null
    editClearImage.value = false
    editOpen.value     = true
}

function update() {
    if (!editingId.value) return
    editForm.transform(data => ({
        ...data,
        _method: 'put',
        ...(editClearImage.value && !data.image ? { remove_image: '1' } : {}),
    }))
        .post(BrandController.update.url(editingId.value!), {
            preserveScroll: true,
            onSuccess: () => {
                editOpen.value = false
                toast.add({ title: 'Marca actualizada exitosamente', color: 'success' })
            },
            onError: () => {
                toast.add({ title: 'No se pudo actualizar la marca', description: 'Revisa la información ingresada e intenta de nuevo.', color: 'error' })
            },
        })
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

const deleteOpen   = ref(false)
const deletingBrand = ref<Brand | null>(null)

function confirmDelete(brand: Brand) {
    deletingBrand.value = brand
    deleteOpen.value = true
}

function destroy() {
    if (!deletingBrand.value) return
    router.delete(BrandController.destroy.url(deletingBrand.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteOpen.value = false
            deletingBrand.value = null
            toast.add({ title: 'Marca eliminada', color: 'neutral' })
        },
        onError: (errors) => {
            deleteOpen.value = false
            deletingBrand.value = null
            const message = errors.bundle_conflict ?? 'No se pudo eliminar la marca.'
            toast.add({ title: 'No se pudo eliminar', description: message, color: 'error' })
        },
    })
}
</script>

<template>
    <div class="p-4 lg:p-8">

        <!-- Encabezado -->
        <div class="mb-6 flex flex-col items-center gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="text-center sm:text-left">
                <h1 class="text-2xl font-bold rk-text-strong">Marcas</h1>
                <p class="mt-1 text-sm rk-text-muted">Marcas disponibles para los productos</p>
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
                <UButton v-if="can('brands.create')" color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                    Nueva marca
                </UButton>
            </div>
        </div>

        <!-- Stats -->
        <div class="mb-6 hidden grid-cols-3 gap-4 sm:grid">
            <StatCard label="Marcas"    :value="props.stats.total" />
            <StatCard label="Activas"   :value="props.stats.active" />
            <StatCard label="Inactivas" :value="props.stats.inactive" />
        </div>

        <!-- Filtros -->
        <div class="mb-4 flex items-center gap-2">
            <UInput v-model="search" placeholder="Buscar..." icon="i-lucide-search" class="w-full sm:max-w-xs" />
            <UButton icon="i-lucide-sliders-horizontal" color="neutral" variant="outline" @click="filterOpen = true">
                Filtros
                <UBadge v-if="activeFiltersCount > 0" :label="String(activeFiltersCount)" color="neutral" size="xs" class="ml-1" />
            </UButton>
            <UButton v-if="hasActiveFilters" icon="i-lucide-filter-x" color="error" variant="soft" @click="clearFilters" />
        </div>

        <!-- ── Vista: Lista ───────────────────────────────────────────────── -->
        <div v-if="view === 'list'" class="overflow-x-auto rounded rk-border-card">
            <table class="w-full min-w-96 text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="w-14 px-4 py-3 text-left font-normal rk-text-muted">#</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Nombre</th>
                        <th class="px-4 py-3 text-center font-normal rk-text-muted">Activa</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Registro</th>
                        <th class="px-4 py-3 text-right font-normal rk-text-muted">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="brand in props.brands.data"
                        :key="brand.id"
                        class="border-b last:border-0 rk-border-muted"
                    >
                        <td class="px-4 py-3 rk-text-muted tabular-nums">{{ brand.id }}</td>
                        <td class="px-4 py-3 rk-text-strong">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg rk-border-card">
                                    <img v-if="brand.thumbnail_url" :src="brand.thumbnail_url" :alt="brand.name" class="h-full w-full object-contain" />
                                    <UIcon v-else name="i-lucide-tag" class="h-4 w-4 rk-text-muted" />
                                </div>
                                {{ brand.name }}
                            </div>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <USelect
                                v-if="can('brands.update')"
                                :model-value="brand.is_active ? '1' : '0'"
                                :items="statusOptions"
                                size="sm"
                                class="w-28"
                                @update:model-value="(v: string) => handleStatusChange(brand, v)"
                            />
                            <UBadge v-else :color="brand.is_active ? 'success' : 'neutral'" variant="subtle" size="sm">
                                {{ brand.is_active ? 'Activa' : 'Inactiva' }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 rk-text-muted text-sm">{{ formatDate(brand.created_at) }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton v-if="can('brands.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(brand)" />
                                <UButton v-if="can('brands.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="confirmDelete(brand)" />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="props.brands.data.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center rk-text-muted">No se encontraron marcas.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- ── Vista: Cards ───────────────────────────────────────────────── -->
        <div v-else>
            <div
                v-if="props.brands.data.length > 0"
                class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5"
            >
                <div
                    v-for="brand in props.brands.data"
                    :key="brand.id"
                    class="flex flex-col overflow-hidden rounded-lg rk-border-card"
                >
                    <!-- Logo + acciones -->
                    <div class="group relative aspect-5/3 overflow-hidden rk-bg-elevated flex items-center justify-center">
                        <img v-if="brand.thumbnail_url" :src="brand.thumbnail_url" :alt="brand.name" class="h-full w-full object-cover" />
                        <UIcon v-else name="i-lucide-image" class="h-10 w-10 rk-text-muted" />
                        <UBadge
                            :color="brand.is_active ? 'info' : 'error'"
                            variant="solid"
                            size="xs"
                            class="absolute left-2 top-2"
                        >
                            {{ brand.is_active ? 'Activa' : 'Inactiva' }}
                        </UBadge>
                        <div class="absolute right-2 top-2 z-10 flex gap-1 opacity-0 transition-opacity group-hover:opacity-100">
                            <UButton v-if="can('brands.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="solid" @click="openEdit(brand)" />
                            <UButton v-if="can('brands.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="solid" @click="confirmDelete(brand)" />
                        </div>
                    </div>
                    <!-- Info -->
                    <div class="flex flex-1 flex-col gap-1 p-3">
                        <p class="text-sm font-medium leading-snug rk-text-strong">{{ brand.name }}</p>
                        <div class="mt-auto flex items-center justify-between pt-2">
                            <span class="text-[0.7rem] sm:text-xs rk-text-muted">{{ brand.products_count }} producto{{ brand.products_count !== 1 ? 's' : '' }}</span>
                            <USelect
                                v-if="can('brands.update')"
                                :model-value="brand.is_active ? '1' : '0'"
                                :items="statusOptions"
                                size="sm"
                                class="w-22"
                                @update:model-value="(v: string) => handleStatusChange(brand, v)"
                            />
                            <UBadge v-else :color="brand.is_active ? 'success' : 'neutral'" variant="subtle" size="xs">
                                {{ brand.is_active ? 'Activa' : 'Inactiva' }}
                            </UBadge>
                        </div>
                    </div>
                </div>
            </div>
            <p v-else class="py-8 text-center text-sm rk-text-muted">No se encontraron marcas.</p>
        </div>

        <!-- Paginación -->
        <div v-if="props.brands.meta.last_page > 1" class="mt-4 flex justify-center">
            <UPagination
                :page="props.brands.meta.current_page"
                :total="props.brands.meta.total"
                :items-per-page="props.brands.meta.per_page"
                active-color="neutral"
                @update:page="goToPage"
            />
        </div>

        <!-- ── Slideover: Crear ──────────────────────────────────────────── -->
        <USlideover v-model:open="createOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nueva marca</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Nombre" required :error="createForm.errors.name">
                            <UInput v-model="createForm.name" placeholder="Nombre de la marca" maxlength="120" class="w-full" />
                        </UFormField>
                        <UFormField label="Logo" :error="createForm.errors.image">
                            <ImageUpload v-model="createForm.image" />
                        </UFormField>
                        <UFormField label="Activa">
                            <USwitch v-model="createForm.is_active" />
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
                <div class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar marca</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Nombre" required :error="editForm.errors.name">
                            <UInput v-model="editForm.name" placeholder="Nombre de la marca" maxlength="120" class="w-full" />
                        </UFormField>
                        <UFormField label="Logo" :error="editForm.errors.image">
                            <ImageUpload v-model="editForm.image" v-model:cleared="editClearImage" :current-url="props.brands.data.find(b => b.id === editingId)?.logo_url" />
                        </UFormField>
                        <UFormField label="Activa">
                            <USwitch v-model="editForm.is_active" />
                        </UFormField>
                    </div>
                    <div class="flex justify-end gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="editOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="editForm.processing" :disabled="!editValid" @click="update">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Filtros ──────────────────────────────────────────── -->
        <USlideover v-model:open="filterOpen" :side="slideoverSide" :ui="filterSlideoverUi">
            <template #content>
                <div class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Filtros</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="filterOpen = false" />
                    </div>
                    <div class="flex-1 space-y-5 overflow-y-auto px-6 py-5">
                        <div class="space-y-3">
                            <p class="text-xs font-semibold uppercase tracking-wide rk-text-muted">Filtrar</p>
                            <UFormField label="Estado">
                                <USelect
                                    v-model="isActiveFilter"
                                    :items="[
                                        { label: 'Activas',   value: '1' },
                                        { label: 'Inactivas', value: '0' },
                                    ]"
                                    placeholder="Todos"
                                    class="w-full"
                                />
                            </UFormField>
                            <UFormField label="Fecha de registro">
                                <div class="flex items-center gap-2">
                                    <UInput v-model="dateFrom" type="date" class="flex-1" />
                                    <span class="text-sm rk-text-muted">—</span>
                                    <UInput v-model="dateTo" type="date" class="flex-1" />
                                </div>
                            </UFormField>
                        </div>

                        <USeparator />

                        <div class="space-y-3">
                            <p class="text-xs font-semibold uppercase tracking-wide rk-text-muted">Ordenar</p>
                            <UFormField label="Ordenar por">
                                <USelect
                                    v-model="sortBy"
                                    :items="[
                                        { label: 'Nombre',            value: 'name' },
                                        { label: 'Fecha de creación', value: 'created_at' },
                                    ]"
                                    class="w-full"
                                />
                            </UFormField>
                            <UFormField label="Dirección">
                                <USelect
                                    v-model="sortDir"
                                    :items="[
                                        { label: 'Ascendente',  value: 'asc' },
                                        { label: 'Descendente', value: 'desc' },
                                    ]"
                                    class="w-full"
                                />
                            </UFormField>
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

        <!-- ── Modal: Confirmar deshabilitar ────────────────────────────── -->
        <UModal v-model:open="confirmDisableOpen" title="Deshabilitar marca">
            <template #body>
                <p class="text-sm rk-text-muted">
                    ¿Estás seguro de que deseas deshabilitar
                    <span class="font-medium rk-text-strong">{{ pendingDisableBrand?.name }}</span>?
                    <template v-if="pendingDisableBrand && pendingDisableBrand.products_count > 0">
                        También se deshabilitarán
                        <span class="font-medium rk-text-strong">{{ pendingDisableBrand.products_count }} producto{{ pendingDisableBrand.products_count !== 1 ? 's' : '' }}</span>
                        de esta marca.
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
        <UModal v-model:open="deleteOpen" title="Eliminar marca">
            <template #body>
                <div class="space-y-3">
                    <p class="text-sm rk-text-muted">
                        ¿Estás seguro de que deseas eliminar
                        <span class="font-medium rk-text-strong">{{ deletingBrand?.name }}</span>?
                        Esta acción no se puede deshacer.
                    </p>
                    <p v-if="deletingBrand && deletingBrand.products_count > 0" class="text-sm text-amber-600 dark:text-amber-400">
                        También se eliminarán
                        <span class="font-medium">{{ deletingBrand.products_count }} producto{{ deletingBrand.products_count !== 1 ? 's' : '' }}</span>
                        asociados a esta marca.
                    </p>
                </div>
            </template>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <UButton color="neutral" variant="ghost" @click="deleteOpen = false">Cancelar</UButton>
                    <UButton v-if="can('brands.delete')" color="error" variant="solid" @click="destroy">Eliminar</UButton>
                </div>
            </template>
        </UModal>

    </div>
</template>
