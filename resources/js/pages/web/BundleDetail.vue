<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import PageMeta from '@/components/PageMeta.vue'
import { computed } from 'vue'
import WebLayout from '@/layouts/web/WebLayout.vue'
import ProductCard from '@/components/web/ProductCard.vue'
import { formatMoney } from '@/composables/usePrice'
import { parseMarkdown } from '@/utils/markdown'
import type { Bundle } from '@/types'
import BundleCatalogController from '@/actions/App/Http/Controllers/Web/BundleCatalogController'
import catalog from '@/routes/catalog'

defineOptions({ layout: WebLayout })

const props = defineProps<{ bundle: Bundle }>()
const descriptionHtml = computed(() => parseMarkdown(props.bundle.description))

const productsAsCards = computed(() =>
    props.bundle.products.map(p => ({
        id: p.id,
        name: p.name,
        price: 0,
        sale_price: null,
        sale_percentage: null,
        image_url: p.thumbnail_url,
    }))
)
</script>

<template>
    <PageMeta
        :title="bundle.name"
        :description="bundle.description ?? undefined"
        :image="bundle.image_url"
    />

    <div class="p-4 lg:p-8">

        <Link
            :href="BundleCatalogController.index.url()"
            class="inline-flex items-center gap-1.5 text-sm text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-zinc-100 mb-8 transition-colors"
        >
            <UIcon name="i-lucide-arrow-left" class="w-4 h-4" />
            Volver a combos
        </Link>

        <div class="lg:grid lg:grid-cols-2 lg:gap-16 lg:items-start">

            <!-- Image -->
            <div class="relative aspect-5/4 rounded-2xl overflow-hidden bg-zinc-100 dark:bg-zinc-800 mb-8 lg:mb-0 flex items-center justify-center lg:sticky lg:top-8">
                <img
                    v-if="bundle.image_url"
                    :src="bundle.image_url"
                    :alt="bundle.name"
                    class="absolute inset-0 w-full h-full object-cover"
                />
                <UIcon
                    v-else
                    name="i-lucide-boxes"
                    class="w-16 h-16 text-zinc-300 dark:text-zinc-600"
                />

                <UBadge
                    v-if="bundle.sale_price"
                    :label="bundle.sale_percentage ? `-${Math.round(bundle.sale_percentage)}%` : 'Oferta'"
                    color="success"
                    size="md"
                    class="absolute left-3 top-3"
                />
            </div>

            <!-- Info -->
            <div class="space-y-5">

                <!-- Name -->
                <h1 class="text-3xl font-bold text-zinc-900 dark:text-zinc-50 leading-tight">
                    {{ bundle.name }}
                </h1>

                <!-- Price -->
                <div class="flex items-baseline gap-3 flex-wrap">
                    <template v-if="bundle.sale_price">
                        <span class="text-3xl font-bold text-green-600 dark:text-green-400">
                            {{ formatMoney(bundle.sale_price) }}
                        </span>
                        <span class="text-xl text-zinc-400 dark:text-zinc-500 line-through">
                            {{ formatMoney(bundle.price) }}
                        </span>
                    </template>
                    <template v-else>
                        <span class="text-3xl font-bold text-zinc-700 dark:text-zinc-200">
                            {{ formatMoney(bundle.price) }}
                        </span>
                    </template>
                </div>

                <!-- Products included -->
                <div v-if="bundle.products.length" class="border-t border-zinc-200 dark:border-zinc-800 pt-5">
                    <h2 class="text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-widest mb-4">
                        Incluye
                    </h2>

                    <!-- Cards view (experimental) -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <div
                            v-for="(product, i) in bundle.products"
                            :key="product.id"
                            class="relative"
                        >
                            <ProductCard
                                :item="productsAsCards[i]"
                                :href="catalog.show.url(product)"
                            />
                            <UBadge
                                :label="`×${product.quantity}`"
                                color="neutral"
                                size="sm"
                                class="absolute top-2 right-2 z-10 font-bold"
                            />
                        </div>
                    </div>

                    <!-- List view (commented out)
                    <div class="space-y-3">
                        <Link
                            v-for="product in bundle.products"
                            :key="product.id"
                            :href="catalog.show.url(product)"
                            class="flex items-center gap-3 group/item"
                        >
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-800">
                                <img
                                    v-if="product.thumbnail_url"
                                    :src="product.thumbnail_url"
                                    :alt="product.name"
                                    class="h-full w-full object-cover"
                                />
                                <UIcon v-else name="i-lucide-image" class="h-5 w-5 text-zinc-300 dark:text-zinc-600" />
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-zinc-800 dark:text-zinc-100 truncate group-hover/item:text-zinc-600 dark:group-hover/item:text-zinc-300 transition-colors">
                                    {{ product.name }}
                                </p>
                            </div>
                            <span class="shrink-0 text-sm font-semibold text-zinc-500 dark:text-zinc-400">
                                ×{{ product.quantity }}
                            </span>
                            <UIcon name="i-lucide-chevron-right" class="w-4 h-4 shrink-0 text-zinc-300 dark:text-zinc-600 group-hover/item:text-zinc-500 transition-colors" />
                        </Link>
                    </div>
                    -->
                </div>

                <!-- Description -->
                <div
                    v-if="descriptionHtml"
                    class="border-t border-zinc-200 dark:border-zinc-800 pt-5"
                >
                    <!-- <h2 class="text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-widest mb-3">
                        Descripción
                    </h2> -->
                    <div
                        class="prose prose-sm dark:prose-invert max-w-none text-zinc-600 dark:text-zinc-300"
                        v-html="descriptionHtml"
                    />
                </div>

            </div>
        </div>

    </div>
</template>
