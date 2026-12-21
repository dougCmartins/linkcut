import type { BookingRequest } from './booking.model'

/** What the panel sends to create an appointment (owner or barber). */
export interface NewAppointmentInput {
  staffId: number
  serviceIds: string[]
  /** "YYYY-MM-DD". */
  date: string
  /** "HH:mm". */
  time: string
  clientName: string
  clientWhatsapp: string
  /** Empty means no e-mail (sent as null). */
  clientEmail: string
  /** Owner only: ignores clashes and working hours. */
  fitIn: boolean
}

export type SeriesPeriodicity = 'weekly' | 'biweekly'

/** What the panel sends to create a series: the one-off fields (no fit-in) plus how often and how many. */
export interface NewSeriesInput extends Omit<NewAppointmentInput, 'fitIn'> {
  periodicity: SeriesPeriodicity
  /** 2 to 12, the first booking included. */
  occurrences: number
}

/** An occurrence that was not booked; `code` is SLOT_UNAVAILABLE or STAFF_NOT_BOOKABLE. */
export interface SkippedOccurrence {
  /** "YYYY-MM-DD". */
  date: string
  code: string
}

export interface SeriesResult {
  seriesId: number
  created: BookingRequest[]
  skipped: SkippedOccurrence[]
}

export const MIN_OCCURRENCES = 2
export const MAX_OCCURRENCES = 12

/** Free start times of one barber on one day, for the chosen services together. */
export interface FreeTimes {
  staffId: number
  date: string
  isOpen: boolean
  times: string[]
}

/** A client already known to the barbershop (e-mail is '' when missing). */
export interface ClientSuggestion {
  name: string
  whatsapp: string
  email: string
}

export const EMPTY_APPOINTMENT_FORM: NewAppointmentInput = {
  staffId: 0,
  serviceIds: [],
  date: '',
  time: '',
  clientName: '',
  clientWhatsapp: '',
  clientEmail: '',
  fitIn: false,
}
