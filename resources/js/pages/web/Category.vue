<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import PageMeta from '@/components/PageMeta.vue'
import WebLayout from '@/layouts/web/WebLayout.vue'
import ProductCatalog from '@/components/web/ProductCatalog.vue'
import type { Brand, CatalogFilterOption, CatalogFilters as FiltersType, Paginator, Product } from '@/types'
import categoryRoute from '@/routes/category'

defineOptions({ layout: WebLayout })

const props = defineProps<{
    category: { id: number; name: string; slug: string }
    products: Paginator<Product>
    brands: CatalogFilterOption[]
    carouselBrands: Brand[]
    filters: FiltersType
}>()

function applyBrandFilter(slug: string) {
    router.visit(categoryRoute.index.url(props.category), {
        data: { marca: slug },
        preserveState: true,
        preserveScroll: false,
    })
}
</script>

<template>
    <PageMeta :title="category.name" />

    <ProductCatalog
        :products="products"
        :brands="brands"
        :categories="[]"
        :filters="filters"
        :base-url="categoryRoute.index.url(category)"
        :show-categories="false"
        :title="category.name"
        item-label="producto"
    >
        <template v-if="carouselBrands.length && !filters.brands.length" #carousels>
            <div>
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
                        <button
                            type="button"
                            class="flex flex-col gap-2 px-2 w-full text-left cursor-pointer"
                            @click="applyBrandFilter(item.slug)"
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
                        </button>
                    </UCarousel>
                </div>
            </div>
        </template>
    </ProductCatalog>
</template>
