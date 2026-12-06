export type Brand = {
    id: number
    name: string
}

export type Category = {
    id: number
    name: string
}

export type ProductType = {
    id: number
    name: string
}

export type Product = {
    id: number
    name: string
    description: string | null
    price: number
    is_available: boolean
    sort_order: number
    category: Category
    product_type: ProductType
}
