<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
    modelValue: string | null
    placeholder?: string
}>()

const emit = defineEmits<{
    'update:modelValue': [value: string | null]
}>()

const value = computed({
    get: () => props.modelValue ?? '',
    set: (v: string) => emit('update:modelValue', v.trim() || null),
})
</script>

<template>
    <UTextarea
        v-model="value"
        :placeholder="placeholder ?? 'Descripción opcional'"
        :rows="8"
        class="w-full"
    />
</template>
