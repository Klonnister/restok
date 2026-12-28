<script setup lang="ts">
import { ref, computed, watch, nextTick } from 'vue'
import { parseMarkdown } from '@/utils/markdown'
import { useBreakpoints, breakpointsTailwind } from '@vueuse/core'
import { useForm, router, Link } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import ProductController from '@/actions/App/Http/Controllers/ProductController'
import WebCatalogController from '@/actions/App/Http/Controllers/Web/CatalogController'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import ImageUpload from '@/components/ImageUpload.vue'
import type { Category, Brand, Product } from '@/types'
import { usePermissions } from '@/composables/usePermissions'
import { useProductTypeStore } from '@/stores/productType'
import { useAiImageStore } from '@/stores/aiImage'
import { useAiStore } from '@/stores/ai'
import AiImageModal from '@/components/AiImageModal.vue'
import AiTextModal from '@/components/AiTextModal.vue'
import DescriptionEditor from '@/components/DescriptionEditor.vue'

defineOptions({ layout: AppLayout })

const toast        = useToast()
const { can }      = usePermissions()
const aiImageStore = useAiImageStore()
const aiTextStore  = useAiStore()
const typeStore    = useProductTypeStore()

function openAiTextForCreate() {
    aiTextStore.openModal({
        onSelect: (text: string) => { createForm.description = text },
    })
}

function openAiTextForEdit() {
    aiTextStore.openModal({
        onSelect: (text: string) => { editForm.description = text },
    })
}

async function urlToFile(url: string): Promise<File> {
    const res  = await fetch(url)
    const blob = await res.blob()
    const ext  = blob.type.split('/')[1] ?? 'png'
    return new File([blob], `imagen-ia.${ext}`, { type: blob.type })
}

function openAiImageForCreate() {
    aiImageStore.openModal({
        onSelect: (url: string) => {
            urlToFile(url).then(file => { createForm.image = file })
        },
    })
}

function openAiImageForEdit() {
    aiImageStore.openModal({
        onSelect: (url: string) => {
            urlToFile(url).then(file => { editForm.image = file })
        },
    })
}

// ─── Tipo actual ──────────────────────────────────────────────────────────────

const currentType     = computed(() => typeStore.currentType)
const acceptsBrand    = computed(() => currentType.value?.accepts_brand    ?? true)
const acceptsCategory = computed(() => currentType.value?.accepts_category ?? true)

// ─── Types ────────────────────────────────────────────────────────────────────

interface PaginationMeta {
    current_page: number
    last_page:    number
    per_page:     number
    total:        number
}

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    products:   { data: Product[], meta: PaginationMeta }
    categories: Category[]
    brands:     Brand[]
    filters:    { search?: string; category_id?: string; brand_id?: string; is_available?: string; on_sale?: string; price_min?: string; price_max?: string; sort_by?: string; sort_dir?: string; date_from?: string; date_to?: string }
    stats:      { total: number; available: number; unavailable: number }
}>()

// ─── Responsive ───────────────────────────────────────────────────────────────

const breakpoints  = useBreakpoints(breakpointsTailwind)
const isMobile     = breakpoints.smaller('lg')
const slideoverSide     = computed(() => isMobile.value ? 'bottom' as const : 'right' as const)
const slideoverUi       = computed(() => isMobile.value ? { content: 'rounded-t-2xl max-h-[90vh] flex flex-col overflow-hidden' } : { content: 'lg:max-w-xl' })
const filterSlideoverUi = computed(() => isMobile.value ? { content: 'rounded-t-2xl max-h-[90vh] flex flex-col overflow-hidden' } : { width: 'max-w-xs' })

// ─── Vista ────────────────────────────────────────────────────────────────────

const STORAGE_KEY = 'restok:products:view'

const view = ref<'list' | 'cards'>(
    (typeof window !== 'undefined' ? localStorage.getItem(STORAGE_KEY) as 'list' | 'cards' : null) ?? 'cards'
)

function setView(v: 'list' | 'cards') {
    view.value = v
    localStorage.setItem(STORAGE_KEY, v)
}

// ─── Options para selects ─────────────────────────────────────────────────────

const categoryItems = computed(() =>
    props.categories.map(c => ({ label: c.name, value: c.id }))
)

const brandItems = computed(() =>
    props.brands.map(b => ({ label: b.name, value: b.id }))
)

// ─── Stats ────────────────────────────────────────────────────────────────────

const stats = computed(() => [
    { label: 'Productos',      value: props.stats.total },
    { label: 'Disponibles',    value: props.stats.available },
    { label: 'No disponibles', value: props.stats.unavailable },
])

// ─── Filtros server-side ─────────────────────────────────────────────────────

const filterOpen  = ref(false)

const search      = ref(props.filters.search ?? '')
const categoryId  = ref<string | null>(props.filters.category_id ?? null)
const brandId     = ref<string | null>(props.filters.brand_id ?? null)
const isAvailable = ref<string | null>(props.filters.is_available ?? null)
const onSale      = ref<string | null>(props.filters.on_sale ?? null)
const priceMin    = ref(props.filters.price_min ?? '')
const priceMax    = ref(props.filters.price_max ?? '')
const sortBy      = ref(props.filters.sort_by  ?? 'created_at')
const sortDir     = ref(props.filters.sort_dir ?? 'desc')
const dateFrom    = ref(props.filters.date_from ?? '')
const dateTo      = ref(props.filters.date_to   ?? '')

