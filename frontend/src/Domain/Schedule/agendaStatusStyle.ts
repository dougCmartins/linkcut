import type { AgendaAppointmentStatus } from './agendaGrid.model'
import { AppointmentStatus } from '@/types/appointmentStatus'

/** The one map of what the grid shows to its classes and label, used by the events and by the legend. */

/** What fills the grid besides appointments. */
export const AgendaSlotState = { Block: 'block', Break: 'break', Closed: 'closed' } as const

export type AgendaState = AgendaAppointmentStatus | (typeof AgendaSlotState)[keyof typeof AgendaSlotState]

export interface AgendaStateStyle {
  classes: string
  /** i18n key: color is never the only clue. */
  labelKey: string
}

export const agendaStatusStyle: Record<AgendaState, AgendaStateStyle> = {
  [AppointmentStatus.Confirmed]: { classes: 'border border-accent bg-accent/15 text-ink', labelKey: 'agendaGrid.status.confirmed' },
  [AppointmentStatus.Pending]: {
    classes: 'border border-dashed border-accent bg-accent/15 text-ink',
    labelKey: 'agendaGrid.status.pending',
  },
  [AppointmentStatus.Completed]: { classes: 'border border-success bg-success/15 text-ink', labelKey: 'agendaGrid.status.completed' },
  [AppointmentStatus.Cancelled]: {
    // Opaque `surface`: `muted` is below 4.5:1 on `raised` in some light palettes.
    classes: 'border border-line bg-surface text-muted line-through',
    labelKey: 'agendaGrid.status.cancelled',
  },
  [AgendaSlotState.Block]: { classes: 'border border-line bg-raised text-ink', labelKey: 'agendaGrid.status.block' },
  [AgendaSlotState.Break]: { classes: 'bg-raised text-ink', labelKey: 'agendaGrid.status.break' },
  [AgendaSlotState.Closed]: { classes: 'bg-line/40 text-ink', labelKey: 'agendaGrid.status.closed' },
}
