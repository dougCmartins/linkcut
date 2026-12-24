<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import AgendaGrid, { type AgendaGridColumn, type AgendaGridEvent } from '@/components/ui/AgendaGrid.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { useApiErrors } from '@/composables/useApiErrors'
import { useQueryOverlay } from '@/composables/useQueryOverlay'
import { useOrganizationStore } from '@/Domain/Tenant/organization.store'
import { AppointmentStatus } from '@/types/appointmentStatus'
import { capitalize, formatLongDate, fromIsoDate } from '@/utils/date'
import { toMinutes } from '@/utils/time'
import AgendaActionSheet from './AgendaActionSheet.vue'
import AgendaDayNav from './AgendaDayNav.vue'
import type { AgendaAppointment, AgendaColumn } from './agendaGrid.model'
import { isAlreadyAnswered, useAgendaGridStore } from './agendaGrid.store'
import { formatSheetTarget, resolveSheet, type AgendaSheetTarget } from './agendaSheetTarget'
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
    const { clientName: client, serviceName: service, startsAt: start, endsAt: end, status, isFitIn } = appointment
    const summary = t('agendaGrid.event.summary', { client, service })
    const description = t('agendaGrid.event.appointment', { client, service, start, end, status: labelOf(status).toLocaleLowerCase() })
    return {
      state: status,
      tag: isFitIn ? t('agendaGrid.event.fitIn') : undefined,
      text: summary,
      ariaLabel: isFitIn ? t('agendaGrid.event.fitInAppointment', { description }) : description,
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
      const { state, tag, text, ariaLabel, interactive } = describe(column, placed)
      texts.set(`${placed.kind}-${placed.id}`, text)
      return { ...placed, variant: placed.kind, label: labelOf(state), tag, tone: agendaStatusStyle[state].classes, ariaLabel, interactive }
    })
  }
  return { events, texts }
})

/** A refresh of the day already on screen keeps it there; any other load shows the skeleton. */
const isRefreshing = ref(false)
const showsSkeleton = computed(() => store.isLoading && !(isRefreshing.value && store.grid))

/** Loads the day on screen again, keeping it there meanwhile. */
async function refresh(): Promise<void> {
  isRefreshing.value = true
  await store.reload()
  if (!store.isLoading) isRefreshing.value = false
}

function refreshOnReturn(): void {
  if (document.visibilityState !== 'visible' || store.isLoading) return
  void refresh()
}

/** The sheet lives in the URL, so the phone's back button closes it. */
const overlay = useQueryOverlay('folha')
/** The value being removed from the URL: its sheet is already gone, and it is not removed twice. */
const closingValue = ref<string | null>(null)
/** Bookings covered by the block just created. */
const conflictingBookings = ref<number | null>(null)

function closeSheet(): void {
  const value = overlay.value.value
  if (value === null || value === closingValue.value) return
  closingValue.value = value
  overlay.close()
}

function openSheet(target: AgendaSheetTarget): void {
  conflictingBookings.value = null
  // Opening something else dismisses the refusals already on the page.
  for (const id of [...store.failures.keys()]) {
    if (target.mode !== 'appointment' || target.appointmentId !== id) store.failures.delete(id)
  }
  overlay.open(formatSheetTarget(target))
}

/** A refusal already on the page is about the day being left; one that arrives later is still told. */
function changeDay(show: () => Promise<void>): void {
  store.failures.clear()
  void show()
}

function onSlotSelect({ columnId, time }: { columnId: number; time: string }): void {
  if (store.grid) openSheet({ mode: 'block', staffId: columnId, time, date: store.grid.date })
}

function onEventSelect({ eventId, kind }: { eventId: number; kind: string }): void {
  if (kind === 'appointment') return openSheet({ mode: 'appointment', appointmentId: eventId })
  const column = shownColumns.value.find((item) => item.canBlock && item.blocks.some((block) => block.id === eventId))
  if (column) openSheet({ mode: 'unblock', staffId: column.staffId, blockId: eventId })
}

