<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import { useBreakpoints, breakpointsTailwind } from '@vueuse/core'
import AppLayout from '@/layouts/app/AppLayout.vue'
import type { Coupon } from '@/types'
import { usePermissions } from '@/composables/usePermissions'

defineOptions({ layout: AppLayout })

const toast = useToast()
const { can } = usePermissions()

// ─── Types ────────────────────────────────────────────────────────────────────

interface PaginationMeta {
    current_page: number
    last_page: number
    per_page: number
    total: number
}

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    coupons: { data: Coupon[]; meta: PaginationMeta }
    filters: { search?: string; status?: string }
}>()

// ─── Responsive ───────────────────────────────────────────────────────────────

const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('lg')
const slideoverSide = computed(() =>
    isMobile.value ? ('bottom' as const) : ('right' as const),
)
const slideoverUi = computed(() =>
    isMobile.value ? { content: 'rounded-t-2xl' } : {},
)

// ─── Filtros ──────────────────────────────────────────────────────────────────

const search = ref(props.filters.search ?? '')
const statusFilter = ref<string | null>(props.filters.status ?? null)

const statusOptions = [
    { label: 'Disponible', value: 'available' },
    { label: 'Usado', value: 'used' },
]

const hasActiveFilters = computed(() => !!search.value || statusFilter.value !== null)

function clearFilters() {
    search.value = ''
    statusFilter.value = null
    applyFilters()
}

let searchTimer: ReturnType<typeof setTimeout> | undefined

watch(search, () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(applyFilters, 350)
})

function applyFilters() {
    router.get(
        '/cupones',
        {
            search: search.value || undefined,
            status: statusFilter.value ?? undefined,
        },
        { preserveState: true, replace: true },
    )
}

function goToPage(page: number) {
    router.get(
        '/cupones',
        {
            page,
            search: search.value || undefined,
            status: statusFilter.value ?? undefined,
        },
        { preserveState: true },
    )
}

// ─── Utils ────────────────────────────────────────────────────────────────────

function formatDate(iso: string | null): string {
    if (!iso) return '—'
    return new Date(iso).toLocaleDateString('es-GT', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    })
}

function generateCode(): string {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'
    return Array.from({ length: 6 }, () =>
        chars[Math.floor(Math.random() * chars.length)],
    ).join('')
}

// ─── Create ───────────────────────────────────────────────────────────────────

const createOpen = ref(false)
const createForm = useForm({ code: '', discount: '' as unknown as number })

function openCreate() {
    createForm.reset()
    createForm.code = generateCode()
    createOpen.value = true
}

function create() {
    createForm.post('/cupones', {
        onSuccess: () => {
            createOpen.value = false
            toast.add({ title: 'Cupón creado exitosamente', color: 'success' })
        },
    })
}

// ─── Edit ─────────────────────────────────────────────────────────────────────

const editOpen = ref(false)
const editingCoupon = ref<Coupon | null>(null)
const editForm = useForm({ code: '', discount: '' as unknown as number })

function openEdit(coupon: Coupon) {
    editingCoupon.value = coupon
    editForm.code = coupon.code
    editForm.discount = coupon.discount
    editOpen.value = true
}

function update() {
    if (!editingCoupon.value) return
    editForm.put(`/cupones/${editingCoupon.value.id}`, {
        onSuccess: () => {
            editOpen.value = false
            toast.add({ title: 'Cupón actualizado exitosamente', color: 'success' })
        },
    })
}

// ─── Delete ───────────────────────────────────────────────────────────────────

const deleteId = ref<number | null>(null)
const deleteModal = ref(false)

function confirmDelete(id: number) {
    deleteId.value = id
    deleteModal.value = true
}

function destroy() {
    if (!deleteId.value) return
    router.delete(`/cupones/${deleteId.value}`, {
        onSuccess: () => {
            deleteModal.value = false
            toast.add({ title: 'Cupón eliminado', color: 'neutral' })
        },
    })
}
</script>

