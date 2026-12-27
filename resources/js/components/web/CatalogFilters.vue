<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useDebounceFn } from '@vueuse/core'
import type { CatalogFilterOption, CatalogFilters } from '@/types'

const props = defineProps<{
    brands: CatalogFilterOption[]
    categories: CatalogFilterOption[]
    filters: CatalogFilters
}>()

const emit = defineEmits<{
    apply: [filters: CatalogFilters]
    clear: []
}>()

const selectedCategories = ref<string[]>([...props.filters.categories])
const selectedBrands      = ref<string[]>([...props.filters.brands])
const filterSale          = ref(props.filters.sale)
const filterAvailable     = ref(props.filters.available)
const minPrice            = ref<string>(props.filters.min_price?.toString() ?? '')
const maxPrice            = ref<string>(props.filters.max_price?.toString() ?? '')

const categoryItems = computed(() =>
    props.categories.map(c => ({ label: c.name, value: c.slug }))
)

const brandItems = computed(() =>
    props.brands.map(b => ({ label: b.name, value: b.slug }))
)

const hasActiveFilters = computed(() =>
    selectedCategories.value.length > 0
    || selectedBrands.value.length > 0
    || filterSale.value
    || !filterAvailable.value
    || !!minPrice.value
    || !!maxPrice.value
)

function buildFilters(): CatalogFilters {
    return {
        categories: selectedCategories.value,
        brands:     selectedBrands.value,
        sale:       filterSale.value,
        available:  filterAvailable.value,
        min_price:  minPrice.value ? parseFloat(minPrice.value) : null,
        max_price:  maxPrice.value ? parseFloat(maxPrice.value) : null,
        sort:       props.filters.sort,
        sort_dir:   props.filters.sort_dir,
        search:     props.filters.search,
    }
}

const debouncedApply      = useDebounceFn(() => emit('apply', buildFilters()), 400)
const debouncedApplyPrice = useDebounceFn(() => emit('apply', buildFilters()), 700)

watch(selectedCategories, debouncedApply, { deep: true })
watch(selectedBrands,     debouncedApply, { deep: true })
watch(filterSale,         debouncedApply)
watch(filterAvailable,    debouncedApply)
watch(minPrice,           debouncedApplyPrice)
watch(maxPrice,           debouncedApplyPrice)

function clear() {
    selectedCategories.value = []
    selectedBrands.value      = []
    filterSale.value          = false
    filterAvailable.value     = true
    minPrice.value            = ''
    maxPrice.value            = ''
    emit('clear')
}
</script>

<template>
    <div class="space-y-6">

        <!-- Categorías -->
        <div v-if="categoryItems.length">
            <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-2">
                Categorías
            </p>
            <div class="max-h-44 overflow-y-auto space-y-1 pr-1">
                <UCheckboxGroup
                    v-model="selectedCategories"
                    :items="categoryItems"
                />
            </div>
        </div>

        <!-- Marcas -->
        <div v-if="brandItems.length">
            <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-2">
                Marcas
            </p>
            <div class="max-h-44 overflow-y-auto space-y-1 pr-1">
                <UCheckboxGroup
                    v-model="selectedBrands"
                    :items="brandItems"
                />
            </div>
        </div>

        <!-- Disponibilidad -->
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-2">
                Disponibilidad
            </p>
            <UCheckbox
                v-model="filterAvailable"
                label="Solo disponibles"
            />
        </div>

        <!-- Oferta -->
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-2">
                Oferta
            </p>
            <UCheckbox
                v-model="filterSale"
                label="En oferta"
            />
        </div>

        <!-- Rango de precio -->
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-2">
                Precio
            </p>
            <div class="flex items-center gap-2">
                <UInput
                    v-model="minPrice"
                    type="number"
                    placeholder="Mín."
                    class="w-full"
                    :min="0"
                />
                <span class="text-zinc-400 shrink-0">—</span>
                <UInput
                    v-model="maxPrice"
                    type="number"
                    placeholder="Máx."
                    class="w-full"
                    :min="0"
                />
            </div>
        </div>

        <!-- Acciones -->
        <div class="pt-1">
            <UButton
                color="error"
                variant="soft"
                size="sm"
                leading-icon="i-lucide-trash-2"
                block
                :disabled="!hasActiveFilters"
                @click="clear"
            >
                Limpiar filtros
            </UButton>
        </div>
    </div>
</template>
