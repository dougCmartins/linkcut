import { http } from '@/http/client'
import type {
  CreatedStaffHourOverride,
  CreatedStaffTimeBlock,
  NewStaffHourOverride,
  NewStaffTimeBlock,
  StaffDayHours,
  StaffHourOverride,
  StaffTimeBlock,
} from './staffSchedule.model'

/** A barber's hours, services and blocks (owner only; snake_case on the wire). */

interface HourBody {
  weekday: number
  is_open: boolean
  opens_at: string
  closes_at: string
  break_starts_at?: string | null
  break_ends_at?: string | null
}

interface BlockBody {
  id: number
  starts_at: string
  ends_at: string
  recurrence: 'weekly' | null
  weekdays: number[] | null
  note: string | null
}

/** The create answer: the block plus how many bookings it overlaps (null when not counted). */
interface CreatedBlockBody extends BlockBody {
  conflicting_bookings?: number | null
}

interface HourOverrideBody {
  id: number
  starts_on: string
  ends_on: string
  is_open: boolean
  opens_at: string | null
  closes_at: string | null
  break_starts_at: string | null
  break_ends_at: string | null
  note: string | null
}

const base = (staffId: number) => `/team/staff/${staffId}`

const toHours = (body: HourBody): StaffDayHours => ({
  weekday: body.weekday,
  isOpen: body.is_open,
  opensAt: body.opens_at,
  closesAt: body.closes_at,
  breakStartsAt: body.break_starts_at ?? null,
  breakEndsAt: body.break_ends_at ?? null,
})

const toBlock = (body: BlockBody): StaffTimeBlock => ({
  id: body.id,
  startsAt: body.starts_at,
  endsAt: body.ends_at,
  recurrence: body.recurrence,
  weekdays: body.weekdays,
  note: body.note,
})

const toHourOverride = (body: HourOverrideBody): StaffHourOverride => ({
  id: body.id,
  startsOn: body.starts_on,
  endsOn: body.ends_on,
  isOpen: body.is_open,
  opensAt: body.opens_at,
  closesAt: body.closes_at,
  breakStartsAt: body.break_starts_at,
  breakEndsAt: body.break_ends_at,
  note: body.note,
})

export async function fetchStaffHours(staffId: number): Promise<StaffDayHours[]> {
  const { data } = await http<HourBody[]>(`${base(staffId)}/hours`)
  return data.map(toHours)
}

export async function saveStaffHours(staffId: number, days: StaffDayHours[]): Promise<StaffDayHours[]> {
  const { data } = await http<HourBody[]>(`${base(staffId)}/hours`, {
    method: 'PUT',
    body: {
      weekly_hours: days.map((day) => ({
        weekday: day.weekday,
        is_open: day.isOpen,
        opens_at: day.opensAt,
        closes_at: day.closesAt,
        break_starts_at: day.isOpen ? day.breakStartsAt : null,
        break_ends_at: day.isOpen ? day.breakEndsAt : null,
      })),
    },
  })
  return data.map(toHours)
}

export async function fetchStaffServices(staffId: number): Promise<number[]> {
  const { data } = await http<{ service_ids: number[] }>(`${base(staffId)}/services`)
  return data.service_ids
}

export async function saveStaffServices(staffId: number, serviceIds: number[]): Promise<number[]> {
  const { data } = await http<{ service_ids: number[] }>(`${base(staffId)}/services`, {
    method: 'PUT',
    body: { service_ids: serviceIds },
  })
  return data.service_ids
}

export async function fetchStaffBlocks(staffId: number): Promise<StaffTimeBlock[]> {
  const { data } = await http<BlockBody[]>(`${base(staffId)}/blocks`)
  return data.map(toBlock)
}

export async function createStaffBlock(staffId: number, block: NewStaffTimeBlock): Promise<CreatedStaffTimeBlock> {
  const { data } = await http<CreatedBlockBody>(`${base(staffId)}/blocks`, {
    method: 'POST',
    body: {
      starts_at: block.startsAt,
      ends_at: block.endsAt,
      recurrence: block.recurrence,
      weekdays: block.recurrence === 'weekly' ? block.weekdays : null,
      note: block.note?.trim() || null,
    },
  })
  return { ...toBlock(data), conflictingBookings: data.conflicting_bookings ?? null }
}

export async function deleteStaffBlock(staffId: number, blockId: number): Promise<void> {
  await http<null>(`${base(staffId)}/blocks/${blockId}`, { method: 'DELETE' })
}

/** Removes the one-off blocks of the barber that fall entirely inside the period (no screen yet). */
export async function clearStaffBlocks(
  staffId: number,
  period: { startsAt: string; endsAt: string },
): Promise<{ removed: number; recurringUntouched: number }> {
  const { data } = await http<{ removed: number; recurring_untouched: number }>(`${base(staffId)}/blocks/clear`, {
    method: 'POST',
    body: { starts_at: period.startsAt, ends_at: period.endsAt },
  })
  return { removed: data.removed, recurringUntouched: data.recurring_untouched }
}

export async function fetchStaffHourOverrides(staffId: number): Promise<StaffHourOverride[]> {
  const { data } = await http<HourOverrideBody[]>(`${base(staffId)}/hour-overrides`)
  return data.map(toHourOverride)
}

/** The create answer carries how many bookings of the period fall outside the new hours. */
export async function createStaffHourOverride(staffId: number, override: NewStaffHourOverride): Promise<CreatedStaffHourOverride> {
  const { data } = await http<HourOverrideBody & { conflicting_bookings?: number | null }>(`${base(staffId)}/hour-overrides`, {
    method: 'POST',
    body: {
      starts_on: override.startsOn,
      ends_on: override.endsOn,
      is_open: override.isOpen,
      opens_at: override.isOpen ? override.opensAt : null,
      closes_at: override.isOpen ? override.closesAt : null,
      break_starts_at: override.isOpen ? override.breakStartsAt : null,
      break_ends_at: override.isOpen ? override.breakEndsAt : null,
      note: override.note?.trim() || null,
    },
  })
  return { ...toHourOverride(data), conflictingBookings: data.conflicting_bookings ?? 0 }
}

export async function deleteStaffHourOverride(staffId: number, overrideId: number): Promise<void> {
  await http<null>(`${base(staffId)}/hour-overrides/${overrideId}`, { method: 'DELETE' })
}
