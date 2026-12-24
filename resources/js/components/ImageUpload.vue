<script setup lang="ts">
import { ref, computed } from 'vue'

const props = defineProps<{
    modelValue: File | null
    currentUrl?: string | null
    cleared?: boolean
    height?: number
}>()

const emit = defineEmits<{
    'update:modelValue': [value: File | null]
    'update:cleared': [value: boolean]
}>()

const inputRef = ref<HTMLInputElement | null>(null)
const isDragging = ref(false)
const error = ref('')

const previewHeight  = computed(() => `${props.height ?? 160}px`)
const dropzoneHeight = computed(() => `${props.height ?? 128}px`)

const preview = computed(() => {
    if (props.cleared) return null
    if (props.modelValue) return URL.createObjectURL(props.modelValue)
    return props.currentUrl ?? null
})

function handleFile(file: File) {
    error.value = ''

    if (!file.type.startsWith('image/')) {
        error.value = 'Solo se permiten imágenes.'
        return
    }

    if (file.size > 1536 * 1024) {
        error.value = 'La imagen no puede superar 1.5 MB.'
        return
    }

    emit('update:cleared', false)
    emit('update:modelValue', file)
}

function onInputChange(e: Event) {
    const file = (e.target as HTMLInputElement).files?.[0]
    if (file) handleFile(file)
}

function onDrop(e: DragEvent) {
    isDragging.value = false
    const file = e.dataTransfer?.files?.[0]
    if (file) handleFile(file)
}

function remove() {
    emit('update:modelValue', null)
    emit('update:cleared', true)
    if (inputRef.value) inputRef.value.value = ''
    error.value = ''
}
</script>

<template>
    <div class="space-y-2">
        <!-- Vista previa -->
        <div
            v-if="preview"
            class="relative w-full rounded-lg overflow-hidden rk-border-card"
            :style="{ height: previewHeight }"
        >
            <img :src="preview" class="w-full h-full object-cover" alt="Vista previa" />
            <button
                type="button"
                class="absolute top-2 right-2 p-1 rounded-full bg-black/50 hover:bg-black/70 text-white transition-colors"
                @click="remove"
            >
                <UIcon name="i-lucide-x" class="w-4 h-4" />
            </button>
        </div>

        <!-- Zona de drag & drop -->
        <div
            v-else
            class="relative flex flex-col items-center justify-center gap-2 w-full rounded-lg border-2 border-dashed transition-colors cursor-pointer"
            :style="{ height: dropzoneHeight }"
            :class="isDragging
                ? 'border-zinc-500 bg-zinc-100 dark:bg-zinc-800'
                : 'rk-border-muted hover:border-zinc-400 dark:hover:border-zinc-500'"
            @click="inputRef?.click()"
            @dragover.prevent="isDragging = true"
            @dragleave="isDragging = false"
            @drop.prevent="onDrop"
        >
            <UIcon name="i-lucide-image-plus" class="w-6 h-6 rk-text-muted" />
            <span class="text-sm rk-text-muted text-center leading-tight">
                Arrastra una imagen o <span class="underline">haz clic</span>
            </span>
            <span class="text-xs rk-text-muted opacity-60">Formato imagen · máx. 1.5 MB</span>
        </div>

        <input
            ref="inputRef"
            type="file"
            accept="image/*"
            class="hidden"
            @change="onInputChange"
        />

        <p v-if="error" class="text-xs text-red-500">{{ error }}</p>
    </div>
</template>
