import type { AppointmentStatus } from '@/types/appointmentStatus'

export type { Service } from '@/Domain/Settings/settings.model'

/** A client's request for a time, as the barber sees it. */
export interface BookingRequest {
  id: number
  clientName: string
  /** Digits only, with area code. */
  clientWhatsapp: string
  serviceId: string
  /** Name and length at request time (kept if the service changes later). */
  serviceName: string
  durationMinutes: number
  /** Local calendar date of the barbershop, "YYYY-MM-DD". */
  date: string
  /** Start, "HH:mm". */
  time: string
  status: AppointmentStatus
  /** How far the client was from the barbershop when booking (null = not shared). */
  clientDistanceMeters: number | null
  /** Price that went into the revenue when it was concluded. */
  completedPriceInCents?: number
  /** Every service of the visit ("Corte + Barba"); the first is `serviceId`. */
  serviceIds: string[]
  /** Total frozen when booking (null for bookings made before several services existed). */
  priceInCents: number | null
  /** The client's note to the barber. */
  clientNotes: string | null
  /** The barber who attends (missing in bookings older than the team). */
  staffId?: number | null
  /** Added outside the free slots ("Encaixe"); false when the API does not say. */
  isFitIn?: boolean
  /** The recurring series it belongs to, or null. */
  seriesId?: number | null
}

/** What the client sends from the booking modal. */
export interface BookingRequestInput {
  clientName: string
  clientWhatsapp: string
  /** Gets the answer and the reminder; also the client's account (client area). */
  clientEmail: string
  /** One or more services, done one after the other (times and prices add up). */
  serviceIds: string[]
  /** Optional note to the barber. */
  clientNotes?: string
  date: string
  time: string
  /** Only when the client shared the location (used to compute the distance; never stored). */
  clientLocation?: { latitude: number; longitude: number } | null
  /** The chosen barber; null or missing is "Qualquer um disponível". */
  staffId?: number | null
}

/** A day of the booking window and its free start times ("HH:mm"). */
export interface AvailableDay {
  date: string
  times: string[]
}

/** The API's answer to the client: the request is waiting for the barber. */
export interface BookingConfirmation {
  id: number
  serviceName: string
  date: string
  time: string
  /** Short-lived signed link to get this booking's answers as notifications on this device. */
  pushUrl: string | null
  /** Who will do it, also when the client chose "Qualquer um disponível". */
  staffName: string | null
}

/** A barber on the public booking ("Escolha o barbeiro"). */
export interface PublicStaff {
  id: number
  name: string
  /** Photo URL, or null (the picker shows the initial). */
  avatar: string | null
}
