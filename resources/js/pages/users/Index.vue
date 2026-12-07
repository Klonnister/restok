<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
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

// ─── Filtros server-side ─────────────────────────────────────────────────────

const search     = ref(props.filters.search ?? '')
const filterStatus = ref(props.filters.status ?? 'all')
const filterRole   = ref(props.filters.role ?? 'all')

const statusFilterItems = [
    { label: 'Todos',       value: 'all' },
    { label: 'Pendientes',  value: 'pending' },
    { label: 'Activos',     value: 'active' },
    { label: 'Bloqueados',  value: 'blocked' },
]

const roleFilterItems = computed(() => [
    { label: 'Todos los roles', value: 'all' },
    ...props.roles.map(r => ({ label: r, value: r })),
])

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
        status: filterStatus.value !== 'all' ? filterStatus.value : undefined,
        role:   filterRole.value !== 'all' ? filterRole.value : undefined,
        page:   1,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

function goToPage(n: number) {
    router.get('/usuarios', {
        search: search.value || undefined,
        status: filterStatus.value !== 'all' ? filterStatus.value : undefined,
        role:   filterRole.value !== 'all' ? filterRole.value : undefined,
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

const editOpen   = ref(false)
const editingId  = ref<number | null>(null)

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

function destroy(user: User) {
    router.delete(`/usuarios/${user.id}`, {
        preserveScroll: true,
        onSuccess: () => { toast.add({ title: 'Usuario eliminado', color: 'neutral' }) },
    })
}
</script>

<template>
    <div class="p-8">

        <!-- Encabezado -->
        <div class="flex items-start justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold rk-text-strong">Usuarios</h1>
                <p class="text-sm rk-text-muted mt-1">Gestión de acceso a la plataforma</p>
            </div>
            <UButton color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                Nuevo usuario
            </UButton>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-4 gap-4 mb-6">
            <StatCard
                v-for="stat in stats"
                :key="stat.label"
                :label="stat.label"
                :value="stat.value"
            />
        </div>

        <!-- Filtros -->
        <div class="flex gap-3 mb-4">
            <UInput
                v-model="search"
                placeholder="Buscar por nombre o email"
                icon="i-lucide-search"
                class="max-w-sm"
            />
            <USelect
                v-model="filterStatus"
                :items="statusFilterItems"
                class="w-44"
            />
            <USelect
                v-model="filterRole"
                :items="roleFilterItems"
                class="w-48"
            />
        </div>

        <!-- Tabla -->
        <div class="rk-border-card rounded overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Nombre</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Email</th>
                        <th class="text-center px-4 py-3 rk-text-muted font-normal">Rol</th>
                        <th class="text-center px-4 py-3 rk-text-muted font-normal">Estado</th>
                        <th class="text-right px-4 py-3 rk-text-muted font-normal">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="user in props.users.data"
                        :key="user.id"
                        class="border-b rk-border-muted last:border-0"
                    >
                        <td class="px-4 py-3 rk-text-strong">{{ user.name }}</td>
                        <td class="px-4 py-3 rk-text-muted">{{ user.email }}</td>
                        <td class="px-4 py-3 text-center">
                            <span v-if="user.role" class="rk-text-muted capitalize">{{ user.role }}</span>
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
                                <UButton
                                    icon="i-lucide-pencil"
                                    size="xs"
                                    color="neutral"
                                    variant="ghost"
                                    @click="openEdit(user)"
                                />
                                <UButton
                                    icon="i-lucide-trash-2"
                                    size="xs"
                                    color="error"
                                    variant="ghost"
                                    @click="destroy(user)"
                                />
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
        <USlideover v-model:open="createOpen">
            <template #content>
                <div class="flex flex-col h-full">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo usuario</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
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

                    <div class="flex justify-end gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="createOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="createForm.processing" @click="create">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Editar ──────────────────────────────────────────── -->
        <USlideover v-model:open="editOpen">
            <template #content>
                <div class="flex flex-col h-full">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar usuario</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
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

                    <div class="flex justify-end gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="editOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="editForm.processing" @click="update">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

    </div>
</template>
