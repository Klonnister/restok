<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import PageMeta from '@/components/PageMeta.vue'
import WebLayout from '@/layouts/web/WebLayout.vue'
import ProductCatalog from '@/components/web/ProductCatalog.vue'
import type { Brand, CatalogFilterOption, CatalogFilters as FiltersType, Category, Paginator, Product } from '@/types'
import catalog from '@/routes/catalog'
import category from '@/routes/category'
import brand from '@/routes/brand'

defineOptions({ layout: WebLayout })

defineProps<{
    products: Paginator<Product>
    brands: CatalogFilterOption[]
    categories: CatalogFilterOption[]
    carouselBrands: Brand[]
    carouselCategories: Category[]
    filters: FiltersType
}>()
</script>

<template>
    <PageMeta
        title="Catálogo"
        description="Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua."
    />

    <ProductCatalog
        :products="products"
        :brands="brands"
        :categories="[]"
        :filters="filters"
        :base-url="catalog.index.url()"
        :show-categories="false"
    >
        <template
            v-if="(carouselCategories.length && !filters.categories.length) || (carouselBrands.length && !filters.brands.length)"
            #carousels
        >
            <!-- Category carousel -->
            <div v-if="carouselCategories.length && !filters.categories.length" class="mb-4">
                <p class="text-sm font-semibold text-zinc-500 dark:text-zinc-400 mb-3">Categorías</p>
                <div class="mask-[linear-gradient(to_right,transparent,black_8%,black_92%,transparent)]">
                    <UCarousel
                        v-slot="{ item }: { item: Category }"
                        loop
                        align="start"
                        :autoplay="{ delay: 3500, stopOnInteraction: true, stopOnMouseEnter: true }"
                        :items="carouselCategories"
                        :ui="{ item: 'basis-1/4 sm:basis-1/6 lg:basis-1/8', viewport: 'overflow-hidden pt-1' }"
                    >
                        <Link
                            :href="category.index.url(item)"
                            class="flex flex-col items-center gap-2 px-3"
                        >
                            <img
                                v-if="item.image_url"
                                :src="item.image_url"
                                :alt="item.name"
                                class="w-16 h-16 rounded-full object-cover transition-opacity hover:opacity-80"
                            />
                            <div
                                v-else
                                class="w-16 h-16 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center"
                            >
                                <span class="text-zinc-500 dark:text-zinc-400 font-semibold text-lg">{{ item.name[0] }}</span>
                            </div>
                            <span class="text-xs text-center text-zinc-600 dark:text-zinc-400 truncate w-full">{{ item.name }}</span>
                        </Link>
                    </UCarousel>
                </div>
            </div>

            <!-- Brand carousel -->
            <div v-if="carouselBrands.length && !filters.brands.length">
                <p class="text-sm font-semibold text-zinc-500 dark:text-zinc-400 mb-3">Marcas</p>
                <div class="mask-[linear-gradient(to_right,transparent,black_8%,black_92%,transparent)]">
                    <UCarousel
                        v-slot="{ item }: { item: Brand }"
                        loop
                        align="start"
                        :autoplay="{ delay: 3500, stopOnInteraction: true, stopOnMouseEnter: true }"
                        :items="carouselBrands"
                        :ui="{ item: 'basis-1/3 sm:basis-1/4 lg:basis-1/6 2xl:basis-1/7', viewport: 'overflow-hidden pt-1' }"
                    >
                        <Link
                            :href="brand.index.url(item)"
                            class="flex flex-col gap-2 px-2"
                        >
                            <div class="aspect-5/3 overflow-hidden rounded-lg bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                                <img
                                    v-if="item.logo_url"
                                    :src="item.logo_url"
                                    :alt="item.name"
                                    class="w-full h-full object-cover object-center transition-opacity hover:opacity-80"
                                />
                                <div v-else class="w-full h-full flex items-center justify-center">
                                    <span class="text-zinc-500 dark:text-zinc-400 font-semibold text-lg">{{ item.name[0] }}</span>
                                </div>
                            </div>
                            <span class="text-xs text-center text-zinc-600 dark:text-zinc-400 truncate w-full">{{ item.name }}</span>
                        </Link>
                    </UCarousel>
                </div>
            </div>
        </template>
    </ProductCatalog>
</template>
