import { defineStore } from 'pinia'
import { ref } from 'vue'
import { cancelAppointment, fetchGrid } from './agendaGrid.api'
import { cancelSeries as requestSeriesCancel, type SeriesCancellation, type SeriesRange } from './appointmentNew.api'
import { acceptBookingRequest, rejectBookingRequest } from './booking.api'
import type { AgendaAppointment, AgendaAppointmentStatus, AgendaGrid } from './agendaGrid.model'
import { ApiError } from '@/http/apiError'
import { ApiErrorCode } from '@/types/apiErrorCode'
import { AppointmentStatus } from '@/types/appointmentStatus'
import { addDays } from '@/utils/date'

export type AppointmentAction = 'cancel' | 'cancelSeries' | 'accept' | 'reject'

/** What a series cancel did and, in `notice`, the last one here that cancelled something: what the client is told. */
export type SeriesCancelResult = SeriesCancellation & { notice: (SeriesCancellation & { range: SeriesRange }) | null }

/** A refused action, kept so it can be told even after its sheet is gone. */
export interface ActionFailure {
  action: AppointmentAction
  error: unknown
  appointment: AgendaAppointment
  /** "YYYY-MM-DD". */
  date: string
}

/** Accepting or rejecting a request already answered or cancelled somewhere else: the store brings its real state. */
export function isAlreadyAnswered({ action, error }: Pick<ActionFailure, 'action' | 'error'>): boolean {
  return (action === 'accept' || action === 'reject') && error instanceof ApiError && error.code === ApiErrorCode.InvalidStatusTransition
}

/** A refusal whose API message would mislead has its own text: the appointment is open to who may not cancel its series. */
export function refusalTextKey(failure: Pick<ActionFailure, 'action' | 'error'>): string | null {
  if (isAlreadyAnswered(failure)) return 'agendaGrid.alreadyAnswered'
  const { action, error } = failure
  const isSeriesRefused = action === 'cancelSeries' && error instanceof ApiError && error.code === ApiErrorCode.BookingForbidden
  return isSeriesRefused ? 'agendaGrid.series.forbidden' : null
}

/**
 * The agenda grid on screen. The day shown is always `grid.date`, as answered by the API.
 * On an API error the store keeps `error` and the last loaded grid.
 */
export const useAgendaGridStore = defineStore('agendaGrid', () => {
  const grid = ref<AgendaGrid | null>(null)
  const error = ref<unknown>(null)
  const isLoading = ref(false)
  /** The unit's today, as answered when no day is asked; null until then. */
  const today = ref<string | null>(null)
  /** What `retry` asks again: the last day asked, or the day of its answer (null = today). */
  let requestedDate: string | null = null
  /** Only the answer of the latest load counts. */
  let latestLoad = 0

  /** Cancelled from this screen (status answered by the API). A cancellation is final. */
  const cancelled = ref(new Map<number, AgendaAppointmentStatus>())
  /** Series cancelled from this screen, by the appointment it was asked from. */
  const seriesResults = ref(new Map<number, SeriesCancelResult>())
  /** Requests answered from this screen. A rejection is final; a confirmed one can still change. */
  const accepted = ref(new Set<number>())
  const rejected = ref(new Set<number>())
  /** Told to screen readers by the page, as the request and its sheet leave the screen. */
  const lastRejected = ref<{ appointment: AgendaAppointment; date: string } | null>(null)
  const sending = ref(new Set<number>())
  const failures = ref(new Map<number, ActionFailure>())
  /** Answers asked before the latest `clear` are not remembered. */
  let clears = 0

  /** Also applied to loads, so that one asked before the action does not bring the old state back. */
  function withChanges(shown: AgendaGrid): AgendaGrid {
    if (!cancelled.value.size && !accepted.value.size && !rejected.value.size) return shown
    return {
      ...shown,
      columns: shown.columns.map((column) => ({
        ...column,
        // The grid never shows a rejected request.
        appointments: column.appointments
          .filter((appointment) => !rejected.value.has(appointment.id))
          .map((appointment) => {
            const status = cancelled.value.get(appointment.id)
            if (status) return { ...appointment, status, canCancel: false, canAnswer: false }
            if (appointment.status !== AppointmentStatus.Pending || !accepted.value.has(appointment.id)) return appointment
            return { ...appointment, status: AppointmentStatus.Confirmed, canCancel: true, canAnswer: false }
          }),
      })),
    }
  }

  /** One request per appointment at a time; `remember` changes the screen with the answer, without loading it again. */
  async function send<T>(
    action: AppointmentAction,
    appointment: AgendaAppointment,
    date: string,
    request: (id: number) => Promise<T>,
    remember: (answer: T) => void,
  ): Promise<void> {
    const { id } = appointment
    if (sending.value.has(id)) return
    const asked = clears
    sending.value.add(id)
    failures.value.delete(id)
    try {
      const answer = await request(id)
      if (asked !== clears) return
      remember(answer)
      if (grid.value) grid.value = withChanges(grid.value)
    } catch (error) {
      if (asked !== clears) return
      failures.value.set(id, { action, error, appointment, date })
      if (isAlreadyAnswered({ action, error })) void refreshInPlace()
    } finally {
      sending.value.delete(id)
    }
  }

  const cancel = (appointment: AgendaAppointment, date: string) =>
    send('cancel', appointment, date, cancelAppointment, ({ status }) =>
      cancelled.value.set(appointment.id, status as AgendaAppointmentStatus),
    )

  const accept = (appointment: AgendaAppointment, date: string) =>
    send('accept', appointment, date, acceptBookingRequest, () => accepted.value.add(appointment.id))

  const reject = (appointment: AgendaAppointment, date: string) =>
    send('reject', appointment, date, rejectBookingRequest, () => {
      rejected.value.add(appointment.id)
      lastRejected.value = { appointment, date }
    })

  /** Only the API knows which occurrences were cancelled: the day is loaded again (also over a load asked before it). */
  const cancelSeries = (appointment: AgendaAppointment, date: string, range: SeriesRange) =>
    send(
      'cancelSeries',
      appointment,
      date,
      () => requestSeriesCancel(appointment.seriesId!, range),
      (result) => {
        const notice = result.cancelled ? { ...result, range } : (seriesResults.value.get(appointment.id)?.notice ?? null)
        seriesResults.value.set(appointment.id, { ...result, notice })
        void (isLoading.value ? load(requestedDate) : refreshInPlace())
      },
    )

  /** Loads the day on screen with no loading state, so an open sheet stays. A load in flight wins. */
  async function refreshInPlace(): Promise<void> {
    if (!grid.value || isLoading.value) return
    const current = ++latestLoad
    try {
      const loaded = await fetchGrid(grid.value.date)
      if (current === latestLoad) grid.value = withChanges(loaded)
    } catch {
      // The grid on screen stays; the refusal is already told.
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
      grid.value = withChanges(loaded)
      requestedDate = loaded.date
      if (date === null) today.value = loaded.date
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
    seriesResults.value.clear()
    accepted.value.clear()
    rejected.value.clear()
    lastRejected.value = null
    failures.value.clear()
    requestedDate = null
    grid.value = null
    today.value = null
    error.value = null
    isLoading.value = false
  }

  return {
    grid,
    today,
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
    cancelSeries,
    seriesResultOf: (id: number) => seriesResults.value.get(id),
    accept,
    reject,
    lastRejected,
    failures,
    isSending: (id: number) => sending.value.has(id),
    cancelledStatusOf: (id: number) => cancelled.value.get(id),
    isAccepted: (id: number) => accepted.value.has(id),
    isRejected: (id: number) => rejected.value.has(id),
    clear,
  }
})
