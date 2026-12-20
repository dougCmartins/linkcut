import type { DayHours } from '@/Domain/Settings/settings.model'

/** A day of a barber's working hours, with the optional break (e.g. lunch). */
export interface StaffDayHours extends DayHours {
  breakStartsAt: string | null
  breakEndsAt: string | null
}

/** A block in the barber's agenda: once (a day or a range) or every week on some weekdays. */
export interface StaffTimeBlock {
  id: number
  /** "YYYY-MM-DD HH:mm" in the unit's timezone. Weekly: the first day and the time of day. */
  startsAt: string
  /** Weekly: same day as startsAt = no end; a later day = the last occurrence. */
  endsAt: string
  recurrence: 'weekly' | null
  /** 0 = Sunday … 6 = Saturday (weekly only). */
  weekdays: number[] | null
  note: string | null
}

export type NewStaffTimeBlock = Omit<StaffTimeBlock, 'id'>

/** A block just created, with the bookings it overlaps (null when the API did not count). */
export type CreatedStaffTimeBlock = StaffTimeBlock & { conflictingBookings: number | null }

/** Hours of the barber for a period of dates (both inclusive); the times are null when the period is closed. */
export interface StaffHourOverride {
  id: number
  /** "YYYY-MM-DD". */
  startsOn: string
  endsOn: string
  isOpen: boolean
  opensAt: string | null
  closesAt: string | null
  breakStartsAt: string | null
  breakEndsAt: string | null
  note: string | null
}

export type NewStaffHourOverride = Omit<StaffHourOverride, 'id'>

/** An override just created, with the bookings of the period that fall outside its hours. */
export type CreatedStaffHourOverride = StaffHourOverride & { conflictingBookings: number }
