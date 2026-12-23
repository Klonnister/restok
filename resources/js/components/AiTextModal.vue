<script setup lang="ts">
import AiTextForm from '@/components/AiTextForm.vue'
import { useAiStore } from '@/stores/ai'

const store = useAiStore()
</script>

<template>
    <UModal
        :open="store.modalOpen"
        title="Generar texto con IA"
        :ui="{ overlay: 'z-[60]', content: 'z-[60] max-w-lg' }"
        @update:open="(v: boolean) => !v && store.closeModal()"
    >
        <template #body>
            <AiTextForm />
        </template>
    </UModal>
</template>
