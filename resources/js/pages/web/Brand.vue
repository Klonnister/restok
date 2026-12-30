<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import PageMeta from '@/components/PageMeta.vue'
import WebLayout from '@/layouts/web/WebLayout.vue'
import ProductCatalog from '@/components/web/ProductCatalog.vue'
import type { Category, CatalogFilterOption, CatalogFilters as FiltersType, Paginator, Product } from '@/types'
import brandRoute from '@/routes/brand'

defineOptions({ layout: WebLayout })

const props = defineProps<{
    brand: { id: number; name: string; slug: string; logo_url: string | null }
    products: Paginator<Product>
    categories: CatalogFilterOption[]
    carouselCategories: Category[]
    filters: FiltersType
}>()

function applyCategoryFilter(slug: string) {
    router.visit(brandRoute.index.url(props.brand), {
        data: { categoria: slug },
        preserveState: true,
        preserveScroll: false,
    })
}
</script>

<template>
    <PageMeta :title="brand.name" :image="brand.logo_url" />

    <ProductCatalog
        :products="products"
        :brands="[]"
        :categories="categories"
        :filters="filters"
        :base-url="brandRoute.index.url(brand)"
        :show-brands="false"
        :title="brand.name"
        item-label="producto"
    >
        <template v-if="carouselCategories.length && !filters.categories.length" #carousels>
            <div>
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
                        <button
                            type="button"
                            class="flex flex-col items-center gap-2 px-3 w-full cursor-pointer"
                            @click="applyCategoryFilter(item.slug)"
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
                        </button>
                    </UCarousel>
                </div>
            </div>
        </template>
    </ProductCatalog>
</template>
