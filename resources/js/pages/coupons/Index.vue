<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import { useBreakpoints, breakpointsTailwind } from '@vueuse/core'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import type { Coupon } from '@/types'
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
    coupons: { data: Coupon[]; meta: PaginationMeta }
    filters: { search?: string; status?: string; sort_by?: string; sort_dir?: string }
    stats:   { total: number; available: number; used: number }
}>()

// ─── Stats ────────────────────────────────────────────────────────────────────

const stats = computed(() => [
    { label: 'Total',       value: props.stats.total },
    { label: 'Disponibles', value: props.stats.available },
    { label: 'Usados',      value: props.stats.used },
])

// ─── Responsive ───────────────────────────────────────────────────────────────

const breakpoints       = useBreakpoints(breakpointsTailwind)
const isMobile          = breakpoints.smaller('lg')
const slideoverSide     = computed(() => isMobile.value ? 'bottom' as const : 'right' as const)
const slideoverUi       = computed(() => isMobile.value ? { content: 'rounded-t-2xl' } : {})
const filterSlideoverUi = computed(() => isMobile.value ? { content: 'rounded-t-2xl' } : { width: 'max-w-xs' })

// ─── Vista ────────────────────────────────────────────────────────────────────

const STORAGE_KEY = 'restok:coupons:view'
const view = ref<'table' | 'cards'>(
    (localStorage.getItem(STORAGE_KEY) as 'table' | 'cards') ?? 'table'
)
function setView(v: 'table' | 'cards') {
    view.value = v
    localStorage.setItem(STORAGE_KEY, v)
}

// ─── Filtros server-side ─────────────────────────────────────────────────────

const filterOpen   = ref(false)
const search       = ref(props.filters.search  ?? '')
const statusFilter = ref<string | null>(props.filters.status   ?? null)
const sortBy       = ref(props.filters.sort_by  ?? 'created_at')
const sortDir      = ref(props.filters.sort_dir ?? 'desc')

const statusOptions = [
    { label: 'Disponible', value: 'available' },
    { label: 'Usado',      value: 'used' },
]

const sortByItems = [
    { label: 'Fecha de creación', value: 'created_at' },
    { label: 'Código',            value: 'code' },
    { label: 'Descuento',         value: 'discount' },
]

const sortDirItems = [
    { label: 'Ascendente',  value: 'asc' },
    { label: 'Descendente', value: 'desc' },
]

const activeFiltersCount = computed(() => [
    statusFilter.value !== null,
].filter(Boolean).length)

const hasActiveFilters = computed(() => !!search.value || activeFiltersCount.value > 0)

function clearFilters() {
    search.value       = ''
    statusFilter.value = null
    applyFilters()
}

let searchTimer: ReturnType<typeof setTimeout>

watch(search, () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(applyFilters, 350)
})

watch(statusFilter, applyFilters)
watch(sortBy,       applyFilters)
watch(sortDir,      applyFilters)

function applyFilters() {
    router.get('/cupones', {
        search:   search.value || undefined,
        status:   statusFilter.value ?? undefined,
        sort_by:  sortBy.value !== 'created_at' ? sortBy.value  : undefined,
        sort_dir: sortDir.value !== 'desc'       ? sortDir.value : undefined,
        page:     1,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

function goToPage(n: number) {
    router.get('/cupones', {
        search:   search.value || undefined,
        status:   statusFilter.value ?? undefined,
        sort_by:  sortBy.value !== 'created_at' ? sortBy.value  : undefined,
        sort_dir: sortDir.value !== 'desc'       ? sortDir.value : undefined,
        page:     n,
    }, { preserveState: true, preserveScroll: false })
}

// ─── Utils ────────────────────────────────────────────────────────────────────

function formatDate(iso: string | null): string {
    if (!iso) return '—'
    return new Date(iso).toLocaleDateString('es-GT', {
        day: '2-digit', month: 'short', year: 'numeric',
    })
}

function generateCode(): string {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'
    return Array.from({ length: 6 }, () => chars[Math.floor(Math.random() * chars.length)]).join('')
}

// ─── Crear ────────────────────────────────────────────────────────────────────

const createOpen = ref(false)
const createForm = useForm({ code: '', discount: '' as unknown as number })

const createValid = computed(() => !!createForm.code && !!createForm.discount)

function openCreate() {
    createForm.reset()
    createForm.code = generateCode()
    createOpen.value = true
}

function create() {
    createForm.post('/cupones', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false
            createForm.reset()
            toast.add({ title: 'Cupón creado exitosamente', color: 'success' })
        },
        onError: () => {
            toast.add({ title: 'No se pudo crear el cupón', description: 'Revisa la información ingresada e intenta de nuevo.', color: 'error' })
        },
    })
}

// ─── Editar ───────────────────────────────────────────────────────────────────

const editOpen     = ref(false)
const editingCoupon = ref<Coupon | null>(null)
const editForm     = useForm({ code: '', discount: '' as unknown as number })

const editValid = computed(() => !!editForm.code && !!editForm.discount)

function openEdit(coupon: Coupon) {
    editingCoupon.value  = coupon
    editForm.code        = coupon.code
    editForm.discount    = coupon.discount
    editOpen.value       = true
}

function update() {
    if (!editingCoupon.value) return
    editForm.put(`/cupones/${editingCoupon.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false
            toast.add({ title: 'Cupón actualizado exitosamente', color: 'success' })
        },
        onError: () => {
            toast.add({ title: 'No se pudo actualizar el cupón', description: 'Revisa la información ingresada e intenta de nuevo.', color: 'error' })
        },
    })
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

const deleteOpen    = ref(false)
const deletingCoupon = ref<Coupon | null>(null)

function confirmDelete(coupon: Coupon) {
    deletingCoupon.value = coupon
    deleteOpen.value     = true
}

function destroy() {
    if (!deletingCoupon.value) return
    router.delete(`/cupones/${deletingCoupon.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteOpen.value     = false
            deletingCoupon.value = null
            toast.add({ title: 'Cupón eliminado', color: 'neutral' })
        },
    })
}
</script>

