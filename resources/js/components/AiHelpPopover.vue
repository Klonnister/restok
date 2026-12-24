<script setup lang="ts">
export interface AiHelpTip {
    title: string
    text: string
}

defineProps<{
    tips: AiHelpTip[]
    example?: string
}>()
</script>

<template>
    <UPopover mode="hover" enable-touch :open-delay="100" :close-delay="150">
        <button
            type="button"
            class="inline-flex items-center justify-center rounded-full text-zinc-400 hover:text-zinc-600 dark:text-zinc-500 dark:hover:text-zinc-300 transition-colors"
            aria-label="Ayuda y recomendaciones"
        >
            <UIcon name="i-lucide-circle-help" class="h-3.5 w-3.5" />
        </button>

        <template #content>
            <div class="p-3.5 w-72 space-y-3">
                <ul class="space-y-2">
                    <li v-for="tip in tips" :key="tip.title" class="text-xs leading-relaxed rk-text-strong">
                        <span class="font-semibold">{{ tip.title }}:</span>
                        {{ tip.text }}
                    </li>
                </ul>

                <div v-if="example" class="rounded-md bg-zinc-50 dark:bg-zinc-800 border rk-border-muted p-2.5">
                    <p class="text-[10px] font-semibold uppercase tracking-wide rk-text-muted mb-1">Ejemplo</p>
                    <p class="text-xs rk-text-strong italic leading-relaxed">{{ example }}</p>
                </div>
            </div>
        </template>
    </UPopover>
</template>
