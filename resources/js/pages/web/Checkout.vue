<script setup lang="ts">
import { computed, onMounted, reactive, ref, useTemplateRef, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import type { StepperItem } from '@nuxt/ui'
import WebLayout from '@/layouts/web/WebLayout.vue'
import { formatMoney } from '@/composables/usePrice'
import { useCartStore } from '@/stores/cart'
import RegisterCustomerModal from '@/components/web/RegisterCustomerModal.vue'
import TurnstileWidget from '@/components/TurnstileWidget.vue'
import PageMeta from '@/components/PageMeta.vue'

defineOptions({ layout: WebLayout })

const cart        = useCartStore()
const stepper     = useTemplateRef('stepper')
const currentStep = ref(0)
const isMounted   = ref(false)

onMounted(() => { isMounted.value = true })

const steps: StepperItem[] = [
    { title: 'Confirmar pedido', description: 'Revisa tus productos',    slot: 'confirm' },
    { title: 'Tus datos',        description: 'Información de contacto', slot: 'contact' },
]

// Coupon
const couponInput   = ref('')
const couponLoading = ref(false)
const couponError   = ref('')
const appliedCoupon = ref<{
    id: number
    code: string
    discount_type: 'percentage' | 'amount'
    discount: number
} | null>(null)

const discountAmount = computed(() => {
    if (!appliedCoupon.value) return 0
    if (appliedCoupon.value.discount_type === 'percentage') {
        return (cart.total * appliedCoupon.value.discount) / 100
    }
    return Math.min(appliedCoupon.value.discount, cart.total)
})

const finalTotal = computed(() => Math.max(0, cart.total - discountAmount.value))

async function applyCoupon() {
    const code = couponInput.value.trim().toUpperCase()
    if (!code) return
    couponError.value   = ''
    couponLoading.value = true
    try {
        const res  = await fetch(`/pedido/cupon?code=${encodeURIComponent(code)}`)
        const data = await res.json()
        if (data.valid) {
            appliedCoupon.value = data
        } else {
            couponError.value = data.message
        }
    } catch {
        couponError.value = 'Error al verificar el cupón.'
    } finally {
        couponLoading.value = false
    }
}

function removeCoupon() {
    appliedCoupon.value = null
    couponInput.value   = ''
    couponError.value   = ''
}

// ─── Step 2: Customer lookup ──────────────────────────────────────────────────

const phoneRaw             = ref('')
const isSearching          = ref(false)
const customerFound        = ref<{ id: number; name: string; email: string | null } | null>(null)
const customerVerified     = ref(false)
const showNewCustomerModal = ref(false)
const contactForm          = reactive({ name: '', email: '' })

const turnstileToken = ref('')
const turnstileRef   = useTemplateRef<{ reset: () => void }>('turnstile')
const lookupDone     = ref(false)
const lookupError    = ref('')

const verifiedPin   = ref('')
const isSubmitting  = ref(false)
const orderError    = ref('')
const orderSuccess  = ref(false)

const showTurnstile = computed(() => {
    const digits = phoneRaw.value.replace(/\D/g, '')
    return digits.length === 8 && !customerFound.value && !isSearching.value && !lookupDone.value
})

// ─── PIN verification for existing customers ──────────────────────────────────

const pinVerifyValue = ref<string[]>([])
const isVerifying    = ref(false)
const pinVerifyError = ref('')

function getCsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/)
    return match ? decodeURIComponent(match[1]) : ''
}

watch(pinVerifyValue, async (val) => {
    if (val.filter(Boolean).length < 4) return
    isVerifying.value    = true
    pinVerifyError.value = ''
    try {
        const digits = phoneRaw.value.replace(/\D/g, '')
        const res    = await fetch('/pedido/cliente/verificar', {
            method:  'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept':       'application/json',
                'X-XSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({ phone: `+502${digits}`, pin: val.join('') }),
        })
        const data = await res.json()
        if (res.ok) {
            verifiedPin.value      = val.join('')
            customerVerified.value = true
            contactForm.name       = customerFound.value!.name
            contactForm.email      = customerFound.value!.email ?? ''
        } else {
            pinVerifyError.value = data.message ?? 'PIN incorrecto.'
            pinVerifyValue.value = []
        }
    } catch {
        pinVerifyError.value = 'Error de conexión. Intenta de nuevo.'
        pinVerifyValue.value = []
    } finally {
        isVerifying.value = false
    }
})