<template>
    <div class="p-4 lg:p-8">

        <!-- Encabezado -->
        <div class="mb-6 flex flex-col items-center gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="text-center sm:text-left">
                <h1 class="text-2xl font-bold rk-text-strong">Cupones</h1>
                <p class="mt-1 text-sm rk-text-muted">Gestión de cupones de descuento</p>
            </div>
            <div class="flex items-center gap-2">
                <div class="flex overflow-hidden rounded rk-border-card">
                    <button
                        class="px-2.5 py-2 transition-colors"
                        :class="view === 'table' ? 'rk-bg-elevated rk-text-strong' : 'rk-text-muted hover:rk-text-strong'"
                        @click="setView('table')"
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
                <UButton v-if="can('coupons.create')" color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                    Nuevo cupón
                </UButton>
            </div>
        </div>

        <!-- Stats -->
        <div class="mb-6 hidden grid-cols-3 gap-4 sm:grid">
            <StatCard v-for="stat in stats" :key="stat.label" :label="stat.label" :value="stat.value" />
        </div>

        <!-- Barra de búsqueda + filtros -->
        <div class="mb-4 flex items-center gap-3">
            <UInput
                v-model="search"
                placeholder="Buscar por código..."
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
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Filtros y orden</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="filterOpen = false" />
                    </div>

                    <div class="flex-1 space-y-6 overflow-y-auto px-6 py-5">
                        <div>
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wide rk-text-muted">Filtrar</p>
                            <div class="space-y-3">
                                <UFormField label="Estado">
                                    <USelect v-model="statusFilter" :items="statusOptions" placeholder="Todos" class="w-full" />
                                </UFormField>
                            </div>
                        </div>

                        <USeparator />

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

        <!-- Vista: tabla -->
        <template v-if="view === 'table'">
            <div class="overflow-x-auto rounded rk-border-card">
                <table class="w-full min-w-120 text-sm">
                    <thead>
                        <tr class="border-b rk-border-muted">
                            <th class="px-4 py-3 text-left font-normal rk-text-muted">Código</th>
                            <th class="px-4 py-3 text-left font-normal rk-text-muted">Descuento</th>
                            <th class="px-4 py-3 text-center font-normal rk-text-muted">Estado</th>
                            <th class="px-4 py-3 text-left font-normal rk-text-muted">Usado el</th>
                            <th class="px-4 py-3 text-right font-normal rk-text-muted">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="coupons.data.length === 0">
                            <td colspan="5" class="px-4 py-8 text-center rk-text-muted">No se encontraron cupones.</td>
                        </tr>
                        <tr
                            v-for="coupon in coupons.data"
                            :key="coupon.id"
                            class="border-b last:border-0 rk-border-muted"
                        >
                            <td class="px-4 py-3">
                                <span class="font-mono font-semibold tracking-widest rk-text-strong">{{ coupon.code }}</span>
                            </td>
                            <td class="px-4 py-3 rk-text-strong">{{ coupon.discount }}%</td>
                            <td class="px-4 py-3 text-center">
                                <UBadge
                                    :color="coupon.used_at ? 'neutral' : 'success'"
                                    variant="subtle"
                                    size="sm"
                                >
                                    {{ coupon.used_at ? 'Usado' : 'Disponible' }}
                                </UBadge>
                            </td>
                            <td class="px-4 py-3 rk-text-muted">{{ formatDate(coupon.used_at) }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <UButton v-if="can('coupons.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(coupon)" />
                                    <UButton v-if="can('coupons.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="confirmDelete(coupon)" />
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>

        <!-- Vista: cards -->
        <template v-else>
            <div
                v-if="coupons.data.length > 0"
                class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5"
            >
                <div
                    v-for="coupon in coupons.data"
                    :key="coupon.id"
                    class="group flex flex-col gap-3 rounded-lg p-4 rk-border-card"
                >
                    <div class="flex items-start justify-between gap-2">
                        <span class="font-mono font-semibold tracking-widest rk-text-strong">{{ coupon.code }}</span>
                        <div class="flex shrink-0 gap-1 opacity-0 transition-opacity group-hover:opacity-100">
                            <UButton v-if="can('coupons.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(coupon)" />
                            <UButton v-if="can('coupons.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="confirmDelete(coupon)" />
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-2xl font-bold rk-text-strong">{{ coupon.discount }}%</span>
                        <UBadge :color="coupon.used_at ? 'neutral' : 'success'" variant="subtle" size="sm">
                            {{ coupon.used_at ? 'Usado' : 'Disponible' }}
                        </UBadge>
                    </div>
                    <p v-if="coupon.used_at" class="text-xs rk-text-muted">
                        Usado el {{ formatDate(coupon.used_at) }}
                    </p>
                </div>
            </div>
            <p v-else class="py-8 text-center text-sm rk-text-muted">No se encontraron cupones.</p>
        </template>

        <!-- Paginación -->
        <div v-if="coupons.meta.last_page > 1" class="mt-4 flex justify-center">
            <UPagination
                :page="coupons.meta.current_page"
                :total="coupons.meta.total"
                :items-per-page="coupons.meta.per_page"
                active-color="neutral"
                @update:page="goToPage"
            />
        </div>

        <!-- ── Slideover: Crear ──────────────────────────────────────────── -->
        <USlideover v-model:open="createOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo cupón</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Código" :error="createForm.errors.code">
                            <div class="flex gap-2">
                                <UInput v-model="createForm.code" class="flex-1 font-mono uppercase" maxlength="10" placeholder="Ej. VERANO24" />
                                <UButton icon="i-lucide-refresh-cw" color="neutral" variant="outline" @click="createForm.code = generateCode()" />
                            </div>
                        </UFormField>

                        <UFormField label="Descuento (%)" :error="createForm.errors.discount">
                            <UInput v-model.number="createForm.discount" type="number" min="1" max="100" placeholder="10" class="w-full">
                                <template #trailing>
                                    <span class="text-sm rk-text-muted">%</span>
                                </template>
                            </UInput>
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
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar cupón</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Código" :error="editForm.errors.code">
                            <div class="flex gap-2">
                                <UInput v-model="editForm.code" class="flex-1 font-mono uppercase" maxlength="10" placeholder="Ej. VERANO24" />
                                <UButton icon="i-lucide-refresh-cw" color="neutral" variant="outline" @click="editForm.code = generateCode()" />
                            </div>
                        </UFormField>

                        <UFormField label="Descuento (%)" :error="editForm.errors.discount">
                            <UInput v-model.number="editForm.discount" type="number" min="1" max="100" placeholder="10" class="w-full">
                                <template #trailing>
                                    <span class="text-sm rk-text-muted">%</span>
                                </template>
                            </UInput>
                        </UFormField>
                    </div>

                    <div class="flex justify-end gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="editOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :disabled="!editValid" :loading="editForm.processing" @click="update">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Modal: Eliminar ───────────────────────────────────────────── -->
        <UModal v-model:open="deleteOpen" title="Eliminar cupón">
            <template #body>
                <p class="text-sm rk-text-muted">
                    ¿Estás seguro de que deseas eliminar el cupón
                    <span class="font-mono font-semibold rk-text-strong">{{ deletingCoupon?.code }}</span>?
                    Esta acción no se puede deshacer.
                </p>
            </template>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <UButton color="neutral" variant="ghost" @click="deleteOpen = false">Cancelar</UButton>
                    <UButton v-if="can('coupons.delete')" color="error" variant="solid" @click="destroy">Eliminar</UButton>
                </div>
            </template>
        </UModal>

    </div>
</template>
