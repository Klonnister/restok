<script setup lang="ts">
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/app/AppLayout.vue'

defineOptions({ layout: AppLayout })

interface RoleData {
    id:          number
    name:        string
    permissions: string[]
}

const props = defineProps<{
    roles:   RoleData[]
    modules: string[]
    actions: string[]
}>()

const activeRole = ref(
    props.roles.find(r => r.name !== 'dev')?.name ?? props.roles[0]?.name
)

const forms = Object.fromEntries(
    props.roles
        .filter(r => r.name !== 'dev')
        .map(r => [r.name, useForm({ permissions: [...r.permissions] })])
)

function isChecked(roleName: string, module: string, action: string) {
    return forms[roleName]?.permissions.includes(`${module}.${action}`) ?? false
}

function togglePermission(roleName: string, module: string, action: string) {
    const form = forms[roleName]
    if (!form) return
    const key = `${module}.${action}`
    form.permissions = form.permissions.includes(key)
        ? form.permissions.filter((p: string) => p !== key)
        : [...form.permissions, key]
}

function save(role: RoleData) {
    forms[role.name].put(`/usuarios/roles/${role.id}`, { preserveScroll: true })
}

const roleLabels: Record<string, string> = {
    dev:   'Dev',
    owner: 'Owner',
    staff: 'Staff',
}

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
            <h1 class="text-2xl font-bold rk-text-strong">Roles y permisos</h1>
            <p class="text-sm rk-text-muted mt-1">Configura qué puede hacer cada rol en el sistema</p>
        </div>

        <!-- Selector de rol -->
        <div class="flex gap-1 mb-6 p-1 rk-bg-elevated rounded-lg w-fit border rk-border-card">
            <button
                v-for="role in props.roles"
                :key="role.name"
                class="px-4 py-1.5 rounded text-sm font-medium transition-colors"
                :class="activeRole === role.name
                    ? 'rk-bg-surface rk-text-strong shadow-sm'
                    : 'rk-text-muted hover:rk-text-strong'"
                @click="activeRole = role.name"
            >
                {{ roleLabels[role.name] ?? role.name }}
            </button>
        </div>

        <!-- Matriz de permisos -->
        <template v-for="role in props.roles" :key="role.name">
            <div v-show="activeRole === role.name">
                <div class="rk-border-card rounded overflow-hidden">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b rk-border-muted rk-bg-elevated">
                                <th class="text-left px-4 py-3 rk-text-muted font-normal w-44">Módulo</th>
                                <th
                                    v-for="action in props.actions"
                                    :key="action"
                                    class="text-center px-6 py-3 rk-text-muted font-normal"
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
                                <td class="px-4 py-3 rk-text-strong font-medium">
                                    {{ moduleLabels[module] ?? module }}
                                </td>
                                <td
                                    v-for="action in props.actions"
                                    :key="action"
                                    class="px-6 py-3 text-center"
                                >
                                    <input
                                        type="checkbox"
                                        :checked="role.name === 'dev' || isChecked(role.name, module, action)"
                                        :disabled="role.name === 'dev'"
                                        class="w-4 h-4 rounded accent-zinc-900 dark:accent-white disabled:opacity-40 cursor-pointer disabled:cursor-default"
                                        @change="togglePermission(role.name, module, action)"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Footer -->
                <div class="mt-4 flex items-center justify-between">
                    <p v-if="role.name === 'dev'" class="text-xs rk-text-muted">
                        El rol dev tiene acceso total y no puede modificarse.
                    </p>
                    <span v-else />
                    <UButton
                        v-if="role.name !== 'dev'"
                        color="neutral"
                        variant="solid"
                        :loading="forms[role.name]?.processing"
                        @click="save(role)"
                    >
                        Guardar cambios
                    </UButton>
                </div>
            </div>
        </template>

    </div>
</template>
