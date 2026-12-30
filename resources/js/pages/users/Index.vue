<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import { useBreakpoints, breakpointsTailwind } from '@vueuse/core'
import { parsePhoneNumberFromString } from 'libphonenumber-js'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import PhoneInput from '@/components/PhoneInput.vue'
import PasswordInput from '@/components/PasswordInput.vue'
import ImageUpload from '@/components/ImageUpload.vue'
import AiImageModal from '@/components/AiImageModal.vue'
import type { User } from '@/types'
import { usePermissions } from '@/composables/usePermissions'
import { useAiImageStore } from '@/stores/aiImage'
import UserController from '@/actions/App/Http/Controllers/UserController'

defineOptions({ layout: AppLayout })

const toast        = useToast()
const { can }      = usePermissions()
const aiImageStore = useAiImageStore()

async function urlToFile(url: string): Promise<File> {
    const res  = await fetch(url)
    const blob = await res.blob()
    const ext  = blob.type.split('/')[1] ?? 'png'
    return new File([blob], `avatar-ia.${ext}`, { type: blob.type })
}

function openAiImageForCreate() {
    aiImageStore.openModal({
        onSelect: (url: string) => {
            urlToFile(url).then(file => { createForm.avatar = file })
        },
    })
}

function openAiImageForEdit() {
    aiImageStore.openModal({
        onSelect: (url: string) => {
            urlToFile(url).then(file => { editForm.avatar = file })
        },
    })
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
    users:   { data: User[], meta: PaginationMeta }
    roles:   string[]
    filters: { search?: string; status?: string; role?: string; sort_by?: string; sort_dir?: string; date_from?: string; date_to?: string }
    stats:   { total: number; pending: number; active: number; blocked: number }
}>()

// ─── Stats ────────────────────────────────────────────────────────────────────

const stats = computed(() => [
    { label: 'Usuarios',   value: props.stats.total },
    { label: 'Pendientes', value: props.stats.pending },
    { label: 'Activos',    value: props.stats.active },
    { label: 'Bloqueados', value: props.stats.blocked },
])

// ─── Responsive ───────────────────────────────────────────────────────────────

const breakpoints       = useBreakpoints(breakpointsTailwind)
const isMobile          = breakpoints.smaller('lg')
const slideoverSide     = computed(() => isMobile.value ? 'bottom' as const : 'right' as const)
const slideoverUi       = computed(() => isMobile.value ? { content: 'rounded-t-2xl' } : {})
const filterSlideoverUi = computed(() => isMobile.value ? { content: 'rounded-t-2xl' } : { width: 'max-w-xs' })

// ─── Filtros server-side ─────────────────────────────────────────────────────

const search       = ref(props.filters.search    ?? '')
const filterStatus = ref<string | null>(props.filters.status  ?? null)
const filterRole   = ref<string | null>(props.filters.role    ?? null)
const sortBy       = ref(props.filters.sort_by   ?? 'created_at')
const sortDir      = ref(props.filters.sort_dir  ?? 'desc')
const dateFrom     = ref(props.filters.date_from ?? '')
const dateTo       = ref(props.filters.date_to   ?? '')

const filterOpen = ref(false)

const sortByItems = [
    { label: 'Nombre',            value: 'name' },
    { label: 'Email',             value: 'email' },
    { label: 'Estado',            value: 'status' },
    { label: 'Fecha de creación', value: 'created_at' },
]

const sortDirItems = [
    { label: 'Ascendente',  value: 'asc' },
    { label: 'Descendente', value: 'desc' },
]

const activeFiltersCount = computed(() => [
    filterStatus.value !== null,
    filterRole.value !== null,
    !!dateFrom.value,
    !!dateTo.value,
].filter(Boolean).length)

const hasActiveFilters = computed(() =>
    !!search.value || activeFiltersCount.value > 0
)

function clearFilters() {
    search.value       = ''
    filterStatus.value = null
    filterRole.value   = null
    dateFrom.value     = ''
    dateTo.value       = ''
    applyFilters()
}

const roleFilterItems = computed(() =>
    props.roles.map(r => ({ label: r.charAt(0).toUpperCase() + r.slice(1), value: r }))
)

