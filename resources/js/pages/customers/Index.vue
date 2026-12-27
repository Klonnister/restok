<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import { useBreakpoints, breakpointsTailwind } from '@vueuse/core'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import PhoneInput from '@/components/PhoneInput.vue'
import { parsePhoneNumber } from 'libphonenumber-js'
import type { Customer } from '@/types'
import { usePermissions } from '@/composables/usePermissions'
import CustomerController from '@/actions/App/Http/Controllers/CustomerController'

defineOptions({ layout: AppLayout })

const toast   = useToast()
const { can } = usePermissions()

const avatarColors = ['#3b82f6', '#10b981', '#8b5cf6', '#f97316', '#ec4899', '#14b8a6', '#ef4444', '#6366f1']

function getAvatarStyle(customer: Customer): object {
    if (customer.bg_color) {
        return { backgroundColor: customer.bg_color }
    }
    const idx = [...customer.name].reduce((acc, c) => acc + c.charCodeAt(0), 0) % avatarColors.length
    return { backgroundColor: avatarColors[idx] }
}

function randomAvatarColor(): string {
    return avatarColors[Math.floor(Math.random() * avatarColors.length)]
}

function generatePassword(): string {
    const chars = 'abcdefghjkmnpqrstuvwxyz23456789'
    return Array.from({ length: 4 }, () => chars[Math.floor(Math.random() * chars.length)]).join('')
}

function getInitials(name: string): string {
    return name.split(' ').slice(0, 2).map(w => w[0]?.toUpperCase() ?? '').join('')
}

function formatPhone(phone: string | null): string {
    if (!phone) return '—'
    try {
        return parsePhoneNumber(phone).formatInternational()
    } catch {
        return phone
    }
}

function formatDate(dateStr: string): string {
    return new Date(dateStr).toLocaleDateString('es-GT', { day: '2-digit', month: '2-digit', year: 'numeric' })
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
    customers: { data: Customer[], meta: PaginationMeta }
    filters:   { search?: string; status?: string; sort_by?: string; sort_dir?: string; date_from?: string; date_to?: string }
    stats:     { total: number; active: number; blocked: number }
}>()

// ─── Stats ────────────────────────────────────────────────────────────────────

const stats = computed(() => [
    { label: 'Clientes',   value: props.stats.total },
    { label: 'Activos',    value: props.stats.active },
    { label: 'Bloqueados', value: props.stats.blocked },
])

// ─── Responsive ───────────────────────────────────────────────────────────────

const breakpoints       = useBreakpoints(breakpointsTailwind)
const isMobile          = breakpoints.smaller('lg')
const slideoverSide     = computed(() => isMobile.value ? 'bottom' as const : 'right' as const)
const slideoverUi       = computed(() => isMobile.value ? { content: 'rounded-t-2xl max-h-[90vh] flex flex-col overflow-hidden' } : {})
const filterSlideoverUi = computed(() => isMobile.value ? { content: 'rounded-t-2xl max-h-[90vh] flex flex-col overflow-hidden' } : { width: 'max-w-xs' })

// ─── Vista ────────────────────────────────────────────────────────────────────

