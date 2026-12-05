<script setup lang="ts">
defineProps<{
    label: string
    value: number | string
}>()
</script>

<template>
    <div class="rk-border-card rounded p-5">
        <p class="text-xs rk-text-muted uppercase tracking-wide">{{ label }}</p>
        <p class="text-3xl font-semibold rk-text-strong mt-1">{{ value }}</p>
    </div>
</template>
