<script setup lang="ts">
defineProps<{
    modules:      string[]
    actions:      string[]
    moduleLabels: Record<string, string>
    actionLabels: Record<string, string>
    isChecked:    (module: string, action: string) => boolean
    toggle:       (module: string, action: string) => void
}>()
</script>

<template>
    <div class="rk-border-card rounded overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b rk-border-muted rk-bg-elevated">
                    <th class="text-left px-3 py-2.5 rk-text-muted font-normal">Módulo</th>
                    <th
                        v-for="action in actions"
                        :key="action"
                        class="text-center px-3 py-2.5 rk-text-muted font-normal text-xs"
                    >
                        {{ actionLabels[action] ?? action }}
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="module in modules"
                    :key="module"
                    class="border-b rk-border-muted last:border-0 hover:rk-bg-elevated transition-colors"
                >
                    <td class="px-3 py-2.5 rk-text-strong">
                        {{ moduleLabels[module] ?? module }}
                    </td>
                    <td
                        v-for="action in actions"
                        :key="action"
                        class="text-center px-3 py-2.5"
                    >
                        <input
                            type="checkbox"
                            :checked="isChecked(module, action)"
                            class="w-4 h-4 rounded accent-zinc-900 dark:accent-white cursor-pointer"
                            @change="toggle(module, action)"
                        />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
