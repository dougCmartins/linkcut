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
