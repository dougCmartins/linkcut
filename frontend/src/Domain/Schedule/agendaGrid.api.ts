import type { AgendaAppointment, AgendaAppointmentStatus, AgendaBlock, AgendaColumn, AgendaGrid } from './agendaGrid.model'
import { toRequest, type BookingRequestBody } from './booking.api'
import type { BookingRequest } from './booking.model'
import { http } from '@/http/client'

/** Agenda grid API (snake_case on the wire, camelCase in the SPA). */

interface AppointmentBody {
  id: number
  staff_id: number
  client_name: string
  client_whatsapp: string | null
  service_name: string
  starts_at: string
  ends_at: string
  status: AgendaAppointmentStatus
  can_cancel: boolean
  can_answer: boolean
  is_fit_in: boolean
  series_id: number | null
}

interface BlockBody {
  id: number
  starts_at: string
  ends_at: string
  note: string | null
  recurring: boolean
  multi_day: boolean
}

interface ColumnBody {
  staff_id: number
  staff_name: string
  is_open: boolean
  opens_at: string | null
  closes_at: string | null
  break_starts_at: string | null
  break_ends_at: string | null
  can_block: boolean
  appointments: AppointmentBody[]
  blocks: BlockBody[]
}

const toAppointment = (body: AppointmentBody): AgendaAppointment => ({
  id: body.id,
  staffId: body.staff_id,
  clientName: body.client_name,
  clientWhatsapp: body.client_whatsapp,
  serviceName: body.service_name,
  startsAt: body.starts_at,
  endsAt: body.ends_at,
  status: body.status,
  canCancel: body.can_cancel,
  canAnswer: body.can_answer,
  isFitIn: body.is_fit_in,
  seriesId: body.series_id,
})

const toBlock = (body: BlockBody): AgendaBlock => ({
  id: body.id,
  startsAt: body.starts_at,
  endsAt: body.ends_at,
  note: body.note,
  recurring: body.recurring,
  multiDay: body.multi_day,
})

const toColumn = (body: ColumnBody): AgendaColumn => ({
  staffId: body.staff_id,
  staffName: body.staff_name,
  isOpen: body.is_open,
  opensAt: body.opens_at,
  closesAt: body.closes_at,
  breakStartsAt: body.break_starts_at,
  breakEndsAt: body.break_ends_at,
  canBlock: body.can_block,
  appointments: body.appointments.map(toAppointment),
  blocks: body.blocks.map(toBlock),
})

/** Null asks for the unit's today: the app never works out "today" itself. */
export async function fetchGrid(date: string | null): Promise<AgendaGrid> {
  const query = date === null ? '' : `?date=${encodeURIComponent(date)}`
  const { data } = await http<{ date: string; columns: ColumnBody[] }>(`/schedule/grid${query}`)
  return { date: data.date, columns: data.columns.map(toColumn) }
}

/** Cancels as the team (owner, or the barber's own appointment). */
export async function cancelAppointment(id: number): Promise<BookingRequest> {
  const { data } = await http<BookingRequestBody>(`/schedule/requests/${id}/cancel`, { method: 'POST' })
  return toRequest(data)
}
