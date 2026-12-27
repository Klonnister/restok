<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import { useDebounceFn } from '@vueuse/core'
import ProductCard from '@/components/web/ProductCard.vue'
import CatalogFilters from '@/components/web/CatalogFilters.vue'
import type { CatalogFilterOption, CatalogFilters as FiltersType, Paginator, Product } from '@/types'
import catalog from '@/routes/catalog'

const props = withDefaults(defineProps<{
    products: Paginator<Product>
    brands: CatalogFilterOption[]
    categories: CatalogFilterOption[]
    filters: FiltersType
    baseUrl: string
    showCategories?: boolean
    showBrands?: boolean
    title?: string
    itemLabel?: string
}>(), {
    showCategories: true,
    showBrands: true,
})

const filterOpen  = ref(false)
const searchQuery = ref(props.filters.search)

const resolvedTitle     = computed(() => props.title ?? 'Catálogo')
const resolvedItemLabel = computed(() => props.itemLabel ?? 'producto')
const resolvedItemLabelPlural = computed(() =>
    props.itemLabel ? `${props.itemLabel}s` : 'productos'
)

const activeFiltersCount = computed(() => {
    let count = 0
    if (props.showCategories !== false && props.filters.categories.length) count++
    if (props.showBrands !== false && props.filters.brands.length) count++
    if (props.filters.sale) count++
    if (props.filters.available) count++
    if (props.filters.min_price !== null) count++
    if (props.filters.max_price !== null) count++
    return count
})

const hasAnyFilter = computed(() =>
    activeFiltersCount.value > 0 || props.filters.search !== ''
)

function navigate(partial: Partial<FiltersType>, page = 1) {
    const f = { ...props.filters, ...partial }
    router.visit(props.baseUrl, {
        data: {
            buscar:         f.search || undefined,
            categoria:      props.showCategories !== false && f.categories.length
                                ? f.categories.join(',')
                                : undefined,
            marca:          props.showBrands !== false && f.brands.length ? f.brands.join(',') : undefined,
            oferta:         f.sale ? '1' : undefined,
            disponibilidad: f.available ? '1' : undefined,
            precio_min:     f.min_price ?? undefined,
            precio_max:     f.max_price ?? undefined,
            orden:          f.sort !== 'name' ? f.sort : undefined,
            orden_dir:      f.sort_dir === 'desc' ? f.sort_dir : undefined,
            pagina:         page > 1 ? page : undefined,
        },
        preserveState: true,
        preserveScroll: false,
    })
}

const debouncedSearch = useDebounceFn(() => navigate({ search: searchQuery.value }), 500)
watch(searchQuery, debouncedSearch)

function clearSearch() {
    searchQuery.value = ''
    navigate({ search: '' })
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
        available:  false,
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
    <div class="p-4 lg:p-8">

        <!-- Two-column layout on desktop -->
        <div class="lg:flex lg:gap-8 lg:items-start">

            <!-- Sidebar filters (desktop only) -->
            <aside class="hidden lg:block w-56 xl:w-64 shrink-0">
                <div class="flex items-center justify-between mb-4">
                    <p class="text-sm font-semibold text-zinc-600 dark:text-zinc-100">
                        Filtros
                    </p>
                    <UButton
                        v-if="hasAnyFilter"
                        leading-icon="i-lucide-funnel-x"
                        variant="ghost"
                        color="error"
                        size="xs"
                        @click="clearFilters"
                    >
                        Limpiar
                    </UButton>
                </div>
                <UInput
                    v-model="searchQuery"
                    :placeholder="`Buscar ${resolvedItemLabelPlural}...`"
                    leading-icon="i-lucide-search"
                    :trailing="searchQuery ? true : false"
                    class="mb-5 w-full"
                >
                    <template v-if="searchQuery" #trailing>
                        <UButton
                            icon="i-lucide-x"
                            variant="ghost"
                            color="neutral"
                            size="xs"
                            @click="clearSearch"
                        />
                    </template>
                </UInput>
                <CatalogFilters
                    :brands="showBrands !== false ? brands : []"
                    :categories="showCategories !== false ? categories : []"
                    :filters="filters"
                    @apply="applyFilters"
                />
            </aside>

            <!-- Main content -->
            <div class="flex-1 min-w-0">

                <!-- Header -->
                <div class="flex items-baseline gap-3 mb-6">
                    <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">
                        {{ resolvedTitle }}
                    </h1>
                    <span class="text-sm text-zinc-500 dark:text-zinc-400">
                        {{ products.meta.total }}
                        {{ products.meta.total === 1 ? resolvedItemLabel : resolvedItemLabelPlural }}{{ hasAnyFilter ? ' filtrados' : '' }}
                    </span>
                </div>

                <!-- Carousels slot -->
                <div v-if="$slots.carousels" class="mb-6">
                    <slot name="carousels" />
                </div>

                <!-- Sort bar + mobile filter button -->
                <div class="flex items-center justify-between lg:justify-end mb-4">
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
                            size="xs"
                            class="ml-1 bg-white text-zinc-900 px-1.5"
                        />
                    </UButton>

                    <div class="flex items-center gap-2">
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
                        :href="catalog.show.url(product)"
                    />
                </div>

                <div
                    v-else
                    class="py-20 text-center text-zinc-500 dark:text-zinc-400"
                >
                    <UIcon name="i-lucide-search-x" class="w-10 h-10 mx-auto mb-3 opacity-40" />
                    <p class="text-sm">No se encontraron {{ resolvedItemLabelPlural }} con los filtros seleccionados.</p>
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
        side="bottom"
        :ui="{ content: 'h-[90vh]' }"
    >
        <template #content>
            <div class="flex flex-col h-full">
                <div class="flex items-center justify-between p-4 border-b border-zinc-200 dark:border-zinc-800">
                    <h2 class="font-semibold text-zinc-800 dark:text-zinc-100">Filtros</h2>
                    <div class="flex items-center gap-1">
                        <UButton
                            v-if="hasAnyFilter"
                            leading-icon="i-lucide-funnel-x"
                            variant="ghost"
                            color="error"
                            size="xs"
                            @click="clearFilters"
                        >
                            Limpiar
                        </UButton>
                        <UButton
                            icon="i-lucide-x"
                            variant="ghost"
                            color="neutral"
                            size="sm"
                            @click="filterOpen = false"
                        />
                    </div>
                </div>
                <div class="flex-1 min-h-0 overflow-y-auto p-4 space-y-5">
                    <UInput
                        v-model="searchQuery"
                        :placeholder="`Buscar ${resolvedItemLabelPlural}...`"
                        leading-icon="i-lucide-search"
                        class="w-full"
                        :trailing="searchQuery ? true : false"
                    >
                        <template v-if="searchQuery" #trailing>
                            <UButton
                                icon="i-lucide-x"
                                variant="ghost"
                                color="neutral"
                                size="xs"
                                @click="clearSearch"
                            />
                        </template>
                    </UInput>
                    <CatalogFilters
                        :brands="showBrands !== false ? brands : []"
                        :categories="showCategories !== false ? categories : []"
                        :filters="filters"
                        @apply="applyFilters"
                    />
                </div>
            </div>
        </template>
    </USlideover>
</template>
