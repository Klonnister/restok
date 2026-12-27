<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { Head } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import WebLayout from '@/layouts/web/WebLayout.vue'
import ProductCard from '@/components/web/ProductCard.vue'
import CatalogFilters from '@/components/web/CatalogFilters.vue'
import type { CatalogFilterOption, CatalogFilters as FiltersType, Paginator, Product } from '@/types'

defineOptions({ layout: WebLayout })

const props = defineProps<{
    products: Paginator<Product>
    brands: CatalogFilterOption[]
    categories: CatalogFilterOption[]
    filters: FiltersType
}>()

const filterOpen  = ref(false)
const searchQuery = ref(props.filters.search)

const activeFiltersCount = computed(() => {
    let count = 0
    if (props.filters.categories.length) count++
    if (props.filters.brands.length) count++
    if (props.filters.sale) count++
    if (!props.filters.available) count++
    if (props.filters.min_price !== null) count++
    if (props.filters.max_price !== null) count++
    return count
})

function navigate(partial: Partial<FiltersType>, page = 1) {
    const f = { ...props.filters, ...partial }
    router.visit('/catalogo', {
        data: {
            buscar:         f.search || undefined,
            categoria:      f.categories.length ? f.categories.join(',') : undefined,
            marca:          f.brands.length ? f.brands.join(',') : undefined,
            oferta:         f.sale ? '1' : undefined,
            disponibilidad: f.available ? undefined : '0',
            precio_min:     f.min_price ?? undefined,
            precio_max:     f.max_price ?? undefined,
            orden:          f.sort !== 'name' ? f.sort : undefined,
            orden_dir:      f.sort === 'price' && f.sort_dir === 'desc' ? f.sort_dir : (f.sort !== 'name' && f.sort_dir !== 'asc' ? f.sort_dir : undefined),
            pagina:         page > 1 ? page : undefined,
        },
        preserveState: false,
        preserveScroll: false,
    })
    filterOpen.value = false
}

function submitSearch() {
    navigate({ search: searchQuery.value })
}

function applyFilters(newFilters: FiltersType) {
    navigate(newFilters)
}

function clearFilters() {
    searchQuery.value = ''
    navigate({
        search:     '',
        categories: [],
        brands:     [],
        sale:       false,
        available:  true,
        min_price:  null,
        max_price:  null,
    })
}

function goToPage(page: number) {
    navigate({}, page)
}

function toggleSort(field: 'name' | 'price') {
    if (props.filters.sort === field) {
        navigate({ sort_dir: props.filters.sort_dir === 'asc' ? 'desc' : 'asc' })
    } else {
        navigate({ sort: field, sort_dir: 'asc' })
    }
}
</script>

