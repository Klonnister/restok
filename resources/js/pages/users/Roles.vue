<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm, usePage, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/app/AppLayout.vue'
import PermissionMatrix from '@/components/PermissionMatrix.vue'
import RoleController from '@/actions/App/Http/Controllers/RoleController'

defineOptions({ layout: AppLayout })

interface RoleData {
    id:          number
    name:        string
    alias:       string | null
    permissions: string[]
}

interface PermissionGroup {
    module:      string
    permissions: string[]
}

const props = defineProps<{
    roles:            RoleData[]
    permissionGroups: PermissionGroup[]
}>()

const page = usePage<{ auth: { permissions: string[] } }>()

function can(permission: string): boolean {
    return (page.props.auth?.permissions ?? []).includes(permission)
}

// ─── Drawer crear ─────────────────────────────────────────────────────────────

const createOpen = ref(false)

const createForm = useForm({
    name:        '',
    alias:       '',
    permissions: [] as string[],
})

function openCreate() {
    createForm.reset()
    createOpen.value = true
}

function isCreateChecked(permKey: string) {
    return createForm.permissions.includes(permKey)
}

function toggleCreate(permKey: string) {
    createForm.permissions = createForm.permissions.includes(permKey)
        ? createForm.permissions.filter(p => p !== permKey)
        : [...createForm.permissions, permKey]
}

function create() {
    createForm.post(RoleController.store.url(), {
        preserveScroll: true,
        onSuccess: () => { createOpen.value = false },
    })
}

// ─── Drawer editar ────────────────────────────────────────────────────────────

const editOpen    = ref(false)
const editingRole = ref<RoleData | null>(null)

const editForm = useForm({
    name:        '',
    alias:       '',
    permissions: [] as string[],
})

function openEdit(role: RoleData) {
    editingRole.value    = role
    editForm.name        = role.name
    editForm.alias       = role.alias ?? ''
    editForm.permissions = [...role.permissions]
    editOpen.value       = true
}

function isEditChecked(permKey: string) {
    return editForm.permissions.includes(permKey)
}

function toggleEdit(permKey: string) {
    editForm.permissions = editForm.permissions.includes(permKey)
        ? editForm.permissions.filter(p => p !== permKey)
        : [...editForm.permissions, permKey]
}

