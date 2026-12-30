<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import PageMeta from '@/components/PageMeta.vue'
import WebLayout from '@/layouts/web/WebLayout.vue'
import ProductCard from '@/components/web/ProductCard.vue'
import BundleCard from '@/components/web/BundleCard.vue'
import type { Brand, Bundle, Category, Product } from '@/types'
import catalog from '@/routes/catalog'
import category from '@/routes/category'
import brand from '@/routes/brand'
import BundleCatalogController from '@/actions/App/Http/Controllers/Web/BundleCatalogController'
import { about } from '@/routes'

defineOptions({ layout: WebLayout })

defineProps<{
    brands: Brand[]
    categories: Category[]
    products: Product[]
    bundles: Bundle[]
}>()
</script>

<template>
    <PageMeta
        title="Inicio"
        description="Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua."
    />

    <!-- Hero -->
    <section
        class="relative min-h-140 bg-zinc-900"
        aria-label="Hero"
    >
        <img
            src="/images/decoration/banner.jpg"
            alt=""
            aria-hidden="true"
            class="absolute inset-0 w-full h-full object-cover opacity-75 dark:opacity-50"
        />

        <div class="absolute bottom-0 left-0 right-0 px-4 sm:px-6 lg:px-8 pb-12">
            <div class="max-w-2xl">
                <h1 class="text-2xl sm:text-3xl font-bold text-white leading-tight">
                    Lorem ipsum dolor sit amet consectetur
                </h1>
                <p class="mt-3 text-sm text-zinc-300">
                    Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.
                    Ut enim ad minim veniam, quis nostrud exercitation ullamco.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <Link
                        :href="catalog.index.url()"
                        class="rounded-md font-medium inline-flex items-center transition-colors px-3 py-2 text-sm gap-2 text-inverted bg-inverted hover:bg-inverted/90 active:bg-inverted/90 outline-inverted/25 focus-visible:outline-3"
                    >
                        Catálogo
                    </Link>
                    <Link
                        :href="about.url()"
                        class="rounded-md font-medium inline-flex items-center transition-colors px-3 py-2 text-sm gap-2 ring ring-inset ring-accented text-default bg-default hover:bg-elevated active:bg-elevated outline-inverted/25 focus-visible:outline-3 focus-visible:ring-inverted"
                    >
                        Quienes somos
                    </Link>
                </div>
            </div>
        </div>
    </section>

    <!-- Categorías -->
    <section v-if="categories.length" class="mt-8 mb-8 px-4 sm:px-6 lg:px-8">
        <h2 class="text-lg font-semibold text-zinc-800 dark:text-zinc-200 mb-6">
            Categorías
        </h2>
        <div class="mask-[linear-gradient(to_right,transparent,black_8%,black_92%,transparent)]">
            <UCarousel
                v-slot="{ item }: { item: Category }"
                loop
                align="start"
                :autoplay="{ delay: 3500, stopOnInteraction: true, stopOnMouseEnter: true }"
                :items="categories"
                :ui="{ item: 'basis-1/3 sm:basis-1/6 lg:basis-1/8', viewport: 'overflow-hidden pt-1' }"
            >
                <Link
                    :href="category.index.url(item)"
                    class="flex flex-col items-center gap-2 px-3"
                >
                    <img
                        v-if="item.image_url"
                        :src="item.image_url"
                        :alt="item.name"
                        class="w-20 sm:w-22 h-20 sm:h-22 rounded-full object-cover ring-2 ring-zinc-100 dark:ring-zinc-800 transition-opacity hover:opacity-80"
                    />
                    <div
                        v-else
                        class="w-20 sm:w-22 h-20 sm:h-22 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center ring-2 ring-zinc-200 dark:ring-zinc-700"
                    >
                        <span class="text-zinc-500 dark:text-zinc-400 font-semibold text-lg">
                            {{ item.name[0] }}
                        </span>
                    </div>
                    <span class="text-xs text-center text-zinc-600 dark:text-zinc-400 truncate w-full">
                        {{ item.name }}
                    </span>
                </Link>
            </UCarousel>
        </div>
    </section>

    <!-- Marcas -->
    <section v-if="brands.length" class="mb-8 px-4 sm:px-6 lg:px-8">
        <h2 class="text-lg font-semibold text-zinc-800 dark:text-zinc-200 mb-6">
            Marcas
        </h2>
        <div class="mask-[linear-gradient(to_right,transparent,black_8%,black_92%,transparent)]">
        <UCarousel
            v-slot="{ item }: { item: Brand }"
            loop
            align="start"
            :autoplay="{ delay: 3500, stopOnInteraction: true, stopOnMouseEnter: true }"
            :items="brands"
            :ui="{ item: 'basis-1/3 sm:basis-1/4 lg:basis-1/6 2xl:basis-1/7', viewport: 'overflow-hidden pt-1' }"
        >
            <Link :href="brand.index.url(item)" class="flex flex-col gap-2 px-2 hover:opacity-80 transition-opacity">
                <div class="aspect-5/3 overflow-hidden rounded-lg bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                    <img
                        v-if="item.logo_url"
                        :src="item.logo_url"
                        :alt="item.name"
                        class="w-full h-full object-cover object-center"
                    />
                    <div
                        v-else
                        class="w-full h-full flex items-center justify-center"
                    >
                        <span class="text-zinc-500 dark:text-zinc-400 font-semibold text-lg">
                            {{ item.name[0] }}
                        </span>
                    </div>
                </div>
                <span class="text-xs text-center text-zinc-600 dark:text-zinc-400 truncate w-full">
                    {{ item.name }}
                </span>
            </Link>
        </UCarousel>
        </div>
    </section>

    <!-- Productos -->
    <section v-if="products.length" class="mb-8 px-4 sm:px-6 lg:px-8">
        <h2 class="text-lg font-semibold text-zinc-800 dark:text-zinc-200 mb-6">
            Productos
        </h2>
        <UCarousel
            v-slot="{ item }: { item: Product }"
            loop
            arrows
            align="start"
            :autoplay="{ delay: 3500, stopOnInteraction: true, stopOnMouseEnter: true }"
            :items="products"
            :ui="{ item: 'basis-1/2 sm:basis-1/3 lg:basis-1/4' }"
        >
            <div class="mx-2">
                <ProductCard :item="item" :href="catalog.show.url(item)" :brand="item.brand?.name" />
            </div>
        </UCarousel>
    </section>

    <!-- Combos -->
    <section v-if="bundles.length" class="py-12 px-4 sm:px-6 lg:px-8">
        <h2 class="text-lg font-semibold text-zinc-800 dark:text-zinc-200 mb-6">
            Combos
        </h2>
        <UCarousel
            v-slot="{ item }: { item: Bundle }"
            loop
            arrows
            align="start"
            :autoplay="{ delay: 3500, stopOnInteraction: false, stopOnMouseEnter: true }"
            :items="bundles"
            :ui="{ item: 'basis-1/2 sm:basis-1/3 lg:basis-1/4' }"
        >
            <div class="mx-2">
                <BundleCard :item="item" :href="BundleCatalogController.show.url(item)" />
            </div>
        </UCarousel>
    </section>
</template>
