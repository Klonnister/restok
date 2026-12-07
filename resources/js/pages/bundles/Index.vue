<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import type { Bundle } from '@/types'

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
    bundles: { data: Bundle[], meta: PaginationMeta }
    filters: { search?: string; is_active?: string }
    stats:   { total: number; active: number; inactive: number }
}>()

// ─── Stats ────────────────────────────────────────────────────────────────────

const statCards = computed(() => [
    { label: 'Combos',    value: props.stats.total },
    { label: 'Activos',   value: props.stats.active },
    { label: 'Inactivos', value: props.stats.inactive },
])

// ─── Filtros server-side ─────────────────────────────────────────────────────

const search         = ref(props.filters.search ?? '')
const isActiveFilter = ref(props.filters.is_active ?? 'all')

const isActiveFilterItems = [
    { label: 'Todos',     value: 'all' },
    { label: 'Activos',   value: '1' },
    { label: 'Inactivos', value: '0' },
]

let searchTimer: ReturnType<typeof setTimeout>

watch(search, () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(applyFilters, 350)
})

watch(isActiveFilter, applyFilters)

function applyFilters() {
    router.get('/combos', {
        search:    search.value || undefined,
        is_active: isActiveFilter.value !== 'all' ? isActiveFilter.value : undefined,
        page:      1,
    }, { preserveState: true, preserveScroll: true, replace: true })
}

function goToPage(n: number) {
    router.get('/combos', {
        search:    search.value || undefined,
        is_active: isActiveFilter.value !== 'all' ? isActiveFilter.value : undefined,
        page:      n,
    }, { preserveState: true, preserveScroll: false })
}

// ─── Búsqueda asíncrona de productos ─────────────────────────────────────────

type ProductOption = { id: number; name: string; thumbnail_url: string | null }

const searchQuery    = ref('')
const searchResults  = ref<ProductOption[]>([])
const isSearching    = ref(false)
const productsCache  = ref<Record<number, ProductOption>>({})
let   searchDebounce: ReturnType<typeof setTimeout> | undefined

function scheduleSearch(excludeIds: number[]) {
    clearTimeout(searchDebounce)
    searchResults.value = []

    if (searchQuery.value.length < 3) {
        isSearching.value = false
        return
    }

    isSearching.value = true
    searchDebounce = setTimeout(async () => {
        try {
            const res  = await fetch(`/api/productos/buscar?q=${encodeURIComponent(searchQuery.value)}`)
            const data = await res.json() as ProductOption[]
            data.forEach(p => { productsCache.value[p.id] = p })
            searchResults.value = data.filter(p => !excludeIds.includes(p.id))
        } finally {
            isSearching.value = false
        }
    }, 350)
}

function clearSearch() {
    clearTimeout(searchDebounce)
    searchQuery.value   = ''
    searchResults.value = []
    isSearching.value   = false
}

// ─── Helpers ──────────────────────────────────────────────────────────────────

function formatPrice(price: number) {
    return `Q ${price.toFixed(2)}`
}

function toDatetimeLocal(iso: string | null): string {
    if (!iso) return ''
    const d   = new Date(iso)
    const pad = (n: number) => String(n).padStart(2, '0')
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`
}

// ─── Crear ────────────────────────────────────────────────────────────────────

const createOpen = ref(false)

const createForm = useForm({
    name:        '',
    price:       null as number | null,
    is_active:   true,
    disabled_at: '' as string,
    products:    [] as { product_id: number; quantity: number }[],
})

function openCreate() {
    createForm.reset()
    clearSearch()
    createOpen.value = true
}

function addToCreate(product: ProductOption) {
    createForm.products.push({ product_id: product.id, quantity: 1 })
    clearSearch()
}

function removeFromCreate(index: number) {
    createForm.products.splice(index, 1)
}

function create() {
    createForm.post('/combos', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false
            createForm.reset()
            toast.add({ title: 'Combo creado exitosamente', color: 'success' })
        },
    })
}

// ─── Editar ───────────────────────────────────────────────────────────────────

const editOpen  = ref(false)
const editingId = ref<number | null>(null)

const editForm = useForm({
    name:        '',
    price:       null as number | null,
    is_active:   true,
    disabled_at: '' as string,
    products:    [] as { product_id: number; quantity: number }[],
})

function openEdit(bundle: Bundle) {
    editingId.value    = bundle.id
    editForm.name        = bundle.name
    editForm.price       = bundle.price
    editForm.is_active   = bundle.is_active
    editForm.disabled_at = toDatetimeLocal(bundle.disabled_at)
    editForm.products    = bundle.products.map(p => ({ product_id: p.id, quantity: p.quantity }))
    bundle.products.forEach(p => { productsCache.value[p.id] = p })
    clearSearch()
    editOpen.value = true
}

function addToEdit(product: ProductOption) {
    editForm.products.push({ product_id: product.id, quantity: 1 })
    clearSearch()
}

function removeFromEdit(index: number) {
    editForm.products.splice(index, 1)
}

function update() {
    if (!editingId.value) return
    editForm.transform(data => ({ ...data, _method: 'put' }))
        .post(`/combos/${editingId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                editOpen.value = false
                toast.add({ title: 'Combo actualizado exitosamente', color: 'success' })
            },
        })
}

