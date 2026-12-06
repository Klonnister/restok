<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import type { Customer } from '@/types'

defineOptions({ layout: AppLayout })

const toast = useToast()

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    customers: Customer[]
}>()

// ─── Stats ────────────────────────────────────────────────────────────────────

const stats = computed(() => [
    { label: 'Clientes',   value: props.customers.length },
    { label: 'Activos',    value: props.customers.filter(c => c.status === 'active').length },
    { label: 'Bloqueados', value: props.customers.filter(c => c.status === 'blocked').length },
])

// ─── Búsqueda ─────────────────────────────────────────────────────────────────

const search = ref('')

const filtered = computed(() => {
    const q = search.value.toLowerCase()
    if (!q) return props.customers
    return props.customers.filter(c =>
        c.name.toLowerCase().includes(q) ||
        c.phone.toLowerCase().includes(q) ||
        (c.email ?? '').toLowerCase().includes(q)
    )
})

// ─── Status ───────────────────────────────────────────────────────────────────

const statusOptions = [
    { label: 'Activo',    value: 'active' },
    { label: 'Bloqueado', value: 'blocked' },
]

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

const editOpen = ref(false)
const editingId = ref<number | null>(null)

const editForm = useForm({
    name:   '',
    phone:  '',
    email:  '',
    status: 'active',
    notes:  '',
})

function openEdit(customer: Customer) {
    editingId.value  = customer.id
    editForm.name    = customer.name
    editForm.phone   = customer.phone
    editForm.email   = customer.email ?? ''
    editForm.status  = customer.status
    editForm.notes   = customer.notes ?? ''
    editOpen.value   = true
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

function destroy(customer: Customer) {
    router.delete(`/clientes/${customer.id}`, {
        preserveScroll: true,
        onSuccess: () => { toast.add({ title: 'Cliente eliminado', color: 'neutral' }) },
    })
}
</script>

<template>
    <div class="p-8">

        <!-- Encabezado -->
        <div class="flex items-start justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold rk-text-strong">Clientes</h1>
                <p class="text-sm rk-text-muted mt-1">Gestión de clientes registrados</p>
            </div>
            <UButton color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                Nuevo cliente
            </UButton>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-3 gap-4 mb-6">
            <StatCard
                v-for="stat in stats"
                :key="stat.label"
                :label="stat.label"
                :value="stat.value"
            />
        </div>

        <!-- Buscador -->
        <div class="mb-4">
            <UInput
                v-model="search"
                placeholder="Buscar por nombre, teléfono o email"
                icon="i-lucide-search"
                class="max-w-sm"
            />
        </div>

        <!-- Tabla -->
        <div class="rk-border-card rounded overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Nombre</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Teléfono</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Email</th>
                        <th class="text-center px-4 py-3 rk-text-muted font-normal">Estado</th>
                        <th class="text-right px-4 py-3 rk-text-muted font-normal">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="customer in filtered"
                        :key="customer.id"
                        class="border-b rk-border-muted last:border-0"
                    >
                        <td class="px-4 py-3 rk-text-strong">{{ customer.name }}</td>
                        <td class="px-4 py-3 rk-text-muted">{{ customer.phone }}</td>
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
                                <UButton
                                    icon="i-lucide-pencil"
                                    size="xs"
                                    color="neutral"
                                    variant="ghost"
                                    @click="openEdit(customer)"
                                />
                                <UButton
                                    icon="i-lucide-trash-2"
                                    size="xs"
                                    color="error"
                                    variant="ghost"
                                    @click="destroy(customer)"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="filtered.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center rk-text-muted">
                            No se encontraron clientes.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- ── Slideover: Crear ──────────────────────────────────────────── -->
        <USlideover v-model:open="createOpen">
            <template #content>
                <div class="flex flex-col h-full">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo cliente</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                        <UFormField label="Nombre" :error="createForm.errors.name">
                            <UInput v-model="createForm.name" placeholder="Nombre completo" class="w-full" />
                        </UFormField>

                        <UFormField label="Teléfono" :error="createForm.errors.phone">
                            <UInput v-model="createForm.phone" placeholder="Número de teléfono" class="w-full" />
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

                    <div class="flex justify-end gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="createOpen = false">
                            Cancelar
                        </UButton>
                        <UButton color="neutral" variant="solid" :loading="createForm.processing" @click="create">
                            Guardar
                        </UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Editar ──────────────────────────────────────────── -->
        <USlideover v-model:open="editOpen">
            <template #content>
                <div class="flex flex-col h-full">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar cliente</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                        <UFormField label="Nombre" :error="editForm.errors.name">
                            <UInput v-model="editForm.name" placeholder="Nombre completo" class="w-full" />
                        </UFormField>

                        <UFormField label="Teléfono" :error="editForm.errors.phone">
                            <UInput v-model="editForm.phone" placeholder="Número de teléfono" class="w-full" />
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

                    <div class="flex justify-end gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="editOpen = false">
                            Cancelar
                        </UButton>
                        <UButton color="neutral" variant="solid" :loading="editForm.processing" @click="update">
                            Guardar
                        </UButton>
                    </div>
                </div>
            </template>
        </USlideover>

    </div>
</template>