let searchTimer: ReturnType<typeof setTimeout>

watch(search, () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(applyFilters, 350)
})

watch(filterStatus, applyFilters)
watch(filterRole,   applyFilters)
watch(sortBy,       applyFilters)
watch(sortDir,      applyFilters)
watch(dateFrom,     applyFilters)
watch(dateTo,       applyFilters)

function applyFilters() {
    router.get(UserController.index.url(), {
        search:    search.value || undefined,
        status:    filterStatus.value ?? undefined,
        role:      filterRole.value   ?? undefined,
        sort_by:   sortBy.value !== 'created_at' ? sortBy.value  : undefined,
        sort_dir:  sortDir.value !== 'desc'      ? sortDir.value : undefined,
        date_from: dateFrom.value || undefined,
        date_to:   dateTo.value   || undefined,
        page:      1,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

function goToPage(n: number) {
    router.get(UserController.index.url(), {
        search:    search.value || undefined,
        status:    filterStatus.value ?? undefined,
        role:      filterRole.value   ?? undefined,
        sort_by:   sortBy.value !== 'created_at' ? sortBy.value  : undefined,
        sort_dir:  sortDir.value !== 'desc'      ? sortDir.value : undefined,
        date_from: dateFrom.value || undefined,
        date_to:   dateTo.value   || undefined,
        page:      n,
    }, { preserveState: true, preserveScroll: false })
}

// ─── Opciones ─────────────────────────────────────────────────────────────────

const statusOptions = [
    { label: 'Pendiente', value: 'pending' },
    { label: 'Activo',    value: 'active' },
    { label: 'Bloqueado', value: 'blocked' },
]

const statusConfig: Record<'pending' | 'active' | 'blocked', { color: 'warning' | 'success' | 'error'; label: string }> = {
    pending: { color: 'warning', label: 'Pendiente' },
    active:  { color: 'success', label: 'Activo' },
    blocked: { color: 'error',   label: 'Bloqueado' },
}

const roleOptions = computed(() =>
    props.roles.map(r => ({ label: r.charAt(0).toUpperCase() + r.slice(1), value: r }))
)

// ─── Helpers ──────────────────────────────────────────────────────────────────

function updateStatus(user: User, value: string) {
    router.patch(UserController.updateStatus.url(user.id), { status: value }, {
        preserveScroll: true,
        onSuccess: () => toast.add({ title: 'Estado actualizado', color: 'success' }),
    })
}

function toggleOrderNotifications(user: User) {
    const wasEnabled = user.receives_order_notifications
    router.patch(UserController.updateOrderNotifications.url(user.id), {}, {
        preserveScroll: true,
        onSuccess: () => toast.add({
            title: wasEnabled ? 'Notificaciones desactivadas' : 'Notificaciones activadas',
            color: 'neutral',
        }),
    })
}

function formatPhone(phone: string | null): string {
    if (!phone) return '—'
    try {
        return parsePhoneNumberFromString(phone)?.formatInternational() ?? phone
    } catch {
        return phone
    }
}

function formatDate(dateStr: string): string {
    if (!dateStr) return '—'
    return new Date(dateStr).toLocaleDateString('es-GT', { year: 'numeric', month: 'short', day: 'numeric' })
}

// ─── Vista ────────────────────────────────────────────────────────────────────

const STORAGE_KEY = 'restok:users:view'

const view = ref<'list' | 'cards'>(
    (typeof window !== 'undefined' ? localStorage.getItem(STORAGE_KEY) as 'list' | 'cards' : null) ?? 'list'
)

function setView(v: 'list' | 'cards') {
    view.value = v
    localStorage.setItem(STORAGE_KEY, v)
}

// ─── Steps ────────────────────────────────────────────────────────────────────

const userStepItems = [
    { title: 'General',   value: 0 },
    { title: 'Seguridad', value: 1 },
]

// ─── Crear ────────────────────────────────────────────────────────────────────

const createOpen = ref(false)
const createStep = ref(0)

const createForm = useForm({
    name:     '',
    email:    '',
    phone:    '',
    password: '',
    role:     '',
    status:   'active',
    notes:    '',
    avatar:   null as File | null,
})

const createStep0Valid = computed(() => !!createForm.name && !!createForm.email)

function openCreate() {
    createForm.reset()
    createForm.status = 'active'
    createStep.value  = 0
    createOpen.value  = true
}

function create() {
    createForm.post(UserController.store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false
            createForm.reset()
            toast.add({ title: 'Usuario creado exitosamente', color: 'success' })
        },
    })
}

// ─── Editar ───────────────────────────────────────────────────────────────────

const editOpen = ref(false)
const editStep = ref(0)
const editingId       = ref<number | null>(null)
const editAvatarUrl   = ref<string>('')
const editClearAvatar = ref(false)

const editForm = useForm({
    name:     '',
    email:    '',
    phone:    '',
    password: '',
    role:     '',
    status:   'active',
    notes:    '',
    avatar:   null as File | null,
})

const editStep0Valid = computed(() => !!editForm.name && !!editForm.email)

function openEdit(user: User) {
    editingId.value      = user.id
    editStep.value       = 0
    editAvatarUrl.value  = user.avatar_url ?? ''
    editClearAvatar.value = false
    editForm.name        = user.name
    editForm.email       = user.email
    editForm.phone       = user.phone ?? ''
    editForm.password    = ''
    editForm.role        = user.role ?? ''
    editForm.status      = user.status
    editForm.notes       = user.notes ?? ''
    editForm.avatar      = null
    editOpen.value       = true
}

function update() {
    if (!editingId.value) return
    editForm.transform(data => ({
        ...data,
        _method: 'put',
        ...(editClearAvatar.value && !data.avatar ? { remove_avatar: '1' } : {}),
    })).post(UserController.update.url(editingId.value!), {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false
            toast.add({ title: 'Usuario actualizado exitosamente', color: 'success' })
        },
        onError: () => {
            toast.add({ title: 'No se pudo actualizar el usuario', description: 'Revisa la información ingresada e intenta de nuevo.', color: 'error' })
        },
    })
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

const deleteOpen   = ref(false)
const deletingUser = ref<User | null>(null)

function confirmDelete(user: User) {
    deletingUser.value = user
    deleteOpen.value = true
}

function destroy() {
    if (!deletingUser.value) return
    router.delete(UserController.destroy.url(deletingUser.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteOpen.value = false
            deletingUser.value = null
            toast.add({ title: 'Usuario eliminado', color: 'neutral' })
        },
    })
}
</script>