// ─── Eliminar ─────────────────────────────────────────────────────────────────

function destroy(bundle: Bundle) {
    router.delete(`/combos/${bundle.id}`, {
        preserveScroll: true,
        onSuccess: () => { toast.add({ title: 'Combo eliminado', color: 'neutral' }) },
    })
}
</script>

<template>
    <div class="p-8">

        <!-- Encabezado -->
        <div class="flex items-start justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold rk-text-strong">Combos</h1>
                <p class="text-sm rk-text-muted mt-1">Ofertas de varios productos a un precio especial</p>
            </div>
            <UButton color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                Nuevo combo
            </UButton>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-3 gap-4 mb-6">
            <StatCard
                v-for="stat in statCards"
                :key="stat.label"
                :label="stat.label"
                :value="stat.value"
            />
        </div>

        <!-- Filtros -->
        <div class="flex gap-3 mb-4">
            <UInput
                v-model="search"
                placeholder="Buscar combo"
                icon="i-lucide-search"
                class="max-w-sm"
            />
            <USelect
                v-model="isActiveFilter"
                :items="isActiveFilterItems"
                class="w-36"
            />
        </div>

        <!-- Tabla -->
        <div class="rk-border-card rounded overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Nombre</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Precio</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Productos</th>
                        <th class="text-center px-4 py-3 rk-text-muted font-normal">Activo</th>
                        <th class="text-right px-4 py-3 rk-text-muted font-normal">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="bundle in props.bundles.data"
                        :key="bundle.id"
                        class="border-b rk-border-muted last:border-0"
                    >
                        <td class="px-4 py-3 rk-text-strong font-medium">{{ bundle.name }}</td>
                        <td class="px-4 py-3 rk-text-strong">{{ formatPrice(bundle.price) }}</td>
                        <td class="px-4 py-3 rk-text-muted">
                            <span v-if="bundle.products.length === 0">—</span>
                            <span v-else>
                                {{ bundle.products.slice(0, 2).map(p => p.name).join(', ') }}
                                <span v-if="bundle.products.length > 2">+{{ bundle.products.length - 2 }} más</span>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <UBadge :color="bundle.is_active ? 'success' : 'neutral'" variant="subtle" size="sm">
                                {{ bundle.is_active ? 'Sí' : 'No' }}
                            </UBadge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <UButton icon="i-lucide-pencil" size="xs" color="neutral" variant="ghost" @click="openEdit(bundle)" />
                                <UButton icon="i-lucide-trash-2" size="xs" color="error" variant="ghost" @click="destroy(bundle)" />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="props.bundles.data.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center rk-text-muted">No se encontraron combos.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Paginación -->
        <div v-if="props.bundles.meta.last_page > 1" class="mt-4 flex justify-center">
            <UPagination
                :page="props.bundles.meta.current_page"
                :total="props.bundles.meta.total"
                :items-per-page="props.bundles.meta.per_page"
                active-color="neutral"
                @update:page="goToPage"
            />
        </div>

        <!-- ── Slideover: Crear ──────────────────────────────────────────── -->
        <USlideover v-model:open="createOpen">
            <template #content>
                <div class="flex flex-col h-full">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Nuevo combo</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                        <UFormField label="Nombre" :error="createForm.errors.name">
                            <UInput v-model="createForm.name" placeholder="Nombre del combo" class="w-full" />
                        </UFormField>

                        <UFormField label="Precio" :error="createForm.errors.price">
                            <UInput v-model="createForm.price" type="number" step="0.01" min="0.01" placeholder="0.00" class="w-full" />
                        </UFormField>

                        <UFormField label="Activo">
                            <USwitch
                                v-model="createForm.is_active"
                                @update:model-value="v => { if (v) createForm.disabled_at = '' }"
                            />
                        </UFormField>

                        <UFormField v-if="!createForm.is_active" label="Desactivar en" :error="createForm.errors.disabled_at">
                            <UInput v-model="createForm.disabled_at" type="datetime-local" class="w-full" />
                            <p class="text-xs rk-text-muted mt-1">Dejar vacío para usar la fecha y hora actual</p>
                        </UFormField>

                        <UFormField label="Productos" :error="(createForm.errors as any).products">
                            <div class="space-y-3">
                                <!-- Buscador asíncrono -->
                                <div>
                                    <UInput
                                        v-model="searchQuery"
                                        placeholder="Buscar producto por nombre..."
                                        icon="i-lucide-search"
                                        class="w-full"
                                        @update:model-value="scheduleSearch(createForm.products.map(p => p.product_id))"
                                    />
                                    <div
                                        v-if="searchQuery.length >= 3"
                                        class="mt-1 rounded border rk-border-card overflow-hidden"
                                    >
                                        <div v-if="isSearching" class="px-3 py-2 text-sm rk-text-muted text-center">
                                            Buscando...
                                        </div>
                                        <template v-else-if="searchResults.length > 0">
                                            <button
                                                v-for="p in searchResults"
                                                :key="p.id"
                                                type="button"
                                                class="w-full px-3 py-2 text-sm text-left rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800 flex items-center gap-2 border-b rk-border-muted last:border-0"
                                                @click="addToCreate(p)"
                                            >
                                                <div class="w-6 h-6 rounded overflow-hidden rk-border-card flex items-center justify-center shrink-0">
                                                    <img v-if="p.thumbnail_url" :src="p.thumbnail_url" :alt="p.name" class="w-full h-full object-cover" />
                                                    <UIcon v-else name="i-lucide-image" class="w-3 h-3 rk-text-muted" />
                                                </div>
                                                <span class="flex-1 truncate">{{ p.name }}</span>
                                                <UIcon name="i-lucide-plus" class="w-3 h-3 shrink-0 rk-text-muted" />
                                            </button>
                                        </template>
                                        <div v-else class="px-3 py-2 text-sm rk-text-muted text-center">
                                            Sin resultados
                                        </div>
                                    </div>
                                </div>

                                <!-- Productos seleccionados -->
                                <div class="space-y-1.5">
                                    <div
                                        v-for="(item, i) in createForm.products"
                                        :key="item.product_id"
                                        class="flex items-center gap-2 px-3 py-2 rounded rk-border-card"
                                    >
                                        <div class="w-7 h-7 rounded overflow-hidden rk-border-card flex items-center justify-center shrink-0">
                                            <img v-if="productsCache[item.product_id]?.thumbnail_url" :src="productsCache[item.product_id].thumbnail_url!" class="w-full h-full object-cover" />
                                            <UIcon v-else name="i-lucide-image" class="w-3 h-3 rk-text-muted" />
                                        </div>
                                        <span class="flex-1 text-sm rk-text-strong truncate">
                                            {{ productsCache[item.product_id]?.name ?? '—' }}
                                        </span>
                                        <UInput v-model.number="item.quantity" type="number" min="1" max="99" class="w-20" />
                                        <UButton icon="i-lucide-x" size="xs" color="error" variant="ghost" @click="removeFromCreate(i)" />
                                    </div>
                                    <p v-if="createForm.products.length === 0" class="text-sm rk-text-muted">
                                        Busca y agrega al menos un producto.
                                    </p>
                                </div>
                            </div>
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
                        <h2 class="text-base font-semibold rk-text-strong">Editar combo</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                        <UFormField label="Nombre" :error="editForm.errors.name">
                            <UInput v-model="editForm.name" placeholder="Nombre del combo" class="w-full" />
                        </UFormField>

                        <UFormField label="Precio" :error="editForm.errors.price">
                            <UInput v-model="editForm.price" type="number" step="0.01" min="0.01" placeholder="0.00" class="w-full" />
                        </UFormField>

                        <UFormField label="Activo">
                            <USwitch
                                v-model="editForm.is_active"
                                @update:model-value="v => { if (v) editForm.disabled_at = '' }"
                            />
                        </UFormField>

                        <UFormField v-if="!editForm.is_active" label="Desactivar en" :error="editForm.errors.disabled_at">
                            <UInput v-model="editForm.disabled_at" type="datetime-local" class="w-full" />
                            <p class="text-xs rk-text-muted mt-1">Dejar vacío para usar la fecha y hora actual</p>
                        </UFormField>

                        <UFormField label="Productos" :error="(editForm.errors as any).products">
                            <div class="space-y-3">
                                <!-- Buscador asíncrono -->
                                <div>
                                    <UInput
                                        v-model="searchQuery"
                                        placeholder="Buscar producto por nombre..."
                                        icon="i-lucide-search"
                                        class="w-full"
                                        @update:model-value="scheduleSearch(editForm.products.map(p => p.product_id))"
                                    />
                                    <div
                                        v-if="searchQuery.length >= 3"
                                        class="mt-1 rounded border rk-border-card overflow-hidden"
                                    >
                                        <div v-if="isSearching" class="px-3 py-2 text-sm rk-text-muted text-center">
                                            Buscando...
                                        </div>
                                        <template v-else-if="searchResults.length > 0">
                                            <button
                                                v-for="p in searchResults"
                                                :key="p.id"
                                                type="button"
                                                class="w-full px-3 py-2 text-sm text-left rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800 flex items-center gap-2 border-b rk-border-muted last:border-0"
                                                @click="addToEdit(p)"
                                            >
                                                <div class="w-6 h-6 rounded overflow-hidden rk-border-card flex items-center justify-center shrink-0">
                                                    <img v-if="p.thumbnail_url" :src="p.thumbnail_url" :alt="p.name" class="w-full h-full object-cover" />
                                                    <UIcon v-else name="i-lucide-image" class="w-3 h-3 rk-text-muted" />
                                                </div>
                                                <span class="flex-1 truncate">{{ p.name }}</span>
                                                <UIcon name="i-lucide-plus" class="w-3 h-3 shrink-0 rk-text-muted" />
                                            </button>
                                        </template>
                                        <div v-else class="px-3 py-2 text-sm rk-text-muted text-center">
                                            Sin resultados
                                        </div>
                                    </div>
                                </div>

                                <!-- Productos seleccionados -->
                                <div class="space-y-1.5">
                                    <div
                                        v-for="(item, i) in editForm.products"
                                        :key="item.product_id"
                                        class="flex items-center gap-2 px-3 py-2 rounded rk-border-card"
                                    >
                                        <div class="w-7 h-7 rounded overflow-hidden rk-border-card flex items-center justify-center shrink-0">
                                            <img v-if="productsCache[item.product_id]?.thumbnail_url" :src="productsCache[item.product_id].thumbnail_url!" class="w-full h-full object-cover" />
                                            <UIcon v-else name="i-lucide-image" class="w-3 h-3 rk-text-muted" />
                                        </div>
                                        <span class="flex-1 text-sm rk-text-strong truncate">
                                            {{ productsCache[item.product_id]?.name ?? '—' }}
                                        </span>
                                        <UInput v-model.number="item.quantity" type="number" min="1" max="99" class="w-20" />
                                        <UButton icon="i-lucide-x" size="xs" color="error" variant="ghost" @click="removeFromEdit(i)" />
                                    </div>
                                    <p v-if="editForm.products.length === 0" class="text-sm rk-text-muted">
                                        Busca y agrega al menos un producto.
                                    </p>
                                </div>
                            </div>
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
