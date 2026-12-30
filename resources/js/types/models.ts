export type Paginator<T> = {
    data: T[]
    meta: {
        current_page: number
        last_page: number
        per_page: number
        total: number
        from: number | null
        to: number | null
    }
    links: {
        first: string | null
        last: string | null
        prev: string | null
        next: string | null
    }
}

export type CatalogFilterOption = {
    id: number
    name: string
    slug: string
}

export type CatalogFilters = {
    categories: string[]
    brands: string[]
    sale: boolean
    available: boolean
    min_price: number | null
    max_price: number | null
    sort: 'name' | 'price'
    sort_dir: 'asc' | 'desc'
    search: string
}

export type WebCardItem = {
    id: number
    name: string
    price: number
    sale_price: number | null
    sale_percentage: number | null
    image_url: string | null
    is_available: boolean
}

export type Brand = {
    id: number
    product_type_id: number
    name: string
    slug: string
    is_active: boolean
    logo_url: string | null
    thumbnail_url: string | null
    products_count: number
    created_at: string
}

export type Category = {
    id: number
    product_type_id: number
    name: string
    slug: string
    is_active: boolean
    image_url: string | null
    thumbnail_url: string | null
    products_count: number
    created_at: string
}

export type ProductType = {
    id: number
    code: string
    icon: string | null
    accepts_orders: boolean
    accepts_brand: boolean
    accepts_category: boolean
    name: string
}

export type ClosedPeriod = {
    id: number
    date: string
    starts_at: string | null
    ends_at: string | null
    reason: string | null
    repeats_yearly: boolean
}

export type Schedule = {
    id: number
    day_of_week: number
    opens_at: string | null
    closes_at: string | null
    is_closed: boolean
}

export type User = {
    id: number
    name: string
    email: string
    phone: string | null
    role: string | null
    role_alias: string | null
    status: 'pending' | 'active' | 'blocked'
    notes: string | null
    receives_order_notifications: boolean
    avatar_url: string | null
    thumbnail_url: string | null
    created_at: string
}

export type Customer = {
    id: number
    name: string
    phone: string
    email: string | null
    status: 'active' | 'blocked'
    notes: string | null
    orders_count: number
    bg_color: string | null
    created_at: string
}

export type BundleProduct = {
    id: number
    slug: string
    name: string
    quantity: number
    thumbnail_url: string | null
}

export type Bundle = {
    id: number
    slug: string
    name: string
    description: string | null
    image_url: string | null
    thumbnail_url: string | null
    price: number
    sale_price: number | null
    sale_percentage: number | null
    disabled_at: string | null
    is_active: boolean
    products: BundleProduct[]
    created_at: string
}

export type OrderItemLine = {
    id: number
    product_name: string
    quantity: number
}

export type OrderItem = {
    id: number
    type: 'product' | 'bundle'
    product_id: number | null
    bundle_id: number | null
    name: string
    unit_price: number
    sale_price: number | null
    sale_percentage: number | null
    quantity: number
    subtotal: number
    notes: string | null
    thumbnail_url: string | null
    lines: OrderItemLine[]
}

export type Coupon = {
    id:           number
    code:         string
    discount_type: 'percentage' | 'amount'
    discount:     number
    is_active:    boolean
    max_uses:     number | null
    uses_count:   number
    is_valid:     boolean
    is_exhausted: boolean
    created_at:   string
}

export type Order = {
    id: number
    customer: { id: number; name: string; phone: string; email: string | null } | null
    status: string
    status_label: string
    fulfillment_type: string
    fulfillment_label: string
    notes: string | null
    coupon_code: string | null
    coupon_discount: number | null
    coupon_discount_type: 'percentage' | 'amount' | null
    discount_amount: number
    total: number
    is_resolved: boolean
    resolved_at: string | null
    can_update_status: boolean
    payment_status: 'pending' | 'paid'
    payment_status_label: string
    payment_method: 'cash' | 'transfer' | 'deposit' | 'credit' | null
    payment_method_label: string | null
    paid_at: string | null
    can_update_payment_status: boolean
    can_update_payment_method: boolean
    created_at: string
    items: OrderItem[]
}

export type AiParamOption = {
    value: string | number
    label: string
}

export type AiParamDefinition = {
    default: string | number
    options: AiParamOption[]
    label:   string
}

export type AiModelConfig = {
    params: Record<string, AiParamDefinition>
}

export type AiModelOption = {
    id:         number
    name:       string
    model_id:   string
    is_default: boolean
    config:     AiModelConfig | null
}

export type AiTemplate = {
    id:          number
    name:        string
    ai_model_id: number
    ai_model: {
        id:     number
        name:   string
        type:   string
        config: AiModelConfig | null
    }
    params:  Record<string, string | number>
    prompt:  string
}

export type AiRequestType = 'text' | 'image' | 'embedding' | 'moderation'
export type AiRequestStatus = 'success' | 'error'

export type AiRequest = {
    id:                number
    type:              AiRequestType
    prompt:            string
    response:          string | null
    prompt_tokens:     number | null
    completion_tokens: number | null
    total_tokens:      number | null
    cost_usd:          string
    cost_gtq:          number
    duration_ms:       number | null
    status:            AiRequestStatus
    error_message:     string | null
    created_at:        string
    ai_model:          { id: number; name: string; type: string } | null
    user:              { id: number; name: string } | null
}

export type AiEmbeddingSummary = {
    count:        number
    total_tokens: number
    cost_usd:     number
}

export type CartItem = {
    type: 'product' | 'bundle'
    id: number
    quantity: number
}

export type ResolvedCartItem = {
    type: 'product' | 'bundle'
    id: number
    quantity: number
    name: string
    price: number
    sale_price: number | null
    sale_percentage: number | null
    thumbnail_url: string | null
}

export type Product = {
    id: number
    slug: string
    name: string
    description: string | null
    price: number
    sale_price: number | null
    sale_percentage: number | null
    is_available: boolean
    image_url: string | null
    thumbnail_url: string | null
    category: { id: number; name: string } | null
    brand:    { id: number; name: string; logo_url: string | null } | null
    product_type: { id: number; name: string }
    bundles_count: number
    active_bundles: Array<{ id: number; name: string }>
    created_at: string
}