function onCustomerRegistered(customer: { id: number; name: string; email: string | null; pin: string }) {
    customerFound.value    = { id: customer.id, name: customer.name, email: customer.email }
    customerVerified.value = true
    verifiedPin.value      = customer.pin
    contactForm.name       = customer.name
    contactForm.email      = customer.email ?? ''
}

// ─── Lookup ───────────────────────────────────────────────────────────────────

async function doLookup(digits: string): Promise<void> {
    isSearching.value = true
    try {
        const params = new URLSearchParams({
            phone: `+502${digits}`,
            cf_turnstile_response: turnstileToken.value,
        })
        const res  = await fetch(`/pedido/cliente?${params}`)
        const data = await res.json()
        lookupDone.value = true
        if (data.found) {
            customerFound.value = data.customer
        } else if (data.blocked) {
            lookupError.value = data.message
        } else {
            showNewCustomerModal.value = true
        }
    } catch {
        // silently fail — Turnstile widget re-renders for retry
    } finally {
        isSearching.value    = false
        turnstileRef.value?.reset()
        turnstileToken.value = ''
    }
}

watch(phoneRaw, () => {
    customerFound.value        = null
    customerVerified.value     = false
    pinVerifyValue.value       = []
    pinVerifyError.value       = ''
    showNewCustomerModal.value = false
    lookupDone.value           = false
    lookupError.value          = ''
    turnstileRef.value?.reset()
    turnstileToken.value       = ''
    verifiedPin.value          = ''
    orderError.value           = ''
})

watch(turnstileToken, (token) => {
    if (!token) return
    const digits = phoneRaw.value.replace(/\D/g, '')
    if (digits.length === 8) {
        doLookup(digits)
    }
})

// ─── Order submission ─────────────────────────────────────────────────────────

async function submitOrder() {
    isSubmitting.value = true
    orderError.value   = ''
    try {
        const res  = await fetch('/pedido', {
            method:  'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept':       'application/json',
                'X-XSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                customer_id:    customerFound.value!.id,
                pin:            verifiedPin.value,
                customer_name:  contactForm.name,
                customer_email: contactForm.email || null,
                coupon_code:    appliedCoupon.value?.code ?? null,
                items: cart.resolvedItems.map(item => ({
                    type:       item.type,
                    product_id: item.type === 'product' ? item.id : null,
                    bundle_id:  item.type === 'bundle'  ? item.id : null,
                    quantity:   item.quantity,
                })),
            }),
        })
        const data = await res.json()

        if (res.ok) {
            cart.clear()
            orderSuccess.value = true
        } else if (res.status === 422) {
            orderError.value = data.message ?? 'Verifica la información e intenta de nuevo.'
        } else {
            orderError.value = 'Error del servidor. Intenta de nuevo.'
        }
    } catch {
        orderError.value = 'Error de conexión. Intenta de nuevo.'
    } finally {
        isSubmitting.value = false
    }
}
</script>

