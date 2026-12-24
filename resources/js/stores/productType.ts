import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import type { ProductType } from '@/types'

const STORAGE_KEY = 'restok:admin:product_type_id'

export const useProductTypeStore = defineStore('productType', () => {
    const types      = ref<ProductType[]>([])
    const selectedId = ref<number>(Number(sessionStorage.getItem(STORAGE_KEY)) || 1)

    const currentType = computed<ProductType | undefined>(() =>
        types.value.find(t => t.id === selectedId.value) ?? types.value[0]
    )

    const currentTypeId = computed<number>(() => currentType.value?.id ?? selectedId.value)

    function initialize(productTypes: ProductType[]): void {
        types.value = productTypes
        const isValid = productTypes.some(t => t.id === selectedId.value)
        if (!isValid && productTypes.length > 0) {
            setType(productTypes[0].id)
        }
    }

    function setType(id: number): void {
        selectedId.value = id
        sessionStorage.setItem(STORAGE_KEY, String(id))
    }

    return { types, currentType, currentTypeId, initialize, setType }
})
