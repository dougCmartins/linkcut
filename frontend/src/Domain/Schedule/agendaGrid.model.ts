import type { AppointmentStatus } from '@/types/appointmentStatus'

/** The agenda grid of one day, as GET schedule/grid sends it (times are "HH:mm" in the unit's timezone). */

/** A rejected request never reaches the grid. */
export type AgendaAppointmentStatus = Exclude<AppointmentStatus, typeof AppointmentStatus.Rejected>

export interface AgendaAppointment {
  id: number
  staffId: number
  clientName: string
  /** Null when the user may not see the contact. */
  clientWhatsapp: string | null
  serviceName: string
  startsAt: string
  endsAt: string
  status: AgendaAppointmentStatus
  canCancel: boolean
  /** A pending request the user may accept or reject. */
  canAnswer: boolean
  isFitIn: boolean
  seriesId: number | null
}

export interface AgendaBlock {
  id: number
  /** Cut to the grid day. */
  startsAt: string
  endsAt: string
  note: string | null
  recurring: boolean
  /** Removing it removes the other days too. */
  multiDay: boolean
}

export interface AgendaColumn {
  staffId: number
  staffName: string
  isOpen: boolean
  /** The hours are null when the column is closed. */
  opensAt: string | null
  closesAt: string | null
  breakStartsAt: string | null
  breakEndsAt: string | null
  canBlock: boolean
  appointments: AgendaAppointment[]
  blocks: AgendaBlock[]
}

export interface AgendaGrid {
  /** "YYYY-MM-DD": the day the API used. */
  date: string
  columns: AgendaColumn[]
}
