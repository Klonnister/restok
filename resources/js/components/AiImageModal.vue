<script setup lang="ts">
import AiImageForm from '@/components/AiImageForm.vue'
import { useAiImageStore } from '@/stores/aiImage'

const store = useAiImageStore()
</script>

<template>
    <UModal
        :open="store.modalOpen"
        title="Generar imagen con IA"
        :ui="{ overlay: 'z-[60]', content: 'z-[60] max-w-lg' }"
        @update:open="(v: boolean) => !v && store.closeModal()"
    >
        <template #body>
            <AiImageForm />
        </template>
    </UModal>
</template>
