<script setup lang="ts">
import { ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/app/AppLayout.vue'
import UsageController from '@/actions/App/Http/Controllers/AI/UsageController'
import type { AiRequest, AiEmbeddingSummary } from '@/types'

const page = usePage<{ auth: { permissions: string[] } }>()
function can(permission: string): boolean {
    return (page.props.auth?.permissions ?? []).includes(permission)
}

const selectedRequest = ref<AiRequest | null>(null)
const drawerOpen = ref(false)

function openDetail(req: AiRequest) {
    selectedRequest.value = req
    drawerOpen.value = true
}

defineOptions({ layout: AppLayout })

const props = defineProps<{
    requests: {
        data:          AiRequest[]
        current_page:  number
        last_page:     number
        per_page:      number
        total:         number
        from:          number | null
        to:            number | null
    }
    estimatedCostUsd:  number
    embeddingSummary:  AiEmbeddingSummary
    filters: {
        start_date: string
        end_date:   string
    }
}>()

const startDate = ref(props.filters.start_date)
const endDate   = ref(props.filters.end_date)

function search() {
    router.get(UsageController.index.url(), { start_date: startDate.value, end_date: endDate.value }, {
        preserveState: true,
        preserveScroll: true,
    })
}

function goToPage(page: number) {
    router.get(UsageController.index.url(), {
        start_date: props.filters.start_date,
        end_date:   props.filters.end_date,
        page,
    }, { preserveState: true, preserveScroll: true })
}

// ─── Formatting helpers ───────────────────────────────────────────────────────

const GTQ_RATE = 7.8

function formatUsd(value: string | number): string {
    return `$${Number(value).toFixed(2)}`
}

function formatGtq(usd: string | number): string {
    return `Q${(Number(usd) * GTQ_RATE).toFixed(2)}`
}

function formatDuration(ms: number | null): string {
    if (!ms) return '—'
    if (ms < 1000) return `${ms} ms`
    return `${(ms / 1000).toFixed(1)} s`
}

function formatTokens(n: number | null): string {
    if (n === null || n === undefined) return '—'
    return n.toLocaleString('es-GT')
}

function truncate(text: string | null, len = 80): string {
    if (!text) return '—'
    return text.length > len ? text.slice(0, len) + '…' : text
}

const TYPE_LABELS: Record<string, string> = {
    text:       'Texto',
    image:      'Imagen',
    embedding:  'Embedding',
    moderation: 'Moderación',
}

const TYPE_COLORS: Record<string, string> = {
    text:       'info',
    image:      'secondary',
    embedding:  'neutral',
    moderation: 'warning',
}

function typeLabel(type: string)  { return TYPE_LABELS[type] ?? type }
function typeColor(type: string)  { return TYPE_COLORS[type] ?? 'neutral' }

function responseText(req: AiRequest): string {
    if (req.type === 'image')     return 'Sin vista previa'
    if (req.type === 'embedding') return '—'
    return truncate(req.response)
}

function isImageResponse(req: AiRequest) { return req.type === 'image' }
</script>

<template>
    <div class="p-4 lg:p-8 space-y-6">

        <!-- Header + Filtro + Costo -->
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-6">
            <div class="space-y-4">
                <div>
                    <h1 class="text-xl font-bold rk-text-strong">Uso de IA</h1>
                    <p class="mt-0.5 text-sm rk-text-muted">Histórico de peticiones enviadas a OpenAI</p>
                </div>
                <div class="flex items-end gap-2 flex-wrap">
                    <UFormField label="Desde">
                        <UInput v-model="startDate" type="date" class="w-36" />
                    </UFormField>
                    <UFormField label="Hasta">
                        <UInput v-model="endDate" type="date" class="w-36" />
                    </UFormField>
                    <UButton label="Consultar" icon="i-lucide-search" @click="search" />
                </div>
            </div>

            <!-- Costo estimado -->
            <div v-if="can('ai.tokens.read')" class="shrink-0 text-right">
                <p class="text-sm rk-text-muted">Costo estimado</p>
                <p class="text-xl font-bold rk-text-strong">Q{{ (estimatedCostUsd * GTQ_RATE).toFixed(2) }}</p>
            </div>
        </div>

        <!-- Tabla -->
        <div class="rounded-xl border rk-border-card overflow-hidden">

            <!-- Total de registros -->
            <div class="px-4 py-3 border-b rk-border-card rk-bg-card flex items-center justify-between">
                <p class="text-sm rk-text-muted">
                    <span class="font-medium rk-text-strong">{{ requests.total.toLocaleString('es-GT') }}</span>
                    peticiones en el período
                </p>
                <p v-if="requests.from && requests.to" class="text-xs rk-text-muted">
                    Mostrando {{ requests.from }}–{{ requests.to }}
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-350 w-full text-sm">
                    <thead class="border-b rk-border-card rk-bg-card">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium rk-text-muted">Modelo</th>
                            <th class="px-4 py-3 text-left font-medium rk-text-muted">Usuario</th>
                            <th class="px-4 py-3 text-left font-medium rk-text-muted">Tipo</th>
                            <th class="px-4 py-3 text-left font-medium rk-text-muted">Instrucción</th>
                            <th class="px-4 py-3 text-left font-medium rk-text-muted">Respuesta</th>
                            <th v-if="can('ai.tokens.read')" class="px-4 py-3 text-right font-medium rk-text-muted">Entrada</th>
                            <th v-if="can('ai.tokens.read')" class="px-4 py-3 text-right font-medium rk-text-muted">Salida</th>
                            <th v-if="can('ai.tokens.read')" class="px-4 py-3 text-right font-medium rk-text-muted">Total tkns</th>
                            <th v-if="can('ai.tokens.read')" class="px-4 py-3 text-right font-medium rk-text-muted">Costo</th>
                            <th class="px-4 py-3 text-right font-medium rk-text-muted">Duración</th>
                            <th class="px-4 py-3 text-center font-medium rk-text-muted">Estado</th>
                            <th class="px-4 py-3 text-left font-medium rk-text-muted">Fecha</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y rk-divide-card">
                        <tr v-if="requests.data.length === 0">
                            <td :colspan="can('ai.tokens.read') ? 13 : 9" class="px-4 py-10 text-center rk-text-muted text-sm">
                                No hay peticiones en este período
                            </td>
                        </tr>
                        <tr
                            v-for="req in requests.data"
                            :key="req.id"
                            class="rk-bg-surface hover:rk-bg-card transition-colors"
                        >
                            <!-- Modelo -->
                            <td class="px-4 py-3 rk-text-strong font-medium whitespace-nowrap">
                                {{ req.ai_model?.name ?? '—' }}
                            </td>

                            <!-- Usuario -->
                            <td class="px-4 py-3 rk-text-muted whitespace-nowrap">
                                {{ req.user?.name ?? '—' }}
                            </td>

                            <!-- Tipo -->
                            <td class="px-4 py-3">
                                <UBadge
                                    :label="typeLabel(req.type)"
                                    :color="typeColor(req.type)"
                                    variant="solid"
                                    size="sm"
                                />
                            </td>

                            <!-- Instrucción -->
                            <td class="px-4 py-3 max-w-55">
                                <p class="rk-text-strong truncate" :title="req.prompt">
                                    {{ truncate(req.prompt) }}
                                </p>
                            </td>

                            <!-- Respuesta -->
                            <td class="px-4 py-3 max-w-50">
                                <p
                                    v-if="isImageResponse(req)"
                                    class="text-xs rk-text-muted italic"
                                >
                                    Sin vista previa
                                </p>
                                <p
                                    v-else
                                    class="rk-text-muted truncate"
                                    :title="req.response ?? undefined"
                                >
                                    {{ responseText(req) }}
                                </p>
                            </td>

                            <!-- Tokens entrada -->
                            <td v-if="can('ai.tokens.read')" class="px-4 py-3 text-right rk-text-muted tabular-nums">
                                {{ formatTokens(req.prompt_tokens) }}
                            </td>

                            <!-- Tokens salida -->
                            <td v-if="can('ai.tokens.read')" class="px-4 py-3 text-right rk-text-muted tabular-nums">
                                {{ formatTokens(req.completion_tokens) }}
                            </td>

                            <!-- Total tokens -->
                            <td v-if="can('ai.tokens.read')" class="px-4 py-3 text-right rk-text-strong font-medium tabular-nums">
                                {{ formatTokens(req.total_tokens) }}
                            </td>

                            <!-- Costo -->
                            <td v-if="can('ai.tokens.read')" class="px-4 py-3 text-right whitespace-nowrap">
                                <p class="rk-text-strong font-medium tabular-nums">{{ formatUsd(req.cost_usd) }}</p>
                                <p class="text-xs rk-text-muted tabular-nums">{{ formatGtq(req.cost_usd) }}</p>
                            </td>

                            <!-- Duración -->
                            <td class="px-4 py-3 text-right rk-text-muted tabular-nums whitespace-nowrap">
                                {{ formatDuration(req.duration_ms) }}
                            </td>

                            <!-- Estado -->
                            <td class="px-4 py-3 text-center">
                                <UBadge
                                    :label="req.status === 'success' ? 'Éxito' : 'Error'"
                                    :color="req.status === 'success' ? 'success' : 'error'"
                                    variant="subtle"
                                    size="xs"
                                />
                            </td>

                            <!-- Fecha -->
                            <td class="px-4 py-3 rk-text-muted whitespace-nowrap text-xs">
                                {{ new Date(req.created_at).toLocaleString('es-GT', {
                                    day: '2-digit', month: 'short', year: 'numeric',
                                    hour: '2-digit', minute: '2-digit'
                                }) }}
                            </td>

                            <!-- Detalle -->
                            <td class="px-4 py-3 text-right">
                                <UButton
                                    icon="i-lucide-eye"
                                    color="neutral"
                                    size="xs"
                                    @click="openDetail(req)"
                                />
                            </td>
                        </tr>
                    </tbody>

                    <!-- Fila resumen de embeddings -->
                    <tfoot v-if="embeddingSummary.count > 0">
                        <tr class="rk-bg-card border-t-2 rk-border-card">
                            <td class="px-4 py-3 rk-text-muted whitespace-nowrap text-xs italic">Agrupado</td>
                            <td class="px-4 py-3 rk-text-muted">—</td>
                            <td class="px-4 py-3">
                                <UBadge label="Embedding" color="neutral" variant="solid" size="sm" />
                            </td>
                            <td class="px-4 py-3 rk-text-muted text-sm">
                                {{ embeddingSummary.count.toLocaleString('es-GT') }} peticiones agrupadas
                            </td>
                            <td class="px-4 py-3 rk-text-muted">—</td>
                            <td v-if="can('ai.tokens.read')" class="px-4 py-3 text-right rk-text-muted">—</td>
                            <td v-if="can('ai.tokens.read')" class="px-4 py-3 text-right rk-text-muted">—</td>
                            <td v-if="can('ai.tokens.read')" class="px-4 py-3 text-right rk-text-strong font-medium tabular-nums">
                                {{ formatTokens(embeddingSummary.total_tokens) }}
                            </td>
                            <td v-if="can('ai.tokens.read')" class="px-4 py-3 text-right whitespace-nowrap">
                                <p class="rk-text-strong font-medium tabular-nums">{{ formatUsd(embeddingSummary.cost_usd) }}</p>
                                <p class="text-xs rk-text-muted tabular-nums">{{ formatGtq(embeddingSummary.cost_usd) }}</p>
                            </td>
                            <td class="px-4 py-3 text-right rk-text-muted">—</td>
                            <td class="px-4 py-3 text-center rk-text-muted">—</td>
                            <td class="px-4 py-3 rk-text-muted">—</td>
                            <td class="px-4 py-3"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Paginación -->
            <div v-if="requests.last_page > 1" class="px-4 py-3 border-t rk-border-card rk-bg-card flex justify-center">
                <UPagination
                    :model-value="requests.current_page"
                    :total="requests.total"
                    :items-per-page="requests.per_page"
                    @update:model-value="goToPage"
                />
            </div>
        </div>
    </div>

    <!-- Drawer de detalle -->
    <USlideover v-model:open="drawerOpen" title="Detalle de petición" :ui="{ content: 'max-w-xl' }">
        <template #body>
            <div v-if="selectedRequest" class="space-y-6">

                <!-- Meta -->
                <div class="flex flex-wrap gap-2 items-center">
                    <UBadge
                        :label="typeLabel(selectedRequest.type)"
                        :color="typeColor(selectedRequest.type)"
                        variant="solid"
                        size="sm"
                    />
                    <UBadge
                        :label="selectedRequest.status === 'success' ? 'Éxito' : 'Error'"
                        :color="selectedRequest.status === 'success' ? 'success' : 'error'"
                        variant="subtle"
                        size="sm"
                    />
                    <span class="text-xs rk-text-muted ml-auto">
                        {{ new Date(selectedRequest.created_at).toLocaleString('es-GT', {
                            day: '2-digit', month: 'short', year: 'numeric',
                            hour: '2-digit', minute: '2-digit'
                        }) }}
                    </span>
                </div>

                <!-- Modelo / Usuario / Duración -->
                <div class="grid grid-cols-3 gap-4 text-sm">
                    <div>
                        <p class="rk-text-muted text-xs mb-0.5">Modelo</p>
                        <p class="rk-text-strong font-medium">{{ selectedRequest.ai_model?.name ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="rk-text-muted text-xs mb-0.5">Usuario</p>
                        <p class="rk-text-strong">{{ selectedRequest.user?.name ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="rk-text-muted text-xs mb-0.5">Duración</p>
                        <p class="rk-text-strong">{{ formatDuration(selectedRequest.duration_ms) }}</p>
                    </div>
                </div>

                <!-- Tokens / Costo -->
                <div v-if="can('ai.tokens.read')" class="grid grid-cols-3 gap-4 text-sm">
                    <div>
                        <p class="rk-text-muted text-xs mb-0.5">Tokens entrada</p>
                        <p class="rk-text-strong">{{ formatTokens(selectedRequest.prompt_tokens) }}</p>
                    </div>
                    <div>
                        <p class="rk-text-muted text-xs mb-0.5">Tokens salida</p>
                        <p class="rk-text-strong">{{ formatTokens(selectedRequest.completion_tokens) }}</p>
                    </div>
                    <div>
                        <p class="rk-text-muted text-xs mb-0.5">Costo</p>
                        <p class="rk-text-strong font-medium">{{ formatGtq(selectedRequest.cost_usd) }}</p>
                        <p class="rk-text-muted text-xs">{{ formatUsd(selectedRequest.cost_usd) }}</p>
                    </div>
                </div>

                <!-- Instrucción -->
                <div>
                    <p class="text-xs font-medium rk-text-muted uppercase tracking-wide mb-2">Instrucción</p>
                    <div class="rounded-lg rk-bg-card border rk-border-card p-4">
                        <p class="text-sm rk-text-strong whitespace-pre-wrap">{{ selectedRequest.prompt }}</p>
                    </div>
                </div>

                <!-- Respuesta -->
                <div v-if="selectedRequest.type !== 'image' && selectedRequest.type !== 'embedding'">
                    <p class="text-xs font-medium rk-text-muted uppercase tracking-wide mb-2">Respuesta</p>
                    <div class="rounded-lg rk-bg-card border rk-border-card p-4">
                        <p class="text-sm rk-text-muted whitespace-pre-wrap">{{ selectedRequest.response ?? '—' }}</p>
                    </div>
                </div>

                <!-- Error -->
                <div v-if="selectedRequest.error_message">
                    <p class="text-xs font-medium text-red-500 uppercase tracking-wide mb-2">Error</p>
                    <div class="rounded-lg bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800 p-4">
                        <p class="text-sm text-red-700 dark:text-red-300 whitespace-pre-wrap">{{ selectedRequest.error_message }}</p>
                    </div>
                </div>
            </div>
        </template>
    </USlideover>
</template>