<template>
    <PageMeta title="Realizar pedido" />

    <div class="min-h-screen py-8">
        <div class="max-w-4xl mx-auto px-4 lg:px-8">

            <!-- Page title -->
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-zinc-100 mb-8 text-center">Checkout</h1>

            <!-- Success state -->
            <div v-if="orderSuccess" class="mt-16 flex flex-col items-center text-center space-y-4">
                <div class="size-20 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                    <UIcon name="i-lucide-check" class="size-10 text-green-600 dark:text-green-400" />
                </div>
                <h2 class="text-xl font-semibold text-zinc-900 dark:text-zinc-100">¡Pedido recibido!</h2>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 max-w-xs">
                    Tu pedido fue enviado exitosamente. Pronto nos comunicaremos contigo.
                </p>
                <Link href="/catalogo" class="mt-4 inline-block text-sm font-medium text-zinc-900 dark:text-zinc-100 underline underline-offset-2">
                    Seguir comprando
                </Link>
            </div>

            <!-- Stepper — header constrained so 2 steps don't stretch the full viewport -->
            <UStepper v-else
                ref="stepper"
                v-model="currentStep"
                :items="steps"
                color="neutral"
                class="w-full"
                :ui="{ header: 'w-full max-w-sm mx-auto', content: 'bg-transparent border-0 ring-0 shadow-none p-0 rounded-none' }"
            >

                <!-- ─── Step 1: Review & edit items ─── -->
                <template #confirm>
                    <div class="mt-8 space-y-4 w-full max-w-lg mx-auto">
                        <div class="space-y-4">
                            <!-- Skeleton: shown on SSR (cart always empty server-side) and while loading -->
                            <template v-if="!isMounted || cart.isLoading">
                                <div v-for="i in 3" :key="i" class="flex gap-4 animate-pulse">
                                    <div class="size-16 rounded-lg bg-zinc-200 dark:bg-zinc-800 shrink-0" />
                                    <div class="flex-1 space-y-2 py-1">
                                        <div class="h-3 rounded bg-zinc-200 dark:bg-zinc-800 w-1/2" />
                                        <div class="h-3 rounded bg-zinc-200 dark:bg-zinc-800 w-1/4" />
                                    </div>
                                </div>
                            </template>

                            <!-- Empty state -->
                            <div v-else-if="cart.isEmpty" class="py-16 text-center">
                                <UIcon name="i-lucide-shopping-cart" class="size-12 text-zinc-300 dark:text-zinc-700 mb-3 mx-auto" />
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">Tu carrito está vacío</p>
                                <Link
                                    href="/catalogo"
                                    class="mt-4 inline-block text-sm font-medium text-zinc-900 dark:text-zinc-100 underline underline-offset-2"
                                >
                                    Ir al catálogo
                                </Link>
                            </div>

                            <!-- Items -->
                            <template v-else>
                            <div
                                v-for="item in cart.resolvedItems"
                                :key="`${item.type}:${item.id}`"
                                class="flex gap-4"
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

                                <!-- Info + controls -->
                                <div class="flex flex-1 min-w-0 flex-col sm:flex-row sm:items-center gap-3">
                                    <!-- Name & price -->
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
                                    </div>

                                    <!-- Quantity + delete -->
                                    <div class="flex items-center gap-3 shrink-0">
                                        <div class="flex items-center gap-2">
                                            <button
                                                class="size-7 rounded-full border border-zinc-300 dark:border-zinc-700 flex items-center justify-center text-zinc-600 dark:text-zinc-400 hover:border-zinc-500 transition-colors disabled:opacity-40"
                                                :disabled="item.quantity <= 1"
                                                @click="cart.updateQuantity(item.type, item.id, item.quantity - 1)"
                                            >
                                                <UIcon name="i-lucide-minus" class="size-3" />
                                            </button>
                                            <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100 w-6 text-center tabular-nums">
                                                {{ item.quantity }}
                                            </span>
                                            <button
                                                class="size-7 rounded-full border border-zinc-300 dark:border-zinc-700 flex items-center justify-center text-zinc-600 dark:text-zinc-400 hover:border-zinc-500 transition-colors disabled:opacity-40"
                                                :disabled="item.quantity >= cart.MAX_QUANTITY"
                                                @click="cart.updateQuantity(item.type, item.id, item.quantity + 1)"
                                            >
                                                <UIcon name="i-lucide-plus" class="size-3" />
                                            </button>
                                        </div>

                                        <!-- Line subtotal -->
                                        <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 w-16 text-right tabular-nums">
                                            {{ formatMoney((item.sale_price ?? item.price) * item.quantity) }}
                                        </span>

                                        <!-- Delete -->
                                        <button
                                            class="text-zinc-300 dark:text-zinc-700 hover:text-red-500 dark:hover:text-red-400 transition-colors"
                                            :aria-label="`Quitar ${item.name}`"
                                            @click="cart.remove(item.type, item.id)"
                                        >
                                            <UIcon name="i-lucide-trash-2" class="size-4" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                            </template>
                        </div>

                        <!-- Footer: total + continue -->

                        <div v-if="isMounted && !cart.isLoading && !cart.isEmpty" class="border-t border-zinc-200 dark:border-zinc-800 pt-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-zinc-500 dark:text-zinc-400">Total</span>
                                <span class="font-semibold text-zinc-900 dark:text-zinc-100">{{ formatMoney(cart.total) }}</span>
                            </div>
                            <UButton
                                label="Continuar"
                                color="neutral"
                                trailing-icon="i-lucide-arrow-right"
                                :disabled="cart.isEmpty || cart.isLoading"
                                block
                                @click="stepper?.next()"
                            />
                        </div>
                    </div>
                </template>

                <!-- ─── Step 2: Contact info + order summary ─── -->
                <template #contact>
                    <div class="mt-8 grid lg:grid-cols-[1fr_320px] gap-6 items-start max-w-xl mx-auto">

                        <!-- Left: contact form -->
                        <div class="space-y-5">
                            <!-- Phone -->
                            <UFormField label="Número de teléfono">
                                <div class="relative flex w-full">
                                    <div class="flex items-center gap-1.5 px-3 border border-zinc-200 dark:border-zinc-700 rounded-l bg-transparent shrink-0 select-none">
                                        <span class="text-base leading-none">🇬🇹</span>
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">+502</span>
                                    </div>
                                    <input
                                        v-model="phoneRaw"
                                        type="tel"
                                        placeholder="1234 5678"
                                        maxlength="8"
                                        class="flex-1 min-w-0 px-3 py-2 text-sm border border-l-0 border-zinc-200 dark:border-zinc-700 rounded-r bg-transparent text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 dark:placeholder:text-zinc-500 focus:outline-none focus:ring-1 focus:ring-zinc-400 dark:focus:ring-zinc-500"
                                    />
                                    <div v-if="isSearching" class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">
                                        <UIcon name="i-lucide-loader-circle" class="size-4 text-zinc-400 animate-spin" />
                                    </div>
                                </div>
                            </UFormField>

                            <!-- Blocked customer error -->
                            <p v-if="lookupError" class="text-sm text-yellow-600 dark:text-yellow-400">
                                {{ lookupError }}
                            </p>

                            <!-- Turnstile — gating the lookup -->
                            <div v-if="showTurnstile" class="flex justify-center py-2">
                                <TurnstileWidget
                                    ref="turnstile"
                                    v-model="turnstileToken"
                                    :site-key="($page.props as any).turnstileSiteKey"
                                />
                            </div>

                            <!-- PIN verification for existing customer -->
                            <template v-if="customerFound && !customerVerified">
                                <div class="flex flex-col items-center text-center space-y-5 py-2">
                                    <div class="size-14 rounded-full bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center">
                                        <UIcon name="i-lucide-shield-check" class="size-7 text-zinc-600 dark:text-zinc-400" />
                                    </div>
                                    <div class="space-y-1">
                                        <p class="font-medium text-zinc-900 dark:text-zinc-100">Ingresa tu PIN</p>
                                        <p class="text-sm text-zinc-500 dark:text-zinc-400">Verificaremos tu identidad antes de continuar</p>
                                    </div>
                                    <UPinInput
                                        v-model="pinVerifyValue"
                                        :length="4"
                                        mask
                                        size="lg"
                                        placeholder="○"
                                        :disabled="isVerifying"
                                    />
                                    <UIcon v-if="isVerifying" name="i-lucide-loader-circle" class="size-5 text-zinc-400 animate-spin" />
                                    <p v-if="pinVerifyError" class="text-sm text-red-500 dark:text-red-400">{{ pinVerifyError }}</p>
                                </div>
                            </template>

                            <!-- Contact form after PIN verified -->
                            <template v-if="customerVerified">
                                <UFormField label="Nombre">
                                    <UInput v-model="contactForm.name" placeholder="Tu nombre" class="w-full" />
                                </UFormField>
                                <UFormField label="Correo electrónico">
                                    <UInput v-model="contactForm.email" type="email" placeholder="correo@ejemplo.com" class="w-full" />
                                </UFormField>
                                <!-- Botón: solo visible en lg+ -->
                                <div class="hidden lg:block space-y-2">
                                    <UButton
                                        label="Hacer pedido"
                                        color="neutral"
                                        trailing-icon="i-lucide-shopping-bag"
                                        block
                                        :loading="isSubmitting"
                                        :disabled="!contactForm.name.trim() || isSubmitting"
                                        @click="submitOrder"
                                    />
                                    <p v-if="orderError" class="text-sm text-red-500 dark:text-red-400 text-center">
                                        {{ orderError }}
                                    </p>
                                </div>
                            </template>
                        </div>

                        <RegisterCustomerModal
                            v-model:open="showNewCustomerModal"
                            :phone="phoneRaw"
                            @registered="onCustomerRegistered"
                        />

                        <!-- Right: order summary (sticky on lg+) -->
                        <div class="lg:sticky lg:top-24 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5 space-y-4">
                            <h2 class="font-semibold text-zinc-900 dark:text-zinc-100">Resumen</h2>

                            <!-- Items -->
                            <div class="space-y-2.5">
                                <div
                                    v-for="item in cart.resolvedItems"
                                    :key="`${item.type}:${item.id}`"
                                    class="flex items-center gap-2.5"
                                >
                                    <div class="size-10 rounded-md overflow-hidden bg-zinc-100 dark:bg-zinc-800 shrink-0">
                                        <img
                                            v-if="item.thumbnail_url"
                                            :src="item.thumbnail_url"
                                            :alt="item.name"
                                            class="size-full object-cover"
                                        />
                                        <div v-else class="size-full flex items-center justify-center">
                                            <UIcon name="i-lucide-image" class="size-3 text-zinc-400" />
                                        </div>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-medium text-zinc-900 dark:text-zinc-100 truncate">{{ item.name }}</p>
                                        <p class="text-xs text-zinc-400 dark:text-zinc-500">×{{ item.quantity }}</p>
                                    </div>
                                    <span class="text-xs font-semibold text-zinc-900 dark:text-zinc-100 shrink-0 tabular-nums">
                                        {{ formatMoney((item.sale_price ?? item.price) * item.quantity) }}
                                    </span>
                                </div>
                            </div>

                            <div class="border-t border-zinc-100 dark:border-zinc-800 pt-4 space-y-3">
                                <!-- Coupon input -->
                                <div v-if="!appliedCoupon" class="space-y-1.5">
                                    <div class="flex gap-2">
                                        <UInput
                                            v-model="couponInput"
                                            placeholder="Código de cupón"
                                            class="flex-1"
                                            size="sm"
                                            @keyup.enter="applyCoupon"
                                        />
                                        <UButton
                                            label="Aplicar"
                                            color="neutral"
                                            variant="outline"
                                            size="sm"
                                            :loading="couponLoading"
                                            @click="applyCoupon"
                                        />
                                    </div>
                                    <p v-if="couponError" class="text-xs text-red-500 dark:text-red-400">
                                        {{ couponError }}
                                    </p>
                                </div>

                                <!-- Applied coupon badge -->
                                <div v-else class="flex items-center justify-between">
                                    <div class="flex items-center gap-1.5">
                                        <UIcon name="i-lucide-tag" class="size-3.5 text-green-500 shrink-0" />
                                        <span class="text-xs font-medium text-green-600 dark:text-green-400">{{ appliedCoupon.code }}</span>
                                        <span class="text-xs text-zinc-400">
                                            ({{ appliedCoupon.discount_type === 'percentage'
                                                ? `-${appliedCoupon.discount}%`
                                                : `-${formatMoney(appliedCoupon.discount)}` }})
                                        </span>
                                    </div>
                                    <button
                                        class="text-xs text-zinc-400 hover:text-red-500 transition-colors"
                                        @click="removeCoupon"
                                    >
                                        Quitar
                                    </button>
                                </div>

                                <!-- Pricing -->
                                <div class="space-y-1.5 text-sm">
                                    <div class="flex justify-between">
                                        <span class="text-zinc-500 dark:text-zinc-400">Subtotal</span>
                                        <span class="text-zinc-900 dark:text-zinc-100 tabular-nums">{{ formatMoney(cart.total) }}</span>
                                    </div>
                                    <div v-if="appliedCoupon" class="flex justify-between">
                                        <span class="text-green-600 dark:text-green-400">Descuento</span>
                                        <span class="text-green-600 dark:text-green-400 tabular-nums">-{{ formatMoney(discountAmount) }}</span>
                                    </div>
                                </div>

                                <div class="flex justify-between border-t border-zinc-100 dark:border-zinc-800 pt-3">
                                    <span class="font-semibold text-zinc-900 dark:text-zinc-100">Total</span>
                                    <span class="text-lg font-bold text-zinc-900 dark:text-zinc-100 tabular-nums">
                                        {{ formatMoney(finalTotal) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Réplica del botón: solo visible en móvil (< lg), debajo del resumen -->
                        <div v-if="customerVerified" class="lg:hidden space-y-2">
                            <UButton
                                label="Hacer pedido"
                                color="neutral"
                                trailing-icon="i-lucide-shopping-bag"
                                block
                                :loading="isSubmitting"
                                :disabled="!contactForm.name.trim() || isSubmitting"
                                @click="submitOrder"
                            />
                            <p v-if="orderError" class="text-sm text-red-500 dark:text-red-400 text-center">
                                {{ orderError }}
                            </p>
                        </div>

                    </div>
                </template>

            </UStepper>
        </div>
    </div>
</template>
