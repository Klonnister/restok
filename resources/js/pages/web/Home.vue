<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import WebLayout from '@/layouts/web/WebLayout.vue'
import type { Brand, Bundle, Category, Product } from '@/types'
import { formatMoney } from '@/composables/usePrice'

defineOptions({ layout: WebLayout })

defineProps<{
    brands: Brand[]
    categories: Category[]
    products: Product[]
    bundles: Bundle[]
}>()
</script>

<template>
    <Head title="Inicio" />

    <!-- Hero -->
    <section
        class="relative min-h-140 bg-zinc-900"
        aria-label="Hero"
    >
        <img
            src="/images/decoration/banner.jpg"
            alt=""
            aria-hidden="true"
            class="absolute inset-0 w-full h-full object-cover opacity-50"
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
                        href="/catalogo"
                        class="inline-flex items-center px-6 py-3 rounded-lg bg-white text-zinc-900 text-sm font-semibold hover:bg-zinc-100 transition-colors"
                    >
                        Catálogo
                    </Link>
                    <Link
                        href="/nuestra-historia"
                        class="inline-flex items-center px-6 py-3 rounded-lg border border-white text-white text-sm font-semibold hover:bg-white/10 transition-colors"
                    >
                        Nuestra historia
                    </Link>
                </div>
            </div>
        </div>
    </section>

    <!-- Categorías -->
    <section v-if="categories.length" class="py-12 px-4 sm:px-6 lg:px-8 bg-zinc-50 dark:bg-zinc-900/50">
        <h2 class="text-lg font-semibold text-zinc-800 dark:text-zinc-200 mb-6">
            Categorías
        </h2>
        <div class="mask-[linear-gradient(to_right,transparent,black_8%,black_92%,transparent)]">
            <UCarousel
                v-slot="{ item }: { item: Category }"
                loop
                arrows
                align="start"
                :autoplay="{ delay: 3500, stopOnInteraction: false, stopOnMouseEnter: true }"
                :items="categories"
                :ui="{ item: 'basis-1/4 sm:basis-1/6 lg:basis-1/8', viewport: 'overflow-hidden pt-1' }"
            >
                <div class="flex flex-col items-center gap-2 px-3">
                    <img
                        v-if="item.image_url"
                        :src="item.image_url"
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

    <!-- Marcas -->
    <section v-if="brands.length" class="py-12 px-4 sm:px-6 lg:px-8">
        <h2 class="text-lg font-semibold text-zinc-800 dark:text-zinc-200 mb-6">
            Marcas
        </h2>
        <div class="mask-[linear-gradient(to_right,transparent,black_8%,black_92%,transparent)]">
        <UCarousel
            v-slot="{ item }: { item: Brand }"
            loop
            arrows
            align="start"
            :autoplay="{ delay: 3500, stopOnInteraction: false, stopOnMouseEnter: true }"
            :items="brands"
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

    <!-- Productos -->
    <section v-if="products.length" class="py-12 px-4 sm:px-6 lg:px-8">
        <h2 class="text-lg font-semibold text-zinc-800 dark:text-zinc-200 mb-6">
            Productos
        </h2>
        <UCarousel
            v-slot="{ item }: { item: Product }"
            loop
            arrows
            align="start"
            :autoplay="{ delay: 3500, stopOnInteraction: false, stopOnMouseEnter: true }"
            :items="products"
            :ui="{ item: 'basis-1/2 sm:basis-1/3 lg:basis-1/4' }"
        >
            <div class="relative aspect-square rounded-xl overflow-hidden mx-2 group">
                <UBadge
                    v-if="item.sale_price"
                    :label="item.sale_percentage ? `-${Math.round(item.sale_percentage)}%` : 'Oferta'"
                    color="success"
                    size="sm"
                    class="absolute top-2 left-2 z-10"
                />
                <img
                    v-if="item.image_url"
                    :src="item.image_url"
                    :alt="item.name"
                    class="absolute inset-0 w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                />
                <div
                    v-else
                    class="absolute inset-0 bg-zinc-200 dark:bg-zinc-700"
                />
                <div class="absolute inset-0 bg-linear-to-t from-black/70 via-transparent to-transparent" />
                <div class="absolute bottom-0 left-0 right-0 p-3">
                    <p class="text-white font-semibold text-sm leading-tight truncate">
                        {{ item.name }}
                    </p>
                    <div class="flex items-center gap-2 mt-0.5">
                        <span v-if="item.sale_price" class="text-green-400 text-xs font-bold">
                            {{ formatMoney(item.sale_price) }}
                        </span>
                        <span
                            class="text-xs"
                            :class="item.sale_price ? 'text-white/50 line-through' : 'text-white/80 font-bold'"
                        >
                            {{ formatMoney(item.price) }}
                        </span>
                    </div>
                </div>
            </div>
        </UCarousel>
    </section>

    <!-- Combos -->
    <section v-if="bundles.length" class="py-12 px-4 sm:px-6 lg:px-8 bg-zinc-50 dark:bg-zinc-900/50">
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
            <div class="relative aspect-square rounded-xl overflow-hidden mx-2 group">
                <UBadge
                    v-if="item.sale_price"
                    :label="item.sale_percentage ? `-${Math.round(item.sale_percentage)}%` : 'Oferta'"
                    color="success"
                    size="sm"
                    class="absolute top-2 left-2 z-10"
                />
                <img
                    v-if="item.image_url"
                    :src="item.image_url"
                    :alt="item.name"
                    class="absolute inset-0 w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                />
                <div
                    v-else
                    class="absolute inset-0 bg-zinc-200 dark:bg-zinc-700"
                />
                <div class="absolute inset-0 bg-linear-to-t from-black/70 via-transparent to-transparent" />
                <div class="absolute bottom-0 left-0 right-0 p-3">
                    <p class="text-white font-semibold text-sm leading-tight truncate">
                        {{ item.name }}
                    </p>
                    <div class="flex items-center gap-2 mt-0.5">
                        <span v-if="item.sale_price" class="text-green-400 text-xs font-bold">
                            {{ formatMoney(item.sale_price) }}
                        </span>
                        <span
                            class="text-xs"
                            :class="item.sale_price ? 'text-white/50 line-through' : 'text-white/80 font-bold'"
                        >
                            {{ formatMoney(item.price) }}
                        </span>
                    </div>
                </div>
            </div>
        </UCarousel>
    </section>
</template>
