<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue'

const props = defineProps<{
    siteKey: string
    error?: string
}>()

const emit = defineEmits<{
    'update:modelValue': [value: string]
}>()

const widgetId = ref<string | undefined>()
const container = ref<HTMLElement | null>(null)

onMounted(() => {
    if (window.turnstile) {
        renderWidget()
        return
    }

    const script = document.createElement('script')
    script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js'
    script.async = true
    script.defer = true
    script.onload = renderWidget
    document.head.appendChild(script)
})

onUnmounted(() => {
    if (widgetId.value !== undefined) {
        window.turnstile?.remove(widgetId.value)
    }
})

function renderWidget(): void {
    if (!container.value) {
        return
    }

    widgetId.value = window.turnstile.render(container.value, {
        sitekey: props.siteKey,
        callback: (token: string) => emit('update:modelValue', token),
        'expired-callback': () => emit('update:modelValue', ''),
        'error-callback': () => emit('update:modelValue', ''),
    })
}

function reset(): void {
    if (widgetId.value !== undefined) {
        window.turnstile?.reset(widgetId.value)
    }
    emit('update:modelValue', '')
}

defineExpose({ reset })
</script>

<template>
    <div>
        <div ref="container" />
        <p v-if="error" class="mt-1 text-sm text-red-500 dark:text-red-400">
            {{ error }}
        </p>
    </div>
</template>
