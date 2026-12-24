<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import { useBreakpoints, breakpointsTailwind } from '@vueuse/core'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import type { Order } from '@/types'
import { usePermissions } from '@/composables/usePermissions'

defineOptions({ layout: AppLayout })

const toast = useToast()
const { can } = usePermissions()
const acceptsDineIn = true

// ─── Types ────────────────────────────────────────────────────────────────────

interface PaginationMeta {
    current_page: number
    last_page:    number
    per_page:     number
    total:        number
}

type SimpleCustomer = { id: number; name: string; phone: string }
type SimpleBundle   = { id: number; name: string; price: number; thumbnail_url: string | null }
type ProductOption  = { id: number; name: string; price: number; sale_price: number | null; thumbnail_url: string | null }

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    orders:  { data: Order[], meta: PaginationMeta }
    bundles: SimpleBundle[]
    filters: { search?: string; status?: string; fulfillment_type?: string; sort_by?: string; sort_dir?: string }
    stats:   { total: number; pending: number; preparing: number; ready: number }
}>()

// ─── Vista ────────────────────────────────────────────────────────────────────

const STORAGE_KEY = 'restok:orders:view'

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
const slideoverUi       = computed(() => isMobile.value ? { content: 'rounded-t-2xl' } : {})
const filterOpen        = ref(false)
const filterSlideoverUi = computed(() => isMobile.value ? { content: 'rounded-t-2xl' } : { width: 'max-w-xs' })

// ─── Sort ─────────────────────────────────────────────────────────────────────

const sortBy  = ref(props.filters.sort_by  ?? 'created_at')
const sortDir = ref(props.filters.sort_dir ?? 'desc')

const sortByItems = [
    { label: 'Fecha de creación', value: 'created_at' },
    { label: 'Total',             value: 'total' },
    { label: 'Estado',            value: 'status' },
]

const sortDirItems = [
    { label: 'Descendente', value: 'desc' },
    { label: 'Ascendente',  value: 'asc' },
]

// ─── Stats ────────────────────────────────────────────────────────────────────

const stats = computed(() => [
    { label: 'Total',          value: props.stats.total },
    { label: 'Pendientes',     value: props.stats.pending },
    { label: 'En preparación', value: props.stats.preparing },
    { label: 'Listos',         value: props.stats.ready },
])

// ─── Filtros server-side ─────────────────────────────────────────────────────

const search            = ref(props.filters.search           ?? '')
const filterStatus      = ref<string | null>(props.filters.status           ?? null)
const filterFulfillment = ref<string | null>(props.filters.fulfillment_type ?? null)

const activeFiltersCount = computed(() =>
    [filterStatus.value, filterFulfillment.value].filter(v => v !== null).length
)

const hasActiveFilters = computed(() => !!search.value || activeFiltersCount.value > 0)

function clearFilters() {
    search.value            = ''
    filterStatus.value      = null
    filterFulfillment.value = null
    applyFilters()
}

let searchTimer: ReturnType<typeof setTimeout>

watch(search, () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(applyFilters, 350)
})

watch(filterStatus,      () => applyFilters())
watch(filterFulfillment, () => applyFilters())
watch(sortBy,  applyFilters)
watch(sortDir, applyFilters)

