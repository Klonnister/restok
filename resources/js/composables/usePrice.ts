export type UsePriceReturn = {
    formatPrice: (value: number | string | null | undefined) => string
    formatMoney: (value: number | string | null | undefined) => string
}

export function formatPrice(value: number | string | null | undefined): string {
    const num = Number(value)
    if (isNaN(num)) return '0.00'
    return num.toFixed(2)
}

export function formatMoney(value: number | string | null | undefined): string {
    return `Q${formatPrice(value)}`
}

export function usePrice(): UsePriceReturn {
    return { formatPrice, formatMoney }
}
