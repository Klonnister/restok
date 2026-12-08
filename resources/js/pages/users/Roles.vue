<script setup lang="ts">
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/app/AppLayout.vue'

defineOptions({ layout: AppLayout })

interface RoleData {
    id:          number
    name:        string
    alias:       string | null
    permissions: string[]
}

const props = defineProps<{
    roles:   RoleData[]
    modules: string[]
    actions: string[]
}>()

// ─── Drawer ───────────────────────────────────────────────────────────────────

const drawerOpen  = ref(false)
const editingRole = ref<RoleData | null>(null)

const form = useForm({
    name:        '',
    alias:       '',
    permissions: [] as string[],
})

function openEdit(role: RoleData) {
    editingRole.value = role
    form.name         = role.name
    form.alias        = role.alias ?? ''
    form.permissions  = [...role.permissions]
    drawerOpen.value  = true
}

function isChecked(module: string, action: string) {
    return form.permissions.includes(`${module}.${action}`)
}

function togglePermission(module: string, action: string) {
    const key = `${module}.${action}`
    form.permissions = form.permissions.includes(key)
        ? form.permissions.filter(p => p !== key)
        : [...form.permissions, key]
}

function save() {
    if (!editingRole.value) return
    form.put(`/usuarios/roles/${editingRole.value.id}`, {
        preserveScroll: true,
        onSuccess: () => { drawerOpen.value = false },
    })
}

// ─── Labels ───────────────────────────────────────────────────────────────────

const moduleLabels: Record<string, string> = {
    categorias: 'Categorías',
    clientes:   'Clientes',
    combos:     'Combos',
    horario:    'Horario',
    marcas:     'Marcas',
    pedidos:    'Pedidos',
    productos:  'Productos',
    tipos:      'Tipos',
    usuarios:   'Usuarios',
    web:        'Web',
}

const actionLabels: Record<string, string> = {
    read:   'Ver',
    create: 'Crear',
    update: 'Editar',
    delete: 'Eliminar',
}
</script>

<template>
    <div class="p-8">

        <!-- Encabezado -->
        <div class="mb-6">
            <h1 class="text-2xl font-bold rk-text-strong">Roles</h1>
            <p class="text-sm rk-text-muted mt-1">Gestiona los roles y sus permisos de acceso</p>
        </div>

        <!-- Tabla -->
        <div class="rk-border-card rounded overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Nombre</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Alias</th>
                        <th class="text-right px-4 py-3 rk-text-muted font-normal">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="role in props.roles"
                        :key="role.id"
                        class="border-b rk-border-muted last:border-0"
                    >
                        <td class="px-4 py-3 rk-text-strong font-medium">{{ role.name }}</td>
                        <td class="px-4 py-3 rk-text-muted">{{ role.alias ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">
                            <UButton
                                icon="i-lucide-pencil"
                                size="xs"
                                color="neutral"
                                variant="ghost"
                                @click="openEdit(role)"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Drawer edición -->
        <USlideover v-model:open="drawerOpen" side="right">
            <template #content>
                <div class="flex flex-col h-full">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar rol</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="drawerOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5">

                        <!-- Nombre y alias -->
                        <UFormField label="Nombre del sistema" :error="form.errors.name">
                            <UInput v-model="form.name" class="w-full" />
                        </UFormField>
                        <UFormField label="Alias (nombre para mostrar)" :error="form.errors.alias">
                            <UInput v-model="form.alias" placeholder="Ej: Propietario" class="w-full" />
                        </UFormField>

                        <!-- Permisos -->
                        <div>
                            <p class="text-sm font-semibold rk-text-strong mb-3">Permisos</p>
                            <div class="rk-border-card rounded overflow-hidden">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="border-b rk-border-muted rk-bg-elevated">
                                            <th class="text-left px-3 py-2.5 rk-text-muted font-normal">Módulo</th>
                                            <th
                                                v-for="action in props.actions"
                                                :key="action"
                                                class="text-center px-3 py-2.5 rk-text-muted font-normal text-xs"
                                            >
                                                {{ actionLabels[action] ?? action }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr
                                            v-for="module in props.modules"
                                            :key="module"
                                            class="border-b rk-border-muted last:border-0 hover:rk-bg-elevated transition-colors"
                                        >
                                            <td class="px-3 py-2.5 rk-text-strong">
                                                {{ moduleLabels[module] ?? module }}
                                            </td>
                                            <td
                                                v-for="action in props.actions"
                                                :key="action"
                                                class="text-center px-3 py-2.5"
                                            >
                                                <input
                                                    type="checkbox"
                                                    :checked="isChecked(module, action)"
                                                    class="w-4 h-4 rounded accent-zinc-900 dark:accent-white cursor-pointer"
                                                    @change="togglePermission(module, action)"
                                                />
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="drawerOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="form.processing" @click="save">
                            Guardar cambios
                        </UButton>
                    </div>
                </div>
            </template>
        </USlideover>

    </div>
</template>
