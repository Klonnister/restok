<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import { useBreakpoints, breakpointsTailwind } from '@vueuse/core'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import PhoneInput from '@/components/PhoneInput.vue'
import type { Order } from '@/types'
import { usePermissions } from '@/composables/usePermissions'
import OrderController from '@/actions/App/Http/Controllers/OrderController'
import ProductController from '@/actions/App/Http/Controllers/ProductController'
import BundleController from '@/actions/App/Http/Controllers/BundleController'
import CustomerController from '@/actions/App/Http/Controllers/CustomerController'
import CouponController from '@/actions/App/Http/Controllers/CouponController'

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

type SimpleCustomer = { id: number; name: string; phone: string; email: string | null; bg_color: string | null }
type BundleOption   = { id: number; name: string; price: number; sale_price: number | null; sale_percentage: number | null; thumbnail_url: string | null }

const avatarColors = ['#3b82f6', '#10b981', '#8b5cf6', '#f97316', '#ec4899', '#14b8a6', '#ef4444', '#6366f1']

function getInitials(name: string): string {
    return name.split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase()
}

function getCustomerAvatarStyle(c: SimpleCustomer): Record<string, string> {
    if (c.bg_color) { return { backgroundColor: c.bg_color } }
    const idx = [...c.name].reduce((acc, ch) => acc + ch.charCodeAt(0), 0) % avatarColors.length
    return { backgroundColor: avatarColors[idx] }
}
type ProductOption  = { id: number; name: string; price: number; sale_price: number | null; thumbnail_url: string | null }

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    orders:            { data: Order[], meta: PaginationMeta }
    filters:           { search?: string; status?: string; fulfillment_type?: string; sort_by?: string; sort_dir?: string; date_from?: string; date_to?: string }
    stats:             { total: number; pending: number; preparing: number; ready: number }
    fulfillment_types: { value: string; label: string }[]
}>()

// ─── Vista ────────────────────────────────────────────────────────────────────

const STORAGE_KEY = 'restok:orders:view'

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
const slideoverUi       = computed(() => isMobile.value ? { content: 'rounded-t-2xl max-h-[90vh] flex flex-col overflow-hidden' } : {})
const filterOpen        = ref(false)
const filterSlideoverUi = computed(() => isMobile.value ? { content: 'rounded-t-2xl max-h-[90vh] flex flex-col overflow-hidden' } : { width: 'max-w-xs' })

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
const dateFrom          = ref(props.filters.date_from ?? '')
const dateTo            = ref(props.filters.date_to   ?? '')

const activeFiltersCount = computed(() =>
    [filterStatus.value, filterFulfillment.value].filter(v => v !== null).length
    + (dateFrom.value ? 1 : 0) + (dateTo.value ? 1 : 0)
)

const hasActiveFilters = computed(() => !!search.value || activeFiltersCount.value > 0)

function clearFilters() {
    search.value            = ''
    filterStatus.value      = null
    filterFulfillment.value = null
    dateFrom.value          = ''
    dateTo.value            = ''
    applyFilters()
}

let searchTimer: ReturnType<typeof setTimeout>

watch(search, () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(applyFilters, 350)
})

watch(filterStatus,      () => applyFilters())
watch(filterFulfillment, () => applyFilters())
watch(sortBy,    applyFilters)
watch(sortDir,   applyFilters)
watch(dateFrom,  applyFilters)
watch(dateTo,    applyFilters)

