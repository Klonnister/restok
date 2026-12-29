<script setup lang="ts">
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import { formatMoney } from '@/composables/usePrice'
import { useCartStore } from '@/stores/cart'
import type { WebCardItem } from '@/types'

const props = defineProps<{ item: WebCardItem; href?: string; brand?: string | null }>()

const cart      = useCartStore()
const toast     = useToast()
const justAdded = ref(false)

function addToCart() {
    if (!props.item.is_available) {
        toast.add({
            title: 'Producto no disponible',
            description: 'Este producto no está disponible en este momento.',
            color: 'warning',
        })
        return
    }
    cart.add('product', props.item.id)
    justAdded.value = true
    setTimeout(() => { justAdded.value = false }, 1500)
}
</script>

<template>
    <div class="relative aspect-4/5 rounded-xl overflow-hidden group cursor-pointer">
        <!-- Navigation overlay — behind everything else -->
        <Link v-if="href" :href="href" class="absolute inset-0 z-0" :aria-label="item.name" />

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

        <!-- Badges & buttons — above the link overlay -->
        <UBadge
            v-if="item.sale_price"
            :label="item.sale_percentage ? `-${Math.round(item.sale_percentage)}%` : 'Oferta'"
            color="success"
            size="sm"
            class="absolute top-2 left-2 z-10"
        />

        <button
            class="absolute top-2 right-2 z-10 size-8 rounded-full flex items-center justify-center backdrop-blur-sm transition-all duration-200"
            :class="justAdded
                ? 'bg-green-500/90 text-white scale-110'
                : 'bg-black/30 hover:bg-black/50 text-white'"
            :aria-label="justAdded ? 'Agregado' : 'Agregar al carrito'"
            @click="addToCart()"
        >
            <UIcon
                :name="justAdded ? 'i-lucide-check' : 'i-lucide-shopping-cart'"
                class="size-3.5"
            />
        </button>

        <div class="absolute bottom-0 left-0 right-0 p-3 z-10">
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
    </div>
</template>
