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

defineOptions({ layout: AppLayout })

const toast = useToast()

function formatPhone(phone: string | null): string {
    if (!phone) return '—'
    try {
        return parsePhoneNumber(phone).formatInternational()
    } catch {
        return phone
    }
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
    filters:   { search?: string; status?: string }
    stats:     { total: number; active: number; blocked: number }
}>()

// ─── Stats ────────────────────────────────────────────────────────────────────

const stats = computed(() => [
    { label: 'Clientes',   value: props.stats.total },
    { label: 'Activos',    value: props.stats.active },
    { label: 'Bloqueados', value: props.stats.blocked },
])

// ─── Responsive ───────────────────────────────────────────────────────────────

const breakpoints   = useBreakpoints(breakpointsTailwind)
const isMobile      = breakpoints.smaller('lg')
const slideoverSide = computed(() => isMobile.value ? 'bottom' as const : 'right' as const)
const slideoverUi   = computed(() => isMobile.value ? { content: 'rounded-t-2xl' } : {})

// ─── Filtros server-side ─────────────────────────────────────────────────────

const search       = ref(props.filters.search ?? '')
const statusFilter = ref<string | null>(props.filters.status ?? null)

const hasActiveFilters = computed(() =>
    !!search.value || statusFilter.value !== null
)

function clearFilters() {
    search.value       = ''
    statusFilter.value = null
    applyFilters()
}

const statusOptions = [
    { label: 'Activo',    value: 'active' },
    { label: 'Bloqueado', value: 'blocked' },
]

let searchTimer: ReturnType<typeof setTimeout>

watch(search, () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(applyFilters, 350)
})

watch(statusFilter, () => applyFilters())

function applyFilters() {
    router.get('/clientes', {
        search: search.value || undefined,
        status: statusFilter.value ?? undefined,
        page:   1,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

function goToPage(n: number) {
    router.get('/clientes', {
        search: search.value || undefined,
        status: statusFilter.value ?? undefined,
        page:   n,
    }, { preserveState: true, preserveScroll: false })
}

// ─── Crear ────────────────────────────────────────────────────────────────────

const createOpen = ref(false)

const createForm = useForm({
    name:   '',
    phone:  '',
    email:  '',
    status: 'active',
    notes:  '',
})

function openCreate() {
    createForm.reset()
    createOpen.value = true
}

function create() {
    createForm.post('/clientes', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false
            createForm.reset()
            toast.add({ title: 'Cliente creado exitosamente', color: 'success' })
        },
    })
}

// ─── Editar ───────────────────────────────────────────────────────────────────

const editOpen  = ref(false)
const editingId = ref<number | null>(null)

const editForm = useForm({
    name:   '',
    phone:  '',
    email:  '',
    status: 'active',
    notes:  '',
})

function openEdit(customer: Customer) {
    editingId.value = customer.id
    editForm.name   = customer.name
    editForm.phone  = customer.phone
    editForm.email  = customer.email ?? ''
    editForm.status = customer.status
    editForm.notes  = customer.notes ?? ''
    editOpen.value  = true
}

function update() {
    if (!editingId.value) return
    editForm.put(`/clientes/${editingId.value}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false
            toast.add({ title: 'Cliente actualizado exitosamente', color: 'success' })
        },
    })
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

const deleteOpen      = ref(false)
const deletingCustomer = ref<Customer | null>(null)

function confirmDelete(customer: Customer) {
    deletingCustomer.value = customer
    deleteOpen.value = true
}

function destroy() {
    if (!deletingCustomer.value) return
    router.delete(`/clientes/${deletingCustomer.value.id}`, {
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
            <UButton color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                Nuevo cliente
            </UButton>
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

        <!-- Filtros -->
        <div class="mb-4 flex flex-col items-start gap-3 sm:flex-row sm:items-center">
            <UInput
                v-model="search"
                placeholder="Buscar por nombre, teléfono o email"
                icon="i-lucide-search"
                class="w-full sm:max-w-sm"
            />
            <USelect
                v-model="statusFilter"
                :items="[
                    { label: 'Activos',    value: 'active' },
                    { label: 'Bloqueados', value: 'blocked' },
                ]"
                placeholder="Por estado"
                class="w-full sm:w-44"
            />
            <UButton
                v-if="hasActiveFilters"
                icon="i-lucide-filter-x"
                color="error"
                variant="soft"
                @click="clearFilters"
            />
        </div>

        <!-- Tabla -->
        <div class="overflow-x-auto rounded rk-border-card">
            <table class="w-full min-w-140 text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Nombre</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Teléfono</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Email</th>
                        <th class="px-4 py-3 text-center font-normal rk-text-muted">Estado</th>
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
                            <UBadge
                                :color="customer.status === 'active' ? 'success' : 'error'"
                                variant="subtle"
                                size="sm"
                            >
                                {{ customer.status === 'active' ? 'Activo' : 'Bloqueado' }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(customer)" />
                                <UButton icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="confirmDelete(customer)" />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="props.customers.data.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center rk-text-muted">
                            No se encontraron clientes.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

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
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo cliente</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Nombre" :error="createForm.errors.name">
                            <UInput v-model="createForm.name" placeholder="Nombre completo" class="w-full" />
                        </UFormField>

                        <UFormField label="Teléfono" :error="createForm.errors.phone">
                            <PhoneInput v-model="createForm.phone" />
                        </UFormField>

                        <UFormField label="Email" :error="createForm.errors.email">
                            <UInput v-model="createForm.email" type="email" placeholder="correo@ejemplo.com" class="w-full" />
                        </UFormField>

                        <UFormField label="Estado" :error="createForm.errors.status">
                            <USelect v-model="createForm.status" :items="statusOptions" value-key="value" class="w-full" />
                        </UFormField>

                        <UFormField label="Notas" :error="createForm.errors.notes">
                            <UTextarea v-model="createForm.notes" placeholder="Observaciones opcionales" :rows="3" class="w-full" />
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
                        <h2 class="text-base font-semibold rk-text-strong">Editar cliente</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Nombre" :error="editForm.errors.name">
                            <UInput v-model="editForm.name" placeholder="Nombre completo" class="w-full" />
                        </UFormField>

                        <UFormField label="Teléfono" :error="editForm.errors.phone">
                            <PhoneInput v-model="editForm.phone" />
                        </UFormField>

                        <UFormField label="Email" :error="editForm.errors.email">
                            <UInput v-model="editForm.email" type="email" placeholder="correo@ejemplo.com" class="w-full" />
                        </UFormField>

                        <UFormField label="Estado" :error="editForm.errors.status">
                            <USelect v-model="editForm.status" :items="statusOptions" value-key="value" class="w-full" />
                        </UFormField>

                        <UFormField label="Notas" :error="editForm.errors.notes">
                            <UTextarea v-model="editForm.notes" placeholder="Observaciones opcionales" :rows="3" class="w-full" />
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
        <UModal v-model:open="deleteOpen" title="Eliminar cliente">
            <template #body>
                <p class="text-sm rk-text-muted">
                    ¿Estás seguro de que deseas eliminar a
                    <span class="font-medium rk-text-strong">{{ deletingCustomer?.name }}</span>?
                    Esta acción no se puede deshacer.
                </p>
            </template>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <UButton color="neutral" variant="ghost" @click="deleteOpen = false">Cancelar</UButton>
                    <UButton color="error" variant="solid" @click="destroy">Eliminar</UButton>
                </div>
            </template>
        </UModal>

    </div>
</template>
