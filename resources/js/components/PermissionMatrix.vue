<script setup lang="ts">
defineProps<{
    permissionGroups: Array<{ module: string; permissions: string[] }>
    moduleLabels:     Record<string, string>
    permissionLabels: Record<string, string>
    isChecked:        (permKey: string) => boolean
    toggle:           (permKey: string) => void
}>()
</script>

<template>
    <div class="space-y-5">
        <div v-for="group in permissionGroups" :key="group.module">
            <p class="mb-2 text-xs font-semibold uppercase tracking-wide rk-text-muted">
                {{ moduleLabels[group.module] ?? group.module }}
            </p>
            <div class="space-y-2">
                <label
                    v-for="permKey in group.permissions"
                    :key="permKey"
                    class="flex cursor-pointer items-center gap-2.5"
                >
                    <input
                        type="checkbox"
                        :checked="isChecked(permKey)"
                        class="h-4 w-4 cursor-pointer rounded accent-zinc-900 dark:accent-white"
                        @change="toggle(permKey)"
                    />
                    <span class="text-sm rk-text-strong">{{ permissionLabels[permKey] ?? permKey }}</span>
                </label>
            </div>
        </div>
    </div>
</template>
