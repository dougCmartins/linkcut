import { defineStore } from 'pinia'
import { ref } from 'vue'
import { createAppointment, createSeries, fetchFreeTimes, searchClients } from './appointmentNew.api'
import { EMPTY_APPOINTMENT_FORM, type ClientSuggestion, type FreeTimes, type NewAppointmentInput, type SeriesPeriodicity, type SeriesResult } from './appointmentNew.model'
import type { BookingRequest } from './booking.model'

/**
 * The "new appointment" screen of the panel. Staff and services come from the team and settings stores.
 * On an API error the store keeps `error`, the filled form and the last loaded lists.
 */
export const useAppointmentNewStore = defineStore('appointmentNew', () => {
  const form = ref<NewAppointmentInput>({ ...EMPTY_APPOINTMENT_FORM })
  const freeTimes = ref<FreeTimes | null>(null)
  const suggestions = ref<ClientSuggestion[]>([])
  const created = ref<BookingRequest | null>(null)
  // "Repetir": the same visit every week or two weeks (never together with fit-in).
  const repeat = ref(false)
  const periodicity = ref<SeriesPeriodicity>('weekly')
  const occurrences = ref(4)
  const seriesResult = ref<SeriesResult | null>(null)
  const error = ref<unknown>(null)
  const isLoadingTimes = ref(false)
  const isSearching = ref(false)
  const isSubmitting = ref(false)

  /** A lookup already replaced (`isStale`) writes no error, so it never hides the refusal of a later action. */
  async function loadFreeTimes(isStale: () => boolean = () => false): Promise<void> {
    isLoadingTimes.value = true
    error.value = null
    try {
      freeTimes.value = await fetchFreeTimes(form.value.staffId, form.value.date, form.value.serviceIds)
    } catch (caught) {
      if (!isStale()) error.value = caught
    } finally {
      isLoadingTimes.value = false
    }
  }

  async function search(text: string): Promise<void> {
    isSearching.value = true
    error.value = null
    try {
      suggestions.value = await searchClients(text)
    } catch (caught) {
      error.value = caught
    } finally {
      isSearching.value = false
    }
  }

  /** Returns true when created; on failure the form stays as it is. */
  async function submit(): Promise<boolean> {
    isSubmitting.value = true
    error.value = null
    try {
      if (repeat.value && !form.value.fitIn) {
        const { fitIn: _fitIn, ...visit } = form.value
        seriesResult.value = await createSeries({ ...visit, periodicity: periodicity.value, occurrences: occurrences.value })
      } else {
        created.value = await createAppointment(form.value)
      }
      return true
    } catch (caught) {
      error.value = caught
      return false
    } finally {
      isSubmitting.value = false
    }
  }

  function reset(): void {
    form.value = { ...EMPTY_APPOINTMENT_FORM }
    freeTimes.value = null
    suggestions.value = []
    created.value = null
    repeat.value = false
    periodicity.value = 'weekly'
    occurrences.value = 4
    seriesResult.value = null
    error.value = null
  }

  return { form, freeTimes, suggestions, created, repeat, periodicity, occurrences, seriesResult, error, isLoadingTimes, isSearching, isSubmitting, loadFreeTimes, search, submit, reset }
})
