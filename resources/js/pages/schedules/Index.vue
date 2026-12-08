<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { useToast } from '@nuxt/ui/composables/useToast'
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'
import type { Schedule, ClosedPeriod } from '@/types'

defineOptions({ layout: AppLayout })

const toast = useToast()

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
    { label: 'Días abiertos',  value: props.schedules.filter(s => !s.is_closed).length },
    { label: 'Días cerrados',  value: props.schedules.filter(s =>  s.is_closed).length },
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
    scheduleForm.put('/horario', {
        preserveScroll: true,
        onSuccess: () => toast.add({ title: 'Horario actualizado exitosamente', color: 'success' }),
    })
}

// ─── Crear cierre ─────────────────────────────────────────────────────────────

const createOpen = ref(false)

const createForm = useForm({
    date:      '',
    all_day:   true,
    starts_at: '',
    ends_at:   '',
    reason:    '',
})

function openCreate() {
    createForm.reset()
    createForm.all_day = true
    createOpen.value = true
}

function create() {
    createForm.post('/horario/cierres', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false
            createForm.reset()
            toast.add({ title: 'Cierre especial agregado', color: 'success' })
        },
    })
}

// ─── Editar cierre ────────────────────────────────────────────────────────────

const editOpen = ref(false)
const editingId = ref<number | null>(null)

const editForm = useForm({
    date:      '',
    all_day:   true,
    starts_at: '',
    ends_at:   '',
    reason:    '',
})

function openEdit(period: ClosedPeriod) {
    editingId.value    = period.id
    editForm.date      = period.date
    editForm.all_day   = period.starts_at === null && period.ends_at === null
    editForm.starts_at = period.starts_at ?? ''
    editForm.ends_at   = period.ends_at   ?? ''
    editForm.reason    = period.reason    ?? ''
    editOpen.value     = true
}

function update() {
    if (!editingId.value) return
    editForm.put(`/horario/cierres/${editingId.value}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false
            toast.add({ title: 'Cierre especial actualizado', color: 'success' })
        },
    })
}

// ─── Eliminar cierre ──────────────────────────────────────────────────────────

function destroy(period: ClosedPeriod) {
    router.delete(`/horario/cierres/${period.id}`, {
        preserveScroll: true,
        onSuccess: () => toast.add({ title: 'Cierre eliminado', color: 'neutral' }),
    })
}
</script>

<template>
    <div class="p-8 space-y-10">

        <!-- ══════════════════════════════════════════════════════════════════
             Sección 1: Horario semanal
        ═══════════════════════════════════════════════════════════════════ -->

        <div>
            <div class="flex items-start justify-between mb-6">
                <div>
                    <h1 class="text-2xl font-bold rk-text-strong">Horario</h1>
                    <p class="text-sm rk-text-muted mt-1">Días y horas en que el negocio está abierto</p>
                </div>
                <UButton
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
            <div class="grid grid-cols-3 gap-4 mb-6">
                <StatCard
                    v-for="stat in stats"
                    :key="stat.label"
                    :label="stat.label"
                    :value="stat.value"
                />
            </div>

            <!-- Tabla semanal -->
            <div class="rk-border-card rounded overflow-hidden">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b rk-border-muted">
                            <th class="text-left px-4 py-3 rk-text-muted font-normal w-36">Día</th>
                            <th class="text-center px-4 py-3 rk-text-muted font-normal w-28">Cerrado</th>
                            <th class="text-left px-4 py-3 rk-text-muted font-normal">Apertura</th>
                            <th class="text-left px-4 py-3 rk-text-muted font-normal">Cierre</th>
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
                                    <span class="rk-text-strong font-medium">{{ dayNames[row.day_of_week] }}</span>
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
            <div class="flex items-start justify-between mb-6">
                <div>
                    <h2 class="text-xl font-bold rk-text-strong">Cierres especiales</h2>
                    <p class="text-sm rk-text-muted mt-1">Fechas puntuales en que el negocio no estará disponible</p>
                </div>
                <UButton color="neutral" variant="solid" icon="i-lucide-plus" @click="openCreate">
                    Agregar cierre
                </UButton>
            </div>

            <div class="rk-border-card rounded overflow-hidden">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b rk-border-muted">
                            <th class="text-left px-4 py-3 rk-text-muted font-normal">Fecha</th>
                            <th class="text-left px-4 py-3 rk-text-muted font-normal">Horario</th>
                            <th class="text-left px-4 py-3 rk-text-muted font-normal">Motivo</th>
                            <th class="text-right px-4 py-3 rk-text-muted font-normal">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="period in closedPeriods"
                            :key="period.id"
                            class="border-b rk-border-muted last:border-0"
                        >
                            <td class="px-4 py-3 rk-text-strong font-medium">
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
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <UButton
                                        icon="i-lucide-pencil"
                                        size="xs"
                                        color="neutral"
                                        variant="ghost"
                                        @click="openEdit(period)"
                                    />
                                    <UButton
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
                            <td colspan="4" class="px-4 py-8 text-center rk-text-muted">
                                No hay cierres especiales registrados.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ── Slideover: Agregar cierre ────────────────────────────────── -->
        <USlideover v-model:open="createOpen">
            <template #content>
                <div class="flex flex-col h-full">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Agregar cierre especial</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="createOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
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
                    </div>

                    <div class="flex justify-end gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="createOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="createForm.processing" @click="create">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

        <!-- ── Slideover: Editar cierre ─────────────────────────────────── -->
        <USlideover v-model:open="editOpen">
            <template #content>
                <div class="flex flex-col h-full">
                    <div class="flex items-center justify-between px-6 py-4 border-b rk-border-muted">
                        <h2 class="text-base font-semibold rk-text-strong">Editar cierre especial</h2>
                        <UButton icon="i-lucide-x" variant="ghost" size="sm" @click="editOpen = false" />
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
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
                    </div>

                    <div class="flex justify-end gap-2 px-6 py-4 border-t rk-border-muted">
                        <UButton variant="ghost" color="neutral" @click="editOpen = false">Cancelar</UButton>
                        <UButton color="neutral" variant="solid" :loading="editForm.processing" @click="update">Guardar</UButton>
                    </div>
                </div>
            </template>
        </USlideover>

    </div>
</template>
