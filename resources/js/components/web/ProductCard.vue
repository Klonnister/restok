<script setup lang="ts">
import { formatMoney } from '@/composables/usePrice'
import type { WebCardItem } from '@/types'

defineProps<{ item: WebCardItem }>()
</script>

<template>
    <div class="relative aspect-square rounded-xl overflow-hidden group cursor-pointer">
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
</template>
