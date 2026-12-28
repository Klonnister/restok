<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { TextAlign } from '@tiptap/extension-text-align'
import type { Editor } from '@tiptap/core'
import type { EditorToolbarItem, EditorSuggestionMenuItem, EditorCustomHandlers } from '@nuxt/ui'

const props = defineProps<{
    modelValue: string | null
    placeholder?: string
    uploadUrl?: string
}>()

const emit = defineEmits<{
    'update:modelValue': [value: string | null]
}>()

const isMounted = ref(false)
const fileInputRef = ref<HTMLInputElement | null>(null)
const isUploading = ref(false)
const uploadError = ref<string | null>(null)
let pendingEditor: Editor | null = null

onMounted(() => {
    isMounted.value = true
})

const extensions = [
    TextAlign.configure({ types: ['heading', 'paragraph'] }),
]

const baseItems: EditorToolbarItem[][] = [
    [
        { kind: 'undo', icon: 'i-lucide-undo' },
        { kind: 'redo', icon: 'i-lucide-redo' },
    ],
    [
        {
            icon: 'i-lucide-heading',
            items: [
                { kind: 'heading', level: 2, icon: 'i-lucide-heading-2', label: 'Heading 2' },
                { kind: 'heading', level: 3, icon: 'i-lucide-heading-3', label: 'Heading 3' },
                { kind: 'heading', level: 4, icon: 'i-lucide-heading-4', label: 'Heading 4' },
            ],
        },
        {
            icon: 'i-lucide-align-justify',
            items: [
                { kind: 'textAlign', align: 'left', icon: 'i-lucide-align-left', label: 'Izquierda' },
                { kind: 'textAlign', align: 'center', icon: 'i-lucide-align-center', label: 'Centro' },
                { kind: 'textAlign', align: 'right', icon: 'i-lucide-align-right', label: 'Derecha' },
                { kind: 'textAlign', align: 'justify', icon: 'i-lucide-align-justify', label: 'Justificado' },
            ],
        },
        {
            icon: 'i-lucide-list',
            items: [
                { kind: 'bulletList', icon: 'i-lucide-list', label: 'Lista' },
                { kind: 'orderedList', icon: 'i-lucide-list-ordered', label: 'Lista enumerada' },
            ],
        },
    ],
    [
        { kind: 'mark', mark: 'bold', icon: 'i-lucide-bold' },
        { kind: 'mark', mark: 'italic', icon: 'i-lucide-italic' },
        { kind: 'mark', mark: 'underline', icon: 'i-lucide-underline' },
        { kind: 'mark', mark: 'strike', icon: 'i-lucide-strikethrough' },
    ],
    [
        { kind: 'link', icon: 'i-lucide-link' },
        { kind: 'horizontalRule', icon: 'i-lucide-minus' },
        { kind: 'blockquote', icon: 'i-lucide-text-quote' },
    ],
]

const toolbarItems = computed((): EditorToolbarItem[][] => {
    if (!props.uploadUrl) return baseItems
    return [
        ...baseItems,
        // eslint-disable-next-line @typescript-eslint/no-explicit-any
        [{ kind: 'imageUpload' as any, icon: 'i-lucide-image-plus' }],
    ]
})

const suggestionItems = computed((): EditorSuggestionMenuItem[][] => {
    const groups: EditorSuggestionMenuItem[][] = [
        [
            { kind: 'heading', level: 2, label: 'Heading 2', icon: 'i-lucide-heading-2' },
            { kind: 'heading', level: 3, label: 'Heading 3', icon: 'i-lucide-heading-3' },
            { kind: 'heading', level: 4, label: 'Heading 4', icon: 'i-lucide-heading-4' },
        ],
        [
            { kind: 'bulletList', label: 'Lista', icon: 'i-lucide-list' },
            { kind: 'orderedList', label: 'Lista enumerada', icon: 'i-lucide-list-ordered' },
            { kind: 'blockquote', label: 'Cita', icon: 'i-lucide-text-quote' },
            { kind: 'horizontalRule', label: 'Separador', icon: 'i-lucide-minus' },
        ],
    ]
    if (props.uploadUrl) {
        // eslint-disable-next-line @typescript-eslint/no-explicit-any
        groups[1].push({ kind: 'imageUpload' as any, label: 'Imagen', icon: 'i-lucide-image-plus' })
    }
    return groups
})

