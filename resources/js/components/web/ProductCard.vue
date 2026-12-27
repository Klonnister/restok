<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { formatMoney } from '@/composables/usePrice'
import type { WebCardItem } from '@/types'

defineProps<{ item: WebCardItem; href?: string; brand?: string | null }>()
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        v-bind="href ? { href } : {}"
        class="relative aspect-4/5 rounded-xl overflow-hidden group cursor-pointer block"
    >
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

        <div class="absolute inset-0 bg-linear-to-t from-black/75 via-black/10 to-transparent" />

        <div class="absolute bottom-0 left-0 right-0 p-3">
            <p class="text-white font-semibold text-sm leading-tight truncate">
                {{ item.name }}
            </p>
            <p
                v-if="brand"
                class="text-white/55 text-xs leading-tight truncate mt-0.5"
            >
                {{ brand }}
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
    </component>
</template>
