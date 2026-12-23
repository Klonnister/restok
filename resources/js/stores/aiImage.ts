import { defineStore } from 'pinia'
import { computed, ref, watch } from 'vue'
import type { AiModelOption } from '@/types'

export const useAiImageStore = defineStore('aiImage', () => {
    // ── Modal ──────────────────────────────────────────────────────────────────

    const modalOpen        = ref(false)
    const onSelectCallback = ref<((url: string) => void) | null>(null)

    // ── Stepper ────────────────────────────────────────────────────────────────

    const currentStep = ref(0)

    // ── Config (lazy) ──────────────────────────────────────────────────────────

    const imageModels   = ref<AiModelOption[]>([])
    const configLoading = ref(false)
    const configLoaded  = ref(false)

    // ── Form state ─────────────────────────────────────────────────────────────

    const selectedModelId       = ref<number | null>(null)
    const paramValues           = ref<Record<string, string | number>>({})
    const prompt                = ref('')
    const referenceImage        = ref<File | null>(null)
    const referenceImagePreview = ref<string>('')
    const imageUrl              = ref('')
    const loading               = ref(false)

    // ── Computed ───────────────────────────────────────────────────────────────

    const selectedModel = computed(() =>
        imageModels.value.find(m => m.id === selectedModelId.value) ?? null
    )

    const paramDefs = computed(() =>
        selectedModel.value?.config?.params ?? {}
    )

    const modelItems = computed(() =>
        imageModels.value.map(m => ({ label: m.name, value: m.id }))
    )

    // ── Watcher: cambio de modelo → sync params ────────────────────────────────

    watch(selectedModel, (model) => {
        if (!model?.config?.params) {
            paramValues.value = {}
            return
        }
        const next: Record<string, string | number> = {}
        for (const [key, def] of Object.entries(model.config.params)) {
            next[key] = paramValues.value[key] !== undefined ? paramValues.value[key] : def.default
        }
        paramValues.value = next
    })

    // ── Actions ────────────────────────────────────────────────────────────────

    function csrfToken(): string {
        return (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content ?? ''
    }

    async function fetchConfig(): Promise<void> {
        if (configLoaded.value) return
        configLoading.value = true
        try {
            const res  = await fetch('/ia/config', {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
            })
            const data = await res.json()
            imageModels.value  = data.imageModels
            configLoaded.value = true

            if (!selectedModelId.value) {
                const def = imageModels.value.find(m => m.is_default) ?? imageModels.value[0]
                if (def) selectedModelId.value = def.id
            }
        } finally {
            configLoading.value = false
        }
    }

    function setReferenceImage(file: File | null): void {
        if (referenceImagePreview.value) URL.revokeObjectURL(referenceImagePreview.value)
        referenceImage.value        = file
        referenceImagePreview.value = file ? URL.createObjectURL(file) : ''
    }

    function clearReferenceImage(): void {
        setReferenceImage(null)
    }

    async function generate(): Promise<void> {
        if (!selectedModelId.value || !prompt.value.trim()) return

        currentStep.value = 2
        loading.value     = true
        imageUrl.value    = ''

        try {
            let res: Response

            if (referenceImage.value) {
                const formData = new FormData()
                formData.append('model_id', String(selectedModelId.value))
                formData.append('prompt', prompt.value.trim())
                formData.append('reference_image', referenceImage.value)
                for (const [k, v] of Object.entries(paramValues.value)) {
                    formData.append(`params[${k}]`, String(v))
                }
                res = await fetch('/ia/imagen', {
                    method:  'POST',
                    headers: {
                        'Accept':           'application/json',
                        'X-CSRF-TOKEN':     csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                })
            } else {
                res = await fetch('/ia/imagen', {
                    method:  'POST',
                    headers: {
                        'Content-Type':     'application/json',
                        'Accept':           'application/json',
                        'X-CSRF-TOKEN':     csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        model_id: selectedModelId.value,
                        prompt:   prompt.value.trim(),
                        params:   paramValues.value,
                    }),
                })
            }

            const data = await res.json()

            if (!res.ok) {
                currentStep.value = 1
                return
            }

            imageUrl.value = data.url
        } catch {
            currentStep.value = 1
        } finally {
            loading.value = false
        }
    }

    function downloadImage(): void {
        if (!imageUrl.value) return
        const a = document.createElement('a')
        a.href     = imageUrl.value
        a.download = 'imagen-ia.png'
        a.target   = '_blank'
        a.click()
    }

    function useImage(): void {
        onSelectCallback.value?.(imageUrl.value)
        closeModal()
        reset()
    }

    // ── Modal API ──────────────────────────────────────────────────────────────

    function openModal(options?: { prompt?: string; onSelect?: (url: string) => void }): void {
        reset()
        if (options?.prompt)   prompt.value = options.prompt
        if (options?.onSelect) onSelectCallback.value = options.onSelect
        modalOpen.value = true
        fetchConfig()
    }

    function closeModal(): void {
        modalOpen.value        = false
        onSelectCallback.value = null
    }

    function reset(): void {
        currentStep.value = 0
        prompt.value      = ''
        imageUrl.value    = ''
        clearReferenceImage()
    }

    return {
        // State
        modalOpen,
        currentStep,
        imageModels,
        configLoading,
        configLoaded,
        selectedModelId,
        paramValues,
        prompt,
        referenceImage,
        referenceImagePreview,
        imageUrl,
        loading,
        onSelectCallback,
        // Computed
        selectedModel,
        paramDefs,
        modelItems,
        // Actions
        fetchConfig,
        setReferenceImage,
        clearReferenceImage,
        generate,
        downloadImage,
        useImage,
        openModal,
        closeModal,
        reset,
    }
})
