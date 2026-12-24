import { defineStore } from 'pinia'
import { ref } from 'vue'
import { cancelAppointment, fetchGrid } from './agendaGrid.api'
import type { AgendaAppointment, AgendaAppointmentStatus, AgendaGrid } from './agendaGrid.model'
import { addDays } from '@/utils/date'

/** A refused cancellation, kept so it can be told even after its sheet is gone. */
export interface CancelFailure {
  error: unknown
  appointment: AgendaAppointment
  /** "YYYY-MM-DD". */
  date: string
}

/**
 * The agenda grid on screen. The day shown is always `grid.date`, as answered by the API.
 * On an API error the store keeps `error` and the last loaded grid.
 */
export const useAgendaGridStore = defineStore('agendaGrid', () => {
  const grid = ref<AgendaGrid | null>(null)
  const error = ref<unknown>(null)
  const isLoading = ref(false)
  /** What `retry` asks again: the last day asked, or the day of its answer (null = today). */
  let requestedDate: string | null = null
  /** Only the answer of the latest load counts. */
  let latestLoad = 0

  /** Cancelled from this screen (status answered by the API). A cancellation is final. */
  const cancelled = ref(new Map<number, AgendaAppointmentStatus>())
  const cancelling = ref(new Set<number>())
  const cancelFailures = ref(new Map<number, CancelFailure>())
  /** Answers asked before the latest `clear` are not remembered. */
  let clears = 0

  /** Also applied to loads, so that one asked before the cancellation does not bring the appointment back. */
  function withCancelled(shown: AgendaGrid): AgendaGrid {
    if (!cancelled.value.size) return shown
    return {
      ...shown,
      columns: shown.columns.map((column) => ({
        ...column,
        appointments: column.appointments.map((appointment) => {
          const status = cancelled.value.get(appointment.id)
          return status ? { ...appointment, status, canCancel: false } : appointment
        }),
      })),
    }
  }

  /** Changes the appointment on screen with the answer, without loading the grid again. */
  async function cancel(appointment: AgendaAppointment, date: string): Promise<void> {
    const { id } = appointment
    if (cancelling.value.has(id)) return
    const asked = clears
    cancelling.value.add(id)
    cancelFailures.value.delete(id)
    try {
      const { status } = await cancelAppointment(id)
      if (asked !== clears) return
      cancelled.value.set(id, status as AgendaAppointmentStatus)
      if (grid.value) grid.value = withCancelled(grid.value)
    } catch (error) {
      if (asked !== clears) return
      cancelFailures.value.set(id, { error, appointment, date })
    } finally {
      cancelling.value.delete(id)
    }
  }

  async function load(date: string | null): Promise<void> {
    const current = ++latestLoad
    requestedDate = date
    isLoading.value = true
    error.value = null
    try {
      const loaded = await fetchGrid(date)
      if (current !== latestLoad) return
      grid.value = withCancelled(loaded)
      requestedDate = loaded.date
    } catch (caught) {
      if (current === latestLoad) error.value = caught
    } finally {
      if (current === latestLoad) isLoading.value = false
    }
  }

  async function loadFromShownDay(days: number): Promise<void> {
    if (grid.value) await load(addDays(grid.value.date, days))
  }

  /** Forgets everything (logout, unit switch). A load still in flight is discarded. */
  function clear(): void {
    latestLoad++
    clears++
    cancelled.value.clear()
    cancelFailures.value.clear()
    requestedDate = null
    grid.value = null
    error.value = null
    isLoading.value = false
  }

  return {
    grid,
    error,
    isLoading,
    load,
    showToday: () => load(null),
    showPrevious: () => loadFromShownDay(-1),
    showNext: () => loadFromShownDay(1),
    /** Loads the day on screen again; with no grid yet, the day asked. */
    reload: () => load(grid.value?.date ?? requestedDate),
    /** After an error: asks the day that failed, which may not be the one on screen. */
    retry: () => load(requestedDate),
    cancel,
    cancelFailures,
    isCancelling: (id: number) => cancelling.value.has(id),
    cancelledStatusOf: (id: number) => cancelled.value.get(id),
    clear,
  }
})