const categoryFilterItems = computed(() =>
    props.categories.map(c => ({ label: c.name, value: String(c.id) }))
)

const brandFilterItems = computed(() =>
    props.brands.map(b => ({ label: b.name, value: String(b.id) }))
)

const availabilityFilterItems = [
    { label: 'Disponibles',    value: '1' },
    { label: 'No disponibles', value: '0' },
]

const onSaleFilterItems = [
    { label: 'En oferta',  value: '1' },
    { label: 'Sin oferta', value: '0' },
]

const sortByItems = [
    { label: 'Nombre',           value: 'name' },
    { label: 'Precio',           value: 'price' },
    { label: 'Fecha de creación', value: 'created_at' },
]

const sortDirItems = [
    { label: 'Ascendente',  value: 'asc' },
    { label: 'Descendente', value: 'desc' },
]

const activeFiltersCount = computed(() => [
    categoryId.value !== null,
    brandId.value !== null,
    isAvailable.value !== null,
    onSale.value !== null,
    !!priceMin.value,
    !!priceMax.value,
    !!dateFrom.value,
    !!dateTo.value,
].filter(Boolean).length)

const hasActiveFilters = computed(() =>
    !!search.value || activeFiltersCount.value > 0
)

function clearFilters() {
    search.value      = ''
    categoryId.value  = null
    brandId.value     = null
    isAvailable.value = null
    onSale.value      = null
    priceMin.value    = ''
    priceMax.value    = ''
    dateFrom.value    = ''
    dateTo.value      = ''
    applyFilters()
}

let searchTimer: ReturnType<typeof setTimeout>
let priceTimer:  ReturnType<typeof setTimeout>

watch(search, () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(applyFilters, 350)
})

watch([priceMin, priceMax], () => {
    clearTimeout(priceTimer)
    priceTimer = setTimeout(applyFilters, 500)
})

watch(categoryId,  applyFilters)
watch(brandId,     applyFilters)
watch(isAvailable, applyFilters)
watch(onSale,      applyFilters)
watch(sortBy,      applyFilters)
watch(sortDir,     applyFilters)
watch(dateFrom,    applyFilters)
watch(dateTo,      applyFilters)

