<script setup lang="ts">
import { ref } from 'vue'

const props = defineProps<{
    modelValue: string
    placeholder?: string
    autocomplete?: string
}>()

const emit = defineEmits<{ 'update:modelValue': [v: string] }>()

const show = ref(false)
</script>

<template>
    <div class="w-full space-y-1.5">
        <UInput
            :model-value="modelValue"
            :type="show ? 'text' : 'password'"
            :placeholder="placeholder"
            :autocomplete="autocomplete ?? 'new-password'"
            maxlength="255"
            class="w-full"
            :ui="{ trailing: 'pe-1' }"
            @update:model-value="emit('update:modelValue', String($event))"
        >
            <template #trailing>
                <UButton
                    color="neutral"
                    variant="link"
                    size="sm"
                    :icon="show ? 'i-lucide-eye-off' : 'i-lucide-eye'"
                    :aria-label="show ? 'Ocultar contraseña' : 'Ver contraseña'"
                    :aria-pressed="show"
                    type="button"
                    @click="show = !show"
                />
            </template>
        </UInput>

        <p class="text-xs text-dimmed">Mínimo 8 caracteres.</p>
    </div>
</template>
