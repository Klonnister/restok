import { defineStore } from 'pinia'
import { computed, ref, watch } from 'vue'
import { useLocalStorage } from '@vueuse/core'
import type { CartItem, ResolvedCartItem } from '@/types'

const STORAGE_KEY      = 'restok:cart'
const META_KEY         = 'restok:cart:meta'
const MAX_UNIQUE_ITEMS = 40
const MAX_QUANTITY     = 99
const TTL_MS           = 30 * 24 * 60 * 60 * 1000 // 30 days

export const useCartStore = defineStore('cart', () => {
    const items    = useLocalStorage<CartItem[]>(STORAGE_KEY, [])
    const cartMeta = useLocalStorage<{ createdAt: number }>(META_KEY, { createdAt: Date.now() })

    // TTL: if cart is older than 30 days, discard it
    if (Date.now() - cartMeta.value.createdAt > TTL_MS) {
        items.value            = []
        cartMeta.value.createdAt = Date.now()
    }

    const resolvedItems = ref<ResolvedCartItem[]>([])
    const isLoading     = ref(false)
    const isHydrated    = ref(false)
    let   lastKey       = ''

    const count   = computed(() => items.value.reduce((sum, i) => sum + i.quantity, 0))
    const isEmpty  = computed(() => items.value.length === 0)
    const isFull   = computed(() => items.value.length >= MAX_UNIQUE_ITEMS)
    const total    = computed(() =>
        resolvedItems.value.reduce((sum, i) => sum + (i.sale_price ?? i.price) * i.quantity, 0)
    )

    // Keep resolvedItems in sync when items change locally (no backend call needed)
    watch(items, (newItems) => {
        for (const resolved of resolvedItems.value) {
            const match = newItems.find(i => i.type === resolved.type && i.id === resolved.id)
            if (match) resolved.quantity = match.quantity
        }
        resolvedItems.value = resolvedItems.value.filter(r =>
            newItems.some(i => i.type === r.type && i.id === r.id)
        )
    }, { deep: true })

    function itemsKey(): string {
        return items.value.map(i => `${i.type}:${i.id}`).join('|')
    }

    // Returns false if cart is full and item wasn't already in it
    function add(type: 'product' | 'bundle', id: number, quantity = 1): boolean {
        const existing = items.value.find(i => i.type === type && i.id === id)
        if (existing) {
            existing.quantity = Math.min(MAX_QUANTITY, existing.quantity + quantity)
            return true
        }
        if (items.value.length >= MAX_UNIQUE_ITEMS) {
            return false
        }
        items.value.push({ type, id, quantity: Math.min(MAX_QUANTITY, quantity) })
        isHydrated.value = false // New ID needs a backend fetch
        return true
    }

    function remove(type: 'product' | 'bundle', id: number): void {
        items.value = items.value.filter(i => !(i.type === type && i.id === id))
    }

    function updateQuantity(type: 'product' | 'bundle', id: number, quantity: number): void {
        const item = items.value.find(i => i.type === type && i.id === id)
        if (item) {
            item.quantity = Math.max(1, Math.min(MAX_QUANTITY, quantity))
        }
    }

    function clear(): void {
        items.value              = []
        resolvedItems.value      = []
        isHydrated.value         = false
        lastKey                  = ''
        cartMeta.value.createdAt = Date.now()
    }

    async function hydrate(): Promise<void> {
        const key = itemsKey()

        // Skip if cart hasn't changed since last successful hydration
        if (isHydrated.value && key === lastKey) return

        if (isEmpty.value) {
            resolvedItems.value = []
            isHydrated.value    = true
            lastKey             = key
            return
        }

        isLoading.value = true

        try {
            const productIds = items.value.filter(i => i.type === 'product').map(i => i.id)
            const bundleIds  = items.value.filter(i => i.type === 'bundle').map(i => i.id)

            const [products, bundles] = await Promise.all([
                productIds.length
                    ? fetch(`/carrito/productos?ids=${productIds.join(',')}`).then(r => r.json())
                    : Promise.resolve([]),
                bundleIds.length
                    ? fetch(`/carrito/bundles?ids=${bundleIds.join(',')}`).then(r => r.json())
                    : Promise.resolve([]),
            ])

            const resolved: ResolvedCartItem[] = items.value.flatMap(item => {
                const source: Array<{ id: number }> = item.type === 'product' ? products : bundles
                const data = source.find(d => d.id === item.id)
                return data
                    ? [{ ...(data as Omit<ResolvedCartItem, 'type' | 'quantity'>), type: item.type, quantity: item.quantity }]
                    : []
            })

            // Prune items that the backend didn't return (deleted / unavailable)
            items.value = items.value.filter(i =>
                resolved.some(r => r.type === i.type && r.id === i.id)
            )

            resolvedItems.value = resolved
            isHydrated.value    = true
            lastKey             = itemsKey()
        } finally {
            isLoading.value = false
        }
    }

    return {
        items, resolvedItems,
        count, isEmpty, isFull, total, isLoading, isHydrated,
        MAX_UNIQUE_ITEMS, MAX_QUANTITY,
        add, remove, updateQuantity, clear, hydrate,
    }
})
