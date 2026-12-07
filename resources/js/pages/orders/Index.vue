<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useForm, usePage, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import type { Order } from '@/types'

defineOptions({ layout: AppLayout })

const toast = useToast()
const page  = usePage<{ currentTypeId: number }>()

// ─── Types ────────────────────────────────────────────────────────────────────

interface PaginationMeta {
    current_page: number
    last_page:    number
    per_page:     number
    total:        number
}

type SimpleCustomer = { id: number; name: string }
type SimpleBundle   = { id: number; name: string; price: number; thumbnail_url: string | null }
type ProductOption  = { id: number; name: string; thumbnail_url: string | null }

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    orders:    { data: Order[], meta: PaginationMeta }
    customers: SimpleCustomer[]
    bundles:   SimpleBundle[]
    filters:   { search?: string; status?: string; fulfillment_type?: string }
    stats:     { total: number; pending: number; preparing: number; ready: number }
}>()

// ─── Vista ────────────────────────────────────────────────────────────────────

const STORAGE_KEY = 'restok:orders:view'

const view = ref<'list' | 'cards'>(
    (localStorage.getItem(STORAGE_KEY) as 'list' | 'cards') ?? 'list'
)

function setView(v: 'list' | 'cards') {
    view.value = v
    localStorage.setItem(STORAGE_KEY, v)
}

// ─── Stats ────────────────────────────────────────────────────────────────────

const stats = computed(() => [
    { label: 'Total',          value: props.stats.total },
    { label: 'Pendientes',     value: props.stats.pending },
    { label: 'En preparación', value: props.stats.preparing },
    { label: 'Listos',         value: props.stats.ready },
])

// ─── Filtros server-side ─────────────────────────────────────────────────────

const search            = ref(props.filters.search ?? '')
const filterStatus      = ref(props.filters.status ?? 'all')
const filterFulfillment = ref(props.filters.fulfillment_type ?? 'all')

const statusFilterItems = [
    { label: 'Todos',           value: 'all' },
    { label: 'Pendiente',       value: 'pending' },
    { label: 'En preparación',  value: 'preparing' },
    { label: 'Listo',           value: 'ready' },
    { label: 'Entregado',       value: 'delivered' },
    { label: 'Cancelado',       value: 'cancelled' },
]

const fulfillmentFilterItems = [
    { label: 'Todo tipo',       value: 'all' },
    { label: 'Para comer aquí', value: 'dine_in' },
    { label: 'Para llevar',     value: 'takeout' },
]

let searchTimer: ReturnType<typeof setTimeout>

watch(search, () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(applyFilters, 350)
})

watch(filterStatus,      () => applyFilters())
watch(filterFulfillment, () => applyFilters())

