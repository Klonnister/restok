<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { formatMoney } from '@/composables/usePrice'
import { useCartStore } from '@/stores/cart'

const cart      = useCartStore()
const isOpen    = ref(false)
const isMounted = ref(false)

onMounted(() => { isMounted.value = true })

watch(isOpen, (open) => {
    if (open && !cart.isHydrated) cart.hydrate()
})
</script>

<template>
    <!-- SSR placeholder: static button with no badge (cart is always empty on server) -->
    <div v-if="!isMounted" class="relative">
        <UButton
            icon="i-lucide-shopping-cart"
            variant="ghost"
            color="neutral"
            size="md"
            aria-label="Carrito"
        />
    </div>

    <USlideover v-else v-model:open="isOpen" side="right" :ui="{ content: 'w-full sm:max-w-sm flex flex-col' }">
        <!-- Trigger -->
        <div class="relative">
            <UButton
                icon="i-lucide-shopping-cart"
                variant="ghost"
                color="neutral"
                size="md"
                aria-label="Carrito"
            />
            <span
                v-if="cart.count > 0"
                class="absolute -top-1 -right-1 size-4 rounded-full bg-zinc-900 dark:bg-white text-white dark:text-zinc-900 text-[10px] font-semibold flex items-center justify-center leading-none pointer-events-none"
            >
                {{ cart.count > 99 ? '99+' : cart.count }}
            </span>
        </div>

        <template #content>
            <!-- Header -->
            <div class="flex items-center justify-between px-4 py-3 border-b border-zinc-200 dark:border-zinc-800 shrink-0">
                <h2 class="font-semibold text-zinc-900 dark:text-zinc-100">
                    Carrito
                    <span v-if="cart.count > 0" class="text-sm font-normal text-zinc-500 dark:text-zinc-400">
                        ({{ cart.count }} {{ cart.count === 1 ? 'item' : 'items' }})
                    </span>
                </h2>
                <div class="flex items-center gap-2">
                    <UButton
                        v-if="!cart.isEmpty"
                        label="Vaciar"
                        icon="i-lucide-trash-2"
                        variant="ghost"
                        color="error"
                        size="xs"
                        @click="cart.clear()"
                    />
                    <UButton
                        icon="i-lucide-x"
                        variant="ghost"
                        color="neutral"
                        size="sm"
                        @click="isOpen = false"
                    />
                </div>
            </div>

            <!-- Body -->
            <div class="flex-1 overflow-y-auto px-4 py-4 space-y-4">
                <!-- Loading skeleton -->
                <template v-if="cart.isLoading">
                    <div v-for="i in 3" :key="i" class="flex gap-3 animate-pulse">
                        <div class="size-16 rounded-lg bg-zinc-200 dark:bg-zinc-800 shrink-0" />
                        <div class="flex-1 space-y-2 py-1">
                            <div class="h-3 rounded bg-zinc-200 dark:bg-zinc-800 w-3/4" />
                            <div class="h-3 rounded bg-zinc-200 dark:bg-zinc-800 w-1/3" />
                        </div>
                    </div>
                </template>

                <!-- Empty state -->
                <div
                    v-else-if="cart.isEmpty"
                    class="flex flex-col items-center justify-center py-16 text-center"
                >
                    <UIcon name="i-lucide-shopping-cart" class="size-12 text-zinc-300 dark:text-zinc-700 mb-3" />
                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Tu carrito está vacío</p>
                    <p class="text-xs text-zinc-400 dark:text-zinc-600 mt-1">Agrega productos desde el catálogo</p>
                </div>

                <!-- Items -->
                <template v-else>
                    <div
                        v-for="item in cart.resolvedItems"
                        :key="`${item.type}:${item.id}`"
                        class="flex gap-3"
                    >
                        <!-- Thumbnail -->
                        <div class="size-16 rounded-lg overflow-hidden bg-zinc-100 dark:bg-zinc-800 shrink-0">
                            <img
                                v-if="item.thumbnail_url"
                                :src="item.thumbnail_url"
                                :alt="item.name"
                                class="size-full object-cover"
                            />
                            <div v-else class="size-full flex items-center justify-center">
                                <UIcon name="i-lucide-image" class="size-5 text-zinc-400" />
                            </div>
                        </div>

                        <!-- Info -->
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100 truncate">
                                {{ item.name }}
                            </p>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                <span v-if="item.sale_price" class="text-sm font-medium text-green-600 dark:text-green-400">
                                    {{ formatMoney(item.sale_price) }}
                                </span>
                                <span
                                    class="text-sm"
                                    :class="item.sale_price
                                        ? 'text-zinc-400 dark:text-zinc-500 line-through text-xs'
                                        : 'text-zinc-500 dark:text-zinc-400'"
                                >
                                    {{ formatMoney(item.price) }}
                                </span>
                            </div>

                            <!-- Quantity controls -->
                            <div class="flex items-center gap-2 mt-2">
                                <button
                                    class="size-6 rounded-full border border-zinc-300 dark:border-zinc-700 flex items-center justify-center text-zinc-600 dark:text-zinc-400 hover:border-zinc-500 transition-colors disabled:opacity-40"
                                    :disabled="item.quantity <= 1"
                                    @click="cart.updateQuantity(item.type, item.id, item.quantity - 1)"
                                >
                                    <UIcon name="i-lucide-minus" class="size-3" />
                                </button>
                                <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100 w-5 text-center">
                                    {{ item.quantity }}
                                </span>
                                <button
                                    class="size-6 rounded-full border border-zinc-300 dark:border-zinc-700 flex items-center justify-center text-zinc-600 dark:text-zinc-400 hover:border-zinc-500 transition-colors disabled:opacity-40"
                                    :disabled="item.quantity >= cart.MAX_QUANTITY"
                                    @click="cart.updateQuantity(item.type, item.id, item.quantity + 1)"
                                >
                                    <UIcon name="i-lucide-plus" class="size-3" />
                                </button>
                                <button
                                    class="ml-auto text-zinc-400 hover:text-red-500 transition-colors"
                                    @click="cart.remove(item.type, item.id)"
                                >
                                    <UIcon name="i-lucide-trash-2" class="size-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Cart full notice -->
                    <p v-if="cart.isFull" class="text-xs text-amber-600 dark:text-amber-400 text-center pt-1">
                        Límite de {{ cart.MAX_UNIQUE_ITEMS }} productos alcanzado.
                    </p>
                </template>
            </div>

            <!-- Footer -->
            <div
                v-if="!cart.isEmpty && !cart.isLoading"
                class="shrink-0 border-t border-zinc-200 dark:border-zinc-800 px-4 py-4 space-y-3"
            >
                <div class="flex items-center justify-between">
                    <span class="text-sm text-zinc-600 dark:text-zinc-400">Total</span>
                    <span class="font-semibold text-zinc-900 dark:text-zinc-100">
                        {{ formatMoney(cart.total) }}
                    </span>
                </div>
                <UButton
                    label="Ir al checkout"
                    color="neutral"
                    block
                    trailing-icon="i-lucide-arrow-right"
                    href="/pedido"
                    @click="isOpen = false"
                />
            </div>
        </template>
    </USlideover>
</template>