function applyFilters() {
    router.get(ProductController.index.url(), {
        tipo:         typeStore.currentTypeId,
        search:       search.value || undefined,
        category_id:  categoryId.value ?? undefined,
        brand_id:     brandId.value ?? undefined,
        is_available: isAvailable.value ?? undefined,
        on_sale:      onSale.value ?? undefined,
        price_min:    priceMin.value || undefined,
        price_max:    priceMax.value || undefined,
        sort_by:      sortBy.value !== 'created_at' ? sortBy.value  : undefined,
        sort_dir:     sortDir.value !== 'desc'      ? sortDir.value : undefined,
        date_from:    dateFrom.value || undefined,
        date_to:      dateTo.value   || undefined,
        page:         1,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

function goToPage(n: number) {
    router.get(ProductController.index.url(), {
        tipo:         typeStore.currentTypeId,
        search:       search.value || undefined,
        category_id:  categoryId.value ?? undefined,
        brand_id:     brandId.value ?? undefined,
        is_available: isAvailable.value ?? undefined,
        on_sale:      onSale.value ?? undefined,
        price_min:    priceMin.value || undefined,
        price_max:    priceMax.value || undefined,
        sort_by:      sortBy.value !== 'created_at' ? sortBy.value  : undefined,
        sort_dir:     sortDir.value !== 'desc'      ? sortDir.value : undefined,
        date_from:    dateFrom.value || undefined,
        date_to:      dateTo.value   || undefined,
        page:         n,
    }, { preserveState: true, preserveScroll: false })
}

// ─── Validación paso 0 ───────────────────────────────────────────────────────

const createStep0Valid = computed(() => !!createForm.name)
const editStep0Valid   = computed(() => !!editForm.name)

// ─── Steps ────────────────────────────────────────────────────────────────────

const productStepItems = [
    { title: 'General',     value: 0 },
    { title: 'Descripción', value: 1 },
]

// ─── Crear ────────────────────────────────────────────────────────────────────

const createOpen = ref(false)
const createStep = ref(0)

const createForm = useForm({
    name:            '',
    description:     '',
    price:           0,
    sale_price:      null as number | null,
    sale_percentage: null as number | null,
    category_id:     null as number | null,
    brand_id:        null as number | null,
    is_available:    true,
    image:           null as File | null,
})

let _createPctTrigger = false

watch(() => createForm.sale_percentage, (pct) => {
    _createPctTrigger = true
    const v = typeof pct === 'number' && !isNaN(pct) && pct > 0 ? pct : null
    createForm.sale_price = v && createForm.price > 0
        ? Math.round(createForm.price * (1 - v / 100) * 100) / 100
        : null
    nextTick(() => { _createPctTrigger = false })
})

watch(() => createForm.sale_price, () => {
    if (!_createPctTrigger) { createForm.sale_percentage = null }
})

function openCreate() {
    createForm.reset()
    createStep.value = 0
    createOpen.value = true
}

function create() {
    createForm
        .transform(data => ({ ...data, product_type_id: typeStore.currentTypeId }))
        .post(ProductController.store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                createOpen.value = false
                createForm.reset()
                toast.add({ title: 'Producto creado exitosamente', color: 'success' })
            },
            onError: () => {
                toast.add({ title: 'No se pudo crear el producto', description: 'Revisa la información ingresada e intenta de nuevo.', color: 'error' })
            },
        })
}

// ─── Editar ───────────────────────────────────────────────────────────────────

const editOpen   = ref(false)
const editStep   = ref(0)
const editingId  = ref<number | null>(null)

const editForm = useForm({
    name:            '',
    description:     '',
    price:           0,
    sale_price:      null as number | null,
    sale_percentage: null as number | null,
    category_id:     null as number | null,
    brand_id:        null as number | null,
    is_available:    true,
    image:           null as File | null,
})

let _editPctTrigger = false

watch(() => editForm.sale_percentage, (pct) => {
    _editPctTrigger = true
    const v = typeof pct === 'number' && !isNaN(pct) && pct > 0 ? pct : null
    editForm.sale_price = v && editForm.price > 0
        ? Math.round(editForm.price * (1 - v / 100) * 100) / 100
        : null
    nextTick(() => { _editPctTrigger = false })
})

watch(() => editForm.sale_price, () => {
    if (!_editPctTrigger) { editForm.sale_percentage = null }
})

const editClearImage = ref(false)
const editingSlug    = ref<string | null>(null)

function openEdit(product: Product) {
    editingId.value          = product.id
    editingSlug.value        = product.slug
    editForm.name            = product.name
    editForm.description     = product.description ?? ''
    editForm.price           = product.price
    editForm.sale_price      = product.sale_price
    editForm.sale_percentage = product.sale_percentage
    editForm.category_id     = product.category?.id ?? null
    editForm.brand_id        = product.brand?.id ?? null
    editForm.is_available    = product.is_available
    editForm.image           = null
    editClearImage.value     = false
    editStep.value           = 0
    editOpen.value           = true
}

function update() {
    if (!editingId.value) return
    editForm.transform(data => ({
        ...data,
        _method: 'put',
        _page: props.products.meta.current_page,
        product_type_id: typeStore.currentTypeId,
    }))
        .post(ProductController.update.url(editingId.value!), {
            preserveScroll: true,
            onSuccess: () => {
                editOpen.value = false
                toast.add({ title: 'Producto actualizado exitosamente', color: 'success' })
            },
            onError: () => {
                toast.add({ title: 'No se pudo actualizar el producto', description: 'Revisa la información ingresada e intenta de nuevo.', color: 'error' })
            },
        })
}

// ─── Ver detalle ──────────────────────────────────────────────────────────────

const detailOpen    = ref(false)
const detailProduct = ref<Product | null>(null)
const detailStep    = ref(0)
const detailDescriptionHtml = computed(() => parseMarkdown(detailProduct.value?.description ?? null))

function openDetail(product: Product) {
    detailProduct.value = product
    detailStep.value    = 0
    detailOpen.value    = true
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

const deleteOpen    = ref(false)
const deletingProduct = ref<Product | null>(null)

function confirmDelete(product: Product) {
    deletingProduct.value = product
    deleteOpen.value = true
}

function destroy() {
    if (!deletingProduct.value) return
    router.delete(ProductController.destroy.url(deletingProduct.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteOpen.value = false
            deletingProduct.value = null
            toast.add({ title: 'Producto eliminado', color: 'neutral' })
        },
        onError: (errors) => {
            toast.add({ title: errors.bundles ?? 'No se pudo eliminar el producto', color: 'error' })
        },
    })
}

// ─── Helpers ──────────────────────────────────────────────────────────────────

function formatDate(dateStr: string): string {
    return new Date(dateStr).toLocaleDateString('es-GT', { day: '2-digit', month: '2-digit', year: 'numeric' })
}

function availabilityColor(available: boolean) {
    return available ? 'success' : 'neutral'
}

const availabilityOptions = [
    { label: 'Disponible',    value: '1' },
    { label: 'No disponible', value: '0' },
]

const deactivateBundleOpen = ref(false)
const pendingDeactivation  = ref<Product | null>(null)

function updateAvailability(product: Product, value: string) {
    if (value === '0' && product.bundles_count > 0) {
        pendingDeactivation.value = product
        deactivateBundleOpen.value = true
        return
    }
    doUpdateAvailability(product, value === '1', false)
}

function doUpdateAvailability(product: Product, isAvailable: boolean, deactivateBundles: boolean) {
    router.patch(ProductController.updateAvailability.url(product.id), {
        is_available:      isAvailable,
        deactivate_bundles: deactivateBundles,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            deactivateBundleOpen.value = false
            pendingDeactivation.value  = null
            toast.add({ title: 'Disponibilidad actualizada', color: 'success' })
        },
    })
}
</script>

