<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useDebounceFn } from '@vueuse/core'
import { Link } from '@inertiajs/vue3'
import type { Bundle } from '@/types'
import ProductCard from '@/components/web/ProductCard.vue'
import BundleCard from '@/components/web/BundleCard.vue'

interface ProductResult {
    id: number
    name: string
    slug: string
    image_url: string | null
    price: number
    sale_price: number | null
    sale_percentage: number | null
    category: string | null
}

interface BrandResult {
    id: number
    name: string
    slug: string
    thumbnail_url: string | null
}

interface CategoryResult {
    id: number
    name: string
    slug: string
    thumbnail_url: string | null
}

interface SearchResults {
    products: ProductResult[]
    bundles: Bundle[]
    brands: BrandResult[]
    categories: CategoryResult[]
}

const isOpen = ref(false)
const query = ref('')
const mode = ref<'text' | 'vector'>('text')
const loading = ref(false)
const results = ref<SearchResults | null>(null)
const hasSearched = ref(false)

const hasResults = computed(() =>
    !!(results.value && (
        results.value.products.length > 0
        || results.value.bundles.length > 0
        || results.value.brands.length > 0
        || results.value.categories.length > 0
    )),
)

watch(isOpen, (val) => {
    if (!val) {
        query.value = ''
        results.value = null
        hasSearched.value = false
        mode.value = 'text'
    }
})

async function performSearch() {
    const q = query.value.trim()

    if (!q) {
        results.value = null
        hasSearched.value = false
        return
    }

    loading.value = true
    hasSearched.value = true

    try {
        const res = await fetch(`/buscar?q=${encodeURIComponent(q)}&mode=${mode.value}`)
        results.value = await res.json() as SearchResults
    } catch {
        results.value = null
    } finally {
        loading.value = false
    }
}

const debouncedSearch = useDebounceFn(performSearch, 500)

watch(query, () => {
    if (mode.value === 'text') {
        debouncedSearch()
    }
})

function switchMode(newMode: 'text' | 'vector') {
    if (mode.value === newMode) {
        return
    }

    mode.value = newMode
    results.value = null
    hasSearched.value = false

    if (newMode === 'text' && query.value.trim()) {
        debouncedSearch()
    }
}

function handleKeydown(e: KeyboardEvent) {
    if (e.key === 'Enter' && mode.value === 'vector') {
        performSearch()
    }
}

function close() {
    isOpen.value = false
}
</script>

