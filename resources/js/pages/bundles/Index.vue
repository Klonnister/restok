<script setup lang="ts">
import { ref, computed, watch, nextTick } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import { useBreakpoints, breakpointsTailwind } from '@vueuse/core'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import type { Bundle } from '@/types'
import { usePermissions } from '@/composables/usePermissions'

defineOptions({ layout: AppLayout })

const toast = useToast()
const { can } = usePermissions()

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
    filters: { search?: string; is_active?: string }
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

// ─── Filtros server-side ─────────────────────────────────────────────────────

const search         = ref(props.filters.search    ?? '')
const isActiveFilter = ref<string | null>(props.filters.is_active ?? null)

const hasActiveFilters = computed(() =>
    !!search.value || isActiveFilter.value !== null
)

function clearFilters() {
    search.value = ''
    isActiveFilter.value = null
    applyFilters()
}

let searchTimer: ReturnType<typeof setTimeout>

watch(search, () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(applyFilters, 350)
})

watch(isActiveFilter, applyFilters)

function applyFilters() {
    router.get('/combos', {
        search:    search.value || undefined,
        is_active: isActiveFilter.value ?? undefined,
        page:      1,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

function goToPage(n: number) {
    router.get('/combos', {
        search:    search.value || undefined,
        is_active: isActiveFilter.value ?? undefined,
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
            const res  = await fetch(`/api/productos/buscar?q=${encodeURIComponent(searchQuery.value)}`)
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

function openCreate() {
    createForm.reset()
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
    createForm.post('/combos', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false
            createForm.reset()
            toast.add({ title: 'Combo creado exitosamente', color: 'success' })
        },
    })
}

// ─── Editar ───────────────────────────────────────────────────────────────────

const editOpen  = ref(false)
const editingId = ref<number | null>(null)

const editForm = useForm({
    name:             '',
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
    editForm.name            = bundle.name
    editForm.price           = bundle.price
    editForm.sale_price      = bundle.sale_price
    editForm.sale_percentage = bundle.sale_percentage
    editForm.is_active       = bundle.is_active
    editForm.disabled_at     = toDatetimeLocal(bundle.disabled_at)
    editForm.products        = bundle.products.map(p => ({ product_id: p.id, quantity: p.quantity }))
    bundle.products.forEach(p => { productsCache.value[p.id] = p })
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
    editForm.transform(data => ({ ...data, _method: 'put' }))
        .post(`/combos/${editingId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                editOpen.value = false
                toast.add({ title: 'Combo actualizado exitosamente', color: 'success' })
            },
        })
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
    router.delete(`/combos/${deletingBundle.value.id}`, {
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
        <div class="mb-4 flex flex-col items-start gap-3 sm:flex-row sm:items-center">
            <UInput v-model="search" placeholder="Buscar combo" icon="i-lucide-search" class="w-full sm:max-w-sm" />
            <USelect
                v-model="isActiveFilter"
                :items="[
                    { label: 'Activos',   value: '1' },
                    { label: 'Inactivos', value: '0' },
                ]"
                placeholder="Por estado"
                class="w-full sm:w-36"
            />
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
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Nombre</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Precio</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Productos</th>
                        <th class="px-4 py-3 text-center font-normal rk-text-muted">Activo</th>
                        <th class="px-4 py-3 text-right font-normal rk-text-muted">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="bundle in props.bundles.data"
                        :key="bundle.id"
                        class="border-b last:border-0 rk-border-muted"
                    >
                        <td class="px-4 py-3 font-medium rk-text-strong">{{ bundle.name }}</td>
                        <td class="px-4 py-3">
                            <span v-if="bundle.sale_price" class="font-medium text-red-600 dark:text-red-400">
                                {{ formatPrice(bundle.sale_price) }}
                            </span>
                            <span :class="bundle.sale_price ? 'text-xs line-through rk-text-muted' : 'rk-text-strong'">
                                {{ formatPrice(bundle.price) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 rk-text-muted">
                            <span v-if="bundle.products.length === 0">—</span>
                            <span v-else>
                                {{ bundle.products.slice(0, 2).map(p => p.name).join(', ') }}
                                <span v-if="bundle.products.length > 2">+{{ bundle.products.length - 2 }} más</span>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <UBadge :color="bundle.is_active ? 'success' : 'neutral'" variant="subtle" size="sm">
                                {{ bundle.is_active ? 'Sí' : 'No' }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton v-if="can('bundles.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(bundle)" />
                                <UButton v-if="can('bundles.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="confirmDelete(bundle)" />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="props.bundles.data.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center rk-text-muted">No se encontraron bundles.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- ── Vista: Cards ───────────────────────────────────────────────── -->
        <div v-else>
            <div
                v-if="props.bundles.data.length > 0"
                class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
            >
                <div
                    v-for="bundle in props.bundles.data"
                    :key="bundle.id"
                    class="group relative flex flex-col overflow-hidden rounded-lg rk-border-card"
                >
                    <!-- Cabecera -->
                    <div class="relative flex flex-col gap-1 p-4 rk-bg-elevated">
                        <UBadge
                            v-if="bundle.sale_price"
                            color="error"
                            variant="subtle"
                            size="xs"
                            class="absolute left-2 top-2 z-10"
                        >
                            {{ bundle.sale_percentage ? `-${bundle.sale_percentage}%` : 'Oferta' }}
                        </UBadge>
                        <div class="flex items-start justify-between gap-2" :class="bundle.sale_price ? 'mt-5' : ''">
                            <p class="font-semibold leading-snug rk-text-strong">{{ bundle.name }}</p>
                            <UBadge :color="bundle.is_active ? 'success' : 'neutral'" variant="subtle" size="xs" class="shrink-0">
                                {{ bundle.is_active ? 'Activo' : 'Inactivo' }}
                            </UBadge>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <p class="text-lg font-bold" :class="bundle.sale_price ? 'text-red-600 dark:text-red-400' : 'rk-text-strong'">
                                {{ formatPrice(bundle.sale_price ?? bundle.price) }}
                            </p>
                            <p v-if="bundle.sale_price" class="text-xs line-through rk-text-muted">{{ formatPrice(bundle.price) }}</p>
                        </div>
                        <div class="absolute right-2 top-2 flex gap-1 opacity-0 transition-opacity group-hover:opacity-100">
                            <UButton v-if="can('bundles.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="solid" @click="openEdit(bundle)" />
                            <UButton v-if="can('bundles.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="solid" @click="confirmDelete(bundle)" />
                        </div>
                    </div>
                    <!-- Productos -->
                    <div class="flex flex-col gap-1 p-3">
                        <p class="mb-1 text-xs font-medium rk-text-muted">Incluye</p>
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
            <p v-else class="py-8 text-center text-sm rk-text-muted">No se encontraron bundles.</p>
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

        <!-- ── Slideover: Crear ──────────────────────────────────────────── -->
        <USlideover v-model:open="createOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo combo</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Nombre" :error="createForm.errors.name">
                            <UInput v-model="createForm.name" placeholder="Nombre del combo" class="w-full" />
                        </UFormField>

                        <UFormField label="Precio" :error="createForm.errors.price">
                            <UInput v-model="createForm.price" type="number" step="0.01" min="0.01" placeholder="0.00" class="w-full" />
                        </UFormField>

                        <div class="flex gap-3">
                            <UFormField label="Precio de oferta" :error="createForm.errors.sale_price" class="flex-1">
                                <UInput v-model="createForm.sale_price" type="number" step="0.01" min="0.01" placeholder="0.00" class="w-full" />
                            </UFormField>
                            <UFormField label="Descuento %" :error="createForm.errors.sale_percentage" class="w-28">
                                <UInput v-model="createForm.sale_percentage" type="number" step="0.01" min="0.01" max="99.99" placeholder="0" class="w-full" />
                            </UFormField>
                        </div>

                        <UFormField label="Activo">
                            <USwitch
                                v-model="createForm.is_active"
                                @update:model-value="v => { if (v) createForm.disabled_at = '' }"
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

                    <div class="flex justify-end gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="createOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="createForm.processing" @click="create">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Editar ──────────────────────────────────────────── -->
        <USlideover v-model:open="editOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar combo</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Nombre" :error="editForm.errors.name">
                            <UInput v-model="editForm.name" placeholder="Nombre del combo" class="w-full" />
                        </UFormField>

                        <UFormField label="Precio" :error="editForm.errors.price">
                            <UInput v-model="editForm.price" type="number" step="0.01" min="0.01" placeholder="0.00" class="w-full" />
                        </UFormField>

                        <div class="flex gap-3">
                            <UFormField label="Precio de oferta" :error="editForm.errors.sale_price" class="flex-1">
                                <UInput v-model="editForm.sale_price" type="number" step="0.01" min="0.01" placeholder="0.00" class="w-full" />
                            </UFormField>
                            <UFormField label="Descuento %" :error="editForm.errors.sale_percentage" class="w-28">
                                <UInput v-model="editForm.sale_percentage" type="number" step="0.01" min="0.01" max="99.99" placeholder="0" class="w-full" />
                            </UFormField>
                        </div>

                        <UFormField label="Activo">
                            <USwitch
                                v-model="editForm.is_active"
                                @update:model-value="v => { if (v) editForm.disabled_at = '' }"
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

                    <div class="flex justify-end gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="editOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="editForm.processing" @click="update">Guardar</UButton>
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

    </div>
</template>