const customHandlers = computed((): EditorCustomHandlers | undefined => {
    if (!props.uploadUrl) return undefined
    return {
        imageUpload: {
            canExecute: () => !isUploading.value,
            execute: (editor) => {
                pendingEditor = editor
                uploadError.value = null
                fileInputRef.value?.click()
                return editor.chain()
            },
            isActive: () => false,
            isDisabled: undefined,
        },
    }
})

async function handleFileChange(e: Event) {
    const file = (e.target as HTMLInputElement).files?.[0]
    ;(e.target as HTMLInputElement).value = ''
    if (!file || !pendingEditor || !props.uploadUrl) return

    isUploading.value = true
    uploadError.value = null

    const formData = new FormData()
    formData.append('image', file)
    const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? ''

    try {
        const response = await fetch(props.uploadUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
            body: formData,
        })
        if (!response.ok) {
            const data = await response.json().catch(() => ({}))
            uploadError.value = (data as { message?: string })?.message ?? 'Error al subir la imagen.'
            return
        }
        const { url } = (await response.json()) as { url: string }
        pendingEditor.chain().focus().setImage({ src: url }).run()
    } catch {
        uploadError.value = 'Error de red. Intenta de nuevo.'
    } finally {
        isUploading.value = false
        pendingEditor = null
    }
}

const value = computed({
    get: () => props.modelValue ?? '',
    set: (v: string) => emit('update:modelValue', v.trim() || null),
})
</script>

<template>
    <div class="rounded-md border rk-border-muted">
        <template v-if="isMounted">
            <UEditor
                v-slot="{ editor, handlers }"
                v-model="value"
                content-type="markdown"
                :starter-kit="{ link: { openOnClick: false } }"
                :extensions="extensions"
                :handlers="customHandlers"
                :placeholder="placeholder ?? 'Descripción opcional'"
                :ui="{ base: 'min-h-48 !pl-16 pr-3 py-2.5 rounded-b-md' }"
            >
                <UEditorToolbar
                    :editor="editor"
                    :items="toolbarItems"
                    class="border-b rk-border-muted bg-default px-2 py-1 flex-wrap rounded-t-md"
                />

                <UEditorSuggestionMenu :editor="editor" :items="suggestionItems" />

                <UEditorDragHandle v-slot="{ ui, onClick }" :editor="editor">
                    <UButton
                        icon="i-lucide-plus"
                        color="neutral"
                        variant="ghost"
                        size="xs"
                        :class="ui.handle()"
                        @click="(e: MouseEvent) => {
                            e.stopPropagation()
                            const node = onClick()
                            handlers.suggestion?.execute(editor, { pos: node?.pos }).run()
                        }"
                    />
                    <UButton
                        icon="i-lucide-grip-vertical"
                        color="neutral"
                        variant="ghost"
                        size="xs"
                        :class="ui.handle()"
                    />
                </UEditorDragHandle>

                <div
                    v-if="isUploading"
                    class="flex items-center gap-2 px-3 py-1.5 text-xs rk-text-muted border-t rk-border-muted"
                >
                    <UIcon name="i-lucide-loader-circle" class="size-3.5 animate-spin" />
                    Subiendo imagen…
                </div>
                <p v-else-if="uploadError" class="px-3 py-1 text-xs text-red-500 border-t rk-border-muted">
                    {{ uploadError }}
                </p>
            </UEditor>

            <input
                v-if="uploadUrl"
                ref="fileInputRef"
                type="file"
                accept="image/jpeg,image/png,image/webp,image/gif"
                class="hidden"
                @change="handleFileChange"
            />
        </template>
        <div v-else class="h-56 animate-pulse bg-muted rounded-md" />
    </div>
</template>