<template>
    <div class="p-4 sm:p-8">

        <!-- Encabezado -->
        <div class="flex flex-col items-center gap-3 mb-6 sm:flex-row sm:items-start sm:justify-between">
            <div class="text-center sm:text-left">
                <h1 class="text-2xl font-bold rk-text-strong">Productos</h1>
                <p class="text-sm rk-text-muted mt-1">Catálogo, precios y existencias</p>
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
                <UButton v-if="can('products.create')" color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                    Nuevo producto
                </UButton>
            </div>
        </div>

        <!-- Stats (ocultas en móvil) -->
        <div class="hidden sm:grid grid-cols-3 gap-4 mb-6">
            <StatCard
                v-for="stat in stats"
                :key="stat.label"
                :label="stat.label"
                :value="stat.value"
            />
        </div>

        <!-- Barra de búsqueda + filtros -->
        <div class="mb-4 flex items-center gap-3">
            <UInput
                v-model="search"
                placeholder="Buscar producto"
                icon="i-lucide-search"
                class="flex-1 max-w-sm"
            />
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
                        <!-- Filtros -->
                        <div>
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wide rk-text-muted">Filtrar</p>
                            <div class="space-y-3">
                                <UFormField v-if="acceptsCategory" label="Categoría">
                                    <USelect v-model="categoryId" :items="categoryFilterItems" placeholder="Todas" class="w-full" />
                                </UFormField>
                                <UFormField v-if="acceptsBrand" label="Marca">
                                    <USelect v-model="brandId" :items="brandFilterItems" placeholder="Todas" class="w-full" />
                                </UFormField>
                                <UFormField label="Disponibilidad">
                                    <USelect v-model="isAvailable" :items="availabilityFilterItems" placeholder="Todas" class="w-full" />
                                </UFormField>
                                <UFormField label="Oferta">
                                    <USelect v-model="onSale" :items="onSaleFilterItems" placeholder="Todas" class="w-full" />
                                </UFormField>
                                <UFormField label="Rango de precio">
                                    <div class="flex items-center gap-2">
                                        <UInput v-model="priceMin" type="number" min="0" step="0.01" placeholder="Mín" class="flex-1" />
                                        <span class="text-sm rk-text-muted">—</span>
                                        <UInput v-model="priceMax" type="number" min="0" step="0.01" placeholder="Máx" class="flex-1" />
                                    </div>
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
        <div v-if="view === 'list'" class="rk-border-card rounded overflow-x-auto">
            <table class="w-full min-w-140 text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="text-left px-4 py-3 rk-text-muted font-normal w-14">#</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Producto</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Precio</th>
                        <th v-if="acceptsCategory" class="text-left px-4 py-3 rk-text-muted font-normal">Categoría</th>
                        <th v-if="acceptsBrand"    class="text-left px-4 py-3 rk-text-muted font-normal">Marca</th>
                        <th class="text-center px-4 py-3 rk-text-muted font-normal">Disponible</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Registro</th>
                        <th class="text-right px-4 py-3 rk-text-muted font-normal">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="product in props.products.data"
                        :key="product.id"
                        class="border-b rk-border-muted last:border-0"
                    >
                        <td class="px-4 py-3 rk-text-muted tabular-nums">{{ product.id }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded rk-border-card overflow-hidden shrink-0 flex items-center justify-center">
                                    <img
                                        v-if="product.thumbnail_url"
                                        :src="product.thumbnail_url"
                                        :alt="product.name"
                                        class="w-full h-full object-cover"
                                    />
                                    <UIcon v-else name="i-lucide-package" class="w-4 h-4 rk-text-muted" />
                                </div>
                                <span class="rk-text-strong">{{ product.name }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div v-if="product.sale_price">
                                <p class="text-sm font-semibold text-green-600 dark:text-green-400">Q{{ product.sale_price.toFixed(2) }}</p>
                                <p class="text-xs line-through rk-text-muted">Q{{ product.price.toFixed(2) }}</p>
                            </div>
                            <span v-else class="rk-text-strong">Q{{ product.price.toFixed(2) }}</span>
                        </td>
                        <td v-if="acceptsCategory" class="px-4 py-3 rk-text-muted">{{ product.category?.name ?? '—' }}</td>
                        <td v-if="acceptsBrand"    class="px-4 py-3 rk-text-muted">{{ product.brand?.name    ?? '—' }}</td>
                        <td class="px-4 py-3 text-center">
                            <USelect
                                v-if="can('products.update')"
                                :model-value="product.is_available ? '1' : '0'"
                                :items="availabilityOptions"
                                size="sm"
                                class="w-36"
                                @update:model-value="(v: string) => updateAvailability(product, v)"
                            />
                            <UBadge v-else :color="availabilityColor(product.is_available)" variant="subtle" size="sm">
                                {{ product.is_available ? 'Disponible' : 'No disponible' }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 rk-text-muted text-sm">{{ formatDate(product.created_at) }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton icon="i-lucide-eye" size="xs" color="neutral" variant="ghost" @click="openDetail(product)" />
                                <UButton v-if="can('products.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(product)" />
                                <UButton v-if="can('products.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="confirmDelete(product)" />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="props.products.data.length === 0">
                        <td :colspan="4 + (acceptsCategory ? 1 : 0) + (acceptsBrand ? 1 : 0)" class="px-4 py-8 text-center rk-text-muted">
                            No se encontraron products.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Paginación (lista) -->
        <div v-if="view === 'list' && props.products.meta.last_page > 1" class="mt-4 flex justify-center">
            <UPagination
                :page="props.products.meta.current_page"
                :total="props.products.meta.total"
                :items-per-page="props.products.meta.per_page"
                active-color="neutral"
                @update:page="goToPage"
            />
        </div>

        <!-- ── Vista: Cards ───────────────────────────────────────────────── -->
        <div v-if="view === 'cards'">
            <div
                v-if="props.products.data.length > 0"
                class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-4"
            >
                <div
                    v-for="product in props.products.data"
                    :key="product.id"
                    class="rk-border-card rounded-lg overflow-hidden flex flex-col"
                >
                    <!-- Imagen + acciones superpuestas -->
                    <div class="aspect-square rk-bg-elevated flex items-center justify-center overflow-hidden relative group">
                        <img
                            v-if="product.thumbnail_url"
                            :src="product.thumbnail_url"
                            :alt="product.name"
                            class="w-full h-full object-cover"
                        />
                        <UIcon v-else name="i-lucide-package" class="w-10 h-10 rk-text-muted" />

                        <!-- Badges superiores izquierdos -->
                        <div class="absolute left-2 top-2 flex gap-1">
                            <UBadge v-if="product.sale_price" color="success" variant="solid" size="xs">
                                {{ product.sale_percentage ? `-${Math.round(product.sale_percentage)}%` : 'Oferta' }}
                            </UBadge>
                            <UBadge :color="product.is_available ? 'info' : 'error'" variant="solid" size="xs">
                                {{ product.is_available ? 'Disponible' : 'No disponible' }}
                            </UBadge>
                        </div>

                        <div class="absolute top-2 right-2 z-10 flex gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                            <UButton icon="i-lucide-eye" size="xs" color="neutral" variant="solid" @click="openDetail(product)" />
                            <UButton v-if="can('products.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="solid" @click="openEdit(product)" />
                            <UButton v-if="can('products.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="solid" @click="confirmDelete(product)" />
                        </div>
                    </div>

                    <!-- Info -->
                    <div class="p-3 flex flex-col gap-2 flex-1">
                        <p class="text-sm font-medium rk-text-strong leading-snug">{{ product.name }}</p>

                        <div class="flex flex-col gap-1.5 pt-1 sm:flex-row sm:items-center sm:justify-between sm:gap-2">
                            <div class="flex flex-row sm:flex-col items-baseline gap-1.5 sm:gap-0">
                                <p class="text-lg font-bold" :class="product.sale_price ? 'text-green-600 dark:text-green-400' : 'rk-text-strong'">
                                    Q{{ (product.sale_price ?? product.price).toFixed(2) }}
                                </p>
                                <p v-if="product.sale_price" class="text-xs line-through rk-text-muted">Q{{ product.price.toFixed(2) }}</p>
                            </div>
                            <USelect
                                v-if="can('products.update')"
                                :model-value="product.is_available ? '1' : '0'"
                                :items="availabilityOptions"
                                size="xs"
                                class="w-28 shrink-0"
                                @update:model-value="(v: string) => updateAvailability(product, v)"
                            />
                            <UBadge v-else :color="availabilityColor(product.is_available)" variant="subtle" size="xs" class="shrink-0 self-start">
                                {{ product.is_available ? 'Disponible' : 'No disponible' }}
                            </UBadge>
                        </div>
                        <div v-if="(acceptsCategory && product.category) || (acceptsBrand && product.brand)" class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 mt-2 sm:mt-0">
                            <span v-if="acceptsCategory && product.category" class="flex items-center gap-1 text-xs rk-text-muted">
                                <UIcon name="i-lucide-layers" class="h-3 w-3 shrink-0" />
                                {{ product.category.name }}
                            </span>
                            <span v-if="acceptsBrand && product.brand" class="flex items-center gap-1 text-xs rk-text-muted">
                                <UIcon name="i-lucide-tag" class="h-3 w-3 shrink-0" />
                                {{ product.brand.name }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <p v-else class="py-8 text-center rk-text-muted text-sm">
                No se encontraron products.
            </p>

            <!-- Paginación (cards) -->
            <div v-if="props.products.meta.last_page > 1" class="mt-4 flex justify-center">
                <UPagination
                    :page="props.products.meta.current_page"
                    :total="props.products.meta.total"
                    :items-per-page="props.products.meta.per_page"
                    active-color="neutral"
                    @update:page="goToPage"
                />
            </div>
        </div>

        <!-- ── Slideover: Crear ──────────────────────────────────────────── -->
        <USlideover v-model:open="createOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo producto</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5">
                        <UStepper v-model="createStep" :items="productStepItems" color="neutral" :linear="false" size="xs" class="w-full mb-6" />

                        <Transition name="fade" mode="out-in">
                        <!-- Step 0: General -->
                        <div v-if="createStep === 0" key="create-step-0" class="space-y-4">
                            <UFormField label="Nombre" :error="createForm.errors.name">
                                <UInput v-model="createForm.name" placeholder="Nombre del producto" maxlength="120" class="w-full" />
                            </UFormField>

                            <UFormField v-if="acceptsCategory" label="Categoría" :error="createForm.errors.category_id">
                                <USelect v-model="createForm.category_id" :items="categoryItems" placeholder="Selecciona una categoría" class="w-full" />
                            </UFormField>

                            <UFormField v-if="acceptsBrand" label="Marca" :error="createForm.errors.brand_id">
                                <USelect v-model="createForm.brand_id" :items="brandItems" placeholder="Selecciona una marca" class="w-full" />
                            </UFormField>

                            <UFormField label="Precio (Q)" :error="createForm.errors.price">
                                <UInput v-model.number="createForm.price" type="number" step="0.01" min="0.01" class="w-full" />
                            </UFormField>

                            <div class="flex gap-3">
                                <UFormField label="Precio oferta (Q)" :error="createForm.errors.sale_price" class="flex-1">
                                    <UInput v-model.number="createForm.sale_price" type="number" step="0.01" min="0.01" placeholder="Opcional" class="w-full" />
                                </UFormField>
                                <UFormField label="Descuento (%)" :error="createForm.errors.sale_percentage" class="flex-1">
                                    <UInput v-model.number="createForm.sale_percentage" type="number" step="1" min="1" max="99" placeholder="Opcional" class="w-full" />
                                </UFormField>
                            </div>

                            <UFormField label="Disponible">
                                <USwitch v-model="createForm.is_available" />
                            </UFormField>
                        </div>

                        <!-- Step 1: Descripción -->
                        <div v-else key="create-step-1" class="space-y-4">
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-sm font-medium rk-text-strong">Imagen</span>
                                    <button v-if="can('ai.image.create')" type="button" class="btn-ai-gradient inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-medium" @click="openAiImageForCreate">
                                        <UIcon name="i-lucide-sparkles" class="h-3.5 w-3.5" />
                                        Generar
                                    </button>
                                </div>
                                <ImageUpload v-model="createForm.image" />
                                <p v-if="createForm.errors.image" class="text-sm text-red-500 mt-1">{{ createForm.errors.image }}</p>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-sm font-medium rk-text-strong">Descripción</span>
                                    <button v-if="can('ai.text.create')" type="button" class="btn-ai-gradient inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-medium" @click="openAiTextForCreate">
                                        <UIcon name="i-lucide-sparkles" class="h-3.5 w-3.5" />
                                        Generar
                                    </button>
                                </div>
                                <DescriptionEditor v-model="createForm.description" />
                                <p v-if="createForm.errors.description" class="text-sm text-red-500 mt-1">{{ createForm.errors.description }}</p>
                            </div>
                        </div>
                        </Transition>
                    </div>

                    <div class="flex justify-between gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton v-if="createStep === 0" variant="ghost" color="neutral" @click="createOpen = false">Cancelar</UButton>
                        <UButton v-else icon="i-lucide-arrow-left" color="neutral" variant="outline" @click="createStep = 0">Regresar</UButton>

                        <UButton v-if="createStep === 0" icon="i-lucide-arrow-right" trailing color="neutral" variant="solid" :disabled="!createStep0Valid" @click="createStep = 1">Continuar</UButton>
                        <UButton v-else color="neutral" variant="solid" :loading="createForm.processing" @click="create">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Editar ──────────────────────────────────────────── -->
        <USlideover v-model:open="editOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar producto</h2>
                        <div class="flex items-center gap-3">
                            <Link
                                v-if="editingSlug"
                                :href="WebCatalogController.show.url({ slug: editingSlug })"
                                target="_blank"
                                class="inline-flex items-center gap-1.5 rounded-md bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 px-2.5 py-1.5 text-sm font-medium text-zinc-700 dark:text-zinc-200 transition-colors"
                            >
                                <UIcon name="i-lucide-globe" class="size-4 shrink-0" />
                                Ver
                            </Link>
                            <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5">
                        <UStepper v-model="editStep" :items="productStepItems" color="neutral" :linear="false" size="xs" class="w-full mb-6" />

                        <Transition name="fade" mode="out-in">
                        <!-- Step 0: General -->
                        <div v-if="editStep === 0" key="edit-step-0" class="space-y-4">
                            <UFormField label="Nombre" :error="editForm.errors.name">
                                <UInput v-model="editForm.name" placeholder="Nombre del producto" maxlength="120" class="w-full" />
                            </UFormField>

                            <UFormField v-if="acceptsCategory" label="Categoría" :error="editForm.errors.category_id">
                                <USelect v-model="editForm.category_id" :items="categoryItems" class="w-full" />
                            </UFormField>

                            <UFormField v-if="acceptsBrand" label="Marca" :error="editForm.errors.brand_id">
                                <USelect v-model="editForm.brand_id" :items="brandItems" placeholder="Selecciona una marca" class="w-full" />
                            </UFormField>

                            <UFormField label="Precio (Q)" :error="editForm.errors.price">
                                <UInput v-model.number="editForm.price" type="number" step="0.01" min="0.01" class="w-full" />
                            </UFormField>

                            <div class="flex gap-3">
                                <UFormField label="Precio oferta (Q)" :error="editForm.errors.sale_price" class="flex-1">
                                    <UInput v-model.number="editForm.sale_price" type="number" step="0.01" min="0.01" placeholder="Opcional" class="w-full" />
                                </UFormField>
                                <UFormField label="Descuento (%)" :error="editForm.errors.sale_percentage" class="flex-1">
                                    <UInput v-model.number="editForm.sale_percentage" type="number" step="1" min="1" max="99" placeholder="Opcional" class="w-full" />
                                </UFormField>
                            </div>

                            <UFormField label="Disponible">
                                <USwitch v-model="editForm.is_available" />
                            </UFormField>
                        </div>

                        <!-- Step 1: Descripción -->
                        <div v-else key="edit-step-1" class="space-y-4">
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-sm font-medium rk-text-strong">Imagen</span>
                                    <button v-if="can('ai.image.create')" type="button" class="btn-ai-gradient inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-medium" @click="openAiImageForEdit">
                                        <UIcon name="i-lucide-sparkles" class="h-3.5 w-3.5" />
                                        Generar
                                    </button>
                                </div>
                                <ImageUpload
                                    v-model="editForm.image"
                                    v-model:cleared="editClearImage"
                                    :current-url="props.products.data.find(p => p.id === editingId)?.image_url"
                                />
                                <p v-if="editForm.errors.image" class="text-sm text-red-500 mt-1">{{ editForm.errors.image }}</p>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-sm font-medium rk-text-strong">Descripción</span>
                                    <button v-if="can('ai.text.create')" type="button" class="btn-ai-gradient inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-medium" @click="openAiTextForEdit">
                                        <UIcon name="i-lucide-sparkles" class="h-3.5 w-3.5" />
                                        Generar
                                    </button>
                                </div>
                                <DescriptionEditor v-model="editForm.description" :upload-url="`/admin/api/productos/${editingId}/imagenes-descripcion`" />
                                <p v-if="editForm.errors.description" class="text-sm text-red-500 mt-1">{{ editForm.errors.description }}</p>
                            </div>
                        </div>
                        </Transition>
                    </div>

                    <div class="flex justify-between gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton v-if="editStep === 0" variant="ghost" color="neutral" @click="editOpen = false">Cancelar</UButton>
                        <UButton v-else icon="i-lucide-arrow-left" color="neutral" variant="outline" @click="editStep = 0">Regresar</UButton>

                        <UButton v-if="editStep === 0" icon="i-lucide-arrow-right" trailing color="neutral" variant="solid" :disabled="!editStep0Valid" @click="editStep = 1">Continuar</UButton>
                        <UButton v-else color="neutral" variant="solid" :loading="editForm.processing" @click="update">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Ver detalle ───────────────────────────────────── -->
        <USlideover v-model:open="detailOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div v-if="detailProduct" class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <div>
                            <h2 class="text-base font-semibold rk-text-strong">{{ detailProduct.name }}</h2>
                            <p class="mt-0.5 text-xs rk-text-muted">Registrado el {{ formatDate(detailProduct.created_at) }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <Link
                                :href="WebCatalogController.show.url(detailProduct)"
                                target="_blank"
                                class="inline-flex items-center gap-1.5 rounded-md bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 px-2.5 py-1.5 text-sm font-medium text-zinc-700 dark:text-zinc-200 transition-colors"
                            >
                                <UIcon name="i-lucide-globe" class="size-4 shrink-0" />
                                Ver
                            </Link>
                            <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="detailOpen = false" />
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5">
                        <UStepper v-model="detailStep" :items="productStepItems" color="neutral" :linear="false" size="xs" class="w-full mb-6" />

                        <Transition name="fade" mode="out-in">
                        <!-- Step 0: General -->
                        <div v-if="detailStep === 0" key="detail-step-0" class="space-y-5">

                            <!-- Campos -->
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Nombre</span>
                                    <span class="text-sm rk-text-strong">{{ detailProduct.name }}</span>
                                </div>

                                <div v-if="acceptsCategory" class="flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Categoría</span>
                                    <span class="text-sm rk-text-strong">{{ detailProduct.category?.name ?? '—' }}</span>
                                </div>

                                <div v-if="acceptsBrand" class="flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Marca</span>
                                    <span class="text-sm rk-text-strong">{{ detailProduct.brand?.name ?? '—' }}</span>
                                </div>

                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Precio</span>
                                    <span class="text-sm rk-text-strong">Q{{ detailProduct.price.toFixed(2) }}</span>
                                </div>

                                <div v-if="detailProduct.sale_price" class="flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Precio oferta</span>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-semibold text-green-600 dark:text-green-400">Q{{ detailProduct.sale_price.toFixed(2) }}</span>
                                        <UBadge v-if="detailProduct.sale_percentage" color="success" variant="subtle" size="xs">-{{ Math.round(detailProduct.sale_percentage) }}%</UBadge>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Disponible</span>
                                    <UBadge :color="availabilityColor(detailProduct.is_available)" variant="subtle" size="sm">
                                        {{ detailProduct.is_available ? 'Disponible' : 'No disponible' }}
                                    </UBadge>
                                </div>
                            </div>

                            <!-- Combos -->
                            <div v-if="detailProduct.active_bundles.length > 0">
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wider rk-text-muted">Incluido en combos</p>
                                <div class="space-y-1.5">
                                    <div
                                        v-for="bundle in detailProduct.active_bundles"
                                        :key="bundle.id"
                                        class="flex items-center gap-2 rounded border px-3 py-2 rk-border-card text-sm rk-text-strong"
                                    >
                                        <UIcon name="i-lucide-boxes" class="h-3.5 w-3.5 shrink-0 rk-text-muted" />
                                        {{ bundle.name }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Step 1: Descripción -->
                        <div v-else key="detail-step-1" class="space-y-5">
                            <div v-if="detailProduct.image_url" class="overflow-hidden rounded-lg">
                                <img :src="detailProduct.image_url" :alt="detailProduct.name" class="w-full object-cover" />
                            </div>

                            <div>
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wider rk-text-muted">Descripción</p>
                                <div
                                    v-if="detailDescriptionHtml"
                                    class="prose prose-sm dark:prose-invert max-w-none text-sm rk-text-strong"
                                    v-html="detailDescriptionHtml"
                                />
                                <p v-else class="text-sm rk-text-muted italic">Sin descripción.</p>
                            </div>
                        </div>
                        </Transition>
                    </div>

                    <div class="flex justify-between gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton v-if="detailStep === 0" variant="ghost" color="neutral" @click="detailOpen = false">Cerrar</UButton>
                        <UButton v-else icon="i-lucide-arrow-left" color="neutral" variant="outline" @click="detailStep = 0">Regresar</UButton>

                        <UButton v-if="detailStep === 0" icon="i-lucide-arrow-right" trailing color="neutral" variant="solid" @click="detailStep = 1">Continuar</UButton>
                        <UButton v-else color="neutral" variant="ghost" @click="detailOpen = false">Cerrar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Modal: Confirmar eliminación ─────────────────────────────── -->
        <UModal v-model:open="deleteOpen" :title="deletingProduct && deletingProduct.bundles_count > 0 ? 'No es posible eliminar el producto' : 'Eliminar producto'">
            <template #body>
                <!-- Producto en combos activos: bloqueado -->
                <div v-if="deletingProduct && deletingProduct.bundles_count > 0" class="space-y-3">
                    <p class="text-sm rk-text-muted">
                        No puedes eliminar
                        <span class="font-medium rk-text-strong">{{ deletingProduct.name }}</span>
                        porque está incluido en los siguientes combos activos:
                    </p>
                    <ul class="space-y-1">
                        <li
                            v-for="bundle in deletingProduct.active_bundles"
                            :key="bundle.id"
                            class="flex items-center gap-2 text-sm rk-text-strong"
                        >
                            <UIcon name="i-lucide-boxes" class="h-3.5 w-3.5 shrink-0 rk-text-muted" />
                            Combo #{{ bundle.id }} — {{ bundle.name }}
                        </li>
                    </ul>
                    <p class="text-xs rk-text-muted">
                        Elimina el producto de esos combos y vuelve a intentarlo.
                    </p>
                </div>
                <!-- Sin combos: confirmación normal -->
                <p v-else class="text-sm rk-text-muted">
                    ¿Estás seguro de que deseas eliminar
                    <span class="font-medium rk-text-strong">{{ deletingProduct?.name }}</span>?
                    Esta acción no se puede deshacer.
                </p>
            </template>
            <template #footer>
                <div v-if="deletingProduct && deletingProduct.bundles_count > 0" class="flex justify-end">
                    <UButton color="neutral" variant="solid" @click="deleteOpen = false">Entendido</UButton>
                </div>
                <div v-else class="flex justify-end gap-2">
                    <UButton color="neutral" variant="ghost" @click="deleteOpen = false">Cancelar</UButton>
                    <UButton v-if="can('products.delete')" color="error" variant="solid" @click="destroy">Eliminar</UButton>
                </div>
            </template>
        </UModal>

        <!-- ── Modal: Confirmar desactivación con combos ─────────────────── -->
        <UModal v-model:open="deactivateBundleOpen" title="Desactivar producto">
            <template #body>
                <div class="space-y-3">
                    <p class="text-sm rk-text-muted">
                        <span class="font-medium rk-text-strong">{{ pendingDeactivation?.name }}</span>
                        está incluido en
                        <span class="font-medium rk-text-strong">{{ pendingDeactivation?.bundles_count }} combo{{ pendingDeactivation?.bundles_count === 1 ? '' : 's' }} activo{{ pendingDeactivation?.bundles_count === 1 ? '' : 's' }}</span>.
                        ¿Qué deseas hacer con ellos?
                    </p>
                </div>
            </template>
            <template #footer>
                <div class="flex w-full flex-col gap-2">
                    <UButton color="warning" variant="solid" class="w-full justify-center" @click="pendingDeactivation && doUpdateAvailability(pendingDeactivation, false, true)">
                        Desactivar producto y combos
                    </UButton>
                    <UButton color="neutral" variant="outline" class="w-full justify-center" @click="pendingDeactivation && doUpdateAvailability(pendingDeactivation, false, false)">
                        Solo desactivar producto
                    </UButton>
                    <UButton color="neutral" variant="ghost" class="w-full justify-center" @click="deactivateBundleOpen = false">Cancelar</UButton>
                </div>
            </template>
        </UModal>

    </div>

    <AiImageModal />
    <AiTextModal />
</template>

<style scoped>
.btn-ai-gradient {
    background: linear-gradient(135deg, #60a5fa, #8b5cf6, #ec4899);
    color: white;
}

.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.15s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
