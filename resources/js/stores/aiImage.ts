import { defineStore } from 'pinia'
import { computed, ref, watch } from 'vue'
import type { AiModelOption, AiTemplate } from '@/types'
import AiController from '@/actions/App/Http/Controllers/AI/AiController'
import ImageController from '@/actions/App/Http/Controllers/AI/ImageController'
import TemplateController from '@/actions/App/Http/Controllers/AI/TemplateController'

export const useAiImageStore = defineStore('aiImage', () => {
    // ── Modal ──────────────────────────────────────────────────────────────────

    const modalOpen        = ref(false)
    const onSelectCallback = ref<((url: string) => void) | null>(null)

    // ── Stepper ────────────────────────────────────────────────────────────────

    const currentStep = ref(1)

    // ── Config (lazy) ──────────────────────────────────────────────────────────

    const imageModels        = ref<AiModelOption[]>([])
    const templates          = ref<AiTemplate[]>([])
    const configLoading      = ref(false)
    const configLoaded       = ref(false)

    // ── Form state ─────────────────────────────────────────────────────────────

    const selectedModelId       = ref<number | null>(null)
    const selectedTemplateId    = ref<number | null>(null)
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

    const templateItems = computed(() =>
        templates.value.map(t => ({ label: t.name, value: t.id }))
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
            const res  = await fetch(AiController.config.url(), {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
            })
            const data = await res.json()
            imageModels.value  = data.imageModels
            templates.value    = (data.templates ?? []).filter((t: AiTemplate) => t.ai_model.type === 'image')
            configLoaded.value = true

            if (!selectedModelId.value) {
                const def = imageModels.value.find(m => m.is_default) ?? imageModels.value[0]
                if (def) selectedModelId.value = def.id
            }
        } finally {
            configLoading.value = false
        }
    }

    function loadTemplate(id: number | null): void {
        if (!id) return
        const template = templates.value.find(t => t.id === id)
        if (!template) return

        selectedModelId.value = template.ai_model_id
        prompt.value          = template.prompt
        paramValues.value     = { ...template.params }
    }

    async function saveTemplate(): Promise<boolean> {
        if (!selectedModelId.value || !prompt.value.trim()) return false
        const raw  = prompt.value.trim()
        const name = raw.length > 60 ? raw.slice(0, 60) + '…' : raw
        try {
            const res = await fetch(TemplateController.store.url(), {
                method: 'POST',
                headers: {
                    'Content-Type':     'application/json',
                    'Accept':           'application/json',
                    'X-CSRF-TOKEN':     csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    ai_model_id: selectedModelId.value,
                    name,
                    params: paramValues.value,
                    prompt: raw,
                }),
            })
            if (!res.ok) return false
            const saved = await res.json()
            templates.value = [
                {
                    id:          saved.id,
                    name:        saved.name,
                    ai_model_id: selectedModelId.value,
                    ai_model: {
                        id:     selectedModel.value!.id,
                        name:   selectedModel.value!.name,
                        type:   'image',
                        config: selectedModel.value!.config,
                    },
                    params:  { ...paramValues.value },
                    prompt:  raw,
                },
                ...templates.value,
            ]
            return true
        } catch {
            return false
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
                res = await fetch(ImageController.generate.url(), {
                    method:  'POST',
                    headers: {
                        'Accept':           'application/json',
                        'X-CSRF-TOKEN':     csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                })
            } else {
                res = await fetch(ImageController.generate.url(), {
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
        currentStep.value        = 0
        prompt.value             = ''
        imageUrl.value           = ''
        selectedTemplateId.value = null
        clearReferenceImage()
    }

    return {
        // State
        modalOpen,
        currentStep,
        imageModels,
        templates,
        configLoading,
        configLoaded,
        selectedModelId,
        selectedTemplateId,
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
        templateItems,
        // Actions
        fetchConfig,
        loadTemplate,
        saveTemplate,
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
