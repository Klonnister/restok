export type Brand = {
    id: number
    name: string
    is_active: boolean
    logo_url: string | null
}

export type Category = {
    id: number
    name: string
}

export type ProductType = {
    id: number
    code: string
    name: string
}

export type Product = {
    id: number
    name: string
    description: string | null
    price: number
    is_available: boolean
    image_url: string | null
    category: Category
    product_type: ProductType
}
