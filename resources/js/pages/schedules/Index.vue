<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import { useBreakpoints, breakpointsTailwind } from '@vueuse/core'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import type { Schedule, ClosedPeriod } from '@/types'
import { usePermissions } from '@/composables/usePermissions'
import ScheduleController from '@/actions/App/Http/Controllers/ScheduleController'

defineOptions({ layout: AppLayout })

const toast = useToast()
const { can } = usePermissions()

// ─── Responsive ───────────────────────────────────────────────────────────────

const breakpoints   = useBreakpoints(breakpointsTailwind)
const isMobile      = breakpoints.smaller('lg')
const slideoverSide = computed(() => isMobile.value ? 'bottom' as const : 'right' as const)
const slideoverUi   = computed(() => isMobile.value ? { content: 'rounded-t-2xl' } : {})

// ─── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    schedules:     Schedule[]
    closedPeriods: ClosedPeriod[]
}>()

// ─── Días ─────────────────────────────────────────────────────────────────────

const dayNames   = ['', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo']
const todayIndex = new Date().getDay() || 7  // JS returns 0 for Sunday; seeder uses 7

// ─── Stats ────────────────────────────────────────────────────────────────────

const stats = computed(() => [
    { label: 'Días abiertos',      value: props.schedules.filter(s => !s.is_closed).length },
    { label: 'Días cerrados',      value: props.schedules.filter(s =>  s.is_closed).length },
    { label: 'Cierres especiales', value: props.closedPeriods.length },
])

// ─── Helpers ──────────────────────────────────────────────────────────────────

function formatDate(dateStr: string): string {
    const [y, m, d] = dateStr.split('-')
    return `${d}/${m}/${y}`
}

// ─── Horario semanal ──────────────────────────────────────────────────────────

const scheduleForm = useForm({
    schedules: props.schedules.map(s => ({
        id:          s.id,
        day_of_week: s.day_of_week,
        is_closed:   s.is_closed,
        opens_at:    s.opens_at  ?? '',
        closes_at:   s.closes_at ?? '',
    })),
})

function saveSchedule() {
    scheduleForm.put(ScheduleController.update.url(), {
        preserveScroll: true,
        onSuccess: () => toast.add({ title: 'Horario actualizado exitosamente', color: 'success' }),
    })
}

// ─── Crear cierre ─────────────────────────────────────────────────────────────

const createOpen = ref(false)

const createForm = useForm({
    date:            '',
    all_day:         true,
    starts_at:       '',
    ends_at:         '',
    reason:          '',
    repeats_yearly:  false,
})

function openCreate() {
    createForm.reset()
    createForm.all_day = true
    createOpen.value = true
}

function create() {
    createForm.post(ScheduleController.storeClosure.url(), {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false
            createForm.reset()
            toast.add({ title: 'Cierre especial agregado', color: 'success' })
        },
    })
}

// ─── Editar cierre ────────────────────────────────────────────────────────────

const editOpen  = ref(false)
const editingId = ref<number | null>(null)

const editForm = useForm({
    date:            '',
    all_day:         true,
    starts_at:       '',
    ends_at:         '',
    reason:          '',
    repeats_yearly:  false,
})

function openEdit(period: ClosedPeriod) {
    editingId.value         = period.id
    editForm.date           = period.date
    editForm.all_day        = period.starts_at === null && period.ends_at === null
    editForm.starts_at      = period.starts_at   ?? ''
    editForm.ends_at        = period.ends_at     ?? ''
    editForm.reason         = period.reason      ?? ''
    editForm.repeats_yearly = period.repeats_yearly
    editOpen.value          = true
}

function update() {
    if (!editingId.value) return
    editForm.put(ScheduleController.updateClosure.url(editingId.value!), {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false
            toast.add({ title: 'Cierre especial actualizado', color: 'success' })
        },
    })
}

// ─── Eliminar cierre ──────────────────────────────────────────────────────────

