<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import PageMeta from '@/components/PageMeta.vue'
import WebLayout from '@/layouts/web/WebLayout.vue'
import { formatMoney } from '@/composables/usePrice'
import { parseMarkdown } from '@/utils/markdown'
import type { Product } from '@/types'
import catalog from '@/routes/catalog'

defineOptions({ layout: WebLayout })

const props = defineProps<{ product: Product }>()
const descriptionHtml = computed(() => parseMarkdown(props.product.description))
</script>

<template>
    <PageMeta
        :title="product.name"
        :description="product.description ?? undefined"
        :image="product.image_url"
    />

    <div class="p-4 lg:p-8">

        <Link
            :href="catalog.index.url()"
            class="inline-flex items-center gap-1.5 text-sm text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-zinc-100 mb-8 transition-colors"
        >
            <UIcon name="i-lucide-arrow-left" class="w-4 h-4" />
            Volver al catálogo
        </Link>

        <div class="lg:grid lg:grid-cols-2 lg:gap-16 lg:items-start">

            <!-- Image -->
            <div class="relative aspect-square rounded-2xl overflow-hidden bg-zinc-100 dark:bg-zinc-800 mb-8 lg:mb-0 lg:sticky lg:top-8">
                <img
                    v-if="product.image_url"
                    :src="product.image_url"
                    :alt="product.name"
                    class="absolute inset-0 w-full h-full object-cover"
                />
                <div
                    v-else
                    class="absolute inset-0 flex items-center justify-center"
                >
                    <UIcon name="i-lucide-image" class="w-16 h-16 text-zinc-300 dark:text-zinc-600" />
                </div>
            </div>

            <!-- Info -->
            <div class="space-y-4">

                <!-- Category -->
                <p
                    v-if="product.category"
                    class="text-sm text-zinc-500 dark:text-zinc-400"
                >
                    {{ product.category.name }}
                </p>

                <!-- Brand logo -->
                <div v-if="product.brand?.logo_url">
                    <div class="h-20 aspect-5/3 rounded-xl bg-white overflow-hidden">
                        <img
                            :src="product.brand.logo_url"
                            :alt="product.brand.name"
                            class="w-full h-full object-cover object-center"
                        />
                    </div>
                </div>

                <p
                    v-else-if="product.brand"
                    class="text-sm text-zinc-500 dark:text-zinc-400"
                >
                    {{ product.brand.name }}
                </p>

                <!-- Name -->
                <h1 class="text-3xl font-bold text-zinc-900 dark:text-zinc-50 leading-tight">
                    {{ product.name }}
                </h1>

                <!-- Price -->
                <div class="flex items-baseline gap-3 flex-wrap">
                    <template v-if="product.sale_price">
                        <span class="text-2xl font-semibold text-green-600 dark:text-green-400">
                            {{ formatMoney(product.sale_price) }}
                        </span>
                        <span class="text-lg text-zinc-400 dark:text-zinc-500 line-through">
                            {{ formatMoney(product.price) }}
                        </span>
                        <UBadge
                            :label="product.sale_percentage ? `-${Math.round(product.sale_percentage)}%` : 'Oferta'"
                            color="success"
                            size="md"
                        />
                    </template>
                    <template v-else>
                        <span class="text-2xl font-semibold text-zinc-600 dark:text-zinc-300">
                            {{ formatMoney(product.price) }}
                        </span>
                    </template>
                </div>

                <!-- Availability -->
                <UBadge
                    v-if="!product.is_available"
                    label="No disponible"
                    color="neutral"
                    variant="subtle"
                    size="md"
                />

                <!-- Description -->
                <div
                    v-if="descriptionHtml"
                    class="border-t border-zinc-200 dark:border-zinc-800 pt-6"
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