const STORAGE_KEY = 'restok:customers:view'
const view = ref<'table' | 'cards'>(
    (typeof window !== 'undefined' ? localStorage.getItem(STORAGE_KEY) as 'table' | 'cards' : null) ?? 'cards'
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
const dateFrom     = ref(props.filters.date_from ?? '')
const dateTo       = ref(props.filters.date_to   ?? '')

const statusOptions = [
    { label: 'Activo',    value: 'active' },
    { label: 'Bloqueado', value: 'blocked' },
]

function updateStatus(customer: Customer, value: string) {
    router.patch(CustomerController.updateStatus.url(customer.id), { status: value }, {
        preserveScroll: true,
        onSuccess: () => toast.add({ title: 'Estado actualizado', color: 'success' }),
    })
}

const sortByItems = [
    { label: 'Nombre',            value: 'name' },
    { label: 'Fecha de creación', value: 'created_at' },
    { label: 'Pedidos',           value: 'orders_count' },
]

const sortDirItems = [
    { label: 'Ascendente',  value: 'asc' },
    { label: 'Descendente', value: 'desc' },
]

const activeFiltersCount = computed(() => [
    statusFilter.value !== null,
    !!dateFrom.value,
    !!dateTo.value,
].filter(Boolean).length)

const hasActiveFilters = computed(() =>
    !!search.value || activeFiltersCount.value > 0
)

function clearFilters() {
    search.value       = ''
    statusFilter.value = null
    dateFrom.value     = ''
    dateTo.value       = ''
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
watch(dateFrom,     applyFilters)
watch(dateTo,       applyFilters)

function applyFilters() {
    router.get(CustomerController.index.url(), {
        search:    search.value || undefined,
        status:    statusFilter.value ?? undefined,
        sort_by:   sortBy.value !== 'created_at' ? sortBy.value  : undefined,
        sort_dir:  sortDir.value !== 'desc'       ? sortDir.value : undefined,
        date_from: dateFrom.value || undefined,
        date_to:   dateTo.value   || undefined,
        page:      1,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

function goToPage(n: number) {
    router.get(CustomerController.index.url(), {
        search:    search.value || undefined,
        status:    statusFilter.value ?? undefined,
        sort_by:   sortBy.value !== 'created_at' ? sortBy.value  : undefined,
        sort_dir:  sortDir.value !== 'desc'       ? sortDir.value : undefined,
        date_from: dateFrom.value || undefined,
        date_to:   dateTo.value   || undefined,
        page:      n,
    }, { preserveState: true, preserveScroll: false })
}

// ─── Crear ────────────────────────────────────────────────────────────────────

const createOpen = ref(false)

const createForm = useForm({
    name:     '',
    phone:    '',
    email:    '',
    status:   'active',
    notes:    '',
    bg_color: '',
    password: '',
})

const createValid = computed(() => !!createForm.name && !!createForm.phone)

function openCreate() {
    createForm.reset()
    createForm.bg_color = randomAvatarColor()
    createForm.password = generatePassword()
    createOpen.value = true
}

function create() {
    createForm.post(CustomerController.store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false
            createForm.reset()
            toast.add({ title: 'Cliente creado exitosamente', color: 'success' })
        },
        onError: () => {
            toast.add({ title: 'No se pudo crear el cliente', description: 'Revisa la información ingresada e intenta de nuevo.', color: 'error' })
        },
    })
}

// ─── Editar ───────────────────────────────────────────────────────────────────

const editOpen  = ref(false)
const editingId = ref<number | null>(null)

const editForm = useForm({
    name:     '',
    phone:    '',
    email:    '',
    status:   'active',
    notes:    '',
    bg_color: '',
    password: '',
})

const editValid = computed(() => !!editForm.name && !!editForm.phone)

function openEdit(customer: Customer) {
    editingId.value    = customer.id
    editForm.name      = customer.name
    editForm.phone     = customer.phone
    editForm.email     = customer.email ?? ''
    editForm.status    = customer.status
    editForm.notes     = customer.notes ?? ''
    editForm.bg_color  = customer.bg_color ?? randomAvatarColor()
    editForm.password  = ''
    editOpen.value     = true
}

function update() {
    if (!editingId.value) return
    editForm.put(CustomerController.update.url(editingId.value!), {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false
            toast.add({ title: 'Cliente actualizado exitosamente', color: 'success' })
        },
        onError: () => {
            toast.add({ title: 'No se pudo actualizar el cliente', description: 'Revisa la información ingresada e intenta de nuevo.', color: 'error' })
        },
    })
}

// ─── Ver detalle ──────────────────────────────────────────────────────────────

const detailOpen     = ref(false)
const detailCustomer = ref<Customer | null>(null)

function openDetail(customer: Customer) {
    detailCustomer.value = customer
    detailOpen.value     = true
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

const deleteOpen       = ref(false)
const deletingCustomer = ref<Customer | null>(null)

function confirmDelete(customer: Customer) {
    deletingCustomer.value = customer
    deleteOpen.value = true
}

function destroy() {
    if (!deletingCustomer.value) return
    router.delete(CustomerController.destroy.url(deletingCustomer.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteOpen.value = false
            deletingCustomer.value = null
            toast.add({ title: 'Cliente eliminado', color: 'neutral' })
        },
    })
}
</script>

<template>
    <div class="p-4 lg:p-8">

        <!-- Encabezado -->
        <div class="mb-6 flex flex-col items-center gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="text-center sm:text-left">
                <h1 class="text-2xl font-bold rk-text-strong">Clientes</h1>
                <p class="mt-1 text-sm rk-text-muted">Gestión de clientes registrados</p>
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
                <UButton v-if="can('customers.create')" color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                    Nuevo cliente
                </UButton>
            </div>
        </div>

        <!-- Stats -->
        <div class="mb-6 hidden grid-cols-3 gap-4 sm:grid">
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
                placeholder="Buscar por nombre, teléfono o email"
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
                        <!-- Filtrar -->
                        <div>
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wide rk-text-muted">Filtrar</p>
                            <div class="space-y-3">
                                <UFormField label="Estado">
                                    <USelect v-model="statusFilter" :items="statusOptions" placeholder="Todos" class="w-full" />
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

        <!-- Vista: tabla -->
        <template v-if="view === 'table'">
            <div class="overflow-x-auto rounded rk-border-card">
                <table class="w-full min-w-140 text-sm">
                    <thead>
                        <tr class="border-b rk-border-muted">
                            <th class="px-4 py-3 text-left font-normal rk-text-muted">Nombre</th>
                            <th class="px-4 py-3 text-left font-normal rk-text-muted">Teléfono</th>
                            <th class="px-4 py-3 text-left font-normal rk-text-muted">Email</th>
                            <th class="px-4 py-3 text-center font-normal rk-text-muted">Pedidos</th>
                            <th class="px-4 py-3 text-center font-normal rk-text-muted">Estado</th>
                            <th class="px-4 py-3 text-left font-normal rk-text-muted">Registro</th>
                            <th class="px-4 py-3 text-right font-normal rk-text-muted">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="customer in props.customers.data"
                            :key="customer.id"
                            class="border-b last:border-0 rk-border-muted"
                        >
                            <td class="px-4 py-3 rk-text-strong">{{ customer.name }}</td>
                            <td class="px-4 py-3 rk-text-muted">{{ formatPhone(customer.phone) }}</td>
                            <td class="px-4 py-3 rk-text-muted">{{ customer.email ?? '—' }}</td>
                            <td class="px-4 py-3 text-center">
                                <UBadge v-if="customer.orders_count > 0" color="info" variant="subtle" size="sm">
                                    {{ customer.orders_count }} {{ customer.orders_count === 1 ? 'pedido' : 'pedidos' }}
                                </UBadge>
                                <span v-else class="rk-text-muted">—</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <USelect
                                    v-if="can('customers.update')"
                                    :model-value="customer.status"
                                    :items="statusOptions"
                                    size="sm"
                                    class="w-28"
                                    @update:model-value="(v: string) => updateStatus(customer, v)"
                                />
                                <UBadge
                                    v-else
                                    :color="customer.status === 'active' ? 'success' : 'error'"
                                    variant="subtle"
                                    size="sm"
                                >
                                    {{ customer.status === 'active' ? 'Activo' : 'Bloqueado' }}
                                </UBadge>
                            </td>
                            <td class="px-4 py-3 rk-text-muted text-sm">{{ formatDate(customer.created_at) }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <UButton icon="i-lucide-eye" size="xs" color="neutral" variant="ghost" @click="openDetail(customer)" />
                                    <UButton v-if="can('customers.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(customer)" />
                                    <UButton v-if="can('customers.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="confirmDelete(customer)" />
                                </div>
                            </td>
                        </tr>
                        <tr v-if="props.customers.data.length === 0">
                            <td colspan="7" class="px-4 py-8 text-center rk-text-muted">
                                No se encontraron clientes.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>

        <!-- Vista: cards -->
        <template v-else>
            <div
                v-if="props.customers.data.length > 0"
                class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
            >
                <div
                    v-for="customer in props.customers.data"
                    :key="customer.id"
                    class="group flex flex-col gap-3 rounded-lg p-4 rk-border-card"
                >
                    <!-- Fila 1: Avatar + Nombre | Botones -->
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2">
                            <div
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold text-white"
                                :style="getAvatarStyle(customer)"
                            >
                                {{ getInitials(customer.name) }}
                            </div>
                            <p class="truncate font-semibold rk-text-strong">{{ customer.name }}</p>
                        </div>
                        <div class="flex shrink-0 gap-1 opacity-0 transition-opacity group-hover:opacity-100">
                            <UButton icon="i-lucide-eye" size="xs" color="neutral" variant="ghost" @click="openDetail(customer)" />
                            <UButton v-if="can('customers.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(customer)" />
                            <UButton v-if="can('customers.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="confirmDelete(customer)" />
                        </div>
                    </div>

                    <!-- Fila 2: Teléfono + Email -->
                    <div class="space-y-1 text-sm rk-text-muted">
                        <div class="flex items-center gap-2">
                            <UIcon name="i-lucide-phone" class="h-3.5 w-3.5 shrink-0" />
                            <span>{{ formatPhone(customer.phone) }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <UIcon name="i-lucide-mail" class="h-3.5 w-3.5 shrink-0" />
                            <span class="truncate" :class="{ 'opacity-40': !customer.email }">
                                {{ customer.email ?? 'Sin correo' }}
                            </span>
                        </div>
                    </div>

                    <!-- Fila 3: Badges | Select de estado -->
                    <div class="flex items-center gap-2">
                        <UBadge :color="customer.status === 'active' ? 'success' : 'error'" variant="subtle" size="sm">
                            {{ customer.status === 'active' ? 'Activo' : 'Bloqueado' }}
                        </UBadge>
                        <UBadge v-if="customer.orders_count > 0" color="info" variant="subtle" size="sm">
                            {{ customer.orders_count }} {{ customer.orders_count === 1 ? 'pedido' : 'pedidos' }}
                        </UBadge>
                        <USelect
                            v-if="can('customers.update')"
                            :model-value="customer.status"
                            :items="statusOptions"
                            size="xs"
                            class="ml-auto w-24 shrink-0"
                            @update:model-value="(v: string) => updateStatus(customer, v)"
                        />
                    </div>
                </div>
            </div>
            <p v-else class="py-8 text-center text-sm rk-text-muted">
                No se encontraron clientes.
            </p>
        </template>

        <!-- Paginación -->
        <div v-if="props.customers.meta.last_page > 1" class="mt-4 flex justify-center">
            <UPagination
                :page="props.customers.meta.current_page"
                :total="props.customers.meta.total"
                :items-per-page="props.customers.meta.per_page"
                active-color="neutral"
                @update:page="goToPage"
            />
        </div>

        <!-- ── Slideover: Crear ──────────────────────────────────────────── -->
        <USlideover v-model:open="createOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo cliente</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Nombre" :error="createForm.errors.name">
                            <UInput v-model="createForm.name" placeholder="Nombre completo" maxlength="150" class="w-full" />
                        </UFormField>

                        <UFormField label="Teléfono" :error="createForm.errors.phone">
                            <PhoneInput v-model="createForm.phone" />
                        </UFormField>

                        <UFormField label="Email" :error="createForm.errors.email">
                            <UInput v-model="createForm.email" type="email" placeholder="correo@ejemplo.com" maxlength="150" class="w-full" />
                        </UFormField>

                        <UFormField label="Estado" :error="createForm.errors.status">
                            <USelect v-model="createForm.status" :items="statusOptions" class="w-full" />
                        </UFormField>

                        <UFormField label="Notas" :error="createForm.errors.notes">
                            <UTextarea v-model="createForm.notes" placeholder="Observaciones opcionales" :rows="3" maxlength="1000" class="w-full" />
                        </UFormField>

                        <UFormField label="Contraseña" :error="createForm.errors.password">
                            <div class="flex gap-2">
                                <UInput v-model="createForm.password" class="flex-1 font-mono" maxlength="50" placeholder="Mínimo 4 caracteres" />
                                <UButton icon="i-lucide-refresh-cw" color="neutral" variant="outline" @click="createForm.password = generatePassword()" />
                            </div>
                        </UFormField>

                        <UFormField label="Color de avatar" :error="createForm.errors.bg_color">
                            <div class="flex items-center gap-3">
                                <input v-model="createForm.bg_color" type="color" class="color-input h-9 w-14 cursor-pointer overflow-hidden rounded border rk-border-muted" />
                                <span class="font-mono text-sm rk-text-muted">{{ createForm.bg_color }}</span>
                            </div>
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
                        <h2 class="text-base font-semibold rk-text-strong">Editar cliente</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Nombre" :error="editForm.errors.name">
                            <UInput v-model="editForm.name" placeholder="Nombre completo" maxlength="150" class="w-full" />
                        </UFormField>

                        <UFormField label="Teléfono" :error="editForm.errors.phone">
                            <PhoneInput v-model="editForm.phone" />
                        </UFormField>

                        <UFormField label="Email" :error="editForm.errors.email">
                            <UInput v-model="editForm.email" type="email" placeholder="correo@ejemplo.com" maxlength="150" class="w-full" />
                        </UFormField>

                        <UFormField label="Estado" :error="editForm.errors.status">
                            <USelect v-model="editForm.status" :items="statusOptions" class="w-full" />
                        </UFormField>

                        <UFormField label="Notas" :error="editForm.errors.notes">
                            <UTextarea v-model="editForm.notes" placeholder="Observaciones opcionales" :rows="3" maxlength="1000" class="w-full" />
                        </UFormField>

                        <UFormField label="Nueva contraseña" hint="Dejar vacío para no cambiarla" :error="editForm.errors.password">
                            <div class="flex gap-2">
                                <UInput v-model="editForm.password" class="flex-1 font-mono" maxlength="50" placeholder="Mínimo 4 caracteres" />
                                <UButton icon="i-lucide-refresh-cw" color="neutral" variant="outline" @click="editForm.password = generatePassword()" />
                            </div>
                        </UFormField>

                        <UFormField label="Color de avatar" :error="editForm.errors.bg_color">
                            <div class="flex items-center gap-3">
                                <input v-model="editForm.bg_color" type="color" class="color-input h-9 w-14 cursor-pointer overflow-hidden rounded border rk-border-muted" />
                                <span class="font-mono text-sm rk-text-muted">{{ editForm.bg_color }}</span>
                            </div>
                        </UFormField>
                    </div>

                    <div class="flex justify-end gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="editOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :disabled="!editValid" :loading="editForm.processing" @click="update">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Ver detalle ───────────────────────────────────── -->
        <USlideover v-model:open="detailOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div v-if="detailCustomer" class="flex flex-1 min-h-0 flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-bold text-white"
                                :style="getAvatarStyle(detailCustomer)"
                            >
                                {{ getInitials(detailCustomer.name) }}
                            </div>
                            <div>
                                <h2 class="text-base font-semibold rk-text-strong">{{ detailCustomer.name }}</h2>
                                <p class="mt-0.5 text-xs rk-text-muted">Registrado el {{ formatDate(detailCustomer.created_at) }}</p>
                            </div>
                        </div>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="detailOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5">
                        <!-- Campos horizontales -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Nombre</span>
                                <span class="text-sm rk-text-strong">{{ detailCustomer.name }}</span>
                            </div>

                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Teléfono</span>
                                <span class="text-sm rk-text-strong">{{ formatPhone(detailCustomer.phone) }}</span>
                            </div>

                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Email</span>
                                <span class="text-sm rk-text-strong">{{ detailCustomer.email ?? '—' }}</span>
                            </div>

                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Estado</span>
                                <UBadge :color="detailCustomer.status === 'active' ? 'success' : 'error'" variant="subtle" size="sm">
                                    {{ detailCustomer.status === 'active' ? 'Activo' : 'Bloqueado' }}
                                </UBadge>
                            </div>

                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Pedidos</span>
                                <UBadge v-if="detailCustomer.orders_count > 0" color="info" variant="subtle" size="sm">
                                    {{ detailCustomer.orders_count }} {{ detailCustomer.orders_count === 1 ? 'pedido' : 'pedidos' }}
                                </UBadge>
                                <span v-else class="text-sm rk-text-muted">—</span>
                            </div>

                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider rk-text-muted">Color de avatar</span>
                                <div class="flex items-center gap-2">
                                    <div class="h-5 w-8 rounded" :style="getAvatarStyle(detailCustomer)" />
                                    <span class="font-mono text-xs rk-text-muted">{{ detailCustomer.bg_color ?? '—' }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Notas al fondo como bloque -->
                        <div>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wider rk-text-muted">Notas</p>
                            <p v-if="detailCustomer.notes" class="text-sm rk-text-strong whitespace-pre-wrap">{{ detailCustomer.notes }}</p>
                            <p v-else class="text-sm rk-text-muted italic">Sin notas.</p>
                        </div>
                    </div>

                    <div class="flex justify-end border-t px-6 py-4 rk-border-muted">
                        <UButton color="neutral" variant="ghost" @click="detailOpen = false">Cerrar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Modal: Eliminar ───────────────────────────────────────────── -->
        <UModal v-model:open="deleteOpen" title="Eliminar cliente">
            <template #body>
                <p class="text-sm rk-text-muted">
                    ¿Estás seguro de que deseas eliminar a
                    <span class="font-medium rk-text-strong">{{ deletingCustomer?.name }}</span>?
                </p>
                <div class="mt-3 flex items-start gap-2 rounded-lg bg-amber-50 dark:bg-amber-950/30 px-3 py-2.5">
                    <UIcon name="i-lucide-triangle-alert" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                    <p class="text-sm text-amber-800 dark:text-amber-300">
                        También se eliminarán todos los pedidos asociados a este cliente.
                    </p>
                </div>
            </template>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <UButton color="neutral" variant="ghost" @click="deleteOpen = false">Cancelar</UButton>
                    <UButton v-if="can('customers.delete')" color="error" variant="solid" @click="destroy">Eliminar</UButton>
                </div>
            </template>
        </UModal>

    </div>
</template>

<style scoped>
.color-input {
    padding: 0;
}
.color-input::-webkit-color-swatch-wrapper {
    padding: 0;
}
.color-input::-webkit-color-swatch {
    border: none;
}
</style>
