<script setup lang="ts">
import { ref, computed, watch, nextTick } from 'vue'
import { parseMarkdown } from '@/utils/markdown'
import { useForm, router, Link } from '@inertiajs/vue3'
import BundleCatalogController from '@/actions/App/Http/Controllers/Web/BundleCatalogController'
import { useToast } from '@nuxt/ui/composables/useToast'
import { useBreakpoints, breakpointsTailwind } from '@vueuse/core'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import ImageUpload from '@/components/ImageUpload.vue'
import AiImageModal from '@/components/AiImageModal.vue'
import AiTextModal from '@/components/AiTextModal.vue'
import DescriptionEditor from '@/components/DescriptionEditor.vue'
import type { Bundle } from '@/types'
import { usePermissions } from '@/composables/usePermissions'
import { useAiImageStore } from '@/stores/aiImage'
import { useAiStore } from '@/stores/ai'
import BundleController from '@/actions/App/Http/Controllers/BundleController'
import ProductController from '@/actions/App/Http/Controllers/ProductController'

defineOptions({ layout: AppLayout })

const toast        = useToast()
const { can }      = usePermissions()
const aiImageStore = useAiImageStore()
const aiTextStore  = useAiStore()

const statusOptions = [
    { label: 'Activo',   value: '1' },
    { label: 'Inactivo', value: '0' },
]

function updateStatus(bundle: Bundle, value: string) {
    router.patch(BundleController.updateStatus.url(bundle.id), { is_active: value === '1' }, {
        preserveScroll: true,
        onSuccess: () => toast.add({ title: 'Estado actualizado', color: 'success' }),
    })
}

async function urlToFile(url: string): Promise<File> {
    const res  = await fetch(url)
    const blob = await res.blob()
    const ext  = blob.type.split('/')[1] ?? 'png'
    return new File([blob], `imagen-ia.${ext}`, { type: blob.type })
}

function openAiTextForCreate() {
    aiTextStore.openModal({ onSelect: (text: string) => { createForm.description = text } })
}
function openAiTextForEdit() {
    aiTextStore.openModal({ onSelect: (text: string) => { editForm.description = text } })
}
function openAiImageForCreate() {
    aiImageStore.openModal({ onSelect: (url: string) => { urlToFile(url).then(file => { createForm.image = file }) } })
}
function openAiImageForEdit() {
    aiImageStore.openModal({ onSelect: (url: string) => { urlToFile(url).then(file => { editForm.image = file }) } })
}

// ─── Types ────────────────────────────────────────────────────────────────────

interface PaginationMeta {
    current_page: number
    last_page:    number
    per_page:     number
    total:        number
}

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    bundles: { data: Bundle[], meta: PaginationMeta }
    filters: { search?: string; is_active?: string; on_sale?: string; price_min?: string; price_max?: string; sort_by?: string; sort_dir?: string; date_from?: string; date_to?: string }
    stats:   { total: number; active: number; inactive: number }
}>()

// ─── Stats ────────────────────────────────────────────────────────────────────

const statCards = computed(() => [
    { label: 'Combos',    value: props.stats.total },
    { label: 'Activos',   value: props.stats.active },
    { label: 'Inactivos', value: props.stats.inactive },
])

// ─── Vista ────────────────────────────────────────────────────────────────────

const STORAGE_KEY = 'restok:bundles:view'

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
const slideoverSide   = computed(() => isMobile.value ? 'bottom' as const : 'right' as const)
const slideoverUi     = computed(() => isMobile.value ? { content: 'rounded-t-2xl max-h-[90vh] flex flex-col overflow-hidden' } : { content: 'lg:max-w-xl' })
const filterSlideoverUi = computed(() => isMobile.value ? { content: 'rounded-t-2xl max-h-[90vh] flex flex-col overflow-hidden' } : { width: 'max-w-xs' })

// ─── Filtros server-side ─────────────────────────────────────────────────────

const search         = ref(props.filters.search    ?? '')
const isActiveFilter = ref<string | null>(props.filters.is_active  ?? null)
const onSale         = ref<string | null>(props.filters.on_sale    ?? null)
const priceMin       = ref(props.filters.price_min ?? '')
const priceMax       = ref(props.filters.price_max ?? '')
const filterOpen     = ref(false)
const sortBy         = ref(props.filters.sort_by  ?? 'created_at')
const sortDir        = ref<'asc' | 'desc'>(props.filters.sort_dir === 'asc' ? 'asc' : 'desc')
const dateFrom       = ref(props.filters.date_from ?? '')
const dateTo         = ref(props.filters.date_to   ?? '')

const onSaleFilterItems = [
    { label: 'En oferta',  value: '1' },
    { label: 'Sin oferta', value: '0' },
]

const sortByItems = [
    { label: 'Nombre',        value: 'name' },
    { label: 'Fecha de creación', value: 'created_at' },
    { label: 'Precio',        value: 'price' },
]

const sortDirItems = [
    { label: 'Ascendente',  value: 'asc' },
    { label: 'Descendente', value: 'desc' },
]

const activeFiltersCount = computed(() =>
    [
        isActiveFilter.value !== null,
        onSale.value !== null,
        !!priceMin.value,
        !!priceMax.value,
        !!dateFrom.value,
        !!dateTo.value,
    ].filter(Boolean).length
)