<template>
    <div class="p-4 lg:p-8">

        <!-- Encabezado -->
        <div class="mb-6 flex flex-col items-center gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="text-center sm:text-left">
                <h1 class="text-2xl font-bold rk-text-strong">Usuarios</h1>
                <p class="mt-1 text-sm rk-text-muted">Gestión de acceso a la plataforma</p>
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
                <UButton v-if="can('users.create')" color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                    Nuevo usuario
                </UButton>
            </div>
        </div>

        <!-- Stats -->
        <div class="mb-6 hidden grid-cols-4 gap-4 sm:grid">
            <StatCard
                v-for="stat in stats"
                :key="stat.label"
                :label="stat.label"
                :value="stat.value"
            />
        </div>

        <!-- Filtros -->
        <div class="mb-4 flex items-center gap-3">
            <UInput
                type="search"
                v-model="search"
                placeholder="Buscar por nombre, correo o teléfono"
                icon="i-lucide-search"
                class="w-full sm:max-w-sm"
            />
            <UButton
                icon="i-lucide-sliders-horizontal"
                color="neutral"
                variant="outline"
                class="relative"
                @click="filterOpen = true"
            >
                Filtros
                <UBadge
                    v-if="activeFiltersCount > 0"
                    :label="String(activeFiltersCount)"
                    color="neutral"
                    variant="solid"
                    size="xs"
                    class="absolute -right-1.5 -top-1.5"
                />
            </UButton>
            <UButton
                v-if="hasActiveFilters"
                icon="i-lucide-filter-x"
                color="error"
                variant="soft"
                @click="clearFilters"
            />
        </div>

        <!-- Slideover: Filtros y orden -->
        <USlideover
            v-model:open="filterOpen"
            :side="slideoverSide"
            :ui="filterSlideoverUi"
        >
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
                                <UFormField label="Por estado">
                                    <USelect v-model="filterStatus" :items="statusOptions" placeholder="Todos" class="w-full" />
                                </UFormField>
                                <UFormField label="Por rol">
                                    <USelect v-model="filterRole" :items="roleFilterItems" placeholder="Todos" class="w-full" />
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

        <!-- Vista: Lista -->
        <div v-if="view === 'list'" class="overflow-x-auto rounded rk-border-card">
            <table class="w-full min-w-140 text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Nombre</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Email / Teléfono</th>
                        <th class="px-4 py-3 text-center font-normal rk-text-muted">Rol</th>
                        <th class="px-4 py-3 text-center font-normal rk-text-muted">Estado</th>
                        <th class="px-4 py-3 text-center font-normal rk-text-muted">Notif.</th>
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Registro</th>
                        <th class="px-4 py-3 text-right font-normal rk-text-muted">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="user in props.users.data"
                        :key="user.id"
                        class="border-b last:border-0 rk-border-muted"
                    >
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img
                                    v-if="user.thumbnail_url"
                                    :src="user.thumbnail_url"
                                    class="h-8 w-8 shrink-0 rounded object-cover"
                                />
                                <div v-else class="flex h-8 w-8 shrink-0 items-center justify-center rounded rk-bg-elevated">
                                    <span class="text-xs font-semibold rk-text-strong">{{ user.name.charAt(0).toUpperCase() }}</span>
                                </div>
                                <span class="rk-text-strong">{{ user.name }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <p class="rk-text-muted">{{ user.email }}</p>
                            <p v-if="user.phone" class="text-xs rk-text-muted">{{ formatPhone(user.phone as string) }}</p>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span v-if="user.role" class="rk-text-muted">{{ user.role_alias }}</span>
                            <span v-else class="rk-text-muted">—</span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <UBadge
                                :color="statusConfig[user.status].color"
                                variant="subtle"
                                size="sm"
                            >
                                {{ statusConfig[user.status].label }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <USwitch
                                v-if="can('users.update')"
                                :model-value="user.receives_order_notifications"
                                size="sm"
                                color="neutral"
                                @update:model-value="toggleOrderNotifications(user)"
                            />
                            <span v-else class="text-xs rk-text-muted">{{ user.receives_order_notifications ? 'Sí' : 'No' }}</span>
                        </td>
                        <td class="px-4 py-3 rk-text-muted text-sm">{{ formatDate(user.created_at) }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton v-if="can('users.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(user)" />
                                <UButton v-if="can('users.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="confirmDelete(user)" />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="props.users.data.length === 0">
                        <td colspan="7" class="px-4 py-8 text-center rk-text-muted">
                            No se encontraron usuarios.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Paginación (lista) -->
        <div v-if="view === 'list' && props.users.meta.last_page > 1" class="mt-4 flex justify-center">
            <UPagination
                :page="props.users.meta.current_page"
                :total="props.users.meta.total"
                :items-per-page="props.users.meta.per_page"
                active-color="neutral"
                @update:page="goToPage"
            />
        </div>

        <!-- Vista: Cards -->
        <div v-if="view === 'cards'">
            <div
                v-if="props.users.data.length > 0"
                class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5"
            >
                <div
                    v-for="user in props.users.data"
                    :key="user.id"
                    class="group relative flex flex-col overflow-hidden rounded-lg rk-border-card"
                >
                    <!-- Imagen / Avatar -->
                    <div class="relative aspect-5/3 flex items-center justify-center overflow-hidden rk-bg-elevated">
                        <img v-if="user.avatar_url" :src="user.avatar_url" :alt="user.name" class="h-full w-full object-cover" />
                        <span v-else class="text-4xl font-bold rk-text-muted">{{ user.name.charAt(0).toUpperCase() }}</span>
                        <div class="absolute right-2 top-2 flex gap-1 opacity-0 transition-opacity group-hover:opacity-100">
                            <UButton v-if="can('users.update')" icon="i-lucide-pencil" size="xs" color="neutral" variant="solid" @click="openEdit(user)" />
                            <UButton v-if="can('users.delete')" icon="i-lucide-trash-2" size="xs" color="error" variant="solid" @click="confirmDelete(user)" />
                        </div>
                    </div>

                    <!-- Info -->
                    <div class="flex flex-col gap-1 p-3">
                        <p class="font-semibold leading-snug rk-text-strong">{{ user.name }}</p>

                        <div class="mt-1 space-y-1 text-xs rk-text-muted">
                            <div class="flex items-center gap-2">
                                <UIcon name="i-lucide-mail" class="h-3.5 w-3.5 shrink-0" />
                                <span class="truncate">{{ user.email }}</span>
                            </div>
                            <div v-if="user.phone" class="flex items-center gap-2">
                                <UIcon name="i-lucide-phone" class="h-3.5 w-3.5 shrink-0" />
                                <span>{{ formatPhone(user.phone as string) }}</span>
                            </div>
                        </div>

                        <div class="mt-2 flex items-center gap-1.5">
                            <UBadge v-if="user.role" color="neutral" variant="subtle" size="xs">
                                {{ user.role_alias ?? user.role }}
                            </UBadge>
                            <USelect
                                v-if="can('users.update')"
                                :model-value="user.status"
                                :items="statusOptions"
                                size="xs"
                                class="ml-auto w-28 shrink-0"
                                @update:model-value="(v: string) => updateStatus(user, v)"
                            />
                            <UBadge v-else :color="statusConfig[user.status as 'pending'|'active'|'blocked'].color" variant="subtle" size="xs">
                                {{ statusConfig[user.status as 'pending'|'active'|'blocked'].label }}
                            </UBadge>
                        </div>
                        <div v-if="can('users.update')" class="mt-2 flex items-center gap-1.5">
                            <USwitch
                                :model-value="user.receives_order_notifications"
                                size="xs"
                                color="neutral"
                                @update:model-value="toggleOrderNotifications(user)"
                            />
                            <span class="text-xs rk-text-muted">Notif. de pedidos</span>
                        </div>
                    </div>
                </div>
            </div>

            <p v-else class="py-8 text-center text-sm rk-text-muted">No se encontraron usuarios.</p>

            <!-- Paginación (cards) -->
            <div v-if="props.users.meta.last_page > 1" class="mt-4 flex justify-center">
                <UPagination
                    :page="props.users.meta.current_page"
                    :total="props.users.meta.total"
                    :items-per-page="props.users.meta.per_page"
                    active-color="neutral"
                    @update:page="goToPage"
                />
            </div>
        </div>

        <!-- ── Slideover: Crear ──────────────────────────────────────────── -->
        <USlideover v-model:open="createOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo usuario</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5">
                        <UStepper v-model="createStep" :items="userStepItems" color="neutral" :linear="false" size="xs" class="mb-6 w-full" />

                        <Transition name="fade" mode="out-in">
                        <!-- Step 0: General -->
                        <div v-if="createStep === 0" key="create-step-0" class="space-y-4">
                            <UFormField label="Nombre" :error="createForm.errors.name">
                                <UInput v-model="createForm.name" placeholder="Nombre completo" maxlength="150" class="w-full" />
                            </UFormField>

                            <UFormField label="Email" :error="createForm.errors.email">
                                <UInput v-model="createForm.email" type="email" placeholder="correo@ejemplo.com" maxlength="150" class="w-full" />
                            </UFormField>

                            <UFormField label="Teléfono" :error="createForm.errors.phone">
                                <PhoneInput v-model="createForm.phone" />
                            </UFormField>

                            <div>
                                <div class="mb-1.5 flex items-center justify-between">
                                    <span class="text-sm font-medium rk-text-strong">Foto de perfil</span>
                                    <button v-if="can('ai.image.create')" type="button" class="btn-ai-gradient inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-medium" @click="openAiImageForCreate">
                                        <UIcon name="i-lucide-sparkles" class="h-3.5 w-3.5" />
                                        Generar
                                    </button>
                                </div>
                                <ImageUpload v-model="createForm.avatar" :height="220" />
                                <p v-if="createForm.errors.avatar" class="mt-1 text-sm text-red-500">{{ createForm.errors.avatar }}</p>
                            </div>
                        </div>

                        <!-- Step 1: Seguridad -->
                        <div v-else key="create-step-1" class="space-y-4">
                            <UFormField label="Contraseña" :error="createForm.errors.password">
                                <PasswordInput v-model="createForm.password" />
                            </UFormField>

                            <UFormField label="Rol" :error="createForm.errors.role">
                                <USelect v-model="createForm.role" :items="roleOptions" value-key="value" placeholder="Seleccionar rol" class="w-full" />
                            </UFormField>

                            <UFormField label="Estado" :error="createForm.errors.status">
                                <USelect v-model="createForm.status" :items="statusOptions" value-key="value" class="w-full" />
                            </UFormField>

                            <UFormField
                                label="Notas"
                                :error="createForm.errors.notes"
                                :hint="createForm.status === 'blocked' ? 'Requerido al bloquear' : undefined"
                            >
                                <UTextarea v-model="createForm.notes" placeholder="Motivo u observaciones" maxlength="1000" :rows="3" class="w-full" />
                            </UFormField>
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

        <!-- ── Slideover: Editar ──────────────────────────────────────────── -->
        <USlideover v-model:open="editOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar usuario</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5">
                        <UStepper v-model="editStep" :items="userStepItems" color="neutral" :linear="false" size="xs" class="mb-6 w-full" />

                        <Transition name="fade" mode="out-in">
                        <!-- Step 0: General -->
                        <div v-if="editStep === 0" key="edit-step-0" class="space-y-4">
                            <UFormField label="Nombre" :error="editForm.errors.name">
                                <UInput v-model="editForm.name" placeholder="Nombre completo" maxlength="150" class="w-full" />
                            </UFormField>

                            <UFormField label="Email" :error="editForm.errors.email">
                                <UInput v-model="editForm.email" type="email" placeholder="correo@ejemplo.com" maxlength="150" class="w-full" />
                            </UFormField>

                            <UFormField label="Teléfono" :error="editForm.errors.phone">
                                <PhoneInput v-model="editForm.phone" />
                            </UFormField>

                            <div>
                                <div class="mb-1.5 flex items-center justify-between">
                                    <span class="text-sm font-medium rk-text-strong">Foto de perfil</span>
                                    <button v-if="can('ai.image.create')" type="button" class="btn-ai-gradient inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-medium" @click="openAiImageForEdit">
                                        <UIcon name="i-lucide-sparkles" class="h-3.5 w-3.5" />
                                        Generar
                                    </button>
                                </div>
                                <ImageUpload
                                    v-model="editForm.avatar"
                                    v-model:cleared="editClearAvatar"
                                    :current-url="editAvatarUrl || null"
                                    :height="220"
                                />
                                <p v-if="editForm.errors.avatar" class="mt-1 text-sm text-red-500">{{ editForm.errors.avatar }}</p>
                            </div>
                        </div>

                        <!-- Step 1: Seguridad -->
                        <div v-else key="edit-step-1" class="space-y-4">
                            <UFormField label="Contraseña" :error="editForm.errors.password" hint="Dejar vacío para no cambiarla">
                                <PasswordInput v-model="editForm.password" placeholder="Nueva contraseña" />
                            </UFormField>

                            <UFormField label="Rol" :error="editForm.errors.role">
                                <USelect v-model="editForm.role" :items="roleOptions" value-key="value" class="w-full" />
                            </UFormField>

                            <UFormField label="Estado" :error="editForm.errors.status">
                                <USelect v-model="editForm.status" :items="statusOptions" value-key="value" class="w-full" />
                            </UFormField>

                            <UFormField
                                label="Notas"
                                :error="editForm.errors.notes"
                                :hint="editForm.status === 'blocked' ? 'Requerido al bloquear' : undefined"
                            >
                                <UTextarea v-model="editForm.notes" placeholder="Motivo u observaciones" maxlength="1000" :rows="3" class="w-full" />
                            </UFormField>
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

        <!-- ── Modal: Eliminar ───────────────────────────────────────────── -->
        <UModal v-model:open="deleteOpen" title="Eliminar usuario">
            <template #body>
                <p class="text-sm rk-text-muted">
                    ¿Estás seguro de que deseas eliminar a
                    <span class="font-medium rk-text-strong">{{ deletingUser?.name }}</span>?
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

    <AiImageModal />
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
