<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/app/AppLayout.vue'
import AiTextForm from '@/components/AiTextForm.vue'
import AiTextModal from '@/components/AiTextModal.vue'
import AiImageForm from '@/components/AiImageForm.vue'
import AiImageModal from '@/components/AiImageModal.vue'
import { useAiStore } from '@/stores/ai'
import { useAiImageStore } from '@/stores/aiImage'

defineOptions({ layout: AppLayout })

const page = usePage<{ auth: { permissions: string[] } }>()

function can(permission: string): boolean {
    return (page.props.auth?.permissions ?? []).includes(permission)
}

const textStore  = useAiStore()
const imageStore = useAiImageStore()

type Tab = 'texto' | 'imagen'

const tabs = computed(() => [
    ...(can('ai.text.create')  ? [{ key: 'texto',  label: 'Texto',  icon: 'i-lucide-type'  }] : []),
    ...(can('ai.image.create') ? [{ key: 'imagen', label: 'Imagen', icon: 'i-lucide-image' }] : []),
])

const activeTab = ref<Tab>(can('ai.text.create') ? 'texto' : 'imagen')

onMounted(() => {
    if (can('ai.text.create'))  textStore.fetchConfig()
    if (can('ai.image.create')) imageStore.fetchConfig()
})
</script>

<template>
    <div class="p-4 lg:p-8">
        <div class="max-w-xl mx-auto">

            <!-- Encabezado -->
            <div class="flex flex-col items-center sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
                <div class="text-center sm:text-left">
                    <h1 class="text-xl font-bold rk-text-strong">Inteligencia Artificial</h1>
                    <p class="mt-0.5 text-sm rk-text-muted">Genera textos e imágenes con ayuda de IA</p>
                </div>

                <!-- Toggle texto / imagen -->
                <div v-if="tabs.length > 1" class="flex items-center rounded-lg bg-zinc-100 dark:bg-zinc-800 p-1 gap-0.5 shrink-0">
                    <button
                        v-for="tab in tabs"
                        :key="tab.key"
                        class="flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-md transition-all"
                        :class="activeTab === tab.key
                            ? 'bg-white text-zinc-900 shadow-sm dark:bg-zinc-950 dark:text-white'
                            : 'rk-text-muted hover:rk-text-strong'"
                        @click="activeTab = tab.key as Tab"
                    >
                        <UIcon :name="tab.icon" class="h-4 w-4" />
                        {{ tab.label }}
                    </button>
                </div>
            </div>

            <Transition name="fade" mode="out-in">
                <div v-if="activeTab === 'texto'" key="texto">
                    <AiTextForm />
                </div>
                <div v-else key="imagen">
                    <AiImageForm />
                </div>
            </Transition>

        </div>
    </div>

    <AiTextModal />
    <AiImageModal />
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.18s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
