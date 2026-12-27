import { defineStore } from 'pinia'
import { computed, ref, watch } from 'vue'
import type { AiModelOption, AiTemplate } from '@/types'
import AiController from '@/actions/App/Http/Controllers/AI/AiController'
import TextController from '@/actions/App/Http/Controllers/AI/TextController'
import TemplateController from '@/actions/App/Http/Controllers/AI/TemplateController'

export const useAiStore = defineStore('ai', () => {
    // ── Modal ──────────────────────────────────────────────────────────────────

    const modalOpen        = ref(false)
    const onSelectCallback = ref<((text: string) => void) | null>(null)

    // ── Stepper ────────────────────────────────────────────────────────────────

    const currentStep = ref(1)

    // ── Config (lazy) ──────────────────────────────────────────────────────────

    const textModels    = ref<AiModelOption[]>([])
    const templates     = ref<AiTemplate[]>([])
    const configLoading = ref(false)
    const configLoaded  = ref(false)

    // ── Form state ─────────────────────────────────────────────────────────────

    const selectedModelId    = ref<number | null>(null)
    const selectedTemplateId = ref<number | null>(null)
    const paramValues        = ref<Record<string, string | number>>({})
    const prompt   = ref('')
    const response = ref('')
    const loading  = ref(false)
    const copied   = ref(false)

    // ── Computed ───────────────────────────────────────────────────────────────

    const selectedModel = computed(() =>
        textModels.value.find(m => m.id === selectedModelId.value) ?? null
    )

    const paramDefs = computed(() =>
        selectedModel.value?.config?.params ?? {}
    )

    const step1ParamDefs = computed(() =>
        Object.fromEntries(
            Object.entries(paramDefs.value).filter(([k]) => ['reasoning_effort'].includes(k))
        )
    )

    const step2ParamDefs = computed(() =>
        Object.fromEntries(
            Object.entries(paramDefs.value).filter(([k]) => ['max_completion_tokens'].includes(k))
        )
    )

    const modelItems = computed(() =>
        textModels.value.map(m => ({ label: m.name, value: m.id }))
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
            textModels.value = data.textModels
            templates.value  = (data.templates ?? []).filter((t: AiTemplate) => t.ai_model.type === 'text')
            configLoaded.value = true

            if (!selectedModelId.value) {
                const def = textModels.value.find(m => m.is_default) ?? textModels.value[0]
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
        prompt.value = template.prompt

        const defs = template.ai_model.config?.params ?? {}
        const next: Record<string, string | number> = {}
        for (const key of Object.keys(defs)) {
            next[key] = template.params[key] !== undefined ? template.params[key] : defs[key].default
        }
        paramValues.value = next
    }

    async function generate(): Promise<void> {
        if (!selectedModelId.value || !prompt.value.trim()) return

        currentStep.value = 2
        loading.value     = true
        response.value    = ''

        try {
            const res = await fetch(TextController.generate.url(), {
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

            const data = await res.json()

            if (!res.ok) {
                currentStep.value = 1
                return
            }

            response.value = data.text
        } catch {
            currentStep.value = 1
        } finally {
            loading.value = false
        }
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
                        type:   'text',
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

    async function copyResponse(): Promise<void> {
        if (!response.value) return
        await navigator.clipboard.writeText(response.value)
        copied.value = true
        setTimeout(() => { copied.value = false }, 2000)
    }

    function useText(): void {
        onSelectCallback.value?.(response.value)
        closeModal()
        reset()
    }

    // ── Modal API ──────────────────────────────────────────────────────────────

    function openModal(options?: { prompt?: string; onSelect?: (text: string) => void }): void {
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
        response.value           = ''
        selectedTemplateId.value = null
        copied.value             = false
    }

    return {
        // State
        modalOpen,
        currentStep,
        textModels,
        templates,
        configLoading,
        configLoaded,
        selectedModelId,
        selectedTemplateId,
        paramValues,
        prompt,
        response,
        loading,
        copied,
        onSelectCallback,
        // Computed
        selectedModel,
        paramDefs,
        step1ParamDefs,
        step2ParamDefs,
        modelItems,
        templateItems,
        // Actions
        fetchConfig,
        loadTemplate,
        saveTemplate,
        generate,
        copyResponse,
        useText,
        openModal,
        closeModal,
        reset,
    }
})