function applyFilters() {
    router.get('/pedidos', {
        tipo:             page.props.currentTypeId,
        search:           search.value || undefined,
        status:           filterStatus.value !== 'all' ? filterStatus.value : undefined,
        fulfillment_type: filterFulfillment.value !== 'all' ? filterFulfillment.value : undefined,
        page:             1,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

function goToPage(n: number) {
    router.get('/pedidos', {
        tipo:             page.props.currentTypeId,
        search:           search.value || undefined,
        status:           filterStatus.value !== 'all' ? filterStatus.value : undefined,
        fulfillment_type: filterFulfillment.value !== 'all' ? filterFulfillment.value : undefined,
        page:             n,
    }, { preserveState: true, preserveScroll: false })
}

// ─── Status ───────────────────────────────────────────────────────────────────

const statusOptions = [
    { label: 'Pendiente',      value: 'pending' },
    { label: 'En preparación', value: 'preparing' },
    { label: 'Listo',          value: 'ready' },
    { label: 'Entregado',      value: 'delivered' },
    { label: 'Cancelado',      value: 'cancelled' },
]

// ─── Modal de detalle ─────────────────────────────────────────────────────────

const detailOpen  = ref(false)
const detailOrder = ref<Order | null>(null)

function openDetail(order: Order) {
    detailOrder.value = order
    detailOpen.value  = true
}

const statusColor: Record<string, string> = {
    pending:   'warning',
    preparing: 'info',
    ready:     'success',
    delivered: 'neutral',
    cancelled: 'error',
}

function updateStatus(order: Order, status: string) {
    router.patch(`/pedidos/${order.id}/status`, { status }, {
        preserveScroll: true,
        onSuccess: () => toast.add({ title: 'Estado actualizado', color: 'success' }),
    })
}

// ─── Helpers ──────────────────────────────────────────────────────────────────

function formatDate(iso: string) {
    return new Date(iso).toLocaleDateString('es-GT', { day: '2-digit', month: 'short', year: 'numeric' })
}

function formatPrice(n: number) {
    return `Q ${n.toFixed(2)}`
}

// ─── Búsqueda asíncrona de productos ─────────────────────────────────────────

const searchQuery   = ref('')
const searchResults = ref<ProductOption[]>([])
const isSearching   = ref(false)
let   searchDebounce: ReturnType<typeof setTimeout> | undefined

function scheduleSearch(excludeProductIds: number[]) {
    clearTimeout(searchDebounce)
    searchResults.value = []
    if (searchQuery.value.length < 3) { isSearching.value = false; return }
    isSearching.value = true
    searchDebounce = setTimeout(async () => {
        try {
            const res  = await fetch(`/api/productos/buscar?q=${encodeURIComponent(searchQuery.value)}`)
            const data = await res.json() as ProductOption[]
            searchResults.value = data.filter(p => !excludeProductIds.includes(p.id))
        } finally { isSearching.value = false }
    }, 350)
}

function clearSearch() {
    clearTimeout(searchDebounce)
    searchQuery.value   = ''
    searchResults.value = []
    isSearching.value   = false
}

// ─── Búsqueda de combos (client-side) ────────────────────────────────────────

const bundleQuery = ref('')

const filteredBundles = computed(() => {
    const q = bundleQuery.value.toLowerCase()
    return props.bundles.filter(b => !q || b.name.toLowerCase().includes(q))
})

// ─── Formulario de creación ───────────────────────────────────────────────────

type FormItem = {
    type: 'product' | 'bundle'
    product_id: number | null
    bundle_id: number | null
    name: string
    unit_price: number
    quantity: number
    thumbnail_url: string | null
}

const createOpen = ref(false)
const addType    = ref<'product' | 'bundle'>('product')

const createForm = useForm({
    customer_id:      null as number | null,
    fulfillment_type: 'dine_in',
    notes:            '',
    items:            [] as FormItem[],
})

const customerOptions = computed(() =>
    props.customers.map(c => ({ label: c.name, value: c.id }))
)

const fulfillmentOptions = [
    { label: 'Para comer aquí', value: 'dine_in' },
    { label: 'Para llevar',     value: 'takeout' },
]

const createTotal = computed(() =>
    createForm.items.reduce((sum, i) => sum + i.unit_price * i.quantity, 0)
)

function openCreate() {
    createForm.reset()
    clearSearch()
    bundleQuery.value = ''
    addType.value     = 'product'
    createOpen.value  = true
}

function addProductItem(p: ProductOption) {
    createForm.items.push({
        type: 'product', product_id: p.id, bundle_id: null,
        name: p.name, unit_price: 0, quantity: 1, thumbnail_url: p.thumbnail_url,
    })
    clearSearch()
}

function addBundleItem(b: SimpleBundle) {
    if (createForm.items.some(i => i.type === 'bundle' && i.bundle_id === b.id)) return
    createForm.items.push({
        type: 'bundle', product_id: null, bundle_id: b.id,
        name: b.name, unit_price: b.price, quantity: 1, thumbnail_url: b.thumbnail_url,
    })
    bundleQuery.value = ''
}

function removeItem(index: number) {
    createForm.items.splice(index, 1)
}

function create() {
    createForm
        .transform(data => ({
            customer_id:      data.customer_id,
            fulfillment_type: data.fulfillment_type,
            notes:            data.notes || null,
            items: data.items.map(i => ({
                type:       i.type,
                product_id: i.product_id,
                bundle_id:  i.bundle_id,
                quantity:   i.quantity,
            })),
        }))
        .post('/pedidos', {
            preserveScroll: true,
            onSuccess: () => {
                createOpen.value = false
                createForm.reset()
                toast.add({ title: 'Pedido creado exitosamente', color: 'success' })
            },
        })
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

function destroy(order: Order) {
    router.delete(`/pedidos/${order.id}`, {
        preserveScroll: true,
        onSuccess: () => toast.add({ title: 'Pedido eliminado', color: 'neutral' }),
    })
}
</script>

<template>
    <div class="p-8">

        <!-- Encabezado -->
        <div class="flex items-start justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold rk-text-strong">Pedidos</h1>
                <p class="text-sm rk-text-muted mt-1">Gestiona los pedidos de tus clientes</p>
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
                    Nuevo pedido
                </UButton>
            </div>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-4 gap-4 mb-6">
            <StatCard v-for="stat in stats" :key="stat.label" :label="stat.label" :value="stat.value" />
        </div>

        <!-- Filtros -->
        <div class="flex gap-3 mb-4">
            <UInput
                v-model="search"
                placeholder="Buscar por cliente o #"
                icon="i-lucide-search"
                class="max-w-sm"
            />
            <USelect
                v-model="filterStatus"
                :items="statusFilterItems"
                class="w-48"
            />
            <USelect
                v-model="filterFulfillment"
                :items="fulfillmentFilterItems"
                class="w-44"
            />
        </div>

        <!-- ── Vista: Lista ───────────────────────────────────────────────── -->
        <div v-if="view === 'list'" class="rk-border-card rounded overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="text-left px-4 py-3 rk-text-muted font-normal w-14">#</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Cliente</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Items</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Total</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Entrega</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Estado</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Fecha</th>
                        <th class="text-right px-4 py-3 rk-text-muted font-normal">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="order in props.orders.data" :key="order.id" class="border-b rk-border-muted last:border-0">
                        <td class="px-4 py-3 rk-text-muted font-mono text-xs">#{{ order.id }}</td>
                        <td class="px-4 py-3 rk-text-strong">{{ order.customer?.name ?? '—' }}</td>
                        <td class="px-4 py-3 rk-text-muted">{{ order.items.length }} item{{ order.items.length !== 1 ? 's' : '' }}</td>
                        <td class="px-4 py-3 rk-text-strong font-medium">{{ formatPrice(order.total) }}</td>
                        <td class="px-4 py-3 rk-text-muted">{{ order.fulfillment_label }}</td>
                        <td class="px-4 py-3">
                            <USelect
                                :model-value="order.status"
                                :items="statusOptions"
                                size="sm"
                                class="w-40"
                                @update:model-value="status => updateStatus(order, status)"
                            />
                        </td>
                        <td class="px-4 py-3 rk-text-muted text-xs">{{ formatDate(order.created_at) }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton icon="i-lucide-eye" size="xs" color="neutral" variant="ghost" @click="openDetail(order)" />
                                <UButton icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="destroy(order)" />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="props.orders.data.length === 0">
                        <td colspan="8" class="px-4 py-8 text-center rk-text-muted">No se encontraron pedidos.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Paginación (lista) -->
        <div v-if="view === 'list' && props.orders.meta.last_page > 1" class="mt-4 flex justify-center">
            <UPagination
                :page="props.orders.meta.current_page"
                :total="props.orders.meta.total"
                :items-per-page="props.orders.meta.per_page"
                active-color="neutral"
                @update:page="goToPage"
            />
        </div>

        <!-- ── Vista: Cards ───────────────────────────────────────────────── -->
        <div v-if="view === 'cards'">
            <div v-if="props.orders.data.length > 0" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
                <div v-for="order in props.orders.data" :key="order.id" class="rk-border-card rounded-lg overflow-hidden flex flex-col relative group">
                    <!-- Cabecera -->
                    <div class="p-4 rk-bg-elevated relative">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-mono text-xs rk-text-muted">#{{ order.id }}</span>
                            <UBadge :color="(statusColor[order.status] as any)" variant="subtle" size="xs">
                                {{ order.status_label }}
                            </UBadge>
                        </div>
                        <p class="text-sm font-medium rk-text-strong leading-snug truncate">{{ order.customer?.name ?? '—' }}</p>
                        <div class="absolute top-2 right-2 flex gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                            <UButton icon="i-lucide-eye" size="xs" color="neutral" variant="solid" @click="openDetail(order)" />
                            <UButton icon="i-lucide-trash-2" size="xs" color="error" variant="solid" @click="destroy(order)" />
                        </div>
                    </div>
                    <!-- Info -->
                    <div class="p-3 flex flex-col gap-1 flex-1 text-xs">
                        <div class="flex items-center justify-between rk-text-muted">
                            <span>{{ order.fulfillment_label }}</span>
                            <span>{{ order.items.length }} item{{ order.items.length !== 1 ? 's' : '' }}</span>
                        </div>
                        <div class="flex items-center justify-between mt-auto pt-2 border-t rk-border-muted">
                            <span class="text-sm font-semibold rk-text-strong">{{ formatPrice(order.total) }}</span>
                            <span class="rk-text-muted">{{ formatDate(order.created_at) }}</span>
                        </div>
                    </div>
                </div>
            </div>
            <p v-else class="py-8 text-center rk-text-muted text-sm">No se encontraron pedidos.</p>

            <!-- Paginación (cards) -->
            <div v-if="props.orders.meta.last_page > 1" class="mt-4 flex justify-center">
                <UPagination
                    :page="props.orders.meta.current_page"
                    :total="props.orders.meta.total"
                    :items-per-page="props.orders.meta.per_page"
                    active-color="neutral"
                    @update:page="goToPage"
                />
            </div>
        </div>

        <!-- ── Slideover: Detalle ───────────────────────────────────────── -->
        <USlideover v-model:open="detailOpen">
            <template #content>
                <div v-if="detailOrder" class="flex flex-col h-full">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <div>
                            <h2 class="text-base font-semibold rk-text-strong">Pedido #{{ detailOrder.id }}</h2>
                            <p class="text-xs rk-text-muted mt-0.5">{{ formatDate(detailOrder.created_at) }}</p>
                        </div>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="detailOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5">

                        <!-- Info general -->
                        <div class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                            <div>
                                <p class="rk-text-muted text-xs mb-0.5">Cliente</p>
                                <p class="rk-text-strong">{{ detailOrder.customer?.name ?? '—' }}</p>
                            </div>
                            <div>
                                <p class="rk-text-muted text-xs mb-0.5">Tipo de entrega</p>
                                <p class="rk-text-strong">{{ detailOrder.fulfillment_label }}</p>
                            </div>
                            <div>
                                <p class="rk-text-muted text-xs mb-0.5">Estado</p>
                                <UBadge :label="detailOrder.status_label" size="sm" variant="soft"
                                    :color="(statusColor[detailOrder.status] as any) ?? 'neutral'" />
                            </div>
                        </div>

                        <!-- Items -->
                        <div>
                            <p class="text-xs rk-text-muted tracking-wider font-semibold mb-2">Items</p>
                            <div class="rounded border rk-border-card overflow-hidden">
                                <div
                                    v-for="item in detailOrder.items"
                                    :key="item.id"
                                    class="px-3 py-2.5 border-b rk-border-muted last:border-0"
                                >
                                    <div class="flex items-start gap-3">
                                        <!-- Imagen -->
                                        <div class="w-10 h-10 rounded overflow-hidden rk-border-card flex items-center justify-center shrink-0 mt-0.5">
                                            <img v-if="item.thumbnail_url" :src="item.thumbnail_url" class="w-full h-full object-cover" />
                                            <UIcon v-else :name="item.type === 'bundle' ? 'i-lucide-boxes' : 'i-lucide-package'" class="w-4 h-4 rk-text-muted" />
                                        </div>

                                        <!-- Nombre + badge -->
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm rk-text-strong truncate">
                                                <span v-if="item.quantity > 1" class="font-bold">{{ item.quantity }} x </span>{{ item.name }}
                                            </p>
                                            <UBadge
                                                :label="item.type === 'bundle' ? 'Combo' : 'Producto'"
                                                size="xs"
                                                variant="soft"
                                                :color="item.type === 'bundle' ? 'info' : 'neutral'"
                                                class="mt-0.5"
                                            />
                                            <!-- Líneas de combo -->
                                            <div v-if="item.lines && item.lines.length > 0" class="mt-1 space-y-0.5">
                                                <p v-for="line in item.lines" :key="line.id" class="text-xs rk-text-muted">
                                                    {{ line.product_name }} × {{ line.quantity }}
                                                </p>
                                            </div>
                                        </div>

                                        <!-- Precio -->
                                        <div class="text-right shrink-0">
                                            <p class="text-sm font-medium rk-text-strong">{{ formatPrice(item.subtotal) }}</p>
                                            <p class="text-xs rk-text-muted">{{ formatPrice(item.unit_price) }} c/u</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Total -->
                        <div class="flex justify-between items-center pt-1 border-t rk-border-muted">
                            <span class="text-sm rk-text-muted">Total</span>
                            <span class="text-base font-semibold rk-text-strong">{{ formatPrice(detailOrder.total) }}</span>
                        </div>

                        <!-- Notas -->
                        <div v-if="detailOrder.notes" class="flex gap-3 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-700 px-4 py-3">
                            <UIcon name="i-lucide-message-square-warning" class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
                            <div>
                                <p class="text-xs font-semibold text-amber-700 dark:text-amber-400 uppercase tracking-wider mb-0.5">Notas del pedido</p>
                                <p class="text-sm text-amber-900 dark:text-amber-200">{{ detailOrder.notes }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Crear ──────────────────────────────────────────── -->
        <USlideover v-model:open="createOpen">
            <template #content>
                <div class="flex flex-col h-full">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo pedido</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">

                        <!-- Cliente -->
                        <UFormField label="Cliente" :error="createForm.errors.customer_id">
                            <USelect
                                v-model="createForm.customer_id"
                                :items="customerOptions"
                                placeholder="Seleccionar cliente..."
                                class="w-full"
                            />
                        </UFormField>

                        <!-- Tipo de entrega -->
                        <UFormField label="Tipo de entrega" :error="createForm.errors.fulfillment_type">
                            <USelect
                                v-model="createForm.fulfillment_type"
                                :items="fulfillmentOptions"
                                class="w-full"
                            />
                        </UFormField>

                        <!-- Notas -->
                        <UFormField label="Notas" :error="createForm.errors.notes">
                            <UTextarea v-model="createForm.notes" placeholder="Instrucciones especiales..." :rows="2" class="w-full" />
                        </UFormField>

                        <!-- Items -->
                        <UFormField label="Items" :error="(createForm.errors as any).items">
                            <div class="space-y-3">

                                <!-- Toggle tipo -->
                                <div class="flex gap-1 p-1 rounded rk-border-card">
                                    <button
                                        v-for="t in (['product', 'bundle'] as const)"
                                        :key="t"
                                        type="button"
                                        class="flex-1 px-3 py-1.5 text-sm rounded transition-colors"
                                        :class="addType === t
                                            ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                            : 'rk-text-muted hover:rk-text-strong'"
                                        @click="addType = t; clearSearch(); bundleQuery = ''"
                                    >
                                        {{ t === 'product' ? 'Producto' : 'Combo' }}
                                    </button>
                                </div>

                                <!-- Buscar producto -->
                                <div v-if="addType === 'product'">
                                    <UInput
                                        v-model="searchQuery"
                                        placeholder="Buscar producto por nombre..."
                                        icon="i-lucide-search"
                                        class="w-full"
                                        @update:model-value="scheduleSearch(createForm.items.filter(i => i.type === 'product').map(i => i.product_id!))"
                                    />
                                    <div v-if="searchQuery.length >= 3" class="mt-1 rounded border rk-border-card overflow-hidden">
                                        <div v-if="isSearching" class="px-3 py-2 text-sm rk-text-muted text-center">Buscando...</div>
                                        <template v-else-if="searchResults.length > 0">
                                            <button
                                                v-for="p in searchResults"
                                                :key="p.id"
                                                type="button"
                                                class="w-full px-3 py-2 text-sm text-left rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800 flex items-center gap-2 border-b rk-border-muted last:border-0"
                                                @click="addProductItem(p)"
                                            >
                                                <div class="w-6 h-6 rounded overflow-hidden rk-border-card flex items-center justify-center shrink-0">
                                                    <img v-if="p.thumbnail_url" :src="p.thumbnail_url" class="w-full h-full object-cover" />
                                                    <UIcon v-else name="i-lucide-image" class="w-3 h-3 rk-text-muted" />
                                                </div>
                                                <span class="flex-1 truncate">{{ p.name }}</span>
                                                <UIcon name="i-lucide-plus" class="w-3 h-3 shrink-0 rk-text-muted" />
                                            </button>
                                        </template>
                                        <div v-else class="px-3 py-2 text-sm rk-text-muted text-center">Sin resultados</div>
                                    </div>
                                </div>

                                <!-- Buscar combo -->
                                <div v-else>
                                    <UInput
                                        v-model="bundleQuery"
                                        placeholder="Filtrar combo..."
                                        icon="i-lucide-search"
                                        class="w-full"
                                    />
                                    <div class="mt-1 rounded border rk-border-card overflow-hidden max-h-48 overflow-y-auto">
                                        <button
                                            v-for="b in filteredBundles"
                                            :key="b.id"
                                            type="button"
                                            class="w-full px-3 py-2 text-sm text-left hover:bg-zinc-100 dark:hover:bg-zinc-800 flex items-center gap-2 border-b rk-border-muted last:border-0"
                                            @click="addBundleItem(b)"
                                        >
                                            <div class="w-6 h-6 rounded overflow-hidden rk-border-card flex items-center justify-center shrink-0">
                                                <img v-if="b.thumbnail_url" :src="b.thumbnail_url" class="w-full h-full object-cover" />
                                                <UIcon v-else name="i-lucide-boxes" class="w-3 h-3 rk-text-muted" />
                                            </div>
                                            <span class="flex-1 truncate rk-text-strong">{{ b.name }}</span>
                                            <span class="rk-text-muted text-xs shrink-0">{{ formatPrice(b.price) }}</span>
                                            <UIcon name="i-lucide-plus" class="w-3 h-3 shrink-0 rk-text-muted" />
                                        </button>
                                        <div v-if="filteredBundles.length === 0" class="px-3 py-2 text-sm rk-text-muted text-center">Sin combos activos</div>
                                    </div>
                                </div>

                                <!-- Lista de items seleccionados -->
                                <div v-if="createForm.items.length > 0" class="space-y-1.5 pt-1">
                                    <div
                                        v-for="(item, i) in createForm.items"
                                        :key="i"
                                        class="flex items-center gap-2 px-3 py-2 rounded rk-border-card"
                                    >
                                        <div class="w-7 h-7 rounded overflow-hidden rk-border-card flex items-center justify-center shrink-0">
                                            <img v-if="item.thumbnail_url" :src="item.thumbnail_url" class="w-full h-full object-cover" />
                                            <UIcon v-else :name="item.type === 'bundle' ? 'i-lucide-boxes' : 'i-lucide-package'" class="w-3 h-3 rk-text-muted" />
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm rk-text-strong truncate">{{ item.name }}</p>
                                            <p v-if="item.type === 'product'" class="text-xs rk-text-muted">precio al guardar</p>
                                            <p v-else class="text-xs rk-text-muted">{{ formatPrice(item.unit_price) }} c/u</p>
                                        </div>
                                        <UInput v-model.number="item.quantity" type="number" min="1" max="99" class="w-20" />
                                        <UButton icon="i-lucide-x" size="xs" color="error" variant="ghost" @click="removeItem(i)" />
                                    </div>
                                </div>

                                <!-- Total -->
                                <div v-if="createForm.items.some(i => i.type === 'bundle')" class="flex justify-between items-center pt-1 border-t rk-border-muted">
                                    <span class="text-sm rk-text-muted">Total estimado (combos)</span>
                                    <span class="font-semibold rk-text-strong">{{ formatPrice(createTotal) }}</span>
                                </div>
                            </div>
                        </UFormField>
                    </div>

                    <div class="flex justify-end gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="createOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="createForm.processing" @click="create">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

    </div>
</template>
