import type { ClientSuggestion, FreeTimes, NewAppointmentInput, NewSeriesInput, SeriesResult } from './appointmentNew.model'
import { toRequest, type BookingRequestBody } from './booking.api'
import type { BookingRequest } from './booking.model'
import { http } from '@/http/client'

/** Panel booking API (snake_case on the wire, camelCase in the SPA). */

/** Free times of the barber on the day, for all the services together. */
export async function fetchFreeTimes(staffId: number, date: string, serviceIds: string[]): Promise<FreeTimes> {
  const params = [`staff_id=${staffId}`, `date=${encodeURIComponent(date)}`, ...serviceIds.map((id) => `service_ids[]=${encodeURIComponent(id)}`)]
  const { data } = await http<{ staff_id: number; date: string; is_open: boolean; times: string[] }>(
    `/schedule/free-times?${params.join('&')}`,
  )
  return { staffId: data.staff_id, date: data.date, isOpen: data.is_open, times: data.times }
}

/** Clients of the barbershop by name or WhatsApp (the text has 2 to 60 characters, else 422). */
export async function searchClients(text: string): Promise<ClientSuggestion[]> {
  const { data } = await http<{ name: string; whatsapp: string; email: string }[]>(`/schedule/clients?q=${encodeURIComponent(text)}`)
  return data.map((client) => ({ name: client.name, whatsapp: client.whatsapp, email: client.email }))
}

/** Rejects with SLOT_UNAVAILABLE (409), DATE_IN_THE_PAST (422), FIT_IN_NOT_ALLOWED (403) and others. */
export async function createAppointment(input: NewAppointmentInput): Promise<BookingRequest> {
  const { data } = await http<BookingRequestBody>('/schedule/appointments', {
    method: 'POST',
    body: {
      staff_id: input.staffId,
      service_ids: input.serviceIds.map(Number),
      date: input.date,
      time: input.time,
      client_name: input.clientName,
      client_whatsapp: input.clientWhatsapp,
      client_email: input.clientEmail.trim() || null,
      fit_in: input.fitIn,
    },
  })
  return toRequest(data)
}

/** Books the same visit every week or every two weeks. Rejects with SLOT_UNAVAILABLE when no occurrence fits, FIT_IN_NOT_ALLOWED and others. */
export async function createSeries(input: NewSeriesInput): Promise<SeriesResult> {
  const { data } = await http<{
    series_id: number
    created: BookingRequestBody[]
    skipped: { date: string; code: string }[]
  }>('/schedule/appointments/series', {
    method: 'POST',
    body: {
      staff_id: input.staffId,
      service_ids: input.serviceIds.map(Number),
      date: input.date,
      time: input.time,
      client_name: input.clientName,
      client_whatsapp: input.clientWhatsapp,
      client_email: input.clientEmail.trim() || null,
      periodicity: input.periodicity,
      occurrences: input.occurrences,
    },
  })
  return {
    seriesId: data.series_id,
    created: data.created.map(toRequest),
    skipped: data.skipped.map((item) => ({ date: item.date, code: item.code })),
  }
}

/** A slice of a series ("YYYY-MM-DD", both ends included). Empty: from today on. `toDate` needs `fromDate`. */
export interface SeriesRange {
  fromDate?: string
  toDate?: string
}

export interface SeriesCancellation {
  /** Cancelled by this call (0 when repeated). */
  cancelled: number
  /** Occurrences that still hold their time. */
  kept: number
}

/** Rejects with BOOKING_FORBIDDEN (another barber's series), SERIES_NOT_FOUND and others. No e-mail is sent. */
export async function cancelSeries(seriesId: number, range: SeriesRange = {}): Promise<SeriesCancellation> {
  const { data } = await http<SeriesCancellation>(`/schedule/series/${seriesId}/cancel`, {
    method: 'POST',
    body: {
      ...(range.fromDate ? { from_date: range.fromDate } : {}),
      ...(range.toDate ? { to_date: range.toDate } : {}),
    },
  })
  return { cancelled: data.cancelled, kept: data.kept }
}
