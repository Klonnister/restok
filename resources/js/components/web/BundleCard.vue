<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { formatMoney } from '@/composables/usePrice'
import type { Bundle } from '@/types'

defineProps<{ item: Bundle; href?: string }>()
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        v-bind="href ? { href } : {}"
        class="group flex flex-col overflow-hidden rounded-xl bg-zinc-100/5 dark:bg-zinc-800/50 border border-zinc-300 dark:border-zinc-700"
    >
        <!-- Image -->
        <div class="relative aspect-5/4 overflow-hidden bg-zinc-200 dark:bg-zinc-800 flex items-center justify-center">
            <img
                v-if="item.image_url"
                :src="item.image_url"
                :alt="item.name"
                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
            />
            <UIcon v-else name="i-lucide-boxes" class="h-10 w-10 text-zinc-400" />

            <UBadge
                v-if="item.sale_price"
                :label="item.sale_percentage ? `-${Math.round(item.sale_percentage)}%` : 'Oferta'"
                color="success"
                size="xs"
                class="absolute left-2 top-2"
            />
        </div>

        <!-- Info -->
        <div class="flex flex-col gap-1 p-3">
            <p class="text-sm font-medium leading-snug text-zinc-900 dark:text-zinc-100 truncate">
                {{ item.name }}
            </p>

            <!-- Price -->
            <div class="flex items-baseline gap-1.5">
                <span
                    class="text-base font-bold"
                    :class="item.sale_price ? 'text-green-500 dark:text-green-400' : 'text-zinc-900 dark:text-zinc-100'"
                >
                    {{ formatMoney(item.sale_price ?? item.price) }}
                </span>
                <span v-if="item.sale_price" class="text-xs line-through text-zinc-400">
                    {{ formatMoney(item.price) }}
                </span>
            </div>

            <!-- Products included -->
            <div v-if="item.products.length" class="mt-1.5">
                <p class="mb-1 text-xs font-medium text-zinc-500 dark:text-zinc-400">Incluye</p>
                <div class="space-y-1">
                    <div
                        v-for="p in item.products.slice(0, 3)"
                        :key="p.id"
                        class="flex items-center gap-2"
                    >
                        <div class="flex h-5 w-5 shrink-0 items-center justify-center overflow-hidden rounded border border-zinc-200 dark:border-zinc-700">
                            <img v-if="p.thumbnail_url" :src="p.thumbnail_url" :alt="p.name" class="h-full w-full object-cover" />
                            <UIcon v-else name="i-lucide-image" class="h-3 w-3 text-zinc-400" />
                        </div>
                        <span class="flex-1 truncate text-xs text-zinc-600 dark:text-zinc-400">{{ p.name }}</span>
                        <span class="shrink-0 text-xs text-zinc-400">×{{ p.quantity }}</span>
                    </div>
                    <p v-if="item.products.length > 3" class="text-xs text-zinc-400">
                        +{{ item.products.length - 3 }} más
                    </p>
                </div>
            </div>
        </div>
    </component>
</template>