function applyFilters() {
    router.get('/pedidos', {
        search:           search.value || undefined,
        status:           filterStatus.value      ?? undefined,
        fulfillment_type: filterFulfillment.value ?? undefined,
        sort_by:          sortBy.value  !== 'created_at' ? sortBy.value  : undefined,
        sort_dir:         sortDir.value !== 'desc'       ? sortDir.value : undefined,
        page:             1,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

function goToPage(n: number) {
    router.get('/pedidos', {
        search:           search.value || undefined,
        status:           filterStatus.value      ?? undefined,
        fulfillment_type: filterFulfillment.value ?? undefined,
        sort_by:          sortBy.value  !== 'created_at' ? sortBy.value  : undefined,
        sort_dir:         sortDir.value !== 'desc'       ? sortDir.value : undefined,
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

// ─── Cupón ────────────────────────────────────────────────────────────────────

type VerifiedCoupon = { code: string; discount: number }

const createCouponInput    = ref('')
const createCouponVerified = ref<VerifiedCoupon | null>(null)
const createCouponError    = ref('')
const isVerifyingCreate    = ref(false)
let   createCouponDebounce: ReturnType<typeof setTimeout> | undefined

const editCouponInput    = ref('')
const editCouponVerified = ref<VerifiedCoupon | null>(null)
const editCouponError    = ref('')
const isVerifyingEdit    = ref(false)
let   editCouponDebounce: ReturnType<typeof setTimeout> | undefined

async function checkCoupon(
    code: string,
    setVerified: (c: VerifiedCoupon | null) => void,
    setError: (e: string) => void,
    setLoading: (v: boolean) => void,
) {
    if (code.length < 4) { setVerified(null); setError(''); return }
    setLoading(true)
    setError('')
    try {
        const res  = await fetch(`/api/cupones/verificar?code=${encodeURIComponent(code)}`)
        const data = await res.json() as { valid: boolean; message?: string; code?: string; discount?: number }
        if (data.valid) {
            setVerified({ code: data.code!, discount: data.discount! })
            setError('')
        } else {
            setVerified(null)
            setError(data.message ?? 'Cupón inválido.')
        }
    } catch {
        setLoading(false)
    } finally {
        setLoading(false)
    }
}

watch(createCouponInput, (v) => {
    clearTimeout(createCouponDebounce)
    createCouponVerified.value = null
    if (v.length < 4) { createCouponError.value = ''; return }
    createCouponDebounce = setTimeout(() => {
        checkCoupon(v, c => { createCouponVerified.value = c }, e => { createCouponError.value = e }, l => { isVerifyingCreate.value = l })
    }, 450)
})

watch(editCouponInput, (v) => {
    clearTimeout(editCouponDebounce)
    editCouponVerified.value = null
    if (v.length < 4) { editCouponError.value = ''; return }
    editCouponDebounce = setTimeout(() => {
        checkCoupon(v, c => { editCouponVerified.value = c }, e => { editCouponError.value = e }, l => { isVerifyingEdit.value = l })
    }, 450)
})

function clearCreateCoupon() {
    clearTimeout(createCouponDebounce)
    createCouponInput.value    = ''
    createCouponVerified.value = null
    createCouponError.value    = ''
    isVerifyingCreate.value    = false
}

function clearEditCoupon() {
    clearTimeout(editCouponDebounce)
    editCouponInput.value    = ''
    editCouponVerified.value = null
    editCouponError.value    = ''
    isVerifyingEdit.value    = false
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
    const selectedIds = [
        ...createForm.items.filter(i => i.type === 'bundle').map(i => i.bundle_id),
        ...editForm.items.filter(i => i.type === 'bundle').map(i => i.bundle_id),
    ]
    return props.bundles.filter(b =>
        b.name.toLowerCase().includes(q) && !selectedIds.includes(b.id)
    )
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
    coupon_code:      null as string | null,
    items:            [] as FormItem[],
})

// ─── Búsqueda asíncrona de clientes ──────────────────────────────────────────

const customerSearchQuery    = ref('')
const customerResults        = ref<SimpleCustomer[]>([])
const isCustomerSearching    = ref(false)
let   customerSearchDebounce: ReturnType<typeof setTimeout> | undefined

function scheduleCustomerSearch() {
    clearTimeout(customerSearchDebounce)
    customerResults.value = []
    if (customerSearchQuery.value.length < 4) { isCustomerSearching.value = false; return }
    isCustomerSearching.value = true
    customerSearchDebounce = setTimeout(async () => {
        try {
            const res  = await fetch(`/api/clientes/buscar?q=${encodeURIComponent(customerSearchQuery.value)}`)
            const data = await res.json() as SimpleCustomer[]
            customerResults.value = data
        } finally { isCustomerSearching.value = false }
    }, 350)
}

function clearCustomerSearch() {
    clearTimeout(customerSearchDebounce)
    customerSearchQuery.value = ''
    customerResults.value     = []
    isCustomerSearching.value = false
}

const createSelectedCustomer = ref<SimpleCustomer | null>(null)
const editSelectedCustomer   = ref<SimpleCustomer | null>(null)

function selectCreateCustomer(c: SimpleCustomer) {
    createSelectedCustomer.value = c
    createForm.customer_id       = c.id
    clearCustomerSearch()
}

function clearCreateCustomer() {
    createSelectedCustomer.value = null
    createForm.customer_id       = null
    clearCustomerSearch()
}

function selectEditCustomer(c: SimpleCustomer) {
    editSelectedCustomer.value = c
    editForm.customer_id       = c.id
    clearCustomerSearch()
}

function clearEditCustomer() {
    editSelectedCustomer.value = null
    editForm.customer_id       = null
    clearCustomerSearch()
}

const fulfillmentOptions = [
    { label: 'Para comer aquí', value: 'dine_in' },
    { label: 'Para llevar',     value: 'takeout' },
]

const createTotal = computed(() =>
    createForm.items.reduce((sum, i) => sum + i.unit_price * i.quantity, 0)
)

function openCreate() {
    createForm.reset()
    createForm.fulfillment_type  = 'dine_in'
    createSelectedCustomer.value = null
    clearCustomerSearch()
    clearSearch()
    clearCreateCoupon()
    bundleQuery.value = ''
    addType.value     = 'product'
    createOpen.value  = true
}

function addProductItem(p: ProductOption) {
    createForm.items.push({
        type: 'product', product_id: p.id, bundle_id: null,
        name: p.name, unit_price: p.sale_price ?? p.price, quantity: 1, thumbnail_url: p.thumbnail_url,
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
            coupon_code:      createCouponVerified.value?.code ?? null,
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
            onError: () => {
                toast.add({
                    title: 'No se pudo crear el pedido',
                    description: 'Revisa la información ingresada e intenta de nuevo.',
                    color: 'error',
                })
            },
        })
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

const deleteOpen   = ref(false)
const deletingOrder = ref<Order | null>(null)

function confirmDelete(order: Order) {
    deletingOrder.value = order
    deleteOpen.value = true
}

function destroy() {
    if (!deletingOrder.value) return
    router.delete(`/pedidos/${deletingOrder.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteOpen.value = false
            deletingOrder.value = null
            toast.add({ title: 'Pedido eliminado', color: 'neutral' })
        },
    })
}

// ─── Edición completa ─────────────────────────────────────────────────────────

const editOpen     = ref(false)
const editingOrder = ref<Order | null>(null)
const editAddType  = ref<'product' | 'bundle'>('product')

const editForm = useForm({
    customer_id:      null as number | null,
    fulfillment_type: 'dine_in',
    notes:            '',
    coupon_code:      null as string | null,
    items:            [] as FormItem[],
})

const editTotal = computed(() =>
    editForm.items.reduce((sum, i) => sum + i.unit_price * i.quantity, 0)
)

function openEdit(order: Order) {
    editingOrder.value        = order
    editForm.customer_id      = order.customer?.id ?? null
    editForm.fulfillment_type = order.fulfillment_type
    editForm.notes            = order.notes ?? ''
    editForm.coupon_code      = order.coupon_code
    editForm.items            = order.items.map(i => ({
        type:          i.type as 'product' | 'bundle',
        product_id:    i.product_id,
        bundle_id:     i.bundle_id,
        name:          i.name,
        unit_price:    i.unit_price,
        quantity:      i.quantity,
        thumbnail_url: i.thumbnail_url,
    }))
    editSelectedCustomer.value = order.customer
        ? { id: order.customer.id, name: order.customer.name, phone: order.customer.phone }
        : null
    clearCustomerSearch()
    clearSearch()
    clearEditCoupon()
    if (order.coupon_code && order.coupon_discount !== null) {
        editCouponInput.value    = order.coupon_code
        editCouponVerified.value = { code: order.coupon_code, discount: order.coupon_discount! }
    }
    bundleQuery.value = ''
    editAddType.value = 'product'
    editOpen.value    = true
}

function addProductItemToEdit(p: ProductOption) {
    editForm.items.push({
        type: 'product', product_id: p.id, bundle_id: null,
        name: p.name, unit_price: p.sale_price ?? p.price, quantity: 1, thumbnail_url: p.thumbnail_url,
    })
    clearSearch()
}

function addBundleItemToEdit(b: SimpleBundle) {
    if (editForm.items.some(i => i.type === 'bundle' && i.bundle_id === b.id)) return
    editForm.items.push({
        type: 'bundle', product_id: null, bundle_id: b.id,
        name: b.name, unit_price: b.price, quantity: 1, thumbnail_url: b.thumbnail_url,
    })
    bundleQuery.value = ''
}

function removeEditItem(index: number) {
    editForm.items.splice(index, 1)
}

function update() {
    if (! editingOrder.value) { return }
    editForm
        .transform(data => ({
            customer_id:      data.customer_id,
            fulfillment_type: data.fulfillment_type,
            notes:            data.notes || null,
            coupon_code:      editCouponVerified.value?.code ?? null,
            items: data.items.map(i => ({
                type:       i.type,
                product_id: i.product_id,
                bundle_id:  i.bundle_id,
                quantity:   i.quantity,
            })),
        }))
        .put(`/pedidos/${editingOrder.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                editOpen.value    = false
                editingOrder.value = null
                editForm.reset()
                toast.add({ title: 'Pedido actualizado exitosamente', color: 'success' })
            },
            onError: () => {
                toast.add({
                    title: 'No se pudo actualizar el pedido',
                    description: 'Revisa la información ingresada e intenta de nuevo.',
                    color: 'error',
                })
            },
        })
}

// ─── Fulfill (actualización parcial) ─────────────────────────────────────────

const fulfillOpen  = ref(false)
const fulfillOrder = ref<Order | null>(null)

const fulfillForm = useForm({
    status:           '',
    fulfillment_type: '',
    notes:            '',
})

function openFulfill(order: Order) {
    fulfillOrder.value           = order
    fulfillForm.status           = order.status
    fulfillForm.fulfillment_type = order.fulfillment_type
    fulfillForm.notes            = ''
    fulfillOpen.value            = true
}

function fulfill() {
    if (!fulfillOrder.value) { return }
    fulfillForm
        .transform(data => ({
            status:           data.status,
            fulfillment_type: data.fulfillment_type,
            notes:            data.notes || null,
        }))
        .patch(`/pedidos/${fulfillOrder.value.id}/fulfill`, {
            preserveScroll: true,
            onSuccess: () => {
                fulfillOpen.value  = false
                fulfillOrder.value = null
                fulfillForm.reset()
                toast.add({ title: 'Pedido actualizado', color: 'success' })
            },
        })
}
</script>

<template>
    <div class="p-4 lg:p-8">

        <!-- Encabezado -->
        <div class="mb-6 flex flex-col items-center gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="text-center sm:text-left">
                <h1 class="text-2xl font-bold rk-text-strong">Pedidos</h1>
                <p class="mt-1 text-sm rk-text-muted">Gestiona los pedidos de tus clientes</p>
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
                <UButton v-if="can('orders.create')" color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                    Nuevo pedido
                </UButton>
            </div>
        </div>

        <!-- Stats -->
        <div class="mb-6 hidden grid-cols-4 gap-4 sm:grid">
            <StatCard v-for="stat in stats" :key="stat.label" :label="stat.label" :value="stat.value" />
        </div>

        <!-- Filtros -->
        <div class="mb-4 flex items-center gap-2">
            <UInput
                v-model="search"
                placeholder="Buscar por cliente o #"
                icon="i-lucide-search"
                class="w-full sm:max-w-sm"
            />
            <UButton color="neutral" variant="outline" icon="i-lucide-sliders-horizontal" @click="filterOpen = true">
                Filtros
                <UBadge v-if="activeFiltersCount > 0" :label="String(activeFiltersCount)" color="neutral" variant="solid" size="xs" class="ml-1" />
            </UButton>
            <UButton v-if="hasActiveFilters" icon="i-lucide-filter-x" color="error" variant="ghost" @click="clearFilters" />
        </div>

        <!-- Drawer de filtros -->
        <USlideover v-model:open="filterOpen" title="Filtros y orden" :side="slideoverSide" :ui="filterSlideoverUi">
            <template #content>
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Filtros y orden</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="filterOpen = false" />
                    </div>

                    <div class="flex-1 space-y-6 overflow-y-auto px-6 py-5">
                        <div>
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wider rk-text-muted">Filtrar</p>
                            <div class="space-y-4">
                                <UFormField label="Estado">
                                    <USelect
                                        v-model="filterStatus"
                                        :items="[
                                            { label: 'Pendiente',      value: 'pending' },
                                            { label: 'En preparación', value: 'preparing' },
                                            { label: 'Listo',          value: 'ready' },
                                            { label: 'Entregado',      value: 'delivered' },
                                            { label: 'Cancelado',      value: 'cancelled' },
                                        ]"
                                        placeholder="Todos"
                                        class="w-full"
                                    />
                                </UFormField>
                                <UFormField v-if="acceptsDineIn" label="Tipo de entrega">
                                    <USelect
                                        v-model="filterFulfillment"
                                        :items="[
                                            { label: 'Para comer aquí', value: 'dine_in' },
                                            { label: 'Para llevar',     value: 'takeout' },
                                        ]"
                                        placeholder="Todos"
                                        class="w-full"
                                    />
                                </UFormField>
                            </div>
                        </div>

                        <USeparator />

                        <div>
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wider rk-text-muted">Ordenar</p>
                            <div class="space-y-4">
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
                        <UButton v-if="hasActiveFilters" color="error" variant="ghost" icon="i-lucide-filter-x" @click="clearFilters">Limpiar</UButton>
                        <span v-else />
                        <UButton color="neutral" variant="solid" @click="filterOpen = false">Cerrar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Vista: Lista ───────────────────────────────────────────────── -->
        <div v-if="view === 'list'" class="overflow-x-auto rounded rk-border-card">
            <table class="w-full min-w-200 text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="w-14 px-4 py-3 text-left font-normal rk-text-muted">#</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Cliente</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Items</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Total</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Entrega</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Estado</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Fecha</th>
                        <th class="px-4 py-3 text-right font-normal rk-text-muted">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="order in props.orders.data"
                        :key="order.id"
                        class="border-b last:border-0 rk-border-muted"
                    >
                        <td class="px-4 py-3 font-mono text-xs rk-text-muted">#{{ order.id }}</td>
                        <td class="px-4 py-3">
                            <p class="rk-text-strong">{{ order.customer?.name ?? '—' }}</p>
                            <p v-if="order.customer?.phone" class="text-xs rk-text-muted">{{ order.customer.phone }}</p>
                        </td>
                        <td class="px-4 py-3 rk-text-muted">{{ order.items.length }} item{{ order.items.length !== 1 ? 's' : '' }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium rk-text-strong">{{ formatPrice(order.total) }}</p>
                            <p v-if="order.coupon_code" class="text-xs text-green-600 dark:text-green-400">Cupón {{ order.coupon_code }}</p>
                        </td>
                        <td class="px-4 py-3 rk-text-muted">
                            <span v-if="acceptsDineIn">{{ order.fulfillment_label }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <USelect
                                v-if="can('orders.update') || can('orders.fulfill')"
                                :model-value="order.status"
                                :items="statusOptions"
                                size="sm"
                                class="w-40"
                                @update:model-value="(status: string) => updateStatus(order, status)"
                            />
                            <UBadge v-else :color="(statusColor[order.status] as any)" variant="subtle" size="sm">
                                {{ order.status_label }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 text-xs rk-text-muted">{{ formatDate(order.created_at) }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton icon="i-lucide-eye" size="xs" color="neutral" variant="ghost" @click="openDetail(order)" />
                                <UButton v-if="can('orders.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(order)" />
                                <UButton v-else-if="can('orders.fulfill')" icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openFulfill(order)" />
                                <UButton v-if="can('orders.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="confirmDelete(order)" />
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
            <div
                v-if="props.orders.data.length > 0"
                class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5"
            >
                <div
                    v-for="order in props.orders.data"
                    :key="order.id"
                    class="group relative flex flex-col overflow-hidden rounded-lg rk-border-card"
                >
                    <!-- Cabecera -->
                    <div class="relative p-4 rk-bg-elevated">
                        <div class="mb-2 flex items-center gap-2">
                            <span class="font-mono text-xs rk-text-muted">#{{ order.id }}</span>
                            <UBadge :color="(statusColor[order.status] as any)" variant="subtle" size="xs">
                                {{ order.status_label }}
                            </UBadge>
                        </div>
                        <div class="flex items-end justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium leading-snug rk-text-strong">{{ order.customer?.name ?? '—' }}</p>
                                <p v-if="order.customer?.phone" class="truncate text-xs rk-text-muted">{{ order.customer.phone }}</p>
                            </div>
                            <USelect
                                v-if="can('orders.update') || can('orders.fulfill')"
                                :model-value="order.status"
                                :items="statusOptions"
                                size="xs"
                                class="shrink-0"
                                @update:model-value="(status: string) => updateStatus(order, status)"
                            />
                        </div>
                        <div class="absolute right-2 top-2 flex gap-1 opacity-0 transition-opacity group-hover:opacity-100">
                            <UButton icon="i-lucide-eye" size="xs" color="neutral" variant="solid" @click="openDetail(order)" />
                            <UButton v-if="can('orders.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="solid" @click="openEdit(order)" />
                            <UButton v-else-if="can('orders.fulfill')" icon="i-lucide-pencil" size="xs" color="neutral" variant="solid" @click="openFulfill(order)" />
                            <UButton v-if="can('orders.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="solid" @click="confirmDelete(order)" />
                        </div>
                    </div>
                    <!-- Info -->
                    <div class="flex flex-1 flex-col gap-1 p-3 text-xs">
                        <div class="flex items-center justify-between rk-text-muted">
                            <span v-if="acceptsDineIn">{{ order.fulfillment_label }}</span>
                            <span>{{ order.items.length }} item{{ order.items.length !== 1 ? 's' : '' }}</span>
                        </div>
                        <div class="mt-auto flex items-center justify-between border-t pt-2 rk-border-muted">
                            <div>
                                <span class="text-sm font-semibold rk-text-strong">{{ formatPrice(order.total) }}</span>
                                <UBadge v-if="order.coupon_code" :label="order.coupon_code" icon="i-lucide-ticket-percent" color="success" variant="subtle" size="xs" class="ml-1" />
                            </div>
                            <span class="rk-text-muted">{{ formatDate(order.created_at) }}</span>
                        </div>
                    </div>
                </div>
            </div>
            <p v-else class="py-8 text-center text-sm rk-text-muted">No se encontraron pedidos.</p>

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
        <USlideover v-model:open="detailOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div v-if="detailOrder" class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <div>
                            <h2 class="text-base font-semibold rk-text-strong">Pedido #{{ detailOrder.id }}</h2>
                            <p class="mt-0.5 text-xs rk-text-muted">{{ formatDate(detailOrder.created_at) }}</p>
                        </div>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="detailOpen = false" />
                    </div>

                    <div class="flex-1 space-y-5 overflow-y-auto px-6 py-5">

                        <!-- Info general -->
                        <div class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                            <div>
                                <p class="mb-0.5 text-xs rk-text-muted">Cliente</p>
                                <p class="rk-text-strong">{{ detailOrder.customer?.name ?? '—' }}</p>
                                <p v-if="detailOrder.customer?.phone" class="text-xs rk-text-muted">{{ detailOrder.customer.phone }}</p>
                            </div>
                            <div v-if="acceptsDineIn">
                                <p class="mb-0.5 text-xs rk-text-muted">Tipo de entrega</p>
                                <p class="rk-text-strong">{{ detailOrder.fulfillment_label }}</p>
                            </div>
                            <div>
                                <p class="mb-0.5 text-xs rk-text-muted">Estado</p>
                                <UBadge :label="detailOrder.status_label" size="sm" variant="soft"
                                    :color="(statusColor[detailOrder.status] as any) ?? 'neutral'" />
                            </div>
                        </div>

                        <!-- Items -->
                        <div>
                            <p class="mb-2 text-xs font-semibold tracking-wider rk-text-muted">Items</p>
                            <div class="overflow-hidden rounded border rk-border-card">
                                <div
                                    v-for="item in detailOrder.items"
                                    :key="item.id"
                                    class="border-b px-3 py-2.5 last:border-0 rk-border-muted"
                                >
                                    <div class="flex items-start gap-3">
                                        <div class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card">
                                            <img v-if="item.thumbnail_url" :src="item.thumbnail_url" class="h-full w-full object-cover" />
                                            <UIcon v-else :name="item.type === 'bundle' ? 'i-lucide-boxes' : 'i-lucide-package'" class="h-4 w-4 rk-text-muted" />
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm rk-text-strong">
                                                <span v-if="item.quantity > 1" class="font-bold">{{ item.quantity }} x </span>{{ item.name }}
                                            </p>
                                            <UBadge
                                                :label="item.type === 'bundle' ? 'Combo' : 'Producto'"
                                                size="xs"
                                                variant="soft"
                                                :color="item.type === 'bundle' ? 'info' : 'neutral'"
                                                class="mt-0.5"
                                            />
                                            <div v-if="item.lines && item.lines.length > 0" class="mt-1 space-y-0.5">
                                                <p v-for="line in item.lines" :key="line.id" class="text-xs rk-text-muted">
                                                    {{ line.product_name }} × {{ line.quantity }}
                                                </p>
                                            </div>
                                        </div>

                                        <div class="shrink-0 text-right">
                                            <p class="text-sm font-medium rk-text-strong">{{ formatPrice(item.subtotal) }}</p>
                                            <p class="text-xs rk-text-muted">{{ formatPrice(item.unit_price) }} c/u</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Total -->
                        <div class="space-y-1 border-t pt-2 rk-border-muted">
                            <div v-if="detailOrder.coupon_code" class="flex items-center justify-between text-sm">
                                <span class="flex items-center gap-1 rk-text-muted">
                                    <UIcon name="i-lucide-ticket-percent" class="h-3.5 w-3.5" />
                                    Cupón {{ detailOrder.coupon_code }}
                                    <span v-if="detailOrder.coupon_discount" class="text-xs">({{ detailOrder.coupon_discount }}%)</span>
                                </span>
                                <span class="text-green-600 dark:text-green-400">-{{ formatPrice(detailOrder.discount_amount) }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm rk-text-muted">Total</span>
                                <span class="text-base font-semibold rk-text-strong">{{ formatPrice(detailOrder.total) }}</span>
                            </div>
                        </div>

                        <!-- Notas -->
                        <div v-if="detailOrder.notes" class="flex gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 dark:border-amber-700 dark:bg-amber-950/40">
                            <UIcon name="i-lucide-message-square-warning" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                            <div>
                                <p class="mb-0.5 text-xs font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-400">Notas del pedido</p>
                                <p class="text-sm text-amber-900 dark:text-amber-200">{{ detailOrder.notes }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Crear ──────────────────────────────────────────── -->
        <USlideover v-model:open="createOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo pedido</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">

                        <UFormField label="Cliente" :error="createForm.errors.customer_id">
                            <div v-if="createSelectedCustomer" class="flex items-center gap-2 rounded border px-3 py-2 rk-border-card">
                                <UIcon name="i-lucide-user" class="h-4 w-4 shrink-0 rk-text-muted" />
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm rk-text-strong">{{ createSelectedCustomer.name }}</p>
                                    <p class="text-xs rk-text-muted">{{ createSelectedCustomer.phone }}</p>
                                </div>
                                <UButton icon="i-lucide-x" size="xs" color="neutral" variant="ghost" @click="clearCreateCustomer" />
                            </div>
                            <div v-else>
                                <UInput
                                    v-model="customerSearchQuery"
                                    placeholder="Buscar por nombre, correo o teléfono (mín. 4 caracteres)..."
                                    icon="i-lucide-search"
                                    class="w-full"
                                    @update:model-value="scheduleCustomerSearch"
                                />
                                <div v-if="customerSearchQuery.length >= 4" class="mt-1 overflow-hidden rounded border rk-border-card">
                                    <div v-if="isCustomerSearching" class="px-3 py-2 text-center text-sm rk-text-muted">Buscando...</div>
                                    <template v-else-if="customerResults.length > 0">
                                        <button
                                            v-for="c in customerResults"
                                            :key="c.id"
                                            type="button"
                                            class="flex w-full items-center gap-2 border-b px-3 py-2 text-left text-sm last:border-0 hover:bg-zinc-100 dark:hover:bg-zinc-800 rk-border-muted"
                                            @click="selectCreateCustomer(c)"
                                        >
                                            <UIcon name="i-lucide-user" class="h-4 w-4 shrink-0 rk-text-muted" />
                                            <div class="min-w-0 flex-1">
                                                <p class="rk-text-strong">{{ c.name }}</p>
                                                <p class="text-xs rk-text-muted">{{ c.phone }}</p>
                                            </div>
                                            <UIcon name="i-lucide-plus" class="h-3 w-3 shrink-0 rk-text-muted" />
                                        </button>
                                    </template>
                                    <div v-else class="px-3 py-2 text-center text-sm rk-text-muted">Sin resultados</div>
                                </div>
                            </div>
                        </UFormField>

                        <UFormField v-if="acceptsDineIn" label="Tipo de entrega" :error="createForm.errors.fulfillment_type">
                            <USelect
                                v-model="createForm.fulfillment_type"
                                :items="fulfillmentOptions"
                                value-key="value"
                                class="w-full"
                            />
                        </UFormField>

                        <UFormField label="Notas" :error="createForm.errors.notes">
                            <UTextarea v-model="createForm.notes" placeholder="Instrucciones especiales..." :rows="2" class="w-full" />
                        </UFormField>

                        <UFormField label="Cupón de descuento" :error="createCouponError || createForm.errors.coupon_code">
                            <div v-if="createCouponVerified" class="flex items-center gap-2 rounded border px-3 py-2 rk-border-card">
                                <UIcon name="i-lucide-ticket-percent" class="h-4 w-4 shrink-0 text-green-600 dark:text-green-400" />
                                <div class="min-w-0 flex-1">
                                    <p class="font-mono text-sm font-semibold tracking-widest rk-text-strong">{{ createCouponVerified.code }}</p>
                                    <p class="text-xs text-green-600 dark:text-green-400">{{ createCouponVerified.discount }}% de descuento aplicado</p>
                                </div>
                                <UButton icon="i-lucide-x" size="xs" color="neutral" variant="ghost" @click="clearCreateCoupon" />
                            </div>
                            <div v-else>
                                <UInput
                                    v-model="createCouponInput"
                                    class="w-full font-mono uppercase"
                                    maxlength="10"
                                    placeholder="Ej. VERANO24"
                                />
                                <p v-if="isVerifyingCreate" class="mt-1 text-xs rk-text-muted">Verificando cupón...</p>
                            </div>
                        </UFormField>

                        <UFormField label="Items" :error="(createForm.errors as any).items">
                            <div class="space-y-3">

                                <div class="flex gap-1 rounded p-1 rk-border-card">
                                    <button
                                        v-for="t in (['product', 'bundle'] as const)"
                                        :key="t"
                                        type="button"
                                        class="flex-1 rounded px-3 py-1.5 text-sm transition-colors"
                                        :class="addType === t
                                            ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                            : 'rk-text-muted hover:rk-text-strong'"
                                        @click="addType = t; clearSearch(); bundleQuery = ''"
                                    >
                                        {{ t === 'product' ? 'Producto' : 'Combo' }}
                                    </button>
                                </div>

                                <div v-if="addType === 'product'">
                                    <UInput
                                        v-model="searchQuery"
                                        placeholder="Buscar producto por nombre..."
                                        icon="i-lucide-search"
                                        class="w-full"
                                        @update:model-value="scheduleSearch(createForm.items.filter(i => i.type === 'product').map(i => i.product_id!))"
                                    />
                                    <div v-if="searchQuery.length >= 3" class="mt-1 overflow-hidden rounded border rk-border-card">
                                        <div v-if="isSearching" class="px-3 py-2 text-center text-sm rk-text-muted">Buscando...</div>
                                        <template v-else-if="searchResults.length > 0">
                                            <button
                                                v-for="p in searchResults"
                                                :key="p.id"
                                                type="button"
                                                class="flex w-full items-center gap-2 border-b px-3 py-2 text-left text-sm last:border-0 hover:bg-zinc-100 dark:hover:bg-zinc-800 rk-border-muted rk-text-strong"
                                                @click="addProductItem(p)"
                                            >
                                                <div class="flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card">
                                                    <img v-if="p.thumbnail_url" :src="p.thumbnail_url" class="h-full w-full object-cover" />
                                                    <UIcon v-else name="i-lucide-image" class="h-3 w-3 rk-text-muted" />
                                                </div>
                                                <span class="flex-1 truncate">{{ p.name }}</span>
                                                <UIcon name="i-lucide-plus" class="h-3 w-3 shrink-0 rk-text-muted" />
                                            </button>
                                        </template>
                                        <div v-else class="px-3 py-2 text-center text-sm rk-text-muted">Sin resultados</div>
                                    </div>
                                </div>

                                <div v-else>
                                    <UInput
                                        v-model="bundleQuery"
                                        placeholder="Buscar combo por nombre..."
                                        icon="i-lucide-search"
                                        class="w-full"
                                    />
                                    <div v-if="bundleQuery.length >= 3" class="mt-1 max-h-48 overflow-hidden overflow-y-auto rounded border rk-border-card">
                                        <button
                                            v-for="b in filteredBundles"
                                            :key="b.id"
                                            type="button"
                                            class="flex w-full items-center gap-2 border-b px-3 py-2 text-left text-sm last:border-0 hover:bg-zinc-100 dark:hover:bg-zinc-800 rk-border-muted"
                                            @click="addBundleItem(b)"
                                        >
                                            <div class="flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card">
                                                <img v-if="b.thumbnail_url" :src="b.thumbnail_url" class="h-full w-full object-cover" />
                                                <UIcon v-else name="i-lucide-boxes" class="h-3 w-3 rk-text-muted" />
                                            </div>
                                            <span class="flex-1 truncate rk-text-strong">{{ b.name }}</span>
                                            <span class="shrink-0 text-xs rk-text-muted">{{ formatPrice(b.price) }}</span>
                                            <UIcon name="i-lucide-plus" class="h-3 w-3 shrink-0 rk-text-muted" />
                                        </button>
                                        <div v-if="filteredBundles.length === 0" class="px-3 py-2 text-center text-sm rk-text-muted">Sin resultados</div>
                                    </div>
                                </div>

                                <div v-if="createForm.items.length > 0" class="space-y-1.5 border-t pt-3 rk-border-muted">
                                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider rk-text-muted">Seleccionados</p>
                                    <div
                                        v-for="(item, i) in createForm.items"
                                        :key="i"
                                        class="flex items-center gap-2 rounded px-3 py-2 rk-border-card"
                                    >
                                        <div class="flex h-7 w-7 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card">
                                            <img v-if="item.thumbnail_url" :src="item.thumbnail_url" class="h-full w-full object-cover" />
                                            <UIcon v-else :name="item.type === 'bundle' ? 'i-lucide-boxes' : 'i-lucide-package'" class="h-3 w-3 rk-text-muted" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm rk-text-strong">{{ item.name }}</p>
                                            <p class="text-xs rk-text-muted">{{ formatPrice(item.unit_price) }} c/u</p>
                                        </div>
                                        <UInput v-model.number="item.quantity" type="number" min="1" max="99" class="w-20" />
                                        <UButton icon="i-lucide-x" size="xs" color="error" variant="ghost" @click="removeItem(i)" />
                                    </div>
                                </div>

                                <div v-if="createForm.items.length > 0" class="space-y-1 border-t pt-3 rk-border-muted">
                                    <div v-if="createCouponVerified" class="flex items-center justify-between text-sm rk-text-muted">
                                        <span>Subtotal</span>
                                        <span>{{ formatPrice(createTotal) }}</span>
                                    </div>
                                    <div v-if="createCouponVerified" class="flex items-center justify-between text-sm text-green-600 dark:text-green-400">
                                        <span class="flex items-center gap-1">
                                            <UIcon name="i-lucide-ticket-percent" class="h-3.5 w-3.5" />
                                            Cupón {{ createCouponVerified.code }} ({{ createCouponVerified.discount }}%)
                                        </span>
                                        <span>-{{ formatPrice(createTotal * createCouponVerified.discount / 100) }}</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-sm font-semibold rk-text-strong">Total</span>
                                        <span class="text-base font-bold rk-text-strong">
                                            {{ formatPrice(createCouponVerified ? createTotal * (1 - createCouponVerified.discount / 100) : createTotal) }}
                                        </span>
                                    </div>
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

        <!-- ── Slideover: Editar ────────────────────────────────────────── -->
        <USlideover v-model:open="editOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar pedido #{{ editingOrder?.id }}</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">

                        <UFormField label="Cliente" :error="editForm.errors.customer_id">
                            <div v-if="editSelectedCustomer" class="flex items-center gap-2 rounded border px-3 py-2 rk-border-card">
                                <UIcon name="i-lucide-user" class="h-4 w-4 shrink-0 rk-text-muted" />
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm rk-text-strong">{{ editSelectedCustomer.name }}</p>
                                    <p class="text-xs rk-text-muted">{{ editSelectedCustomer.phone }}</p>
                                </div>
                                <UButton icon="i-lucide-x" size="xs" color="neutral" variant="ghost" @click="clearEditCustomer" />
                            </div>
                            <div v-else>
                                <UInput
                                    v-model="customerSearchQuery"
                                    placeholder="Buscar por nombre, correo o teléfono (mín. 4 caracteres)..."
                                    icon="i-lucide-search"
                                    class="w-full"
                                    @update:model-value="scheduleCustomerSearch"
                                />
                                <div v-if="customerSearchQuery.length >= 4" class="mt-1 overflow-hidden rounded border rk-border-card">
                                    <div v-if="isCustomerSearching" class="px-3 py-2 text-center text-sm rk-text-muted">Buscando...</div>
                                    <template v-else-if="customerResults.length > 0">
                                        <button
                                            v-for="c in customerResults"
                                            :key="c.id"
                                            type="button"
                                            class="flex w-full items-center gap-2 border-b px-3 py-2 text-left text-sm last:border-0 hover:bg-zinc-100 dark:hover:bg-zinc-800 rk-border-muted"
                                            @click="selectEditCustomer(c)"
                                        >
                                            <UIcon name="i-lucide-user" class="h-4 w-4 shrink-0 rk-text-muted" />
                                            <div class="min-w-0 flex-1">
                                                <p class="rk-text-strong">{{ c.name }}</p>
                                                <p class="text-xs rk-text-muted">{{ c.phone }}</p>
                                            </div>
                                            <UIcon name="i-lucide-plus" class="h-3 w-3 shrink-0 rk-text-muted" />
                                        </button>
                                    </template>
                                    <div v-else class="px-3 py-2 text-center text-sm rk-text-muted">Sin resultados</div>
                                </div>
                            </div>
                        </UFormField>

                        <UFormField v-if="acceptsDineIn" label="Tipo de entrega" :error="editForm.errors.fulfillment_type">
                            <USelect
                                v-model="editForm.fulfillment_type"
                                :items="fulfillmentOptions"
                                class="w-full"
                            />
                        </UFormField>

                        <UFormField label="Notas" :error="editForm.errors.notes">
                            <UTextarea v-model="editForm.notes" placeholder="Instrucciones especiales..." :rows="2" class="w-full" />
                        </UFormField>

                        <UFormField label="Cupón de descuento" :error="editCouponError || editForm.errors.coupon_code">
                            <div v-if="editCouponVerified" class="flex items-center gap-2 rounded border px-3 py-2 rk-border-card">
                                <UIcon name="i-lucide-ticket-percent" class="h-4 w-4 shrink-0 text-green-600 dark:text-green-400" />
                                <div class="min-w-0 flex-1">
                                    <p class="font-mono text-sm font-semibold tracking-widest rk-text-strong">{{ editCouponVerified.code }}</p>
                                    <p class="text-xs text-green-600 dark:text-green-400">{{ editCouponVerified.discount }}% de descuento aplicado</p>
                                </div>
                                <UButton icon="i-lucide-x" size="xs" color="neutral" variant="ghost" @click="clearEditCoupon" />
                            </div>
                            <div v-else>
                                <UInput
                                    v-model="editCouponInput"
                                    class="w-full font-mono uppercase"
                                    maxlength="10"
                                    placeholder="Ej. VERANO24"
                                />
                                <p v-if="isVerifyingEdit" class="mt-1 text-xs rk-text-muted">Verificando cupón...</p>
                            </div>
                        </UFormField>

                        <UFormField label="Items" :error="(editForm.errors as any).items">
                            <div class="space-y-3">

                                <div class="flex gap-1 rounded p-1 rk-border-card">
                                    <button
                                        v-for="t in (['product', 'bundle'] as const)"
                                        :key="t"
                                        type="button"
                                        class="flex-1 rounded px-3 py-1.5 text-sm transition-colors"
                                        :class="editAddType === t
                                            ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                            : 'rk-text-muted hover:rk-text-strong'"
                                        @click="editAddType = t; clearSearch(); bundleQuery = ''"
                                    >
                                        {{ t === 'product' ? 'Producto' : 'Combo' }}
                                    </button>
                                </div>

                                <div v-if="editAddType === 'product'">
                                    <UInput
                                        v-model="searchQuery"
                                        placeholder="Buscar producto por nombre..."
                                        icon="i-lucide-search"
                                        class="w-full"
                                        @update:model-value="scheduleSearch(editForm.items.filter(i => i.type === 'product').map(i => i.product_id!))"
                                    />
                                    <div v-if="searchQuery.length >= 3" class="mt-1 overflow-hidden rounded border rk-border-card">
                                        <div v-if="isSearching" class="px-3 py-2 text-center text-sm rk-text-muted">Buscando...</div>
                                        <template v-else-if="searchResults.length > 0">
                                            <button
                                                v-for="p in searchResults"
                                                :key="p.id"
                                                type="button"
                                                class="flex w-full items-center gap-2 border-b px-3 py-2 text-left text-sm last:border-0 hover:bg-zinc-100 dark:hover:bg-zinc-800 rk-border-muted rk-text-strong"
                                                @click="addProductItemToEdit(p)"
                                            >
                                                <div class="flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card">
                                                    <img v-if="p.thumbnail_url" :src="p.thumbnail_url" class="h-full w-full object-cover" />
                                                    <UIcon v-else name="i-lucide-image" class="h-3 w-3 rk-text-muted" />
                                                </div>
                                                <span class="flex-1 truncate">{{ p.name }}</span>
                                                <UIcon name="i-lucide-plus" class="h-3 w-3 shrink-0 rk-text-muted" />
                                            </button>
                                        </template>
                                        <div v-else class="px-3 py-2 text-center text-sm rk-text-muted">Sin resultados</div>
                                    </div>
                                </div>

                                <div v-else>
                                    <UInput
                                        v-model="bundleQuery"
                                        placeholder="Buscar combo por nombre..."
                                        icon="i-lucide-search"
                                        class="w-full"
                                    />
                                    <div v-if="bundleQuery.length >= 3" class="mt-1 max-h-48 overflow-hidden overflow-y-auto rounded border rk-border-card">
                                        <button
                                            v-for="b in filteredBundles"
                                            :key="b.id"
                                            type="button"
                                            class="flex w-full items-center gap-2 border-b px-3 py-2 text-left text-sm last:border-0 hover:bg-zinc-100 dark:hover:bg-zinc-800 rk-border-muted"
                                            @click="addBundleItemToEdit(b)"
                                        >
                                            <div class="flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card">
                                                <img v-if="b.thumbnail_url" :src="b.thumbnail_url" class="h-full w-full object-cover" />
                                                <UIcon v-else name="i-lucide-boxes" class="h-3 w-3 rk-text-muted" />
                                            </div>
                                            <span class="flex-1 truncate rk-text-strong">{{ b.name }}</span>
                                            <span class="shrink-0 text-xs rk-text-muted">{{ formatPrice(b.price) }}</span>
                                            <UIcon name="i-lucide-plus" class="h-3 w-3 shrink-0 rk-text-muted" />
                                        </button>
                                        <div v-if="filteredBundles.length === 0" class="px-3 py-2 text-center text-sm rk-text-muted">Sin resultados</div>
                                    </div>
                                </div>

                                <div v-if="editForm.items.length > 0" class="space-y-1.5 border-t pt-3 rk-border-muted">
                                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider rk-text-muted">Seleccionados</p>
                                    <div
                                        v-for="(item, i) in editForm.items"
                                        :key="i"
                                        class="flex items-center gap-2 rounded px-3 py-2 rk-border-card"
                                    >
                                        <div class="flex h-7 w-7 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card">
                                            <img v-if="item.thumbnail_url" :src="item.thumbnail_url" class="h-full w-full object-cover" />
                                            <UIcon v-else :name="item.type === 'bundle' ? 'i-lucide-boxes' : 'i-lucide-package'" class="h-3 w-3 rk-text-muted" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm rk-text-strong">{{ item.name }}</p>
                                            <p class="text-xs rk-text-muted">{{ formatPrice(item.unit_price) }} c/u</p>
                                        </div>
                                        <UInput v-model.number="item.quantity" type="number" min="1" max="99" class="w-20" />
                                        <UButton icon="i-lucide-x" size="xs" color="error" variant="ghost" @click="removeEditItem(i)" />
                                    </div>
                                </div>

                                <div v-if="editForm.items.length > 0" class="space-y-1 border-t pt-3 rk-border-muted">
                                    <div v-if="editCouponVerified" class="flex items-center justify-between text-sm rk-text-muted">
                                        <span>Subtotal</span>
                                        <span>{{ formatPrice(editTotal) }}</span>
                                    </div>
                                    <div v-if="editCouponVerified" class="flex items-center justify-between text-sm text-green-600 dark:text-green-400">
                                        <span class="flex items-center gap-1">
                                            <UIcon name="i-lucide-ticket-percent" class="h-3.5 w-3.5" />
                                            Cupón {{ editCouponVerified.code }} ({{ editCouponVerified.discount }}%)
                                        </span>
                                        <span>-{{ formatPrice(editTotal * editCouponVerified.discount / 100) }}</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-sm font-semibold rk-text-strong">Total</span>
                                        <span class="text-base font-bold rk-text-strong">
                                            {{ formatPrice(editCouponVerified ? editTotal * (1 - editCouponVerified.discount / 100) : editTotal) }}
                                        </span>
                                    </div>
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

        <!-- ── Slideover: Fulfill ───────────────────────────────────────── -->
        <USlideover v-model:open="fulfillOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <div>
                            <h2 class="text-base font-semibold rk-text-strong">Actualizar pedido</h2>
                            <p class="mt-0.5 text-xs rk-text-muted">#{{ fulfillOrder?.id }}</p>
                        </div>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="fulfillOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Estado" :error="fulfillForm.errors.status">
                            <USelect
                                v-model="fulfillForm.status"
                                :items="statusOptions"
                                class="w-full"
                            />
                        </UFormField>

                        <UFormField v-if="acceptsDineIn" label="Tipo de entrega" :error="fulfillForm.errors.fulfillment_type">
                            <USelect
                                v-model="fulfillForm.fulfillment_type"
                                :items="fulfillmentOptions"
                                class="w-full"
                            />
                        </UFormField>

                        <UFormField label="Agregar nota" description="Se añadirá a las notas existentes del pedido." :error="fulfillForm.errors.notes">
                            <UTextarea
                                v-model="fulfillForm.notes"
                                placeholder="Instrucciones adicionales..."
                                :rows="3"
                                class="w-full"
                            />
                        </UFormField>

                        <div v-if="fulfillOrder?.notes" class="flex gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 dark:border-amber-700 dark:bg-amber-950/40">
                            <UIcon name="i-lucide-message-square-warning" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                            <div>
                                <p class="mb-0.5 text-xs font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-400">Notas actuales</p>
                                <p class="text-sm text-amber-900 dark:text-amber-200">{{ fulfillOrder.notes }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="fulfillOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="fulfillForm.processing" @click="fulfill">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Modal: Eliminar ───────────────────────────────────────────── -->
        <UModal v-model:open="deleteOpen" title="Eliminar pedido">
            <template #body>
                <p class="text-sm rk-text-muted">
                    ¿Estás seguro de que deseas eliminar el
                    <span class="font-medium rk-text-strong">pedido #{{ deletingOrder?.id }}</span>?
                    Esta acción no se puede deshacer.
                </p>
            </template>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <UButton color="neutral" variant="ghost" @click="deleteOpen = false">Cancelar</UButton>
                    <UButton v-if="can('orders.delete')" color="error" variant="solid" @click="destroy">Eliminar</UButton>
                </div>
            </template>
        </UModal>

    </div>
</template>