function save() {
    if (!editingRole.value) return
    editForm.put(RoleController.update.url(editingRole.value.id), {
        preserveScroll: true,
        onSuccess: () => { editOpen.value = false },
    })
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

function destroy(role: RoleData) {
    router.delete(RoleController.destroy.url(role.id), { preserveScroll: true })
}

// ─── Labels ───────────────────────────────────────────────────────────────────

const moduleLabels: Record<string, string> = {
    products:   'Productos',
    categories: 'Categorías',
    brands:     'Marcas',
    types:      'Tipos',
    bundles:    'Combos',
    orders:     'Pedidos',
    customers:  'Clientes',
    web:        'Web',
    schedule:   'Horario',
    users:      'Usuarios',
    roles:      'Roles',
    ai:         'IA',
}

const actionLabels: Record<string, string> = {
    read:   'Ver',
    create: 'Crear',
    update: 'Editar',
    delete: 'Eliminar',
}

const specialPermissionLabels: Record<string, string> = {
    'orders.fulfill':      'Gestionar estado',
    'ai.text.create':      'Generar texto',
    'ai.image.create':     'Generar imagen',
    'ai.templates.create': 'Gestionar plantillas',
    'ai.tokens.read':      'Ver consumo de tokens',
    'ai.usage.read':       'Ver historial de uso',
}

const allPermissions = computed(() => props.permissionGroups.flatMap(g => g.permissions))

function selectAll(form: { permissions: string[] }) {
    form.permissions = [...allPermissions.value]
}

function deselectAll(form: { permissions: string[] }) {
    form.permissions = []
}

function toggleGroup(form: { permissions: string[] }, permissions: string[], check: boolean) {
    if (check) {
        const toAdd = permissions.filter(p => !form.permissions.includes(p))
        form.permissions = [...form.permissions, ...toAdd]
    } else {
        form.permissions = form.permissions.filter(p => !permissions.includes(p))
    }
}

const permissionLabels = computed<Record<string, string>>(() => {
    const labels: Record<string, string> = { ...specialPermissionLabels }

    for (const group of props.permissionGroups) {
        const modLabel = (moduleLabels[group.module] ?? group.module).toLowerCase()
        for (const permKey of group.permissions) {
            if (labels[permKey]) continue
            const action = permKey.split('.')[1]
            const actionLabel = actionLabels[action]
            labels[permKey] = actionLabel ? `${actionLabel} ${modLabel}` : permKey
        }
    }

    return labels
})
</script>

<template>
    <div class="p-8">

        <!-- Encabezado -->
        <div class="flex items-start justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold rk-text-strong">Roles</h1>
                <p class="text-sm rk-text-muted mt-1">Gestiona los roles y sus permisos de acceso</p>
            </div>
            <UButton
                v-if="can('roles.create')"
                color="neutral"
                variant="solid"
                icon="i-lucide-plus"
                @click="openCreate"
            >
                Nuevo rol
            </UButton>
        </div>

        <!-- Tabla -->
        <div class="rk-border-card rounded overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Alias</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Nombre</th>
                        <th class="text-right px-4 py-3 rk-text-muted font-normal">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="role in props.roles"
                        :key="role.id"
                        class="border-b rk-border-muted last:border-0"
                    >
                        <td class="px-4 py-3 rk-text-strong font-medium">{{ role.alias ?? '—' }}</td>
                        <td class="px-4 py-3 rk-text-muted">{{ role.name }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton
                                    v-if="can('roles.update')"
                                    icon="i-lucide-pencil"
                                    size="xs"
                                    color="neutral"
                                    variant="ghost"
                                    @click="openEdit(role)"
                                />
                                <UButton
                                    v-if="can('roles.delete')"
                                    icon="i-lucide-trash-2"
                                    size="xs"
                                    color="error"
                                    variant="ghost"
                                    @click="destroy(role)"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="props.roles.length === 0">
                        <td colspan="3" class="px-4 py-8 text-center rk-text-muted">No hay roles configurados.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- ── Drawer: Crear ──────────────────────────────────────────────── -->
        <USlideover v-model:open="createOpen" side="right">
            <template #content>
                <div class="flex flex-col h-full">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo rol</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>
                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5">
                        <UFormField label="Alias (nombre para mostrar)" :error="createForm.errors.alias">
                            <UInput v-model="createForm.alias" placeholder="Ej: Cajero" class="w-full" />
                        </UFormField>
                        <UFormField label="Nombre del sistema" :error="createForm.errors.name">
                            <UInput v-model="createForm.name" placeholder="Ej: cashier" class="w-full" />
                        </UFormField>
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <p class="text-sm font-semibold rk-text-strong">Permisos</p>
                                <div class="flex items-center gap-0.5">
                                    <UButton size="xs" variant="link" color="neutral" @click="selectAll(createForm)">Seleccionar todo</UButton>
                                    <span class="rk-text-muted text-xs">·</span>
                                    <UButton size="xs" variant="link" color="neutral" @click="deselectAll(createForm)">Ninguno</UButton>
                                </div>
                            </div>
                            <PermissionMatrix
                                :permission-groups="props.permissionGroups"
                                :module-labels="moduleLabels"
                                :permission-labels="permissionLabels"
                                :is-checked="isCreateChecked"
                                :toggle="toggleCreate"
                                :toggle-group="(perms, check) => toggleGroup(createForm, perms, check)"
                            />
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="createOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="createForm.processing" @click="create">
                            Guardar
                        </UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Drawer: Editar ─────────────────────────────────────────────── -->
        <USlideover v-model:open="editOpen" side="right">
            <template #content>
                <div class="flex flex-col h-full">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar rol</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>
                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5">
                        <UFormField label="Alias (nombre para mostrar)" :error="editForm.errors.alias">
                            <UInput v-model="editForm.alias" placeholder="Ej: Propietario" class="w-full" />
                        </UFormField>
                        <UFormField label="Nombre del sistema" :error="editForm.errors.name">
                            <UInput v-model="editForm.name" class="w-full" />
                        </UFormField>
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <p class="text-sm font-semibold rk-text-strong">Permisos</p>
                                <div class="flex items-center gap-0.5">
                                    <UButton size="xs" variant="link" color="neutral" @click="selectAll(editForm)">Seleccionar todo</UButton>
                                    <span class="rk-text-muted text-xs">·</span>
                                    <UButton size="xs" variant="link" color="neutral" @click="deselectAll(editForm)">Ninguno</UButton>
                                </div>
                            </div>
                            <PermissionMatrix
                                :permission-groups="props.permissionGroups"
                                :module-labels="moduleLabels"
                                :permission-labels="permissionLabels"
                                :is-checked="isEditChecked"
                                :toggle="toggleEdit"
                                :toggle-group="(perms, check) => toggleGroup(editForm, perms, check)"
                            />
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="editOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="editForm.processing" @click="save">
                            Guardar cambios
                        </UButton>
                    </div>
                </div>
            </template>
        </USlideover>

    </div>
</template>