function applyFilters() {
    router.get(OrderController.index.url(), {
        search:           search.value || undefined,
        status:           filterStatus.value      ?? undefined,
        fulfillment_type: filterFulfillment.value ?? undefined,
        sort_by:          sortBy.value  !== 'created_at' ? sortBy.value  : undefined,
        sort_dir:         sortDir.value !== 'desc'       ? sortDir.value : undefined,
        date_from:        dateFrom.value || undefined,
        date_to:          dateTo.value   || undefined,
        page:             1,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

function goToPage(n: number) {
    router.get(OrderController.index.url(), {
        search:           search.value || undefined,
        status:           filterStatus.value      ?? undefined,
        fulfillment_type: filterFulfillment.value ?? undefined,
        sort_by:          sortBy.value  !== 'created_at' ? sortBy.value  : undefined,
        sort_dir:         sortDir.value !== 'desc'       ? sortDir.value : undefined,
        date_from:        dateFrom.value || undefined,
        date_to:          dateTo.value   || undefined,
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
const detailStep  = ref(0)

function openDetail(order: Order) {
    detailOrder.value = order
    detailStep.value  = 0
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
    router.patch(OrderController.updateStatus.url(order.id), { status }, {
        preserveScroll: true,
        onSuccess: () => toast.add({ title: 'Estado actualizado', color: 'success' }),
    })
}

const paymentStatusOptions = [
    { label: 'Pendiente de pago', value: 'pending' },
    { label: 'Pagado',            value: 'paid' },
]

const paymentMethodOptions = [
    { label: 'Efectivo',      value: 'cash' },
    { label: 'Transferencia', value: 'transfer' },
    { label: 'Depósito',      value: 'deposit' },
    { label: 'Al crédito',    value: 'credit' },
]

const paymentStatusColor: Record<string, string> = {
    pending: 'warning',
    paid:    'success',
}

function updatePayment(order: Order, paymentStatus: string, paymentMethod?: string | null) {
    router.patch(OrderController.updatePayment.url(order.id), {
        payment_status: paymentStatus,
        payment_method: paymentMethod ?? order.payment_method,
    }, {
        preserveScroll: true,
        onSuccess: () => toast.add({ title: 'Pago actualizado', color: 'success' }),
    })
}

const activateOpen    = ref(false)
const activatingOrder = ref<Order | null>(null)

function confirmActivate(order: Order) {
    activatingOrder.value = order
    activateOpen.value    = true
}

function reactivate() {
    if (! activatingOrder.value) { return }
    router.patch(OrderController.activate.url(activatingOrder.value.id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            activateOpen.value    = false
            activatingOrder.value = null
            toast.add({ title: 'Pedido reactivado exitosamente', color: 'success' })
        },
    })
}

// ─── Helpers ──────────────────────────────────────────────────────────────────

function formatDate(iso: string) {
    return new Date(iso).toLocaleString('es-GT', {
        day: '2-digit', month: '2-digit', year: 'numeric',
        hour: '2-digit', minute: '2-digit', hour12: true,
    })
}

function formatPrice(n: number) {
    return `Q ${n.toFixed(2)}`
}

// ─── Cupón ────────────────────────────────────────────────────────────────────

type VerifiedCoupon = { code: string; discount: number; discount_type: 'percentage' | 'amount' }

function couponDiscountAmount(subtotal: number, coupon: VerifiedCoupon): number {
    return coupon.discount_type === 'percentage'
        ? subtotal * coupon.discount / 100
        : Math.min(coupon.discount, subtotal)
}

function couponDiscountLabel(coupon: VerifiedCoupon): string {
    return coupon.discount_type === 'percentage'
        ? `${coupon.discount}%`
        : `Q${coupon.discount.toFixed(2)}`
}

const createCouponInput    = ref('')
const createCouponVerified = ref<VerifiedCoupon | null>(null)
const createCouponError    = ref('')
const isVerifyingCreate    = ref(false)
let   createCouponDebounce: ReturnType<typeof setTimeout> | undefined

const editOrderCoupon = ref<VerifiedCoupon | null>(null)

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
        const res  = await fetch(CouponController.check.url({ query: { code } }))
        const data = await res.json() as { valid: boolean; message?: string; code?: string; discount?: number; discount_type?: 'percentage' | 'amount' }
        if (data.valid) {
            setVerified({ code: data.code!, discount: data.discount!, discount_type: data.discount_type! })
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

function clearCreateCoupon() {
    clearTimeout(createCouponDebounce)
    createCouponInput.value    = ''
    createCouponVerified.value = null
    createCouponError.value    = ''
    isVerifyingCreate.value    = false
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
            const res  = await fetch(ProductController.search.url({ query: { q: searchQuery.value } }))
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

// ─── Búsqueda de combos (async) ──────────────────────────────────────────────

const bundleQuery   = ref('')
const bundleResults = ref<BundleOption[]>([])
const isBundleSearching = ref(false)
let   bundleDebounce: ReturnType<typeof setTimeout> | undefined

function scheduleBundleSearch(excludeIds: number[]) {
    clearTimeout(bundleDebounce)
    bundleResults.value = []
    if (bundleQuery.value.length < 4) { isBundleSearching.value = false; return }
    isBundleSearching.value = true
    bundleDebounce = setTimeout(async () => {
        try {
            const res  = await fetch(BundleController.search.url({ query: { q: bundleQuery.value } }))
            const data = await res.json() as BundleOption[]
            bundleResults.value = data.filter(b => !excludeIds.includes(b.id))
        } finally { isBundleSearching.value = false }
    }, 350)
}

function clearBundleSearch() {
    clearTimeout(bundleDebounce)
    bundleQuery.value   = ''
    bundleResults.value = []
    isBundleSearching.value = false
}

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

const orderStepItems = [
    { title: 'General', value: 0 },
    { title: 'Pago',    value: 1 },
]

const createOpen = ref(false)
const createStep = ref(0)
const addType    = ref<'product' | 'bundle'>('product')

const createForm = useForm({
    customer_id:      null as number | null,
    customer_name:    '',
    customer_phone:   '',
    customer_email:   '',
    fulfillment_type: 'dine_in',
    notes:            '',
    coupon_code:      null as string | null,
    payment_status:   'pending' as string,
    payment_method:   null as string | null,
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
            const res  = await fetch(CustomerController.search.url({ query: { q: customerSearchQuery.value } }))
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
    createForm.customer_name     = c.name
    createForm.customer_phone    = c.phone ?? ''
    createForm.customer_email    = c.email ?? ''
    clearCustomerSearch()
}

function clearCreateCustomer() {
    createSelectedCustomer.value = null
    createForm.customer_id       = null
    createForm.customer_name     = ''
    createForm.customer_phone    = ''
    createForm.customer_email    = ''
    clearCustomerSearch()
}

function selectEditCustomer(c: SimpleCustomer) {
    editSelectedCustomer.value = c
    editForm.customer_id       = c.id
    editForm.customer_name     = c.name
    editForm.customer_phone    = c.phone ?? ''
    editForm.customer_email    = c.email ?? ''
    clearCustomerSearch()
}

function clearEditCustomer() {
    editSelectedCustomer.value = null
    editForm.customer_id       = null
    editForm.customer_name     = ''
    editForm.customer_phone    = ''
    editForm.customer_email    = ''
    clearCustomerSearch()
}

const createTotal = computed(() =>
    createForm.items.reduce((sum, i) => sum + i.unit_price * i.quantity, 0)
)

const createStep0Valid = computed(() => !!createForm.customer_id && createForm.items.length > 0)

function openCreate() {
    createForm.reset()
    createForm.fulfillment_type  = props.fulfillment_types[0]?.value ?? 'pickup'
    createSelectedCustomer.value = null
    createStep.value             = 0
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

function addBundleItem(b: BundleOption) {
    if (createForm.items.some(i => i.type === 'bundle' && i.bundle_id === b.id)) return
    createForm.items.push({
        type: 'bundle', product_id: null, bundle_id: b.id,
        name: b.name, unit_price: b.sale_price ?? b.price, quantity: 1, thumbnail_url: b.thumbnail_url,
    })
    clearBundleSearch()
}

function removeItem(index: number) {
    createForm.items.splice(index, 1)
}

function create() {
    createForm
        .transform(data => ({
            customer_id:      data.customer_id,
            customer_name:    data.customer_name,
            customer_phone:   data.customer_phone || null,
            customer_email:   data.customer_email || null,
            fulfillment_type: data.fulfillment_type,
            notes:            data.notes || null,
            coupon_code:      createCouponVerified.value?.code ?? null,
            payment_status:   data.payment_status,
            payment_method:   data.payment_method || null,
            items: data.items.map(i => ({
                type:       i.type,
                product_id: i.product_id,
                bundle_id:  i.bundle_id,
                quantity:   i.quantity,
            })),
        }))
        .post(OrderController.store.url(), {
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
    router.delete(OrderController.destroy.url(deletingOrder.value.id), {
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
const editStep     = ref(0)
const editingOrder = ref<Order | null>(null)
const editAddType  = ref<'product' | 'bundle'>('product')

const editForm = useForm({
    customer_id:      null as number | null,
    customer_name:    '',
    customer_phone:   '',
    customer_email:   '',
    fulfillment_type: 'dine_in',
    notes:            '',
    payment_method:   null as string | null,
    items:            [] as FormItem[],
})

const editTotal = computed(() =>
    editForm.items.reduce((sum, i) => sum + i.unit_price * i.quantity, 0)
)

const editStep0Valid = computed(() => !!editForm.customer_id && editForm.items.length > 0)

function openEdit(order: Order) {
    editingOrder.value        = order
    editForm.customer_id      = order.customer?.id ?? null
    editForm.customer_name    = order.customer?.name ?? ''
    editForm.customer_phone   = order.customer?.phone ?? ''
    editForm.customer_email   = order.customer?.email ?? ''
    editForm.fulfillment_type = order.fulfillment_type
    editForm.notes            = order.notes ?? ''
    editForm.payment_method   = order.payment_method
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
        ? { id: order.customer.id, name: order.customer.name, phone: order.customer.phone, email: order.customer.email ?? null, bg_color: null }
        : null
    editOrderCoupon.value = (order.coupon_code && order.coupon_discount != null)
        ? { code: order.coupon_code, discount: order.coupon_discount!, discount_type: order.coupon_discount_type ?? 'percentage' }
        : null
    clearCustomerSearch()
    clearSearch()
    bundleQuery.value = ''
    editAddType.value = 'product'
    editStep.value    = 0
    editOpen.value    = true
}

function addProductItemToEdit(p: ProductOption) {
    editForm.items.push({
        type: 'product', product_id: p.id, bundle_id: null,
        name: p.name, unit_price: p.sale_price ?? p.price, quantity: 1, thumbnail_url: p.thumbnail_url,
    })
    clearSearch()
}

function addBundleItemToEdit(b: BundleOption) {
    if (editForm.items.some(i => i.type === 'bundle' && i.bundle_id === b.id)) return
    editForm.items.push({
        type: 'bundle', product_id: null, bundle_id: b.id,
        name: b.name, unit_price: b.sale_price ?? b.price, quantity: 1, thumbnail_url: b.thumbnail_url,
    })
    clearBundleSearch()
}

function removeEditItem(index: number) {
    editForm.items.splice(index, 1)
}

function update() {
    if (! editingOrder.value) { return }
    editForm
        .transform(data => ({
            customer_id:      data.customer_id,
            customer_name:    data.customer_name,
            customer_phone:   data.customer_phone || null,
            customer_email:   data.customer_email || null,
            fulfillment_type: data.fulfillment_type,
            notes:            data.notes || null,
            coupon_code:      editOrderCoupon.value?.code ?? null,
            payment_method:   data.payment_method || null,
            items: data.items.map(i => ({
                type:       i.type,
                product_id: i.product_id,
                bundle_id:  i.bundle_id,
                quantity:   i.quantity,
            })),
        }))
        .put(OrderController.update.url(editingOrder.value.id), {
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
const fulfillStep  = ref(0)

const fulfillForm = useForm({
    status:           '',
    fulfillment_type: '',
    notes:            '',
    payment_status:   '' as string,
    payment_method:   null as string | null,
})

function openFulfill(order: Order) {
    fulfillOrder.value           = order
    fulfillForm.status           = order.status
    fulfillForm.fulfillment_type = order.fulfillment_type
    fulfillForm.notes            = order.notes ?? ''
    fulfillForm.payment_status   = order.payment_status
    fulfillForm.payment_method   = order.payment_method
    fulfillStep.value            = 0
    fulfillOpen.value            = true
}

function fulfill() {
    if (!fulfillOrder.value) { return }
    fulfillForm
        .transform(data => ({
            status:           data.status,
            fulfillment_type: data.fulfillment_type,
            notes:            data.notes || null,
            payment_status:   data.payment_status || null,
            payment_method:   data.payment_method || null,
        }))
        .patch(OrderController.fulfill.url(fulfillOrder.value.id), {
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
                <div class="flex flex-1 min-h-0 flex-col">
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
                                <UFormField label="Tipo de entrega">
                                    <USelect
                                        v-model="filterFulfillment"
                                        :items="props.fulfillment_types"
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
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Estado pago</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Método pago</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Cupón</th>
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
                        <td class="px-4 py-3 font-mono text-base font-bold rk-text-strong">#{{ order.id }}</td>
                        <td class="px-4 py-3">
                            <p class="rk-text-strong">{{ order.customer?.name ?? '—' }}</p>
                            <p v-if="order.customer?.phone" class="text-xs rk-text-muted">{{ order.customer.phone }}</p>
                        </td>
                        <td class="px-4 py-3 rk-text-muted">{{ order.items.length }} item{{ order.items.length !== 1 ? 's' : '' }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium rk-text-strong">{{ formatPrice(order.total) }}</p>
                        </td>
                        <td class="px-4 py-3 rk-text-muted">
                            {{ order.fulfillment_label }}
                        </td>
                        <td class="px-4 py-3">
                            <USelect
                                v-if="(can('orders.update') || can('orders.fulfill')) && order.can_update_status"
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
                        <td class="px-4 py-3">
                            <USelect
                                v-if="(can('orders.update') || can('orders.fulfill')) && order.can_update_payment_status"
                                :model-value="order.payment_status"
                                :items="paymentStatusOptions"
                                size="sm"
                                class="w-44"
                                @update:model-value="(s: string) => updatePayment(order, s)"
                            />
                            <UBadge v-else :color="(paymentStatusColor[order.payment_status] as any)" variant="subtle" size="sm">
                                {{ order.payment_status_label }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 text-sm rk-text-muted">
                            {{ order.payment_method_label ?? '—' }}
                        </td>
                        <td class="px-4 py-3">
                            <UBadge
                                v-if="order.coupon_code"
                                :label="order.coupon_code"
                                icon="i-lucide-ticket-percent"
                                color="success"
                                variant="subtle"
                                size="sm"
                            />
                            <span v-else class="text-sm rk-text-muted">—</span>
                        </td>
                        <td class="px-4 py-3 text-xs rk-text-muted">{{ formatDate(order.created_at) }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton icon="i-lucide-eye" size="xs" color="neutral" variant="ghost" @click="openDetail(order)" />
                                <UButton v-if="can('orders.update') && !order.is_resolved" icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(order)" />
                                <UButton v-else-if="can('orders.fulfill') && order.can_update_status" icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openFulfill(order)" />
                                <UButton v-if="order.is_resolved && can('orders.activate')" icon="i-lucide-rotate-ccw" size="xs" color="warning" variant="ghost" @click="confirmActivate(order)" />
                                <UButton v-if="can('orders.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="confirmDelete(order)" />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="props.orders.data.length === 0">
                        <td colspan="11" class="px-4 py-8 text-center rk-text-muted">No se encontraron pedidos.</td>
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
                class="grid gap-4 pt-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4"
            >
                <div
                    v-for="order in props.orders.data"
                    :key="order.id"
                    class="group relative flex flex-col rounded-(--radius-default) rk-border-card"
                >
                    <!-- Número de pedido (flota sobre el borde superior, centrado) -->
                    <div class="absolute left-1/2 top-0 z-10 -translate-x-1/2 -translate-y-1/2">
                        <span class="rounded bg-zinc-900 px-5 py-1 font-mono text-base font-bold text-white shadow-sm dark:bg-zinc-100 dark:text-zinc-900">#{{ order.id }}</span>
                    </div>

                    <!-- Imagen del primer producto -->
                    <div class="relative h-50 overflow-hidden rounded-t-(--radius-default) bg-zinc-100 dark:bg-zinc-800">
                        <img
                            v-if="order.items[0]?.thumbnail_url"
                            :src="order.items[0].thumbnail_url"
                            :alt="order.items[0].name"
                            class="h-full w-full object-cover"
                        />
                        <div v-else class="flex h-full items-center justify-center">
                            <UIcon name="i-lucide-shopping-bag" class="text-4xl text-zinc-300 dark:text-zinc-600" />
                        </div>
                        <!-- Gradiente para legibilidad -->
                        <div class="absolute inset-0 bg-linear-to-t from-black/60 via-black/20 to-transparent dark:from-black/90 dark:via-black/40" />

                        <!-- Acciones (hover, arriba derecha) -->
                        <div class="absolute right-2 top-2 flex gap-1 opacity-0 transition-opacity group-hover:opacity-100">
                            <UButton icon="i-lucide-eye" size="xs" color="neutral" variant="solid" @click="openDetail(order)" />
                            <UButton v-if="can('orders.update') && !order.is_resolved" icon="i-lucide-pencil" size="xs" color="neutral" variant="solid" @click="openEdit(order)" />
                            <UButton v-else-if="can('orders.fulfill') && order.can_update_status" icon="i-lucide-pencil" size="xs" color="neutral" variant="solid" @click="openFulfill(order)" />
                            <UButton v-if="order.is_resolved && can('orders.activate')" icon="i-lucide-rotate-ccw" size="xs" color="warning" variant="solid" @click="confirmActivate(order)" />
                            <UButton v-if="can('orders.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="solid" @click="confirmDelete(order)" />
                        </div>

                        <!-- Cliente (abajo izquierda) + Precio (abajo derecha) -->
                        <div class="absolute bottom-0 left-0 right-0 flex items-end justify-between gap-2 p-3">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-base font-semibold leading-snug text-white">{{ order.customer?.name ?? '—' }}</p>
                                <p v-if="order.customer?.phone" class="truncate text-xs text-white/70">{{ order.customer.phone }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-base font-bold text-white">{{ formatPrice(order.total) }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Cuerpo -->
                    <div class="flex flex-1 flex-col px-4 pb-4 pt-3">
                        <!-- Estado del pedido + estado de pago -->
                        <div class="flex items-center justify-between gap-2">
                            <USelect
                                v-if="(can('orders.update') || can('orders.fulfill')) && order.can_update_status"
                                :model-value="order.status"
                                :items="statusOptions"
                                size="xs"
                                class="w-30"
                                @update:model-value="(status: string) => updateStatus(order, status)"
                            />
                            <UBadge
                                v-else
                                :color="(statusColor[order.status] as any)"
                                variant="subtle"
                                size="xs"
                                class="w-fit"
                            >{{ order.status_label }}</UBadge>

                            <USelect
                                v-if="(can('orders.update') || can('orders.fulfill')) && order.can_update_payment_status"
                                :model-value="order.payment_status"
                                :items="paymentStatusOptions"
                                size="xs"
                                class="w-fit"
                                @update:model-value="(s: string) => updatePayment(order, s)"
                            />
                            <UBadge
                                v-else
                                :color="(paymentStatusColor[order.payment_status] as any)"
                                variant="subtle"
                                size="xs"
                                class="w-fit"
                            >{{ order.payment_status_label }}</UBadge>
                        </div>

                        <!-- Separador -->
                        <div class="my-3">
                            <div class="border-t rk-border-muted" />
                        </div>

                        <!-- Items -->
                        <div class="space-y-1.5">
                            <div
                                v-for="item in order.items.slice(0, 3)"
                                :key="item.id"
                                class="flex items-center gap-2"
                            >
                                <div class="flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card border">
                                    <img v-if="item.thumbnail_url" :src="item.thumbnail_url" :alt="item.name" class="h-full w-full object-cover" />
                                    <UIcon v-else name="i-lucide-shopping-bag" class="h-3.5 w-3.5 rk-text-muted" />
                                </div>
                                <span class="min-w-0 flex-1 truncate text-xs rk-text-strong">{{ item.name }}</span>
                                <span class="shrink-0 text-xs rk-text-muted">×{{ item.quantity }}</span>
                            </div>
                            <p v-if="order.items.length > 3" class="pl-8 text-xs rk-text-muted">
                                +{{ order.items.length - 3 }} más
                            </p>
                        </div>

                        <!-- Separador -->
                        <div class="my-3">
                            <div class="border-t rk-border-muted" />
                        </div>

                        <!-- Detalles -->
                        <div class="space-y-2 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="rk-text-muted">Entrega</span>
                                <span class="truncate text-right rk-text-strong">{{ order.fulfillment_label }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="rk-text-muted">Método de pago</span>
                                <span class="rk-text-strong">{{ order.payment_method_label ?? '—' }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="rk-text-muted">Cupón</span>
                                <UBadge v-if="order.coupon_code" :label="order.coupon_code" icon="i-lucide-ticket-percent" color="success" variant="subtle" size="xs" />
                                <span v-else class="rk-text-strong">—</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="rk-text-muted">Fecha</span>
                                <span class="rk-text-strong">{{ formatDate(order.created_at) }}</span>
                            </div>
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
                <div v-if="detailOrder" class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <div>
                            <h2 class="text-base font-semibold rk-text-strong">Pedido #{{ detailOrder.id }}</h2>
                            <p class="mt-0.5 text-xs rk-text-muted">{{ formatDate(detailOrder.created_at) }}</p>
                        </div>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="detailOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5">
                        <UStepper v-model="detailStep" :items="orderStepItems" color="neutral" :linear="false" size="xs" class="mb-6 w-full" />

                        <Transition name="fade" mode="out-in">

                        <!-- Step 0: General -->
                        <div v-if="detailStep === 0" key="detail-step-0" class="space-y-5">

                            <!-- Cliente -->
                            <div>
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wider rk-text-muted">Cliente</p>
                                <div v-if="detailOrder.customer" class="flex items-center gap-2 rounded border px-3 py-2 rk-border-card">
                                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold text-white"
                                        :style="getCustomerAvatarStyle({ ...detailOrder.customer, bg_color: null })">
                                        {{ getInitials(detailOrder.customer.name) }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm rk-text-strong">{{ detailOrder.customer.name }}</p>
                                        <p class="text-xs rk-text-muted">{{ detailOrder.customer.phone }}</p>
                                    </div>
                                </div>
                                <div v-if="detailOrder.customer" class="mt-3 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Nombre</span>
                                        <span class="text-sm rk-text-strong">{{ detailOrder.customer.name }}</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Teléfono</span>
                                        <span class="text-sm rk-text-strong">{{ detailOrder.customer.phone }}</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Correo</span>
                                        <span class="text-sm rk-text-strong">{{ detailOrder.customer.email ?? '—' }}</span>
                                    </div>
                                </div>
                                <p v-else class="text-sm rk-text-muted">Sin cliente registrado</p>
                            </div>

                            <!-- Items -->
                            <div>
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wider rk-text-muted">Items</p>
                                <div class="space-y-1.5">
                                    <div
                                        v-for="item in detailOrder.items"
                                        :key="item.id"
                                        class="flex items-center gap-2 rounded px-3 py-2 rk-border-card"
                                    >
                                        <div class="flex h-7 w-7 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card">
                                            <img v-if="item.thumbnail_url" :src="item.thumbnail_url" class="h-full w-full object-cover" />
                                            <UIcon v-else :name="item.type === 'bundle' ? 'i-lucide-boxes' : 'i-lucide-package'" class="h-3 w-3 rk-text-muted" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm rk-text-strong">{{ item.name }}</p>
                                            <p class="text-xs rk-text-muted">
                                                {{ formatPrice(item.unit_price) }} c/u
                                                <span class="ml-1.5 font-semibold rk-text-strong">{{ formatPrice(item.subtotal) }}</span>
                                            </p>
                                            <div v-if="item.lines && item.lines.length > 0" class="mt-0.5 space-y-0.5">
                                                <p v-for="line in item.lines" :key="line.id" class="text-xs rk-text-muted">
                                                    {{ line.product_name }} × {{ line.quantity }}
                                                </p>
                                            </div>
                                        </div>
                                        <span class="shrink-0 text-sm font-semibold rk-text-muted">{{ item.quantity }}x</span>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- Step 1: Pago y entrega -->
                        <div v-else key="detail-step-1" class="space-y-5">

                            <!-- Entrega, estado y pago -->
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Tipo de entrega</span>
                                    <span class="text-sm rk-text-strong">{{ detailOrder.fulfillment_label }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Método de pago</span>
                                    <span class="text-sm rk-text-strong">{{ detailOrder.payment_method_label ?? '—' }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Estado</span>
                                    <UBadge :label="detailOrder.status_label" size="sm" variant="soft"
                                        :color="(statusColor[detailOrder.status] as any) ?? 'neutral'" />
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Pago</span>
                                    <UBadge :label="detailOrder.payment_status_label" size="sm" variant="soft"
                                        :color="(paymentStatusColor[detailOrder.payment_status] as any)" />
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

                            <!-- Cupón -->
                            <div v-if="detailOrder.coupon_code" class="flex items-center gap-2 rounded border border-green-300 bg-green-50 px-3 py-2 dark:border-green-700 dark:bg-green-950/40">
                                <UIcon name="i-lucide-ticket-percent" class="h-4 w-4 shrink-0 text-green-600 dark:text-green-400" />
                                <div class="min-w-0 flex-1">
                                    <p class="font-mono text-sm font-semibold tracking-widest rk-text-strong">{{ detailOrder.coupon_code }}</p>
                                    <p class="text-xs text-green-600 dark:text-green-400">
                                        {{ detailOrder.coupon_discount_type === 'amount' ? `Q${detailOrder.coupon_discount?.toFixed(2)}` : `${detailOrder.coupon_discount}%` }} de descuento aplicado
                                    </p>
                                </div>
                            </div>

                            <!-- Resumen de total -->
                            <div class="space-y-1 rounded border px-4 py-3 rk-border-card">
                                <div v-if="detailOrder.coupon_code" class="flex items-center justify-between text-sm rk-text-muted">
                                    <span>Subtotal</span>
                                    <span>{{ formatPrice(detailOrder.total + detailOrder.discount_amount) }}</span>
                                </div>
                                <div v-if="detailOrder.coupon_code" class="flex items-center justify-between text-sm text-green-600 dark:text-green-400">
                                    <span class="flex items-center gap-1">
                                        <UIcon name="i-lucide-ticket-percent" class="h-3.5 w-3.5" />
                                        Cupón {{ detailOrder.coupon_code }} ({{ detailOrder.coupon_discount_type === 'amount' ? `Q${detailOrder.coupon_discount?.toFixed(2)}` : `${detailOrder.coupon_discount}%` }})
                                    </span>
                                    <span>-{{ formatPrice(detailOrder.discount_amount) }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-semibold rk-text-strong">Total</span>
                                    <span class="text-base font-bold rk-text-strong">{{ formatPrice(detailOrder.total) }}</span>
                                </div>
                            </div>

                        </div>

                        </Transition>
                    </div>

                    <div class="flex justify-between gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton v-if="detailStep === 0" variant="ghost" color="neutral" @click="detailOpen = false">Cerrar</UButton>
                        <UButton v-else icon="i-lucide-arrow-left" color="neutral" variant="outline" @click="detailStep = 0">Regresar</UButton>

                        <UButton v-if="detailStep === 0" icon="i-lucide-arrow-right" trailing color="neutral" variant="solid" @click="detailStep = 1">Continuar</UButton>
                        <UButton v-else color="neutral" variant="solid" @click="detailOpen = false">Cerrar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Crear ──────────────────────────────────────────── -->
        <USlideover v-model:open="createOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo pedido</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5">
                        <UStepper v-model="createStep" :items="orderStepItems" color="neutral" :linear="false" size="xs" class="mb-6 w-full" />

                        <Transition name="fade" mode="out-in">

                        <!-- Step 0: General -->
                        <div v-if="createStep === 0" key="create-step-0" class="space-y-4">

                            <UFormField label="Cliente" :error="createForm.errors.customer_id">
                                <div v-if="createSelectedCustomer" class="flex items-center gap-2 rounded border px-3 py-2 rk-border-card">
                                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold text-white" :style="getCustomerAvatarStyle(createSelectedCustomer)">
                                        {{ getInitials(createSelectedCustomer.name) }}
                                    </div>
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
                                                <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold text-white" :style="getCustomerAvatarStyle(c)">
                                                    {{ getInitials(c.name) }}
                                                </div>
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

                            <template v-if="createSelectedCustomer">
                                <UFormField label="Nombre" :error="createForm.errors.customer_name">
                                    <UInput v-model="createForm.customer_name" placeholder="Nombre del cliente" class="w-full" />
                                </UFormField>
                                <UFormField label="Teléfono" :error="createForm.errors.customer_phone">
                                    <PhoneInput v-model="createForm.customer_phone" />
                                </UFormField>
                                <UFormField label="Correo" :error="createForm.errors.customer_email">
                                    <UInput v-model="createForm.customer_email" placeholder="Correo electrónico" class="w-full" />
                                </UFormField>
                            </template>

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
                                            placeholder="Buscar combo (mín. 4 caracteres)..."
                                            icon="i-lucide-search"
                                            class="w-full"
                                            @update:model-value="scheduleBundleSearch(createForm.items.filter(i => i.type === 'bundle').map(i => i.bundle_id!))"
                                        />
                                        <div v-if="bundleQuery.length >= 4" class="mt-1 max-h-48 overflow-hidden overflow-y-auto rounded border rk-border-card">
                                            <div v-if="isBundleSearching" class="px-3 py-2 text-center text-sm rk-text-muted">Buscando...</div>
                                            <template v-else-if="bundleResults.length > 0">
                                                <button
                                                    v-for="b in bundleResults"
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
                                                    <span class="shrink-0 text-xs rk-text-muted">{{ formatPrice(b.sale_price ?? b.price) }}</span>
                                                    <UIcon name="i-lucide-plus" class="h-3 w-3 shrink-0 rk-text-muted" />
                                                </button>
                                            </template>
                                            <div v-else class="px-3 py-2 text-center text-sm rk-text-muted">Sin resultados</div>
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
                                                <p class="text-xs rk-text-muted">
                                                    {{ formatPrice(item.unit_price) }} c/u
                                                    <span class="ml-1.5 font-semibold rk-text-strong">{{ formatPrice(item.unit_price * item.quantity) }}</span>
                                                </p>
                                            </div>
                                            <UInput v-model.number="item.quantity" type="number" min="1" max="99" class="w-20" />
                                            <UButton icon="i-lucide-x" size="xs" color="error" variant="ghost" @click="removeItem(i)" />
                                        </div>
                                    </div>

                                    <div v-if="createForm.items.length > 0" class="space-y-1 border-t pt-3 rk-border-muted">
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm font-semibold rk-text-strong">Total</span>
                                            <span class="text-base font-bold rk-text-strong">{{ formatPrice(createTotal) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </UFormField>
                        </div>

                        <!-- Step 1: Pago -->
                        <div v-else key="create-step-1" class="space-y-4">
                            <UFormField label="Tipo de entrega" :error="createForm.errors.fulfillment_type">
                                <USelect v-model="createForm.fulfillment_type" :items="props.fulfillment_types" class="w-full" />
                            </UFormField>

                            <UFormField label="Método de pago" :error="createForm.errors.payment_method">
                                <USelect v-model="createForm.payment_method" :items="paymentMethodOptions" placeholder="Sin definir" class="w-full" />
                            </UFormField>

                            <UFormField label="Estado de pago" :error="createForm.errors.payment_status">
                                <USelect v-model="createForm.payment_status" :items="paymentStatusOptions" class="w-full" />
                            </UFormField>

                            <UFormField label="Notas" :error="createForm.errors.notes">
                                <UTextarea v-model="createForm.notes" placeholder="Instrucciones especiales..." :rows="3" class="w-full" />
                            </UFormField>

                            <UFormField label="Cupón de descuento" :error="createCouponError || createForm.errors.coupon_code">
                                <div v-if="createCouponVerified" class="flex items-center gap-2 rounded border px-3 py-2 rk-border-card">
                                    <UIcon name="i-lucide-ticket-percent" class="h-4 w-4 shrink-0 text-green-600 dark:text-green-400" />
                                    <div class="min-w-0 flex-1">
                                        <p class="font-mono text-sm font-semibold tracking-widest rk-text-strong">{{ createCouponVerified.code }}</p>
                                        <p class="text-xs text-green-600 dark:text-green-400">{{ couponDiscountLabel(createCouponVerified) }} de descuento aplicado</p>
                                    </div>
                                    <UButton icon="i-lucide-x" size="xs" color="neutral" variant="ghost" @click="clearCreateCoupon" />
                                </div>
                                <div v-else>
                                    <UInput v-model="createCouponInput" class="w-full font-mono uppercase" maxlength="10" placeholder="Ej. VERANO24" />
                                    <p v-if="isVerifyingCreate" class="mt-1 text-xs rk-text-muted">Verificando cupón...</p>
                                </div>
                            </UFormField>

                            <div v-if="createForm.items.length > 0" class="space-y-1 rounded border px-4 py-3 rk-border-card">
                                <div v-if="createCouponVerified" class="flex items-center justify-between text-sm rk-text-muted">
                                    <span>Subtotal</span>
                                    <span>{{ formatPrice(createTotal) }}</span>
                                </div>
                                <div v-if="createCouponVerified" class="flex items-center justify-between text-sm text-green-600 dark:text-green-400">
                                    <span class="flex items-center gap-1">
                                        <UIcon name="i-lucide-ticket-percent" class="h-3.5 w-3.5" />
                                        Cupón {{ createCouponVerified.code }} ({{ couponDiscountLabel(createCouponVerified) }})
                                    </span>
                                    <span>-{{ formatPrice(couponDiscountAmount(createTotal, createCouponVerified)) }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-semibold rk-text-strong">Total</span>
                                    <span class="text-base font-bold rk-text-strong">
                                        {{ formatPrice(createCouponVerified ? createTotal - couponDiscountAmount(createTotal, createCouponVerified) : createTotal) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        </Transition>
                    </div>

                    <div class="flex justify-between gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton v-if="createStep === 0" variant="ghost" color="neutral" @click="createOpen = false">Cancelar</UButton>
                        <UButton v-else icon="i-lucide-arrow-left" color="neutral" variant="outline" @click="createStep = 0">Regresar</UButton>

                        <UButton v-if="createStep === 0" icon="i-lucide-arrow-right" trailing color="neutral" variant="solid" :disabled="!createStep0Valid" @click="createStep = 1">Continuar</UButton>
                        <UButton v-else color="neutral" variant="solid" :loading="createForm.processing" @click="create">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Editar ────────────────────────────────────────── -->
        <USlideover v-model:open="editOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar Pedido #{{ editingOrder?.id }}</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5">
                        <UStepper v-model="editStep" :items="orderStepItems" color="neutral" :linear="false" size="xs" class="mb-6 w-full" />

                        <Transition name="fade" mode="out-in">

                        <!-- Step 0: General -->
                        <div v-if="editStep === 0" key="edit-step-0" class="space-y-4">

                            <UFormField label="Cliente" :error="editForm.errors.customer_id">
                                <div v-if="editSelectedCustomer" class="flex items-center gap-2 rounded border px-3 py-2 rk-border-card">
                                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold text-white" :style="getCustomerAvatarStyle(editSelectedCustomer)">
                                        {{ getInitials(editSelectedCustomer.name) }}
                                    </div>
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
                                                <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold text-white" :style="getCustomerAvatarStyle(c)">
                                                    {{ getInitials(c.name) }}
                                                </div>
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

                            <template v-if="editSelectedCustomer">
                                <UFormField label="Nombre" :error="editForm.errors.customer_name">
                                    <UInput v-model="editForm.customer_name" placeholder="Nombre del cliente" class="w-full" />
                                </UFormField>
                                <UFormField label="Teléfono" :error="editForm.errors.customer_phone">
                                    <PhoneInput v-model="editForm.customer_phone" />
                                </UFormField>
                                <UFormField label="Correo" :error="editForm.errors.customer_email">
                                    <UInput v-model="editForm.customer_email" placeholder="Correo electrónico" class="w-full" />
                                </UFormField>
                            </template>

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
                                            placeholder="Buscar combo (mín. 4 caracteres)..."
                                            icon="i-lucide-search"
                                            class="w-full"
                                            @update:model-value="scheduleBundleSearch(editForm.items.filter(i => i.type === 'bundle').map(i => i.bundle_id!))"
                                        />
                                        <div v-if="bundleQuery.length >= 4" class="mt-1 max-h-48 overflow-hidden overflow-y-auto rounded border rk-border-card">
                                            <div v-if="isBundleSearching" class="px-3 py-2 text-center text-sm rk-text-muted">Buscando...</div>
                                            <template v-else-if="bundleResults.length > 0">
                                                <button
                                                    v-for="b in bundleResults"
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
                                                    <span class="shrink-0 text-xs rk-text-muted">{{ formatPrice(b.sale_price ?? b.price) }}</span>
                                                    <UIcon name="i-lucide-plus" class="h-3 w-3 shrink-0 rk-text-muted" />
                                                </button>
                                            </template>
                                            <div v-else class="px-3 py-2 text-center text-sm rk-text-muted">Sin resultados</div>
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
                                                <p class="text-xs rk-text-muted">
                                                    {{ formatPrice(item.unit_price) }} c/u
                                                    <span class="ml-1.5 font-semibold rk-text-strong">{{ formatPrice(item.unit_price * item.quantity) }}</span>
                                                </p>
                                            </div>
                                            <UInput v-model.number="item.quantity" type="number" min="1" max="99" class="w-20" />
                                            <UButton icon="i-lucide-x" size="xs" color="error" variant="ghost" @click="removeEditItem(i)" />
                                        </div>
                                    </div>

                                    <div v-if="editForm.items.length > 0" class="space-y-1 border-t pt-3 rk-border-muted">
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm font-semibold rk-text-strong">Total</span>
                                            <span class="text-base font-bold rk-text-strong">{{ formatPrice(editTotal) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </UFormField>
                        </div>

                        <!-- Step 1: Pago -->
                        <div v-else key="edit-step-1" class="space-y-4">
                            <UFormField label="Tipo de entrega" :error="editForm.errors.fulfillment_type">
                                <USelect v-model="editForm.fulfillment_type" :items="props.fulfillment_types" class="w-full" />
                            </UFormField>

                            <UFormField v-if="editingOrder?.can_update_payment_method" label="Método de pago" :error="editForm.errors.payment_method">
                                <USelect
                                    v-model="editForm.payment_method"
                                    :items="paymentMethodOptions"
                                    placeholder="Sin definir"
                                    class="w-full"
                                />
                            </UFormField>
                            <div v-else class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Método de pago</span>
                                <span class="text-sm rk-text-strong">{{ editingOrder?.payment_method_label ?? '—' }}</span>
                            </div>

                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Estado del pedido</span>
                                <UBadge
                                    :label="editingOrder?.status_label"
                                    :color="(statusColor[editingOrder?.status ?? ''] as any) ?? 'neutral'"
                                    variant="soft"
                                    size="sm"
                                />
                            </div>

                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Estado de pago</span>
                                <UBadge
                                    :label="editingOrder?.payment_status_label"
                                    :color="(paymentStatusColor[editingOrder?.payment_status ?? 'pending'] as any)"
                                    variant="soft"
                                    size="sm"
                                />
                            </div>

                            <UFormField label="Notas" :error="editForm.errors.notes">
                                <UTextarea v-model="editForm.notes" placeholder="Instrucciones especiales..." :rows="3" class="w-full" />
                            </UFormField>

                            <UFormField label="Cupón de descuento">
                                <div v-if="editOrderCoupon" class="flex items-center gap-2 rounded border px-3 py-2 rk-border-card">
                                    <UIcon name="i-lucide-ticket-percent" class="h-4 w-4 shrink-0 text-green-600 dark:text-green-400" />
                                    <div class="min-w-0 flex-1">
                                        <p class="font-mono text-sm font-semibold tracking-widest rk-text-strong">{{ editOrderCoupon.code }}</p>
                                        <p class="text-xs text-green-600 dark:text-green-400">{{ couponDiscountLabel(editOrderCoupon) }} de descuento aplicado</p>
                                    </div>
                                </div>
                                <p v-else class="text-sm rk-text-muted">Sin cupón aplicado</p>
                            </UFormField>

                            <div v-if="editForm.items.length > 0" class="space-y-1 rounded border px-4 py-3 rk-border-card">
                                <div v-if="editOrderCoupon" class="flex items-center justify-between text-sm rk-text-muted">
                                    <span>Subtotal</span>
                                    <span>{{ formatPrice(editTotal) }}</span>
                                </div>
                                <div v-if="editOrderCoupon" class="flex items-center justify-between text-sm text-green-600 dark:text-green-400">
                                    <span class="flex items-center gap-1">
                                        <UIcon name="i-lucide-ticket-percent" class="h-3.5 w-3.5" />
                                        Cupón {{ editOrderCoupon.code }} ({{ couponDiscountLabel(editOrderCoupon) }})
                                    </span>
                                    <span>-{{ formatPrice(couponDiscountAmount(editTotal, editOrderCoupon)) }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-semibold rk-text-strong">Total</span>
                                    <span class="text-base font-bold rk-text-strong">
                                        {{ formatPrice(editOrderCoupon ? editTotal - couponDiscountAmount(editTotal, editOrderCoupon) : editTotal) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        </Transition>
                    </div>

                    <div class="flex justify-between gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton v-if="editStep === 0" variant="ghost" color="neutral" @click="editOpen = false">Cancelar</UButton>
                        <UButton v-else icon="i-lucide-arrow-left" color="neutral" variant="outline" @click="editStep = 0">Regresar</UButton>

                        <UButton v-if="editStep === 0" icon="i-lucide-arrow-right" trailing color="neutral" variant="solid" :disabled="!editStep0Valid" @click="editStep = 1">Continuar</UButton>
                        <UButton v-else color="neutral" variant="solid" :loading="editForm.processing" @click="update">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Fulfill ───────────────────────────────────────── -->
        <USlideover v-model:open="fulfillOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div v-if="fulfillOrder" class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <div>
                            <h2 class="text-base font-semibold rk-text-strong">Gestionar Pedido #{{ fulfillOrder.id }}</h2>
                            <p class="mt-0.5 text-xs rk-text-muted">{{ formatDate(fulfillOrder.created_at) }}</p>
                        </div>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="fulfillOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5">
                        <UStepper v-model="fulfillStep" :items="orderStepItems" color="neutral" :linear="false" size="xs" class="mb-6 w-full" />

                        <Transition name="fade" mode="out-in">

                        <!-- Step 0: General (solo lectura) -->
                        <div v-if="fulfillStep === 0" key="fulfill-step-0" class="space-y-5">

                            <!-- Cliente -->
                            <div>
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wider rk-text-muted">Cliente</p>
                                <div v-if="fulfillOrder.customer" class="flex items-center gap-2 rounded border px-3 py-2 rk-border-card">
                                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold text-white"
                                        :style="getCustomerAvatarStyle({ ...fulfillOrder.customer, bg_color: null })">
                                        {{ getInitials(fulfillOrder.customer.name) }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm rk-text-strong">{{ fulfillOrder.customer.name }}</p>
                                        <p class="text-xs rk-text-muted">{{ fulfillOrder.customer.phone }}</p>
                                    </div>
                                </div>
                                <div v-if="fulfillOrder.customer" class="mt-3 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Nombre</span>
                                        <span class="text-sm rk-text-strong">{{ fulfillOrder.customer.name }}</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Teléfono</span>
                                        <span class="text-sm rk-text-strong">{{ fulfillOrder.customer.phone }}</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Correo</span>
                                        <span class="text-sm rk-text-strong">{{ fulfillOrder.customer.email ?? '—' }}</span>
                                    </div>
                                </div>
                                <p v-else class="text-sm rk-text-muted">Sin cliente registrado</p>
                            </div>

                            <!-- Items -->
                            <div>
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wider rk-text-muted">Items</p>
                                <div class="space-y-1.5">
                                    <div
                                        v-for="item in fulfillOrder.items"
                                        :key="item.id"
                                        class="flex items-center gap-2 rounded px-3 py-2 rk-border-card"
                                    >
                                        <div class="flex h-7 w-7 shrink-0 items-center justify-center overflow-hidden rounded rk-border-card">
                                            <img v-if="item.thumbnail_url" :src="item.thumbnail_url" class="h-full w-full object-cover" />
                                            <UIcon v-else :name="item.type === 'bundle' ? 'i-lucide-boxes' : 'i-lucide-package'" class="h-3 w-3 rk-text-muted" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm rk-text-strong">{{ item.name }}</p>
                                            <p class="text-xs rk-text-muted">
                                                {{ formatPrice(item.unit_price) }} c/u
                                                <span class="ml-1.5 font-semibold rk-text-strong">{{ formatPrice(item.subtotal) }}</span>
                                            </p>
                                            <div v-if="item.lines && item.lines.length > 0" class="mt-0.5 space-y-0.5">
                                                <p v-for="line in item.lines" :key="line.id" class="text-xs rk-text-muted">
                                                    {{ line.product_name }} × {{ line.quantity }}
                                                </p>
                                            </div>
                                        </div>
                                        <span class="shrink-0 text-sm font-semibold rk-text-muted">{{ item.quantity }}x</span>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- Step 1: Gestión (editable) -->
                        <div v-else key="fulfill-step-1" class="space-y-4">

                            <UFormField label="Tipo de entrega" :error="fulfillForm.errors.fulfillment_type">
                                <USelect v-model="fulfillForm.fulfillment_type" :items="props.fulfillment_types" class="w-full" />
                            </UFormField>

                            <UFormField v-if="fulfillOrder.can_update_payment_method" label="Método de pago" :error="fulfillForm.errors.payment_method">
                                <USelect v-model="fulfillForm.payment_method" :items="paymentMethodOptions" placeholder="Sin definir" class="w-full" />
                            </UFormField>
                            <div v-else class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Método de pago</span>
                                <span class="text-sm rk-text-strong">{{ fulfillOrder.payment_method_label ?? '—' }}</span>
                            </div>

                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Estado del pedido</span>
                                <UBadge
                                    :label="fulfillOrder.status_label"
                                    :color="(statusColor[fulfillOrder.status] as any) ?? 'neutral'"
                                    variant="soft"
                                    size="sm"
                                />
                            </div>

                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Estado de pago</span>
                                <UBadge
                                    :label="fulfillOrder.payment_status_label"
                                    :color="(paymentStatusColor[fulfillOrder.payment_status] as any)"
                                    variant="soft"
                                    size="sm"
                                />
                            </div>

                            <UFormField label="Notas" :error="fulfillForm.errors.notes">
                                <UTextarea v-model="fulfillForm.notes" placeholder="Instrucciones especiales..." :rows="3" class="w-full" />
                            </UFormField>

                            <!-- Resumen de total -->
                            <div class="space-y-1 rounded border px-4 py-3 rk-border-card">
                                <div v-if="fulfillOrder.coupon_code" class="flex items-center justify-between text-sm rk-text-muted">
                                    <span>Subtotal</span>
                                    <span>{{ formatPrice(fulfillOrder.total + fulfillOrder.discount_amount) }}</span>
                                </div>
                                <div v-if="fulfillOrder.coupon_code" class="flex items-center justify-between text-sm text-green-600 dark:text-green-400">
                                    <span class="flex items-center gap-1">
                                        <UIcon name="i-lucide-ticket-percent" class="h-3.5 w-3.5" />
                                        Cupón {{ fulfillOrder.coupon_code }} ({{ fulfillOrder.coupon_discount_type === 'amount' ? `Q${fulfillOrder.coupon_discount?.toFixed(2)}` : `${fulfillOrder.coupon_discount}%` }})
                                    </span>
                                    <span>-{{ formatPrice(fulfillOrder.discount_amount) }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-semibold rk-text-strong">Total</span>
                                    <span class="text-base font-bold rk-text-strong">{{ formatPrice(fulfillOrder.total) }}</span>
                                </div>
                            </div>

                        </div>

                        </Transition>
                    </div>

                    <div class="flex justify-between gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton v-if="fulfillStep === 0" variant="ghost" color="neutral" @click="fulfillOpen = false">Cancelar</UButton>
                        <UButton v-else icon="i-lucide-arrow-left" color="neutral" variant="outline" @click="fulfillStep = 0">Regresar</UButton>

                        <UButton v-if="fulfillStep === 0" icon="i-lucide-arrow-right" trailing color="neutral" variant="solid" @click="fulfillStep = 1">Continuar</UButton>
                        <UButton v-else color="neutral" variant="solid" :loading="fulfillForm.processing" @click="fulfill">Guardar</UButton>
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

        <!-- ── Modal: Reactivar ──────────────────────────────────────────── -->
        <UModal v-model:open="activateOpen" title="Reactivar pedido">
            <template #body>
                <p class="text-sm rk-text-muted">
                    ¿Estás seguro de que deseas reactivar el
                    <span class="font-medium rk-text-strong">pedido #{{ activatingOrder?.id }}</span>?
                    El pedido volverá al estado Pendiente.
                </p>
            </template>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <UButton color="neutral" variant="ghost" @click="activateOpen = false">Cancelar</UButton>
                    <UButton v-if="can('orders.activate')" color="warning" variant="solid" @click="reactivate">Reactivar</UButton>
                </div>
            </template>
        </UModal>

    </div>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.15s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
