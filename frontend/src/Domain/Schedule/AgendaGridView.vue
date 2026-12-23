<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import AgendaGrid, { type AgendaGridColumn, type AgendaGridEvent } from '@/components/ui/AgendaGrid.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { useApiErrors } from '@/composables/useApiErrors'
import { useOrganizationStore } from '@/Domain/Tenant/organization.store'
import { AppointmentStatus } from '@/types/appointmentStatus'
import { toMinutes } from '@/utils/time'
import AgendaDayNav from './AgendaDayNav.vue'
import type { AgendaColumn } from './agendaGrid.model'
import { useAgendaGridStore } from './agendaGrid.store'
import { AgendaSlotState, agendaStatusStyle, type AgendaState } from './agendaStatusStyle'
import { gridWindow, layoutColumn, type PositionedEvent } from './useAgendaGridLayout'

const { t } = useI18n()
const { messageKey } = useApiErrors()
const store = useAgendaGridStore()
const organization = useOrganizationStore()

const LEGEND: AgendaState[] = [
  AppointmentStatus.Confirmed,
  AppointmentStatus.Pending,
  AppointmentStatus.Completed,
  AppointmentStatus.Cancelled,
  AgendaSlotState.Block,
  AgendaSlotState.Break,
]

const labelOf = (state: AgendaState) => t(agendaStatusStyle[state].labelKey)

const cellLabels = computed(() => ({
  free: t('agendaGrid.cell.free'),
  freeLocked: t('agendaGrid.cell.freeLocked'),
  taken: t('agendaGrid.cell.taken'),
  outOfHours: t('agendaGrid.cell.outOfHours'),
}))

const shownColumns = computed(() => store.grid?.columns ?? [])
const dayWindow = computed(() => gridWindow(shownColumns.value))

const columns = computed(() =>
  shownColumns.value.map((column): AgendaGridColumn => ({
    id: column.staffId,
    title: column.staffName,
    closed: !column.isOpen,
    closedLabel: labelOf(AgendaSlotState.Closed),
    openFrom: column.opensAt ? toMinutes(column.opensAt) : null,
    openTo: column.closesAt ? toMinutes(column.closesAt) : null,
    disabledRanges:
      column.breakStartsAt && column.breakEndsAt
        ? [{ from: toMinutes(column.breakStartsAt), to: toMinutes(column.breakEndsAt), label: labelOf(AgendaSlotState.Break) }]
        : [],
    selectable: column.canBlock,
  })),
)

/** What an event shows and says, from the appointment or block it was laid out from. */
function describe(column: AgendaColumn, placed: PositionedEvent) {
  if (placed.kind === 'appointment') {
    const appointment = column.appointments.find((item) => item.id === placed.id)!
    const { clientName: client, serviceName: service, startsAt: start, endsAt: end, status } = appointment
    return {
      state: status,
      text: t('agendaGrid.event.summary', { client, service }),
      ariaLabel: t('agendaGrid.event.appointment', { client, service, start, end, status: labelOf(status).toLocaleLowerCase() }),
      // Anyone who sees an appointment may open its details.
      interactive: true,
    }
  }
  const { startsAt: start, endsAt: end, note } = column.blocks.find((item) => item.id === placed.id)!
  const status = labelOf(AgendaSlotState.Block)
  return {
    state: AgendaSlotState.Block,
    text: note ?? '',
    ariaLabel: t(note ? 'agendaGrid.event.blockWithNote' : 'agendaGrid.event.block', { status, start, end, note }),
    interactive: column.canBlock,
  }
}

const laidOut = computed(() => {
  const events: Record<number, AgendaGridEvent[]> = {}
  const texts = new Map<string, string>()
  for (const column of shownColumns.value) {
    events[column.staffId] = layoutColumn(column, dayWindow.value).map((placed) => {
      const { state, text, ariaLabel, interactive } = describe(column, placed)
      texts.set(`${placed.kind}-${placed.id}`, text)
      return { ...placed, variant: placed.kind, label: labelOf(state), tone: agendaStatusStyle[state].classes, ariaLabel, interactive }
    })
  }
  return { events, texts }
})

/** A refresh of the day already on screen keeps it there; any other load shows the skeleton. */
const isRefreshing = ref(false)
const showsSkeleton = computed(() => store.isLoading && !(isRefreshing.value && store.grid))

async function refreshOnReturn(): Promise<void> {
  if (document.visibilityState !== 'visible' || store.isLoading) return
  isRefreshing.value = true
  await store.reload()
  isRefreshing.value = false
}

// Switching units drops the grid of the previous one (the store is cleared): load the new unit's.
watch(
  () => organization.activeUnitId,
  () => {
    isRefreshing.value = false
    void store.showToday()
  },
)

onMounted(() => {
  document.addEventListener('visibilitychange', refreshOnReturn)
  void store.showToday()
})
onBeforeUnmount(() => document.removeEventListener('visibilitychange', refreshOnReturn))
</script>

<template>
  <main class="mx-auto w-full max-w-5xl px-4 pt-6 pb-32">
    <RouterLink :to="{ name: 'dashboard' }" class="inline-flex min-h-11 items-center text-sm font-semibold text-accent">
      ← {{ t('agendaGrid.back') }}
    </RouterLink>
    <h1 class="mt-2 text-2xl leading-tight">{{ t('agendaGrid.title') }}</h1>

    <AgendaDayNav
      class="mt-4"
      :date="store.grid?.date ?? null"
      :loading="store.isLoading"
      @previous="store.showPrevious()"
      @today="store.showToday()"
      @next="store.showNext()"
    />

    <div v-if="store.error" class="mt-4 grid justify-items-start gap-3 rounded-card bg-danger/10 px-4 py-3 ring-1 ring-danger/40">
      <p class="text-sm text-danger" role="alert">{{ t(`errors.api.${messageKey(store.error)}`) }}</p>
      <BaseButton variant="secondary" size="lg" @click="store.retry()">{{ t('agendaGrid.retry') }}</BaseButton>
    </div>

    <div
      v-if="showsSkeleton"
      class="mt-4 h-[70dvh] animate-pulse rounded-card bg-surface ring-1 ring-line"
      role="status"
      :aria-label="t('agendaGrid.loading')"
    />
    <template v-else-if="store.grid">
      <p
        v-if="!columns.length"
        class="mt-4 rounded-card bg-surface px-4 py-6 text-center text-sm text-muted ring-1 ring-line shadow-soft"
      >
        {{ t('agendaGrid.empty') }}
      </p>
      <AgendaGrid
        v-else
        class="mt-4"
        :columns="columns"
        :events="laidOut.events"
        :start-minute="dayWindow.startMinute"
        :end-minute="dayWindow.endMinute"
        :cell-labels="cellLabels"
      >
        <template #event="{ event }">{{ laidOut.texts.get(`${event.kind}-${event.id}`) }}</template>
      </AgendaGrid>
    </template>

    <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-2 text-xs text-muted" :aria-label="t('agendaGrid.legend')">
      <li v-for="state in LEGEND" :key="state" class="flex items-center gap-2">
        <span class="size-4 shrink-0 rounded" :class="agendaStatusStyle[state].classes" aria-hidden="true" />
        {{ labelOf(state) }}
      </li>
    </ul>
  </main>
</template>