<template>
    <Head title="Catálogo" />

    <div class="p-4 lg:p-8">

        <!-- Two-column layout on desktop -->
        <div class="lg:flex lg:gap-8 lg:items-start">

            <!-- Sidebar filters (desktop only) -->
            <aside class="hidden lg:block w-56 xl:w-64 shrink-0 sticky top-6">
                <div class="flex items-center gap-2 mb-4">
                    <UIcon name="i-lucide-funnel" class="w-4 h-4 text-zinc-100 dark:text-zinc-100" />
                    <p class="text-sm font-semibold text-zinc-100 dark:text-zinc-100">
                        Filtros
                    </p>
                </div>
                <form class="flex gap-2 mb-5" @submit.prevent="submitSearch">
                    <UInput
                        v-model="searchQuery"
                        placeholder="Buscar productos..."
                        :trailing="searchQuery ? true : false"
                        class="flex-1"
                    >
                        <template v-if="searchQuery" #trailing>
                            <UButton
                                icon="i-lucide-x"
                                variant="ghost"
                                color="neutral"
                                size="xs"
                                @click="searchQuery = ''"
                            />
                        </template>
                    </UInput>
                    <UButton
                        type="submit"
                        icon="i-lucide-search"
                        color="neutral"
                        variant="outline"
                    />
                </form>
                <CatalogFilters
                    :brands="brands"
                    :categories="categories"
                    :filters="filters"
                    @apply="applyFilters"
                    @clear="clearFilters"
                />
            </aside>

            <!-- Main content -->
            <div class="flex-1 min-w-0">

                <!-- Header -->
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-baseline gap-3">
                        <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Catálogo</h1>
                        <span class="text-sm text-zinc-500 dark:text-zinc-400">
                            {{ products.meta.total }} {{ products.meta.total === 1 ? 'producto' : 'productos' }}
                        </span>
                    </div>

                    <!-- Filtros button (mobile only) -->
                    <UButton
                        class="lg:hidden"
                        variant="outline"
                        color="neutral"
                        leading-icon="i-lucide-sliders-horizontal"
                        @click="filterOpen = true"
                    >
                        Filtros
                        <UBadge
                            v-if="activeFiltersCount"
                            :label="String(activeFiltersCount)"
                            color="primary"
                            size="xs"
                            class="ml-1"
                        />
                    </UButton>
                </div>

                <!-- Sort bar -->
                <div class="flex items-center gap-2 mb-4">
                    <span class="text-sm text-zinc-500 dark:text-zinc-400 mr-1">Ordenar:</span>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 text-sm px-3 py-1.5 rounded-full border transition-colors"
                        :class="filters.sort === 'name'
                            ? 'bg-zinc-900 text-white border-zinc-900 dark:bg-white dark:text-zinc-900 dark:border-white'
                            : 'border-zinc-300 dark:border-zinc-600 text-zinc-600 dark:text-zinc-400 hover:border-zinc-400 dark:hover:border-zinc-500'"
                        @click="toggleSort('name')"
                    >
                        Nombre
                        <UIcon
                            v-if="filters.sort === 'name'"
                            :name="filters.sort_dir === 'asc' ? 'i-lucide-arrow-up' : 'i-lucide-arrow-down'"
                            class="w-3 h-3"
                        />
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 text-sm px-3 py-1.5 rounded-full border transition-colors"
                        :class="filters.sort === 'price'
                            ? 'bg-zinc-900 text-white border-zinc-900 dark:bg-white dark:text-zinc-900 dark:border-white'
                            : 'border-zinc-300 dark:border-zinc-600 text-zinc-600 dark:text-zinc-400 hover:border-zinc-400 dark:hover:border-zinc-500'"
                        @click="toggleSort('price')"
                    >
                        Precio
                        <UIcon
                            v-if="filters.sort === 'price'"
                            :name="filters.sort_dir === 'asc' ? 'i-lucide-arrow-up' : 'i-lucide-arrow-down'"
                            class="w-3 h-3"
                        />
                    </button>
                </div>

                <!-- Product grid -->
                <div
                    v-if="products.data.length"
                    class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-4"
                >
                    <ProductCard
                        v-for="product in products.data"
                        :key="product.id"
                        :item="product"
                    />
                </div>

                <div
                    v-else
                    class="py-20 text-center text-zinc-500 dark:text-zinc-400"
                >
                    <UIcon name="i-lucide-search-x" class="w-10 h-10 mx-auto mb-3 opacity-40" />
                    <p class="text-sm">No se encontraron productos con los filtros seleccionados.</p>
                    <UButton
                        variant="ghost"
                        color="neutral"
                        class="mt-3"
                        @click="clearFilters"
                    >
                        Limpiar filtros
                    </UButton>
                </div>

                <!-- Pagination -->
                <div
                    v-if="products.meta.last_page > 1"
                    class="mt-10 flex justify-center"
                >
                    <UPagination
                        :page="products.meta.current_page"
                        :total="products.meta.total"
                        :items-per-page="products.meta.per_page"
                        active-color="neutral"
                        @update:page="goToPage"
                    />
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile filter slideover -->
    <USlideover
        v-model:open="filterOpen"
        side="right"
        :ui="{ content: 'max-w-xs' }"
    >
        <template #content>
            <div class="flex flex-col h-full">
                <div class="flex items-center justify-between p-4 border-b border-zinc-200 dark:border-zinc-800">
                    <h2 class="font-semibold text-zinc-800 dark:text-zinc-100">Filtros</h2>
                    <UButton
                        icon="i-lucide-x"
                        variant="ghost"
                        color="neutral"
                        size="sm"
                        @click="filterOpen = false"
                    />
                </div>
                <div class="flex-1 overflow-y-auto p-4 space-y-5">
                    <form class="flex gap-2" @submit.prevent="submitSearch">
                        <UInput
                            v-model="searchQuery"
                            placeholder="Buscar productos..."
                            :trailing="searchQuery ? true : false"
                            class="flex-1"
                        >
                            <template v-if="searchQuery" #trailing>
                                <UButton
                                    icon="i-lucide-x"
                                    variant="ghost"
                                    color="neutral"
                                    size="xs"
                                    @click="searchQuery = ''"
                                />
                            </template>
                        </UInput>
                        <UButton
                            type="submit"
                            icon="i-lucide-search"
                            color="neutral"
                            variant="outline"
                        />
                    </form>
                    <CatalogFilters
                        :brands="brands"
                        :categories="categories"
                        :filters="filters"
                        @apply="applyFilters"
                        @clear="clearFilters"
                    />
                </div>
            </div>
        </template>
    </USlideover>
</template>