<template>
    <div class="p-4 lg:p-8">
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold rk-text-strong">Cupones</h1>
                <p class="text-sm rk-text-muted">
                    {{ coupons.meta.total }} cupón{{ coupons.meta.total === 1 ? '' : 'es' }}
                </p>
            </div>
            <UButton
                v-if="can('coupons.create')"
                icon="i-lucide-plus"
                label="Nuevo cupón"
                @click="openCreate"
            />
        </div>

        <!-- Filtros -->
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <UInput
                v-model="search"
                icon="i-lucide-search"
                placeholder="Buscar por código..."
                class="w-full sm:w-56"
            />
            <USelect
                v-model="statusFilter"
                :items="statusOptions"
                placeholder="Todos"
                class="w-40"
                @update:model-value="applyFilters"
            />
            <UButton
                v-if="hasActiveFilters"
                icon="i-lucide-x"
                variant="ghost"
                color="neutral"
                label="Limpiar"
                @click="clearFilters"
            />
        </div>

        <!-- Tabla -->
        <div class="overflow-x-auto rounded-lg border rk-border-card rk-bg-elevated">
            <table class="w-full min-w-[500px] text-sm">
                <thead>
                    <tr class="border-b rk-border-muted text-xs uppercase tracking-wider rk-text-muted">
                        <th class="px-4 py-3 text-left font-medium">Código</th>
                        <th class="px-4 py-3 text-left font-medium">Descuento</th>
                        <th class="px-4 py-3 text-left font-medium">Estado</th>
                        <th class="px-4 py-3 text-left font-medium">Usado el</th>
                        <th class="px-4 py-3 text-right font-medium">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y rk-divide-muted">
                    <tr v-if="coupons.data.length === 0">
                        <td colspan="5" class="px-4 py-10 text-center rk-text-muted">
                            No hay cupones
                        </td>
                    </tr>
                    <tr
                        v-for="coupon in coupons.data"
                        :key="coupon.id"
                        class="transition-colors hover:rk-bg-card"
                    >
                        <td class="px-4 py-3">
                            <span class="font-mono font-semibold tracking-widest rk-text-strong">
                                {{ coupon.code }}
                            </span>
                        </td>
                        <td class="px-4 py-3 rk-text-strong">
                            {{ coupon.discount }}%
                        </td>
                        <td class="px-4 py-3">
                            <UBadge
                                :label="coupon.used_at ? 'Usado' : 'Disponible'"
                                :color="coupon.used_at ? 'neutral' : 'success'"
                                variant="subtle"
                                size="sm"
                            />
                        </td>
                        <td class="px-4 py-3 rk-text-muted">
                            {{ formatDate(coupon.used_at) }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <UButton
                                    v-if="can('coupons.update')"
                                    icon="i-lucide-pencil"
                                    size="xs"
                                    color="neutral"
                                    variant="ghost"
                                    @click="openEdit(coupon)"
                                />
                                <UButton
                                    v-if="can('coupons.delete')"
                                    icon="i-lucide-trash-2"
                                    size="xs"
                                    color="error"
                                    variant="ghost"
                                    @click="confirmDelete(coupon.id)"
                                />
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Paginación -->
        <div v-if="coupons.meta.last_page > 1" class="mt-4 flex justify-center">
            <UPagination
                :model-value="coupons.meta.current_page"
                :total="coupons.meta.total"
                :page-count="coupons.meta.per_page"
                @update:model-value="goToPage"
            />
        </div>

        <!-- Slideover crear -->
        <USlideover
            v-model:open="createOpen"
            :side="slideoverSide"
            :ui="slideoverUi"
            title="Nuevo cupón"
        >
            <template #body>
                <div class="space-y-5 p-4">
                    <UFormField label="Código" :error="createForm.errors.code">
                        <div class="flex gap-2">
                            <UInput
                                v-model="createForm.code"
                                class="flex-1 font-mono uppercase"
                                maxlength="10"
                                placeholder="Ej. VERANO24"
                            />
                            <UButton
                                icon="i-lucide-refresh-cw"
                                color="neutral"
                                variant="outline"
                                title="Generar código aleatorio"
                                @click="createForm.code = generateCode()"
                            />
                        </div>
                    </UFormField>

                    <UFormField label="Descuento (%)" :error="createForm.errors.discount">
                        <UInput
                            v-model.number="createForm.discount"
                            type="number"
                            min="1"
                            max="100"
                            placeholder="10"
                        >
                            <template #trailing>
                                <span class="rk-text-muted text-sm">%</span>
                            </template>
                        </UInput>
                    </UFormField>
                </div>
            </template>
            <template #footer>
                <div class="flex justify-end gap-3 p-4">
                    <UButton
                        label="Cancelar"
                        color="neutral"
                        variant="outline"
                        @click="createOpen = false"
                    />
                    <UButton
                        label="Crear cupón"
                        :loading="createForm.processing"
                        @click="create"
                    />
                </div>
            </template>
        </USlideover>

        <!-- Slideover editar -->
        <USlideover
            v-model:open="editOpen"
            :side="slideoverSide"
            :ui="slideoverUi"
            :title="`Editar cupón ${editingCoupon?.code ?? ''}`"
        >
            <template #body>
                <div class="space-y-5 p-4">
                    <UFormField label="Código" :error="editForm.errors.code">
                        <div class="flex gap-2">
                            <UInput
                                v-model="editForm.code"
                                class="flex-1 font-mono uppercase"
                                maxlength="10"
                                placeholder="Ej. VERANO24"
                            />
                            <UButton
                                icon="i-lucide-refresh-cw"
                                color="neutral"
                                variant="outline"
                                title="Generar código aleatorio"
                                @click="editForm.code = generateCode()"
                            />
                        </div>
                    </UFormField>

                    <UFormField label="Descuento (%)" :error="editForm.errors.discount">
                        <UInput
                            v-model.number="editForm.discount"
                            type="number"
                            min="1"
                            max="100"
                            placeholder="10"
                        >
                            <template #trailing>
                                <span class="rk-text-muted text-sm">%</span>
                            </template>
                        </UInput>
                    </UFormField>
                </div>
            </template>
            <template #footer>
                <div class="flex justify-end gap-3 p-4">
                    <UButton
                        label="Cancelar"
                        color="neutral"
                        variant="outline"
                        @click="editOpen = false"
                    />
                    <UButton
                        label="Guardar cambios"
                        :loading="editForm.processing"
                        @click="update"
                    />
                </div>
            </template>
        </USlideover>

        <!-- Modal eliminar -->
        <UModal v-model:open="deleteModal" title="Eliminar cupón">
            <template #body>
                <p class="rk-text-muted text-sm">
                    ¿Estás seguro de que deseas eliminar este cupón? Esta acción no se puede deshacer.
                </p>
            </template>
            <template #footer>
                <div class="flex justify-end gap-3">
                    <UButton
                        label="Cancelar"
                        color="neutral"
                        variant="outline"
                        @click="deleteModal = false"
                    />
                    <UButton label="Eliminar" color="error" @click="destroy" />
                </div>
            </template>
        </UModal>
    </div>
</template>