const hasActiveFilters = computed(() =>
    !!search.value || activeFiltersCount.value > 0
)

function clearFilters() {
    search.value         = ''
    isActiveFilter.value = null
    onSale.value         = null
    priceMin.value       = ''
    priceMax.value       = ''
    dateFrom.value       = ''
    dateTo.value         = ''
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

watch(isActiveFilter, applyFilters)
watch(onSale,         applyFilters)
watch(sortBy,         applyFilters)
watch(sortDir,        applyFilters)
watch(dateFrom,       applyFilters)
watch(dateTo,         applyFilters)

function applyFilters() {
    router.get(BundleController.index.url(), {
        search:    search.value || undefined,
        is_active: isActiveFilter.value ?? undefined,
        on_sale:   onSale.value ?? undefined,
        price_min: priceMin.value || undefined,
        price_max: priceMax.value || undefined,
        sort_by:   sortBy.value !== 'created_at' ? sortBy.value : undefined,
        sort_dir:  sortDir.value !== 'desc' ? sortDir.value : undefined,
        date_from: dateFrom.value || undefined,
        date_to:   dateTo.value   || undefined,
        page:      1,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

function goToPage(n: number) {
    router.get(BundleController.index.url(), {
        search:    search.value || undefined,
        is_active: isActiveFilter.value ?? undefined,
        on_sale:   onSale.value ?? undefined,
        price_min: priceMin.value || undefined,
        price_max: priceMax.value || undefined,
        sort_by:   sortBy.value !== 'created_at' ? sortBy.value : undefined,
        sort_dir:  sortDir.value !== 'desc' ? sortDir.value : undefined,
        date_from: dateFrom.value || undefined,
        date_to:   dateTo.value   || undefined,
        page:      n,
    }, { preserveState: true, preserveScroll: false })
}

// ─── Búsqueda asíncrona de productos ─────────────────────────────────────────

type ProductOption = { id: number; name: string; thumbnail_url: string | null }

const searchQuery   = ref('')
const searchResults = ref<ProductOption[]>([])
const isSearching   = ref(false)
const productsCache = ref<Record<number, ProductOption>>({})
let   searchDebounce: ReturnType<typeof setTimeout> | undefined

function scheduleSearch(excludeIds: number[]) {
    clearTimeout(searchDebounce)
    searchResults.value = []

    if (searchQuery.value.length < 3) {
        isSearching.value = false
        return
    }

    isSearching.value = true
    searchDebounce = setTimeout(async () => {
        try {
            const res  = await fetch(ProductController.search.url({ query: { q: searchQuery.value } }))
            const data = await res.json() as ProductOption[]
            data.forEach(p => { productsCache.value[p.id] = p })
            searchResults.value = data.filter(p => !excludeIds.includes(p.id))
        } finally {
            isSearching.value = false
        }
    }, 350)
}

function clearSearch() {
    clearTimeout(searchDebounce)
    searchQuery.value   = ''
    searchResults.value = []
    isSearching.value   = false
}

// ─── Helpers ──────────────────────────────────────────────────────────────────

function formatDate(dateStr: string): string {
    return new Date(dateStr).toLocaleDateString('es-GT', { day: '2-digit', month: '2-digit', year: 'numeric' })
}

function formatPrice(price: number) {
    return `Q ${price.toFixed(2)}`
}

function toDatetimeLocal(iso: string | null): string {
    if (!iso) return ''
    const d   = new Date(iso)
    const pad = (n: number) => String(n).padStart(2, '0')
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`
}

// ─── Crear ────────────────────────────────────────────────────────────────────

const createOpen = ref(false)

const createForm = useForm({
    name:             '',
    description:      '',
    image:            null as File | null,
    price:            null as number | null,
    sale_price:       null as number | null,
    sale_percentage:  null as number | null,
    is_active:        true,
    disabled_at:      '' as string,
    products:         [] as { product_id: number; quantity: number }[],
})

let _createPctTrigger = false
watch(() => createForm.sale_percentage, (pct) => {
    _createPctTrigger = true
    const v = typeof pct === 'number' && !isNaN(pct) && pct > 0 ? pct : null
    createForm.sale_price = v && createForm.price && createForm.price > 0
        ? Math.round(createForm.price * (1 - v / 100) * 100) / 100
        : null
    nextTick(() => { _createPctTrigger = false })
})
watch(() => createForm.sale_price, () => {
    if (!_createPctTrigger) { createForm.sale_percentage = null }
})

const createStep = ref(0)
const editStep   = ref(0)

const bundleStepItems = [
    { title: 'General',      value: 0 },
    { title: 'Descripción', value: 1 },
]

function openCreate() {
    createForm.reset()
    createStep.value = 0
    clearSearch()
    createOpen.value = true
}

function addToCreate(product: ProductOption) {
    createForm.products.push({ product_id: product.id, quantity: 1 })
    clearSearch()
}

function removeFromCreate(index: number) {
    createForm.products.splice(index, 1)
}

function create() {
    createForm.post(BundleController.store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false
            createForm.reset()
            toast.add({ title: 'Combo creado exitosamente', color: 'success' })
        },
        onError: () => {
            toast.add({ title: 'No se pudo crear el combo', description: 'Revisa la información ingresada e intenta de nuevo.', color: 'error' })
        },
    })
}

// ─── Editar ───────────────────────────────────────────────────────────────────

const editOpen       = ref(false)
const editingId      = ref<number | null>(null)
const editClearImage = ref(false)
const editingSlug    = ref<string | null>(null)

const editForm = useForm({
    name:             '',
    description:      '',
    image:            null as File | null,
    price:            null as number | null,
    sale_price:       null as number | null,
    sale_percentage:  null as number | null,
    is_active:        true,
    disabled_at:      '' as string,
    products:         [] as { product_id: number; quantity: number }[],
})

let _editPctTrigger = false
watch(() => editForm.sale_percentage, (pct) => {
    _editPctTrigger = true
    const v = typeof pct === 'number' && !isNaN(pct) && pct > 0 ? pct : null
    editForm.sale_price = v && editForm.price && editForm.price > 0
        ? Math.round(editForm.price * (1 - v / 100) * 100) / 100
        : null
    nextTick(() => { _editPctTrigger = false })
})
watch(() => editForm.sale_price, () => {
    if (!_editPctTrigger) { editForm.sale_percentage = null }
})

function openEdit(bundle: Bundle) {
    editingId.value          = bundle.id
    editingSlug.value        = bundle.slug
    editForm.name            = bundle.name
    editForm.description     = bundle.description ?? ''
    editForm.image           = null
    editClearImage.value     = false
    editForm.price           = bundle.price
    editForm.sale_price      = bundle.sale_price
    editForm.sale_percentage = bundle.sale_percentage
    editForm.is_active       = bundle.is_active
    editForm.disabled_at     = toDatetimeLocal(bundle.disabled_at)
    editForm.products        = bundle.products.map(p => ({ product_id: p.id, quantity: p.quantity }))
    bundle.products.forEach(p => { productsCache.value[p.id] = p })
    editStep.value = 0
    clearSearch()
    editOpen.value = true
}

function addToEdit(product: ProductOption) {
    editForm.products.push({ product_id: product.id, quantity: 1 })
    clearSearch()
}

function removeFromEdit(index: number) {
    editForm.products.splice(index, 1)
}

function update() {
    if (!editingId.value) return
    editForm.transform(data => ({
        ...data,
        _method: 'put',
        _page: props.bundles.meta.current_page,
    }))
        .post(BundleController.update.url(editingId.value!), {
            preserveScroll: true,
            onSuccess: () => {
                editOpen.value = false
                toast.add({ title: 'Combo actualizado exitosamente', color: 'success' })
            },
            onError: () => {
                toast.add({ title: 'No se pudo actualizar el combo', description: 'Revisa la información ingresada e intenta de nuevo.', color: 'error' })
            },
        })
}

// ─── Ver detalle ──────────────────────────────────────────────────────────────

const detailOpen   = ref(false)
const detailBundle = ref<Bundle | null>(null)
const detailStep   = ref(0)
const detailDescriptionHtml = computed(() => parseMarkdown(detailBundle.value?.description ?? null))

function openDetail(bundle: Bundle) {
    detailBundle.value = bundle
    detailStep.value   = 0
    detailOpen.value   = true
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

const deleteOpen   = ref(false)
const deletingBundle = ref<Bundle | null>(null)

function confirmDelete(bundle: Bundle) {
    deletingBundle.value = bundle
    deleteOpen.value = true
}

function destroy() {
    if (!deletingBundle.value) return
    router.delete(BundleController.destroy.url(deletingBundle.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteOpen.value = false
            deletingBundle.value = null
            toast.add({ title: 'Combo eliminado', color: 'neutral' })
        },
    })
}
</script>

<template>
    <div class="p-4 lg:p-8">

        <!-- Encabezado -->
        <div class="mb-6 flex flex-col items-center gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="text-center sm:text-left">
                <h1 class="text-2xl font-bold rk-text-strong">Combos</h1>
                <p class="mt-1 text-sm rk-text-muted">Ofertas de varios productos a un precio especial</p>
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
                <UButton v-if="can('bundles.create')" color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                    Nuevo combo
                </UButton>
            </div>
        </div>

        <!-- Stats -->
        <div class="mb-6 hidden grid-cols-3 gap-4 sm:grid">
            <StatCard
                v-for="stat in statCards"
                :key="stat.label"
                :label="stat.label"
                :value="stat.value"
            />
        </div>

        <!-- Filtros -->
        <div class="mb-4 flex items-center gap-2">
            <UInput v-model="search" placeholder="Buscar combo" icon="i-lucide-search" class="w-full sm:max-w-sm" />
            <UButton
                icon="i-lucide-sliders-horizontal"
                color="neutral"
                variant="outline"
                @click="filterOpen = true"
            >
                <span class="hidden sm:inline">Filtros</span>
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

        <!-- ── Vista: Lista ───────────────────────────────────────────────── -->
        <div v-if="view === 'list'" class="overflow-x-auto rounded rk-border-card">
            <table class="w-full min-w-120 text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="w-14 px-4 py-3 text-left font-normal rk-text-muted">#</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Nombre</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Precio</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Productos</th>
                        <th class="px-4 py-3 text-center font-normal rk-text-muted">Activo</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Registro</th>
                        <th class="px-4 py-3 text-right font-normal rk-text-muted">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="bundle in props.bundles.data"
                        :key="bundle.id"
                        class="border-b last:border-0 rk-border-muted"
                    >
                        <td class="px-4 py-3 rk-text-muted tabular-nums">{{ bundle.id }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card rk-bg-elevated">
                                    <img v-if="bundle.thumbnail_url" :src="bundle.thumbnail_url" :alt="bundle.name" class="h-full w-full object-cover" />
                                    <UIcon v-else name="i-lucide-boxes" class="h-4 w-4 rk-text-muted" />
                                </div>
                                <span class="font-medium rk-text-strong">{{ bundle.name }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div v-if="bundle.sale_price">
                                <p class="text-sm font-semibold text-green-600 dark:text-green-400">{{ formatPrice(bundle.sale_price) }}</p>
                                <p class="text-xs line-through rk-text-muted">{{ formatPrice(bundle.price) }}</p>
                            </div>
                            <span v-else class="rk-text-strong">{{ formatPrice(bundle.price) }}</span>
                        </td>
                        <td class="px-4 py-3 rk-text-muted">
                            <span v-if="bundle.products.length === 0">—</span>
                            <span v-else>
                                {{ bundle.products.slice(0, 2).map(p => p.name).join(', ') }}
                                <span v-if="bundle.products.length > 2">+{{ bundle.products.length - 2 }} más</span>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <USelect
                                v-if="can('bundles.update')"
                                :model-value="bundle.is_active ? '1' : '0'"
                                :items="statusOptions"
                                size="sm"
                                class="w-28"
                                @update:model-value="(v: string) => updateStatus(bundle, v)"
                            />
                            <UBadge v-else :color="bundle.is_active ? 'success' : 'neutral'" variant="subtle" size="sm">
                                {{ bundle.is_active ? 'Sí' : 'No' }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 rk-text-muted text-sm">{{ formatDate(bundle.created_at) }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton icon="i-lucide-eye" size="xs" color="neutral" variant="ghost" @click="openDetail(bundle)" />
                                <UButton v-if="can('bundles.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(bundle)" />
                                <UButton v-if="can('bundles.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="confirmDelete(bundle)" />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="props.bundles.data.length === 0">
                        <td colspan="7" class="px-4 py-8 text-center rk-text-muted">No se encontraron combos.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- ── Vista: Cards ───────────────────────────────────────────────── -->
        <div v-else>
            <div
                v-if="props.bundles.data.length > 0"
                class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5"
            >
                <div
                    v-for="bundle in props.bundles.data"
                    :key="bundle.id"
                    class="group relative flex flex-col overflow-hidden rounded-lg rk-border-card"
                >
                    <!-- Imagen -->
                    <div class="relative aspect-5/4 overflow-hidden rk-bg-elevated flex items-center justify-center">
                        <img v-if="bundle.thumbnail_url" :src="bundle.thumbnail_url" :alt="bundle.name" class="h-full w-full object-cover" />
                        <UIcon v-else name="i-lucide-boxes" class="h-10 w-10 rk-text-muted" />
                        <!-- Badges superiores izquierdos -->
                        <div class="absolute left-2 top-2 z-10 flex gap-1">
                            <UBadge v-if="bundle.sale_price" color="success" variant="subtle" size="xs">
                                {{ bundle.sale_percentage ? `-${Math.round(bundle.sale_percentage)}%` : 'Oferta' }}
                            </UBadge>
                            <UBadge :color="bundle.is_active ? 'info' : 'error'" variant="solid" size="xs">
                                {{ bundle.is_active ? 'Activo' : 'Inactivo' }}
                            </UBadge>
                        </div>
                        <div class="absolute right-2 top-2 z-10 flex gap-1 opacity-0 transition-opacity group-hover:opacity-100">
                            <UButton icon="i-lucide-eye" size="xs" color="neutral" variant="solid" @click="openDetail(bundle)" />
                            <UButton v-if="can('bundles.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="solid" @click="openEdit(bundle)" />
                            <UButton v-if="can('bundles.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="solid" @click="confirmDelete(bundle)" />
                        </div>
                    </div>
                    <!-- Info + Productos -->
                    <div class="flex flex-col gap-1 p-3">
                        <p class="text-sm font-medium leading-snug rk-text-strong">{{ bundle.name }}</p>
                        <div class="flex flex-col gap-1.5 sm:flex-row sm:items-center sm:justify-between sm:gap-2">
                            <div class="flex flex-row sm:flex-col items-baseline gap-1.5 sm:gap-0">
                                <p class="text-lg font-bold" :class="bundle.sale_price ? 'text-green-600 dark:text-green-400' : 'rk-text-strong'">
                                    {{ formatPrice(bundle.sale_price ?? bundle.price) }}
                                </p>
                                <p v-if="bundle.sale_price" class="text-xs line-through rk-text-muted">{{ formatPrice(bundle.price) }}</p>
                            </div>
                            <USelect
                                v-if="can('bundles.update')"
                                :model-value="bundle.is_active ? '1' : '0'"
                                :items="statusOptions"
                                size="xs"
                                class="w-24 shrink-0"
                                @update:model-value="(v: string) => updateStatus(bundle, v)"
                            />
                            <UBadge v-else :color="bundle.is_active ? 'success' : 'neutral'" variant="subtle" size="xs" class="shrink-0 self-start">
                                {{ bundle.is_active ? 'Activo' : 'Inactivo' }}
                            </UBadge>
                        </div>
                        <p class="mt-2 lg:mt-1 mb-1 text-xs font-medium rk-text-muted">Incluye</p>
                        <template v-if="bundle.products.length > 0">
                            <div
                                v-for="p in bundle.products.slice(0, 3)"
                                :key="p.id"
                                class="flex items-center gap-2"
                            >
                                <div class="flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card">
                                    <img v-if="p.thumbnail_url" :src="p.thumbnail_url" :alt="p.name" class="h-full w-full object-cover" />
                                    <UIcon v-else name="i-lucide-image" class="h-3 w-3 rk-text-muted" />
                                </div>
                                <span class="truncate text-xs rk-text-strong">{{ p.name }}</span>
                                <span class="ml-auto shrink-0 text-xs rk-text-muted">×{{ p.quantity }}</span>
                            </div>
                            <p v-if="bundle.products.length > 3" class="mt-1 text-xs rk-text-muted">
                                +{{ bundle.products.length - 3 }} más
                            </p>
                        </template>
                        <p v-else class="text-xs rk-text-muted">Sin productos</p>
                    </div>
                </div>
            </div>
            <p v-else class="py-8 text-center text-sm rk-text-muted">No se encontraron combos.</p>
        </div>

        <!-- Paginación -->
        <div v-if="props.bundles.meta.last_page > 1" class="mt-4 flex justify-center">
            <UPagination
                :page="props.bundles.meta.current_page"
                :total="props.bundles.meta.total"
                :items-per-page="props.bundles.meta.per_page"
                active-color="neutral"
                @update:page="goToPage"
            />
        </div>

        <!-- ── Slideover: Filtros ───────────────────────────────────────── -->
        <USlideover v-model:open="filterOpen" :side="slideoverSide" :ui="filterSlideoverUi">
            <template #content>
                <div class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Filtros</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="filterOpen = false" />
                    </div>

                    <div class="flex-1 space-y-6 overflow-y-auto px-6 py-5">
                        <!-- Filtros -->
                        <div>
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wide rk-text-muted">Filtrar</p>
                            <div class="space-y-3">
                                <UFormField label="Estado">
                                    <USelect
                                        v-model="isActiveFilter"
                                        :items="[
                                            { label: 'Activos',   value: '1' },
                                            { label: 'Inactivos', value: '0' },
                                        ]"
                                        placeholder="Todos"
                                        class="w-full"
                                    />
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

        <!-- ── Slideover: Crear ──────────────────────────────────────────── -->
        <USlideover v-model:open="createOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo combo</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5">
                        <UStepper v-model="createStep" :items="bundleStepItems" color="neutral" :linear="false" size="xs" class="w-full mb-6" />

                        <Transition name="fade" mode="out-in">
                        <!-- Step 0: General + Productos -->
                        <div v-if="createStep === 0" :key="0" class="space-y-4">
                            <UFormField label="Nombre" :error="createForm.errors.name">
                                <UInput v-model="createForm.name" placeholder="Nombre del combo" maxlength="120" required class="w-full" />
                            </UFormField>

                            <UFormField label="Precio" :error="createForm.errors.price">
                                <UInput v-model="createForm.price" type="number" step="0.01" min="0.01" placeholder="0.00" class="w-full" />
                            </UFormField>

                            <div class="flex gap-3">
                                <UFormField label="Precio de oferta" :error="createForm.errors.sale_price" class="flex-1">
                                    <UInput v-model="createForm.sale_price" type="number" step="0.01" min="0.01" placeholder="0.00" class="w-full" />
                                </UFormField>
                                <UFormField label="Descuento %" :error="createForm.errors.sale_percentage" class="w-28">
                                    <UInput v-model="createForm.sale_percentage" type="number" step="1" min="1" max="99" placeholder="0" class="w-full" />
                                </UFormField>
                            </div>

                            <UFormField label="Activo">
                                <USwitch
                                    v-model="createForm.is_active"
                                    @update:model-value="(v: boolean) => { if (v) createForm.disabled_at = '' }"
                                />
                            </UFormField>

                            <UFormField v-if="!createForm.is_active" label="Desactivar en" :error="createForm.errors.disabled_at">
                                <UInput v-model="createForm.disabled_at" type="datetime-local" class="w-full" />
                                <p class="mt-1 text-xs rk-text-muted">Dejar vacío para usar la fecha y hora actual</p>
                            </UFormField>

                        <UFormField label="Productos" :error="(createForm.errors as any).products">
                            <div class="space-y-3">
                                <div>
                                    <UInput
                                        v-model="searchQuery"
                                        placeholder="Buscar producto por nombre..."
                                        icon="i-lucide-search"
                                        class="w-full"
                                        @update:model-value="scheduleSearch(createForm.products.map(p => p.product_id))"
                                    />
                                    <div
                                        v-if="searchQuery.length >= 3"
                                        class="mt-1 overflow-hidden rounded border rk-border-card"
                                    >
                                        <div v-if="isSearching" class="px-3 py-2 text-center text-sm rk-text-muted">
                                            Buscando...
                                        </div>
                                        <template v-else-if="searchResults.length > 0">
                                            <button
                                                v-for="p in searchResults"
                                                :key="p.id"
                                                type="button"
                                                class="flex w-full items-center gap-2 border-b px-3 py-2 text-left text-sm last:border-0 hover:bg-zinc-100 dark:hover:bg-zinc-800 rk-border-muted rk-text-strong"
                                                @click="addToCreate(p)"
                                            >
                                                <div class="flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card">
                                                    <img v-if="p.thumbnail_url" :src="p.thumbnail_url" :alt="p.name" class="h-full w-full object-cover" />
                                                    <UIcon v-else name="i-lucide-image" class="h-3 w-3 rk-text-muted" />
                                                </div>
                                                <span class="flex-1 truncate">{{ p.name }}</span>
                                                <UIcon name="i-lucide-plus" class="h-3 w-3 shrink-0 rk-text-muted" />
                                            </button>
                                        </template>
                                        <div v-else class="px-3 py-2 text-center text-sm rk-text-muted">
                                            Sin resultados
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-1.5">
                                    <div
                                        v-for="(item, i) in createForm.products"
                                        :key="item.product_id"
                                        class="flex items-center gap-2 rounded px-3 py-2 rk-border-card"
                                    >
                                        <div class="flex h-7 w-7 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card">
                                            <img v-if="productsCache[item.product_id]?.thumbnail_url" :src="productsCache[item.product_id].thumbnail_url!" class="h-full w-full object-cover" />
                                            <UIcon v-else name="i-lucide-image" class="h-3 w-3 rk-text-muted" />
                                        </div>
                                        <span class="flex-1 truncate text-sm rk-text-strong">
                                            {{ productsCache[item.product_id]?.name ?? '—' }}
                                        </span>
                                        <UInput v-model.number="item.quantity" type="number" min="1" max="99" class="w-20" />
                                        <UButton icon="i-lucide-x" size="xs" color="error" variant="ghost" @click="removeFromCreate(i)" />
                                    </div>
                                    <p v-if="createForm.products.length === 0" class="text-sm rk-text-muted">
                                        Busca y agrega al menos un producto.
                                    </p>
                                </div>
                            </div>
                        </UFormField>
                        </div>

                        <!-- Step 1: Multimedia -->
                        <div v-else :key="1" class="space-y-4">
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-sm font-medium rk-text-strong">Imagen</span>
                                    <button v-if="can('ai.image.create')" type="button" class="btn-ai-gradient inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-medium" @click="openAiImageForCreate">
                                        <UIcon name="i-lucide-sparkles" class="h-3.5 w-3.5" />
                                        Generar
                                    </button>
                                </div>
                                <ImageUpload v-model="createForm.image" />
                                <p v-if="createForm.errors.image" class="mt-1 text-sm text-red-500">{{ createForm.errors.image }}</p>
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
                                <p v-if="createForm.errors.description" class="mt-1 text-sm text-red-500">{{ createForm.errors.description }}</p>
                            </div>
                        </div>
                        </Transition>
                    </div>

                    <div class="flex justify-between gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton v-if="createStep === 0" variant="ghost" color="neutral" @click="createOpen = false">Cancelar</UButton>
                        <UButton v-else icon="i-lucide-arrow-left" color="neutral" variant="outline" @click="createStep = 0">Regresar</UButton>

                        <UButton v-if="createStep === 0" icon="i-lucide-arrow-right" trailing color="neutral" variant="solid" :disabled="!createForm.name || !createForm.price" @click="createStep = 1">Continuar</UButton>
                        <UButton v-else color="neutral" variant="solid" :loading="createForm.processing" @click="create">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Editar ──────────────────────────────────────────── -->
        <USlideover v-model:open="editOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar combo</h2>
                        <div class="flex items-center gap-3">
                            <Link
                                v-if="editingSlug"
                                :href="BundleCatalogController.show.url({ slug: editingSlug })"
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
                        <UStepper v-model="editStep" :items="bundleStepItems" color="neutral" :linear="false" size="xs" class="w-full mb-6" />

                        <Transition name="fade" mode="out-in">
                        <!-- Step 0: General + Productos -->
                        <div v-if="editStep === 0" :key="0" class="space-y-4">
                            <UFormField label="Nombre" :error="editForm.errors.name">
                                <UInput v-model="editForm.name" placeholder="Nombre del combo" maxlength="120" required class="w-full" />
                            </UFormField>

                            <UFormField label="Precio" :error="editForm.errors.price">
                                <UInput v-model="editForm.price" type="number" step="0.01" min="0.01" placeholder="0.00" class="w-full" />
                            </UFormField>

                            <div class="flex gap-3">
                                <UFormField label="Precio de oferta" :error="editForm.errors.sale_price" class="flex-1">
                                    <UInput v-model="editForm.sale_price" type="number" step="0.01" min="0.01" placeholder="0.00" class="w-full" />
                                </UFormField>
                                <UFormField label="Descuento %" :error="editForm.errors.sale_percentage" class="w-28">
                                    <UInput v-model="editForm.sale_percentage" type="number" step="1" min="1" max="99" placeholder="0" class="w-full" />
                                </UFormField>
                            </div>

                            <UFormField label="Activo">
                                <USwitch
                                    v-model="editForm.is_active"
                                    @update:model-value="(v: boolean) => { if (v) editForm.disabled_at = '' }"
                                />
                            </UFormField>

                            <UFormField v-if="!editForm.is_active" label="Desactivar en" :error="editForm.errors.disabled_at">
                                <UInput v-model="editForm.disabled_at" type="datetime-local" class="w-full" />
                                <p class="mt-1 text-xs rk-text-muted">Dejar vacío para usar la fecha y hora actual</p>
                            </UFormField>

                        <UFormField label="Productos" :error="(editForm.errors as any).products">
                            <div class="space-y-3">
                                <div>
                                    <UInput
                                        v-model="searchQuery"
                                        placeholder="Buscar producto por nombre..."
                                        icon="i-lucide-search"
                                        class="w-full"
                                        @update:model-value="scheduleSearch(editForm.products.map(p => p.product_id))"
                                    />
                                    <div
                                        v-if="searchQuery.length >= 3"
                                        class="mt-1 overflow-hidden rounded border rk-border-card"
                                    >
                                        <div v-if="isSearching" class="px-3 py-2 text-center text-sm rk-text-muted">
                                            Buscando...
                                        </div>
                                        <template v-else-if="searchResults.length > 0">
                                            <button
                                                v-for="p in searchResults"
                                                :key="p.id"
                                                type="button"
                                                class="flex w-full items-center gap-2 border-b px-3 py-2 text-left text-sm last:border-0 hover:bg-zinc-100 dark:hover:bg-zinc-800 rk-border-muted rk-text-strong"
                                                @click="addToEdit(p)"
                                            >
                                                <div class="flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card">
                                                    <img v-if="p.thumbnail_url" :src="p.thumbnail_url" :alt="p.name" class="h-full w-full object-cover" />
                                                    <UIcon v-else name="i-lucide-image" class="h-3 w-3 rk-text-muted" />
                                                </div>
                                                <span class="flex-1 truncate">{{ p.name }}</span>
                                                <UIcon name="i-lucide-plus" class="h-3 w-3 shrink-0 rk-text-muted" />
                                            </button>
                                        </template>
                                        <div v-else class="px-3 py-2 text-center text-sm rk-text-muted">
                                            Sin resultados
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-1.5">
                                    <div
                                        v-for="(item, i) in editForm.products"
                                        :key="item.product_id"
                                        class="flex items-center gap-2 rounded px-3 py-2 rk-border-card"
                                    >
                                        <div class="flex h-7 w-7 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card">
                                            <img v-if="productsCache[item.product_id]?.thumbnail_url" :src="productsCache[item.product_id].thumbnail_url!" class="h-full w-full object-cover" />
                                            <UIcon v-else name="i-lucide-image" class="h-3 w-3 rk-text-muted" />
                                        </div>
                                        <span class="flex-1 truncate text-sm rk-text-strong">
                                            {{ productsCache[item.product_id]?.name ?? '—' }}
                                        </span>
                                        <UInput v-model.number="item.quantity" type="number" min="1" max="99" class="w-20" />
                                        <UButton icon="i-lucide-x" size="xs" color="error" variant="ghost" @click="removeFromEdit(i)" />
                                    </div>
                                    <p v-if="editForm.products.length === 0" class="text-sm rk-text-muted">
                                        Busca y agrega al menos un producto.
                                    </p>
                                </div>
                            </div>
                        </UFormField>
                        </div>

                        <!-- Step 1: Multimedia -->
                        <div v-else :key="1" class="space-y-4">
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
                                    :current-url="props.bundles.data.find(b => b.id === editingId)?.image_url"
                                />
                                <p v-if="editForm.errors.image" class="mt-1 text-sm text-red-500">{{ editForm.errors.image }}</p>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-sm font-medium rk-text-strong">Descripción</span>
                                    <button v-if="can('ai.text.create')" type="button" class="btn-ai-gradient inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-medium" @click="openAiTextForEdit">
                                        <UIcon name="i-lucide-sparkles" class="h-3.5 w-3.5" />
                                        Generar
                                    </button>
                                </div>
                                <DescriptionEditor v-model="editForm.description" :upload-url="`/admin/api/combos/${editingId}/imagenes-descripcion`" />
                                <p v-if="editForm.errors.description" class="mt-1 text-sm text-red-500">{{ editForm.errors.description }}</p>
                            </div>
                        </div>
                        </Transition>
                    </div>

                    <div class="flex justify-between gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton v-if="editStep === 0" variant="ghost" color="neutral" @click="editOpen = false">Cancelar</UButton>
                        <UButton v-else icon="i-lucide-arrow-left" color="neutral" variant="outline" @click="editStep = 0">Regresar</UButton>

                        <UButton v-if="editStep === 0" icon="i-lucide-arrow-right" trailing color="neutral" variant="solid" :disabled="!editForm.name || !editForm.price" @click="editStep = 1">Continuar</UButton>
                        <UButton v-else color="neutral" variant="solid" :loading="editForm.processing" @click="update">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Ver detalle ───────────────────────────────────── -->
        <USlideover v-model:open="detailOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div v-if="detailBundle" class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <div>
                            <h2 class="text-base font-semibold rk-text-strong">{{ detailBundle.name }}</h2>
                            <p class="mt-0.5 text-xs rk-text-muted">Registrado el {{ formatDate(detailBundle.created_at) }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <Link
                                :href="BundleCatalogController.show.url(detailBundle)"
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
                        <UStepper v-model="detailStep" :items="bundleStepItems" color="neutral" :linear="false" size="xs" class="w-full mb-6" />

                        <Transition name="fade" mode="out-in">
                        <!-- Step 0: General + Productos -->
                        <div v-if="detailStep === 0" key="detail-step-0" class="space-y-5">

                            <!-- Campos generales -->
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Nombre</span>
                                    <span class="text-sm rk-text-strong">{{ detailBundle.name }}</span>
                                </div>

                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Precio</span>
                                    <span class="text-sm rk-text-strong">{{ formatPrice(detailBundle.price) }}</span>
                                </div>

                                <div v-if="detailBundle.sale_price" class="flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Precio oferta</span>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-semibold text-green-600 dark:text-green-400">{{ formatPrice(detailBundle.sale_price) }}</span>
                                        <UBadge v-if="detailBundle.sale_percentage" color="success" variant="subtle" size="xs">-{{ Math.round(detailBundle.sale_percentage) }}%</UBadge>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Estado</span>
                                    <UBadge :color="detailBundle.is_active ? 'success' : 'neutral'" variant="subtle" size="sm">
                                        {{ detailBundle.is_active ? 'Activo' : 'Inactivo' }}
                                    </UBadge>
                                </div>

                                <div v-if="detailBundle.disabled_at" class="flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Desactivado en</span>
                                    <span class="text-sm rk-text-strong">{{ formatDate(detailBundle.disabled_at) }}</span>
                                </div>
                            </div>

                            <!-- Productos incluidos -->
                            <div>
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wider rk-text-muted">Productos</p>
                                <div v-if="detailBundle.products.length > 0" class="space-y-1.5">
                                    <div
                                        v-for="p in detailBundle.products"
                                        :key="p.id"
                                        class="flex items-center gap-3 rounded border px-3 py-2 rk-border-card"
                                    >
                                        <div class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card rk-bg-elevated">
                                            <img v-if="p.thumbnail_url" :src="p.thumbnail_url" :alt="p.name" class="h-full w-full object-cover" />
                                            <UIcon v-else name="i-lucide-package" class="h-3.5 w-3.5 rk-text-muted" />
                                        </div>
                                        <span class="flex-1 truncate text-sm rk-text-strong">{{ p.name }}</span>
                                        <span class="shrink-0 text-sm font-semibold rk-text-muted">×{{ p.quantity }}</span>
                                    </div>
                                </div>
                                <p v-else class="text-sm rk-text-muted italic">Sin productos.</p>
                            </div>
                        </div>

                        <!-- Step 1: Descripción -->
                        <div v-else key="detail-step-1" class="space-y-5">
                            <div v-if="detailBundle.image_url" class="overflow-hidden rounded-lg">
                                <img :src="detailBundle.image_url" :alt="detailBundle.name" class="w-full object-cover" />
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

                    <div class="flex justify-between gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton v-if="detailStep === 0" variant="ghost" color="neutral" @click="detailOpen = false">Cerrar</UButton>
                        <UButton v-else icon="i-lucide-arrow-left" color="neutral" variant="outline" @click="detailStep = 0">Regresar</UButton>

                        <UButton v-if="detailStep === 0" icon="i-lucide-arrow-right" trailing color="neutral" variant="solid" @click="detailStep = 1">Continuar</UButton>
                        <UButton v-else color="neutral" variant="ghost" @click="detailOpen = false">Cerrar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Modal: Eliminar ───────────────────────────────────────────── -->
        <UModal v-model:open="deleteOpen" title="Eliminar combo">
            <template #body>
                <p class="text-sm rk-text-muted">
                    ¿Estás seguro de que deseas eliminar
                    <span class="font-medium rk-text-strong">{{ deletingBundle?.name }}</span>?
                    Esta acción no se puede deshacer.
                </p>
            </template>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <UButton color="neutral" variant="ghost" @click="deleteOpen = false">Cancelar</UButton>
                    <UButton v-if="can('bundles.delete')" color="error" variant="solid" @click="destroy">Eliminar</UButton>
                </div>
            </template>
        </UModal>

        <AiTextModal />
        <AiImageModal />
    </div>
</template>

<style scoped>
.btn-ai-gradient {
    background: linear-gradient(135deg, #60a5fa, #8b5cf6, #ec4899) !important;
    border: none !important;
    color: white !important;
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