/** What to do after the sheet's action, bound to the unit and the sheet it was sent from. */
function doneFor(unitId: number | null, value: string) {
  return (conflicts: number | null): void => {
    if (unitId !== organization.activeUnitId) return
    if (overlay.value.value === value) closeSheet()
    conflictingBookings.value = conflicts
    // A day still loading is not replaced by the one on screen.
    if (!store.isLoading || isRefreshing.value) void refresh()
  }
}

/** Only over the grid on screen: its day and its column are the ones acted on. */
const openedSheet = computed(() => {
  const value = overlay.value.value
  if (value === null || value === closingValue.value || !store.grid || showsSkeleton.value) return null
  const sheet = resolveSheet(value, store.grid)
  return sheet && { key: value, sheet, date: store.grid.date, done: doneFor(organization.activeUnitId, value) }
})

function appointmentParams({ appointment, date }: { appointment: AgendaAppointment; date: string }) {
  return {
    client: appointment.clientName,
    day: capitalize(formatLongDate(fromIsoDate(date))),
    time: appointment.startsAt,
  }
}

/** Refused actions whose sheet is not on screen (closed while sending): told on the page. */
const unseenFailures = computed(() => {
  const opened = openedSheet.value?.sheet
  const openedId = opened?.mode === 'appointment' ? opened.appointment.id : null
  return [...store.failures]
    .filter(([id]) => id !== openedId)
    .map(([id, failure]) => ({
      id,
      text: t(`agendaGrid.${failure.action}Failed`, {
        ...appointmentParams(failure),
        reason: t(isAlreadyAnswered(failure) ? 'agendaGrid.alreadyAnswered' : `errors.api.${messageKey(failure.error)}`),
      }),
    }))
})

/** For screen readers: a rejected request leaves the grid and its sheet closes. */
const announcement = computed(() => (store.lastRejected ? t('agendaGrid.rejected', appointmentParams(store.lastRejected)) : ''))

watch(overlay.value, () => (closingValue.value = null))

// A value that does not match the loaded grid (e.g. after reloading the page) leaves the URL.
watch([overlay.value, () => store.grid, () => store.isLoading], ([value, grid, isLoading]) => {
  if (value !== null && grid && !isLoading && !resolveSheet(value, grid)) closeSheet()
})

// Another day on screen: the sheet and the warning were about the previous one.
watch(
  () => store.grid?.date,
  (date, previous) => {
    if (!date || !previous || date === previous) return
    conflictingBookings.value = null
    closeSheet()
  },
)

// Switching units drops the grid of the previous one (the store is cleared): load the new unit's.
watch(
  () => organization.activeUnitId,
  (_, previous) => {
    // With no unit before, it is only the first one being known: a sheet asked by the URL stays.
    if (previous !== null) {
      conflictingBookings.value = null
      closeSheet()
    }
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
      @previous="changeDay(store.showPrevious)"
      @today="changeDay(store.showToday)"
      @next="changeDay(store.showNext)"
    />

    <div v-if="store.error" class="mt-4 grid justify-items-start gap-3 rounded-card bg-danger/10 px-4 py-3 ring-1 ring-danger/40">
      <p class="text-sm text-danger" role="alert">{{ t(`errors.api.${messageKey(store.error)}`) }}</p>
      <BaseButton variant="secondary" size="lg" @click="store.retry()">{{ t('agendaGrid.retry') }}</BaseButton>
    </div>

    <p v-if="conflictingBookings" class="mt-4 rounded-card bg-danger/10 px-3 py-2 text-sm font-semibold text-danger" role="status">
      {{ t('team.agenda.blocks.conflict', { count: conflictingBookings }, conflictingBookings) }}
    </p>

    <p
      v-for="failure in unseenFailures"
      :key="failure.id"
      class="mt-4 rounded-card bg-danger/10 px-3 py-2 text-sm font-semibold text-danger"
      role="alert"
    >
      {{ failure.text }}
    </p>

    <p class="sr-only" aria-live="polite" data-testid="agenda-announcement">{{ announcement }}</p>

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
        @slot-select="onSlotSelect"
        @event-select="onEventSelect"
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

    <AgendaActionSheet
      v-if="openedSheet"
      :key="openedSheet.key"
      :sheet="openedSheet.sheet"
      :date="openedSheet.date"
      :done="openedSheet.done"
      @close="closeSheet"
    />
  </main>
</template>
