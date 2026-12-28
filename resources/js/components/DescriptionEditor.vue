<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { TextAlign } from '@tiptap/extension-text-align'
import { Link } from '@tiptap/extension-link'
import type { EditorToolbarItem, EditorSuggestionMenuItem } from '@nuxt/ui'

const props = defineProps<{
    modelValue: string | null
    placeholder?: string
}>()

const emit = defineEmits<{
    'update:modelValue': [value: string | null]
}>()

const isMounted = ref(false)

onMounted(() => {
    isMounted.value = true
})

const extensions = [
    TextAlign.configure({ types: ['heading', 'paragraph'] }),
    Link.configure({ openOnClick: false }),
]

const items: EditorToolbarItem[][] = [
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

const suggestionItems: EditorSuggestionMenuItem[][] = [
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
                :extensions="extensions"
                :placeholder="placeholder ?? 'Descripción opcional'"
                :ui="{ base: 'min-h-48 !pl-16 pr-3 py-2.5 rounded-b-md' }"
            >
                <UEditorToolbar
                    :editor="editor"
                    :items="items"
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
            </UEditor>
        </template>
        <div v-else class="h-56 animate-pulse bg-muted rounded-md" />
    </div>
</template>
