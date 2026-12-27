<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import WebLayout from '@/layouts/web/WebLayout.vue'
import ProductCatalog from '@/components/web/ProductCatalog.vue'
import type { Brand, CatalogFilterOption, CatalogFilters as FiltersType, Paginator, Product } from '@/types'

defineOptions({ layout: WebLayout })

defineProps<{
    category: { id: number; name: string; slug: string }
    products: Paginator<Product>
    brands: CatalogFilterOption[]
    carouselBrands: Brand[]
    filters: FiltersType
}>()
</script>

<template>
    <Head :title="category.name" />

    <!-- Brand carousel (brands in this category only) -->
    <section v-if="carouselBrands.length" class="py-10 px-4 sm:px-6 lg:px-8 bg-zinc-50 dark:bg-zinc-900/50">
        <h2 class="text-base font-semibold text-zinc-800 dark:text-zinc-200 mb-5">
            Marcas
        </h2>
        <div class="mask-[linear-gradient(to_right,transparent,black_8%,black_92%,transparent)]">
            <UCarousel
                v-slot="{ item }: { item: Brand }"
                loop
                arrows
                align="start"
                :autoplay="{ delay: 3500, stopOnInteraction: false, stopOnMouseEnter: true }"
                :items="carouselBrands"
                :ui="{ item: 'basis-1/4 sm:basis-1/6 lg:basis-1/8', viewport: 'overflow-hidden pt-1' }"
            >
                <div class="flex flex-col items-center gap-2 px-3">
                    <img
                        v-if="item.logo_url"
                        :src="item.logo_url"
                        :alt="item.name"
                        class="w-16 h-16 rounded-full object-cover ring-2 ring-zinc-100 dark:ring-zinc-800"
                    />
                    <div
                        v-else
                        class="w-16 h-16 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center ring-2 ring-zinc-200 dark:ring-zinc-700"
                    >
                        <span class="text-zinc-500 dark:text-zinc-400 font-semibold text-lg">
                            {{ item.name[0] }}
                        </span>
                    </div>
                    <span class="text-xs text-center text-zinc-600 dark:text-zinc-400 truncate w-full">
                        {{ item.name }}
                    </span>
                </div>
            </UCarousel>
        </div>
    </section>

    <!-- Product grid + filters (no category filter) -->
    <ProductCatalog
        :products="products"
        :brands="brands"
        :categories="[]"
        :filters="filters"
        :base-url="`/categorias/${category.slug}`"
        :show-categories="false"
        :title="category.name"
        item-label="producto"
    />
</template>