function destroy(period: ClosedPeriod) {
    router.delete(ScheduleController.destroyClosure.url(period.id), {
        preserveScroll: true,
        onSuccess: () => toast.add({ title: 'Cierre eliminado', color: 'neutral' }),
    })
}
</script>

<template>
    <div class="p-4 lg:p-8 space-y-8 lg:space-y-10">

        <!-- ══════════════════════════════════════════════════════════════════
             Sección 1: Horario semanal
        ═══════════════════════════════════════════════════════════════════ -->

        <div>
            <!-- Encabezado -->
            <div class="mb-6 flex flex-col items-center gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="text-center sm:text-left">
                    <h1 class="text-2xl font-bold rk-text-strong">Horario</h1>
                    <p class="mt-1 text-sm rk-text-muted">Días y horas en que el negocio está abierto</p>
                </div>
                <UButton
                    v-if="can('schedule.update')"
                    color="neutral"
                    variant="solid"
                    icon="i-lucide-save"
                    :loading="scheduleForm.processing"
                    @click="saveSchedule"
                >
                    Guardar cambios
                </UButton>
            </div>

            <!-- Stats -->
            <div class="mb-6 hidden grid-cols-3 gap-4 sm:grid">
                <StatCard
                    v-for="stat in stats"
                    :key="stat.label"
                    :label="stat.label"
                    :value="stat.value"
                />
            </div>

            <!-- Mobile: cards por día -->
            <div class="space-y-3 sm:hidden">
                <div
                    v-for="(row, i) in scheduleForm.schedules"
                    :key="row.id"
                    class="rounded-lg p-4 rk-border-card"
                    :class="row.day_of_week === todayIndex ? 'rk-bg-elevated' : ''"
                >
                    <div class="mb-3 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold rk-text-strong">{{ dayNames[row.day_of_week] }}</span>
                            <UBadge
                                v-if="row.day_of_week === todayIndex"
                                color="neutral"
                                variant="subtle"
                                size="xs"
                            >
                                Hoy
                            </UBadge>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs rk-text-muted">Cerrado</span>
                            <USwitch v-model="scheduleForm.schedules[i].is_closed" />
                        </div>
                    </div>
                    <div class="flex gap-3" :class="row.is_closed ? 'pointer-events-none opacity-40' : ''">
                        <UFormField label="Apertura" class="flex-1">
                            <UInput
                                v-model="scheduleForm.schedules[i].opens_at"
                                type="time"
                                :disabled="row.is_closed"
                                class="w-full"
                            />
                        </UFormField>
                        <UFormField label="Cierre" class="flex-1">
                            <UInput
                                v-model="scheduleForm.schedules[i].closes_at"
                                type="time"
                                :disabled="row.is_closed"
                                class="w-full"
                            />
                        </UFormField>
                    </div>
                </div>
            </div>

            <!-- Desktop: tabla semanal -->
            <div class="hidden overflow-hidden rounded rk-border-card sm:block">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b rk-border-muted">
                            <th class="w-36 px-4 py-3 text-left font-normal rk-text-muted">Día</th>
                            <th class="w-28 px-4 py-3 text-center font-normal rk-text-muted">Cerrado</th>
                            <th class="px-4 py-3 text-left font-normal rk-text-muted">Apertura</th>
                            <th class="px-4 py-3 text-left font-normal rk-text-muted">Cierre</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(row, i) in scheduleForm.schedules"
                            :key="row.id"
                            class="border-b rk-border-muted last:border-0"
                            :class="row.day_of_week === todayIndex ? 'rk-bg-elevated' : ''"
                        >
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="font-medium rk-text-strong">{{ dayNames[row.day_of_week] }}</span>
                                    <UBadge
                                        v-if="row.day_of_week === todayIndex"
                                        color="neutral"
                                        variant="subtle"
                                        size="xs"
                                    >
                                        Hoy
                                    </UBadge>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <USwitch v-model="scheduleForm.schedules[i].is_closed" />
                            </td>
                            <td class="px-4 py-3">
                                <UInput
                                    v-model="scheduleForm.schedules[i].opens_at"
                                    type="time"
                                    :disabled="row.is_closed"
                                    class="w-32"
                                    :class="row.is_closed ? 'opacity-40' : ''"
                                />
                            </td>
                            <td class="px-4 py-3">
                                <UInput
                                    v-model="scheduleForm.schedules[i].closes_at"
                                    type="time"
                                    :disabled="row.is_closed"
                                    class="w-32"
                                    :class="row.is_closed ? 'opacity-40' : ''"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ══════════════════════════════════════════════════════════════════
             Sección 2: Cierres especiales
        ═══════════════════════════════════════════════════════════════════ -->

        <div>
            <div class="mb-6 flex flex-col items-center gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="text-center sm:text-left">
                    <h2 class="text-xl font-bold rk-text-strong">Cierres especiales</h2>
                    <p class="mt-1 text-sm rk-text-muted">Fechas puntuales en que el negocio no estará disponible</p>
                </div>
                <UButton v-if="can('schedule.create')" color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                    Agregar cierre
                </UButton>
            </div>

            <!-- Mobile: cards -->
            <div class="space-y-3 md:hidden">
                <div
                    v-for="period in closedPeriods"
                    :key="period.id"
                    class="rounded-lg p-4 rk-border-card"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold rk-text-strong">{{ period.reason ?? formatDate(period.date) }}</p>
                            <p class="mt-0.5 text-xs rk-text-muted">{{ formatDate(period.date) }}</p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                <span v-if="period.starts_at && period.ends_at" class="text-xs rk-text-muted">
                                    {{ period.starts_at }} – {{ period.ends_at }}
                                </span>
                                <UBadge v-else color="neutral" variant="subtle" size="xs">Todo el día</UBadge>
                                <UBadge v-if="period.repeats_yearly" color="info" variant="subtle" size="xs">Anual</UBadge>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            <UButton
                                v-if="can('schedule.update')"
                                icon="i-lucide-pencil"
                                size="xs"
                                color="neutral"
                                variant="ghost"
                                @click="openEdit(period)"
                            />
                            <UButton
                                v-if="can('schedule.delete')"
                                icon="i-lucide-trash-2"
                                size="xs"
                                color="error"
                                variant="ghost"
                                @click="destroy(period)"
                            />
                        </div>
                    </div>
                </div>
                <p v-if="closedPeriods.length === 0" class="py-6 text-center text-sm rk-text-muted">
                    No hay cierres especiales registrados.
                </p>
            </div>

            <!-- Desktop: tabla -->
            <div class="hidden overflow-x-auto rounded md:block rk-border-card">
                <table class="w-full min-w-120 text-sm">
                    <thead>
                        <tr class="border-b rk-border-muted">
                            <th class="px-4 py-3 text-left font-normal rk-text-muted">Fecha</th>
                            <th class="px-4 py-3 text-left font-normal rk-text-muted">Horario</th>
                            <th class="px-4 py-3 text-left font-normal rk-text-muted">Motivo</th>
                            <th class="px-4 py-3 text-left font-normal rk-text-muted">Se repite</th>
                            <th class="px-4 py-3 text-right font-normal rk-text-muted">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="period in closedPeriods"
                            :key="period.id"
                            class="border-b rk-border-muted last:border-0"
                        >
                            <td class="px-4 py-3 font-medium rk-text-strong">
                                {{ formatDate(period.date) }}
                            </td>
                            <td class="px-4 py-3 rk-text-muted">
                                <span v-if="period.starts_at && period.ends_at">
                                    {{ period.starts_at }} – {{ period.ends_at }}
                                </span>
                                <UBadge v-else color="neutral" variant="subtle" size="sm">
                                    Todo el día
                                </UBadge>
                            </td>
                            <td class="px-4 py-3 rk-text-muted">
                                {{ period.reason ?? '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <UBadge v-if="period.repeats_yearly" color="info" variant="subtle" size="sm">
                                    Anual
                                </UBadge>
                                <span v-else class="rk-text-muted">—</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <UButton
                                        v-if="can('schedule.update')"
                                        icon="i-lucide-pencil"
                                        size="xs"
                                        color="neutral"
                                        variant="ghost"
                                        @click="openEdit(period)"
                                    />
                                    <UButton
                                        v-if="can('schedule.delete')"
                                        icon="i-lucide-trash-2"
                                        size="xs"
                                        color="error"
                                        variant="ghost"
                                        @click="destroy(period)"
                                    />
                                </div>
                            </td>
                        </tr>
                        <tr v-if="closedPeriods.length === 0">
                            <td colspan="5" class="px-4 py-8 text-center rk-text-muted">
                                No hay cierres especiales registrados.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ── Slideover: Agregar cierre ────────────────────────────────── -->
        <USlideover v-model:open="createOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Agregar cierre especial</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Fecha" :error="createForm.errors.date">
                            <UInput v-model="createForm.date" type="date" class="w-full" />
                        </UFormField>

                        <UFormField label="Todo el día">
                            <USwitch v-model="createForm.all_day" />
                        </UFormField>

                        <template v-if="!createForm.all_day">
                            <UFormField label="Hora inicio" :error="createForm.errors.starts_at">
                                <UInput v-model="createForm.starts_at" type="time" class="w-full" />
                            </UFormField>

                            <UFormField label="Hora fin" :error="createForm.errors.ends_at">
                                <UInput v-model="createForm.ends_at" type="time" class="w-full" />
                            </UFormField>
                        </template>

                        <UFormField label="Motivo" :error="createForm.errors.reason">
                            <UInput v-model="createForm.reason" placeholder="Ej: Día de descanso, Feriado nacional" class="w-full" />
                        </UFormField>

                        <UFormField label="Se repite anualmente" description="Se mostrará cada año aunque la fecha haya pasado">
                            <USwitch v-model="createForm.repeats_yearly" />
                        </UFormField>
                    </div>

                    <div class="flex justify-end gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="createOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="createForm.processing" @click="create">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Editar cierre ─────────────────────────────────── -->
        <USlideover v-model:open="editOpen" :side="slideoverSide" :ui="slideoverUi">
            <template #content>
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b px-6 py-4 rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar cierre especial</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <UFormField label="Fecha" :error="editForm.errors.date">
                            <UInput v-model="editForm.date" type="date" class="w-full" />
                        </UFormField>

                        <UFormField label="Todo el día">
                            <USwitch v-model="editForm.all_day" />
                        </UFormField>

                        <template v-if="!editForm.all_day">
                            <UFormField label="Hora inicio" :error="editForm.errors.starts_at">
                                <UInput v-model="editForm.starts_at" type="time" class="w-full" />
                            </UFormField>

                            <UFormField label="Hora fin" :error="editForm.errors.ends_at">
                                <UInput v-model="editForm.ends_at" type="time" class="w-full" />
                            </UFormField>
                        </template>

                        <UFormField label="Motivo" :error="editForm.errors.reason">
                            <UInput v-model="editForm.reason" placeholder="Ej: Día de descanso, Feriado nacional" class="w-full" />
                        </UFormField>

                        <UFormField label="Se repite anualmente" description="Se mostrará cada año aunque la fecha haya pasado">
                            <USwitch v-model="editForm.repeats_yearly" />
                        </UFormField>
                    </div>

                    <div class="flex justify-end gap-2 border-t px-6 py-4 rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="editOpen = false">Cancelar</UButton>
                        <UButton v-if="can('schedule.update')" color="neutral" variant="solid" :loading="editForm.processing" @click="update">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

    </div>
</template>
