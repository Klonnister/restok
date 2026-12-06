<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import ImageUpload from '@/components/ImageUpload.vue'
import type { Brand } from '@/types'

defineOptions({ layout: AppLayout })

const toast = useToast()

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    brands: Brand[]
}>()

// ─── Stats ────────────────────────────────────────────────────────────────────

const stats = computed(() => [
    { label: 'Marcas',    value: props.brands.length },
    { label: 'Activas',   value: props.brands.filter(b => b.is_active).length },
    { label: 'Inactivas', value: props.brands.filter(b => !b.is_active).length },
])

// ─── Búsqueda ─────────────────────────────────────────────────────────────────

const search = ref('')

const filtered = computed(() => {
    const q = search.value.toLowerCase()
    if (!q) return props.brands
    return props.brands.filter(b => b.name.toLowerCase().includes(q))
})

// ─── Crear ────────────────────────────────────────────────────────────────────

const createOpen = ref(false)

const createForm = useForm({
    name:      '',
    is_active: true,
    image:     null as File | null,
})

function openCreate() {
    createForm.reset()
    createOpen.value = true
}

function create() {
    createForm.post('/marcas', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false
            createForm.reset()
            toast.add({ title: 'Marca creada exitosamente', color: 'success' })
        },
    })
}

// ─── Editar ───────────────────────────────────────────────────────────────────

const editOpen = ref(false)
const editingId = ref<number | null>(null)

const editForm = useForm({
    name:      '',
    is_active: true,
    image:     null as File | null,
})

function openEdit(brand: Brand) {
    editingId.value    = brand.id
    editForm.name      = brand.name
    editForm.is_active = brand.is_active
    editForm.image     = null
    editOpen.value     = true
}

function update() {
    if (!editingId.value) return
    editForm.transform(data => ({ ...data, _method: 'put' }))
        .post(`/marcas/${editingId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                editOpen.value = false
                toast.add({ title: 'Marca actualizada exitosamente', color: 'success' })
            },
        })
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

function destroy(brand: Brand) {
    router.delete(`/marcas/${brand.id}`, {
        preserveScroll: true,
        onSuccess: () => { toast.add({ title: 'Marca eliminada', color: 'neutral' }) },
    })
}
</script>

<template>
    <div class="p-8">

        <!-- Encabezado -->
        <div class="flex items-start justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold rk-text-strong">Marcas</h1>
                <p class="text-sm rk-text-muted mt-1">Marcas disponibles para los productos</p>
            </div>
            <UButton color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                Nueva marca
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
                placeholder="Buscar marca"
                icon="i-lucide-search"
                class="max-w-sm"
            />
        </div>

        <!-- Tabla -->
        <div class="rk-border-card rounded overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="w-14 px-4 py-3"></th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Nombre</th>
                        <th class="text-center px-4 py-3 rk-text-muted font-normal">Activa</th>
                        <th class="text-right px-4 py-3 rk-text-muted font-normal">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="brand in filtered"
                        :key="brand.id"
                        class="border-b rk-border-muted last:border-0"
                    >
                        <td class="px-4 py-3">
                            <div class="w-9 h-9 rounded-lg overflow-hidden rk-border-card flex items-center justify-center shrink-0">
                                <img
                                    v-if="brand.logo_url"
                                    :src="brand.logo_url"
                                    :alt="brand.name"
                                    class="w-full h-full object-contain"
                                />
                                <UIcon v-else name="i-lucide-image" class="w-4 h-4 rk-text-muted" />
                            </div>
                        </td>
                        <td class="px-4 py-3 rk-text-strong">{{ brand.name }}</td>
                        <td class="px-4 py-3 text-center">
                            <UBadge
                                :color="brand.is_active ? 'success' : 'neutral'"
                                variant="subtle"
                                size="sm"
                            >
                                {{ brand.is_active ? 'Sí' : 'No' }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton
                                    icon="i-lucide-pencil"
                                    size="xs"
                                    color="neutral"
                                    variant="ghost"
                                    @click="openEdit(brand)"
                                />
                                <UButton
                                    icon="i-lucide-trash-2"
                                    size="xs"
                                    color="error"
                                    variant="ghost"
                                    @click="destroy(brand)"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="filtered.length === 0">
                        <td colspan="4" class="px-4 py-8 text-center rk-text-muted">
                            No se encontraron marcas.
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
                        <h2 class="text-base font-semibold rk-text-strong">Nueva marca</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                        <UFormField label="Nombre" :error="createForm.errors.name">
                            <UInput v-model="createForm.name" placeholder="Nombre de la marca" class="w-full" />
                        </UFormField>

                        <UFormField label="Logo" :error="createForm.errors.image">
                            <ImageUpload v-model="createForm.image" />
                        </UFormField>

                        <UFormField label="Activa">
                            <USwitch v-model="createForm.is_active" />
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
                        <h2 class="text-base font-semibold rk-text-strong">Editar marca</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                        <UFormField label="Nombre" :error="editForm.errors.name">
                            <UInput v-model="editForm.name" placeholder="Nombre de la marca" class="w-full" />
                        </UFormField>

                        <UFormField label="Logo" :error="editForm.errors.image">
                            <ImageUpload
                                v-model="editForm.image"
                                :current-url="props.brands.find(b => b.id === editingId)?.logo_url"
                            />
                        </UFormField>

                        <UFormField label="Activa">
                            <USwitch v-model="editForm.is_active" />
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