<template>
    <UModal v-model:open="isOpen" :ui="{ content: 'sm:max-w-2xl' }">
        <UButton
            icon="i-lucide-search"
            variant="ghost"
            color="neutral"
            size="md"
            aria-label="Buscar"
        />

        <template #content>
            <div class="flex max-h-[85vh] flex-col">
                <!-- Input + toggle -->
                <div class="border-b border-zinc-200 p-4 dark:border-zinc-800">
                    <UInput
                        v-model="query"
                        :placeholder="mode === 'text' ? 'Buscar productos, combos, marcas...' : '¿Qué estás buscando?'"
                        icon="i-lucide-search"
                        size="lg"
                        class="w-full"
                        autofocus
                        @keydown="handleKeydown"
                    />

                    <div class="mt-3 flex items-center gap-2">
                        <button
                            class="rounded-full px-3 py-1 text-sm font-medium transition-colors"
                            :class="mode === 'text'
                                ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                : 'text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100'"
                            @click="switchMode('text')"
                        >
                            Buscar
                        </button>
                        <!-- <button
                            class="flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-medium transition-colors"
                            :class="mode === 'vector'
                                ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                                : 'text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100'"
                            @click="switchMode('vector')"
                        >
                            <UIcon name="i-lucide-sparkles" class="size-3.5" />
                            Recomiéndame
                        </button> -->
                        <span
                            v-if="mode === 'vector'"
                            class="ml-1 text-xs text-zinc-400 dark:text-zinc-500"
                        >
                            Presiona Enter para buscar
                        </span>
                    </div>
                </div>

                <!-- Results -->
                <div class="flex-1 space-y-6 overflow-y-auto p-4">
                    <!-- Loading skeleton -->
                    <template v-if="loading">
                        <div v-for="i in 2" :key="i" class="space-y-3">
                            <div class="h-3.5 w-20 animate-pulse rounded bg-zinc-200 dark:bg-zinc-800" />
                            <div class="grid grid-cols-3 gap-2">
                                <div v-for="j in 3" :key="j" class="aspect-4/5 animate-pulse rounded-xl bg-zinc-200 dark:bg-zinc-800" />
                            </div>
                        </div>
                    </template>

                    <template v-else-if="hasResults">
                        <!-- Products -->
                        <section v-if="results!.products.length > 0">
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                                Productos ({{ results!.products.length }})
                            </p>
                            <UCarousel
                                v-slot="{ item }: { item: ProductResult }"
                                :items="results!.products"
                                align="start"
                                :ui="{ item: 'basis-1/2 sm:basis-1/3' }"
                            >
                                <div class="mx-1" @click="close">
                                    <ProductCard
                                        :item="item"
                                        :href="`/catalogo/${item.slug}`"
                                        :brand="item.category"
                                    />
                                </div>
                            </UCarousel>
                            <Link
                                :href="`/catalogo?buscar=${encodeURIComponent(query)}`"
                                class="mt-3 flex items-center gap-1 text-xs text-zinc-500 transition-colors hover:text-zinc-900 dark:hover:text-zinc-100"
                                @click="close"
                            >
                                Ver más productos
                                <UIcon name="i-lucide-arrow-right" class="size-3" />
                            </Link>
                        </section>

                        <!-- Bundles -->
                        <section v-if="results!.bundles.length > 0">
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                                Combos ({{ results!.bundles.length }})
                            </p>
                            <UCarousel
                                v-slot="{ item }: { item: Bundle }"
                                :items="results!.bundles"
                                align="start"
                                :ui="{ item: 'basis-1/2 sm:basis-1/3' }"
                            >
                                <div class="mx-1" @click="close">
                                    <BundleCard
                                        :item="item"
                                        :href="`/combos/${item.slug}`"
                                    />
                                </div>
                            </UCarousel>
                            <Link
                                href="/combos"
                                class="mt-3 flex items-center gap-1 text-xs text-zinc-500 transition-colors hover:text-zinc-900 dark:hover:text-zinc-100"
                                @click="close"
                            >
                                Ver más combos
                                <UIcon name="i-lucide-arrow-right" class="size-3" />
                            </Link>
                        </section>

                        <!-- Brands -->
                        <section v-if="results!.brands.length > 0">
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                                Marcas ({{ results!.brands.length }})
                            </p>
                            <UCarousel
                                v-slot="{ item }: { item: BrandResult }"
                                :items="results!.brands"
                                align="start"
                                :ui="{ item: 'basis-1/4 sm:basis-1/5' }"
                            >
                                <Link
                                    :href="`/marcas/${item.slug}`"
                                    class="flex flex-col gap-2 px-2 transition-opacity hover:opacity-80"
                                    @click="close"
                                >
                                    <div class="aspect-5/3 overflow-hidden rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800">
                                        <img
                                            v-if="item.thumbnail_url"
                                            :src="item.thumbnail_url"
                                            :alt="item.name"
                                            class="h-full w-full object-cover object-center"
                                        />
                                        <div v-else class="flex h-full w-full items-center justify-center">
                                            <span class="text-lg font-semibold text-zinc-500 dark:text-zinc-400">{{ item.name[0] }}</span>
                                        </div>
                                    </div>
                                    <span class="w-full truncate text-center text-xs text-zinc-600 dark:text-zinc-400">{{ item.name }}</span>
                                </Link>
                            </UCarousel>
                        </section>

                        <!-- Categories -->
                        <section v-if="results!.categories.length > 0">
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                                Categorías ({{ results!.categories.length }})
                            </p>
                            <UCarousel
                                v-slot="{ item }: { item: CategoryResult }"
                                :items="results!.categories"
                                align="start"
                                :ui="{ item: 'basis-1/4 sm:basis-1/5' }"
                            >
                                <Link
                                    :href="`/categorias/${item.slug}`"
                                    class="flex flex-col items-center gap-2 px-3"
                                    @click="close"
                                >
                                    <img
                                        v-if="item.thumbnail_url"
                                        :src="item.thumbnail_url"
                                        :alt="item.name"
                                        class="h-16 w-16 rounded-full object-cover ring-2 ring-zinc-100 transition-opacity hover:opacity-80 dark:ring-zinc-800"
                                    />
                                    <div
                                        v-else
                                        class="flex h-16 w-16 items-center justify-center rounded-full bg-zinc-100 ring-2 ring-zinc-200 dark:bg-zinc-800 dark:ring-zinc-700"
                                    >
                                        <span class="text-lg font-semibold text-zinc-500 dark:text-zinc-400">{{ item.name[0] }}</span>
                                    </div>
                                    <span class="w-full truncate text-center text-xs text-zinc-600 dark:text-zinc-400">{{ item.name }}</span>
                                </Link>
                            </UCarousel>
                        </section>
                    </template>

                    <!-- Empty state -->
                    <div
                        v-else-if="hasSearched && !loading"
                        class="py-10 text-center"
                    >
                        <UIcon name="i-lucide-search-x" class="mx-auto mb-3 size-10 text-zinc-300 dark:text-zinc-700" />
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">
                            No encontramos resultados para "<span class="font-medium text-zinc-700 dark:text-zinc-300">{{ query }}</span>"
                        </p>
                    </div>

                    <!-- Initial state -->
                    <div
                        v-else
                        class="py-10 text-center"
                    >
                        <UIcon
                            :name="mode === 'vector' ? 'i-lucide-sparkles' : 'i-lucide-search'"
                            class="mx-auto mb-3 size-10 text-zinc-300 dark:text-zinc-700"
                        />
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">
                            {{ mode === 'text' ? 'Escribe para buscar' : 'Describe lo que buscas y presiona Enter' }}
                        </p>
                    </div>
                </div>
            </div>
        </template>
    </UModal>
</template>
