<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import { useBreakpoints, breakpointsTailwind } from '@vueuse/core'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import type { User } from '@/types'

defineOptions({ layout: AppLayout })

const toast = useToast()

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
    filters: { search?: string; status?: string; role?: string }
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

const breakpoints   = useBreakpoints(breakpointsTailwind)
const isMobile      = breakpoints.smaller('lg')
const slideoverSide = computed(() => isMobile.value ? 'bottom' as const : 'right' as const)
const slideoverUi   = computed(() => isMobile.value ? { content: 'rounded-t-2xl' } : {})

// ─── Filtros server-side ─────────────────────────────────────────────────────

const search       = ref(props.filters.search ?? '')
const filterStatus = ref<string | null>(props.filters.status ?? null)
const filterRole   = ref<string | null>(props.filters.role   ?? null)

const hasActiveFilters = computed(() =>
    !!search.value || filterStatus.value !== null || filterRole.value !== null
)

function clearFilters() {
    search.value       = ''
    filterStatus.value = null
    filterRole.value   = null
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

watch(filterStatus, () => applyFilters())
watch(filterRole,   () => applyFilters())

function applyFilters() {
    router.get('/usuarios', {
        search: search.value || undefined,
        status: filterStatus.value ?? undefined,
        role:   filterRole.value   ?? undefined,
        page:   1,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

function goToPage(n: number) {
    router.get('/usuarios', {
        search: search.value || undefined,
        status: filterStatus.value ?? undefined,
        role:   filterRole.value   ?? undefined,
        page:   n,
    }, { preserveState: true, preserveScroll: false })
}

// ─── Opciones ─────────────────────────────────────────────────────────────────

const statusOptions = [
    { label: 'Pendiente', value: 'pending' },
    { label: 'Activo',    value: 'active' },
    { label: 'Bloqueado', value: 'blocked' },
]

const statusConfig: Record<string, { color: 'warning' | 'success' | 'error'; label: string }> = {
    pending: { color: 'warning', label: 'Pendiente' },
    active:  { color: 'success', label: 'Activo' },
    blocked: { color: 'error',   label: 'Bloqueado' },
}

const roleOptions = computed(() =>
    props.roles.map(r => ({ label: r.charAt(0).toUpperCase() + r.slice(1), value: r }))
)

// ─── Crear ────────────────────────────────────────────────────────────────────

const createOpen = ref(false)

const createForm = useForm({
    name:     '',
    email:    '',
    password: '',
    role:     '',
    status:   'active',
    notes:    '',
})

function openCreate() {
    createForm.reset()
    createForm.status = 'active'
    createOpen.value = true
}

function create() {
    createForm.post('/usuarios', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false
            createForm.reset()
            toast.add({ title: 'Usuario creado exitosamente', color: 'success' })
        },
    })
}

// ─── Editar ───────────────────────────────────────────────────────────────────

const editOpen  = ref(false)
const editingId = ref<number | null>(null)

const editForm = useForm({
    name:     '',
    email:    '',
    password: '',
    role:     '',
    status:   'active',
    notes:    '',
})

function openEdit(user: User) {
    editingId.value   = user.id
    editForm.name     = user.name
    editForm.email    = user.email
    editForm.password = ''
    editForm.role     = user.role ?? ''
    editForm.status   = user.status
    editForm.notes    = user.notes ?? ''
    editOpen.value    = true
}

function update() {
    if (!editingId.value) return
    editForm.put(`/usuarios/${editingId.value}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false
            toast.add({ title: 'Usuario actualizado exitosamente', color: 'success' })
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
    router.delete(`/usuarios/${deletingUser.value.id}`, {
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
            <UButton color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                Nuevo usuario
            </UButton>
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
        <div class="mb-4 flex flex-col items-start gap-3 sm:flex-row sm:items-center">
            <UInput
                v-model="search"
                placeholder="Buscar por nombre o email"
                icon="i-lucide-search"
                class="w-full sm:max-w-sm"
            />
            <USelect
                v-model="filterStatus"
                :items="[
                    { label: 'Pendientes', value: 'pending' },
                    { label: 'Activos',    value: 'active' },
                    { label: 'Bloqueados', value: 'blocked' },
                ]"
                placeholder="Por estado"
                class="w-full sm:w-44"
            />
            <USelect
                v-model="filterRole"
                :items="roleFilterItems"
                placeholder="Por rol"
                class="w-full sm:w-48"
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
                        <th class="px-4 py-3 text-left font-normal rk-text-muted">Email</th>
                        <th class="px-4 py-3 text-center font-normal rk-text-muted">Rol</th>
                        <th class="px-4 py-3 text-center font-normal rk-text-muted">Estado</th>
                        <th class="px-4 py-3 text-right font-normal rk-text-muted">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="user in props.users.data"
                        :key="user.id"
                        class="border-b last:border-0 rk-border-muted"
                    >
                        <td class="px-4 py-3 rk-text-strong">{{ user.name }}</td>
                        <td class="px-4 py-3 rk-text-muted">{{ user.email }}</td>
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
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(user)" />
                                <UButton icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="confirmDelete(user)" />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="props.users.data.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center rk-text-muted">
                            No se encontraron usuarios.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Paginación -->
        <div v-if="props.users.meta.last_page > 1" class="mt-4 flex justify-center">
            <UPagination
                :page="props.users.meta.current_page"
                :total="props.users.meta.total"
                :items-per-page="props.users.meta.per_page"
                active-color="neutral"
                @update:page="goToPage"
            />
        </div>

        <!-- ── Slideover: Crear ──────────────────────────────────────────── -->
        <USlideover v-model:open="createOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo usuario</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Nombre" :error="createForm.errors.name">
                            <UInput v-model="createForm.name" placeholder="Nombre completo" class="w-full" />
                        </UFormField>

                        <UFormField label="Email" :error="createForm.errors.email">
                            <UInput v-model="createForm.email" type="email" placeholder="correo@ejemplo.com" class="w-full" />
                        </UFormField>

                        <UFormField label="Contraseña" :error="createForm.errors.password">
                            <UInput v-model="createForm.password" type="password" placeholder="Mínimo 8 caracteres" class="w-full" />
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
                            <UTextarea v-model="createForm.notes" placeholder="Motivo u observaciones" :rows="3" class="w-full" />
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
                        <h2 class="text-base font-semibold rk-text-strong">Editar usuario</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Nombre" :error="editForm.errors.name">
                            <UInput v-model="editForm.name" placeholder="Nombre completo" class="w-full" />
                        </UFormField>

                        <UFormField label="Email" :error="editForm.errors.email">
                            <UInput v-model="editForm.email" type="email" placeholder="correo@ejemplo.com" class="w-full" />
                        </UFormField>

                        <UFormField label="Contraseña" :error="editForm.errors.password" hint="Dejar vacío para no cambiarla">
                            <UInput v-model="editForm.password" type="password" placeholder="Nueva contraseña" class="w-full" />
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
                            <UTextarea v-model="editForm.notes" placeholder="Motivo u observaciones" :rows="3" class="w-full" />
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
</template>
