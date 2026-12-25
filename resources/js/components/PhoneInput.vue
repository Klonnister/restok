<script setup lang="ts">
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { parsePhoneNumber, getCountries, getCountryCallingCode, AsYouType } from 'libphonenumber-js'
import type { CountryCode } from 'libphonenumber-js'

const props = defineProps<{ modelValue: string }>()
const emit  = defineEmits<{ 'update:modelValue': [v: string] }>()

// ─── Countries ────────────────────────────────────────────────────────────────

function toFlag(code: string) {
    return code.toUpperCase().replace(/./g, c => String.fromCodePoint(127397 + c.charCodeAt(0)))
}

const allCountries = getCountries()
    .map(code => ({
        code,
        dial:  `+${getCountryCallingCode(code)}`,
        flag:  toFlag(code),
        label: `${toFlag(code)} +${getCountryCallingCode(code)}`,
    }))
    .sort((a, b) => a.dial.localeCompare(b.dial) || a.code.localeCompare(b.code))

// ─── State ────────────────────────────────────────────────────────────────────

const country     = ref<CountryCode>('GT')
const localNumber = ref('')
const open        = ref(false)
const search      = ref('')
const inputRef    = ref<HTMLElement | null>(null)

const current = computed(() => allCountries.find(c => c.code === country.value)!)

const filtered = computed(() => {
    const q = search.value.toLowerCase()
    if (!q) return allCountries
    return allCountries.filter(c =>
        c.code.toLowerCase().includes(q) ||
        c.dial.includes(q)
    )
})

// ─── Sync modelValue → local state ───────────────────────────────────────────

watch(() => props.modelValue, (val) => {
    if (!val) return
    try {
        const parsed = parsePhoneNumber(val)
        if (parsed?.country) country.value = parsed.country
        localNumber.value = parsed?.nationalNumber ?? ''
    } catch {}
}, { immediate: true })

// ─── Emit E.164 on change ────────────────────────────────────────────────────

function onInput(e: Event) {
    const raw = (e.target as HTMLInputElement).value.replace(/[^\d\s\-().]/g, '')
    localNumber.value = raw
    emitValue()
}

function emitValue() {
    if (!localNumber.value) { emit('update:modelValue', ''); return }
    try {
        const parsed = parsePhoneNumber(`${current.value.dial}${localNumber.value}`, country.value)
        emit('update:modelValue', parsed?.format('E.164') ?? `${current.value.dial}${localNumber.value}`)
    } catch {
        emit('update:modelValue', `${current.value.dial}${localNumber.value}`)
    }
}

function selectCountry(code: CountryCode) {
    country.value = code
    open.value    = false
    search.value  = ''
    emitValue()
}

// ─── As-you-type formatting ───────────────────────────────────────────────────

function formatLocal(raw: string): string {
    if (!raw) return ''
    return new AsYouType(country.value).input(`${current.value.dial}${raw}`)
        .replace(current.value.dial, '').trim()
}

// ─── Close on outside click ──────────────────────────────────────────────────

function onOutside(e: MouseEvent) {
    if (inputRef.value && !inputRef.value.contains(e.target as Node)) {
        open.value = false
    }
}

onMounted(() => document.addEventListener('mousedown', onOutside))
onBeforeUnmount(() => document.removeEventListener('mousedown', onOutside))
</script>

<template>
    <div ref="inputRef" class="relative flex w-full">
        <!-- Country button -->
        <button
            type="button"
            class="flex items-center gap-1 px-3 border rk-border-card rounded-l bg-transparent rk-text-strong text-sm hover:rk-bg-elevated transition-colors shrink-0"
            @click="open = !open"
        >
            <span class="text-base leading-none">{{ current.flag }}</span>
            <span class="text-xs rk-text-muted">{{ current.dial }}</span>
            <UIcon name="i-lucide-chevron-down" class="w-3 h-3 rk-text-muted" />
        </button>

        <!-- Number input -->
        <input
            type="tel"
            :value="formatLocal(localNumber)"
            placeholder="1234 5678"
            autocomplete="off"
            class="flex-1 min-w-0 px-3 py-2 text-sm border border-l-0 rk-border-card rounded-r bg-transparent rk-text-strong placeholder:rk-text-muted focus:outline-none focus:ring-1 focus:ring-zinc-400 dark:focus:ring-zinc-500"
            @input="onInput"
        />

        <!-- Dropdown -->
        <div
            v-if="open"
            class="absolute left-0 top-full mt-1 z-50 w-56 rounded border rk-border-card rk-bg-elevated shadow-lg overflow-hidden"
        >
            <div class="p-2 border-b rk-border-muted">
                <input
                    v-model="search"
                    type="text"
                    placeholder="Buscar país o código..."
                    class="w-full px-2 py-1.5 text-xs rounded border rk-border-card bg-transparent rk-text-strong placeholder:rk-text-muted focus:outline-none"
                    autofocus
                />
            </div>
            <div class="max-h-52 overflow-y-auto">
                <button
                    v-for="c in filtered"
                    :key="c.code"
                    type="button"
                    class="w-full flex items-center gap-2 px-3 py-1.5 text-xs text-left transition-colors"
                    :class="c.code === country
                        ? 'rk-bg-elevated rk-text-strong font-medium'
                        : 'rk-text-muted hover:rk-text-strong hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                    @click="selectCountry(c.code as CountryCode)"
                >
                    <span class="text-sm">{{ c.flag }}</span>
                    <span class="font-mono">{{ c.dial }}</span>
                    <span class="rk-text-muted">{{ c.code }}</span>
                </button>
                <p v-if="filtered.length === 0" class="px-3 py-2 text-xs rk-text-muted">
                    Sin resultados
                </p>
            </div>
        </div>
    </div>
</template>
