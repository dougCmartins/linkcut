import type { AgendaColumn } from './agendaGrid.model'
import { AppointmentStatus } from '@/types/appointmentStatus'
import { toMinutes } from '@/utils/time'

/** Pure layout of the agenda grid: everything is in minutes since midnight, the grid turns them into pixels. */

export const SLOT_MINUTES = 30
/** The grid is one day: nothing is drawn past 24:00. */
const DAY_END_MINUTE = 24 * 60
/** Shown when the day has no opening hours and no events. Visual only. */
const DEFAULT_WINDOW = { startMinute: 8 * 60, endMinute: 18 * 60 }
/** A cancelled appointment takes one part out of this many of the width. */
const CANCELLED_SHARE = 3

export interface GridWindow {
  startMinute: number
  endMinute: number
}

export interface PositionedEvent {
  kind: 'appointment' | 'block'
  id: number
  /** Real start and end. */
  startMinute: number
  endMinute: number
  /** Drawn position: minutes from the top of the grid and height (never under one slot). */
  offsetMinutes: number
  heightMinutes: number
  /** Horizontal place: starts at `lane` of `lanes` equal parts and is `span` parts wide. */
  lane: number
  lanes: number
  span: number
}

interface TimedEvent {
  kind: PositionedEvent['kind']
  id: number
  startMinute: number
  endMinute: number
  /** A cancelled appointment does not take its time. */
  isCancelled: boolean
}

/** A short event at the end of the day is drawn earlier, so that its minimum height still fits. */
const drawnStart = (event: TimedEvent) => Math.min(event.startMinute, DAY_END_MINUTE - SLOT_MINUTES)
const drawnEnd = (event: TimedEvent) => Math.max(event.endMinute, drawnStart(event) + SLOT_MINUTES)

function eventsOf(column: AgendaColumn): TimedEvent[] {
  return [
    ...column.appointments.map((appointment): TimedEvent => ({
      kind: 'appointment',
      id: appointment.id,
      startMinute: toMinutes(appointment.startsAt),
      endMinute: toMinutes(appointment.endsAt),
      isCancelled: appointment.status === AppointmentStatus.Cancelled,
    })),
    ...column.blocks.map((block): TimedEvent => ({
      kind: 'block',
      id: block.id,
      startMinute: toMinutes(block.startsAt),
      endMinute: toMinutes(block.endsAt),
      isCancelled: false,
    })),
  ]
}

/** From the first opening to the last closing, grown to hold every event, rounded outwards to whole slots. */
export function gridWindow(columns: AgendaColumn[]): GridWindow {
  const starts: number[] = []
  const ends: number[] = []
  for (const column of columns) {
    if (column.isOpen && column.opensAt && column.closesAt) {
      starts.push(toMinutes(column.opensAt))
      ends.push(toMinutes(column.closesAt))
    }
    for (const event of eventsOf(column)) {
      starts.push(event.startMinute)
      ends.push(drawnEnd(event))
    }
  }
  if (starts.length === 0) return { ...DEFAULT_WINDOW }
  return {
    startMinute: Math.floor(Math.min(...starts) / SLOT_MINUTES) * SLOT_MINUTES,
    endMinute: Math.ceil(Math.max(...ends) / SLOT_MINUTES) * SLOT_MINUTES,
  }
}

/** Groups of events that cross each other on screen, directly or through another one. */
function clustersOf(events: TimedEvent[]): TimedEvent[][] {
  const clusters: TimedEvent[][] = []
  let clusterEnd = 0
  for (const event of [...events].sort((a, b) => drawnStart(a) - drawnStart(b) || a.id - b.id)) {
    const current = clusters.at(-1)
    if (current && drawnStart(event) < clusterEnd) {
      current.push(event)
      clusterEnd = Math.max(clusterEnd, drawnEnd(event))
    } else {
      clusters.push([event])
      clusterEnd = drawnEnd(event)
    }
  }
  return clusters
}

/** The first free lane for each event, in start order. */
function assignLanes(events: TimedEvent[]): { lanes: number; laneOf: Map<TimedEvent, number> } {
  const laneEnds: number[] = []
  const laneOf = new Map<TimedEvent, number>()
  for (const event of events) {
    const free = laneEnds.findIndex((end) => end <= drawnStart(event))
    const lane = free === -1 ? laneEnds.length : free
    laneEnds[lane] = drawnEnd(event)
    laneOf.set(event, lane)
  }
  return { lanes: laneEnds.length, laneOf }
}

/**
 * Crossing events split the width equally. Cancelled ones go to a third on the right;
 * the others of the same group share the remaining two thirds.
 */
export function layoutColumn(column: AgendaColumn, window: GridWindow): PositionedEvent[] {
  return clustersOf(eventsOf(column)).flatMap((cluster) => {
    const active = assignLanes(cluster.filter((event) => !event.isCancelled))
    const cancelled = assignLanes(cluster.filter((event) => event.isCancelled))
    const activeLanes = Math.max(active.lanes, 1)
    const hasCancelled = cancelled.lanes > 0
    const lanes = hasCancelled ? CANCELLED_SHARE * activeLanes * cancelled.lanes : activeLanes
    const activeSpan = hasCancelled ? (CANCELLED_SHARE - 1) * cancelled.lanes : 1

    return cluster.map((event): PositionedEvent => {
      const { isCancelled, ...timed } = event
      const place = isCancelled
        ? { lane: (CANCELLED_SHARE - 1) * activeLanes * cancelled.lanes + cancelled.laneOf.get(event)! * activeLanes, span: activeLanes }
        : { lane: active.laneOf.get(event)! * activeSpan, span: activeSpan }
      return {
        ...timed,
        offsetMinutes: drawnStart(event) - window.startMinute,
        heightMinutes: drawnEnd(event) - drawnStart(event),
        lanes,
        ...place,
      }
    })
  })
}

/** A slot is free inside the working hours, out of the break and crossed by nothing but cancelled appointments. */
export function isSlotFree(column: AgendaColumn, startMinute: number): boolean {
  if (!column.isOpen || !column.opensAt || !column.closesAt) return false
  const endMinute = startMinute + SLOT_MINUTES
  const crosses = (from: number, to: number) => startMinute < to && endMinute > from
  if (startMinute < toMinutes(column.opensAt) || endMinute > toMinutes(column.closesAt)) return false
  if (column.breakStartsAt && column.breakEndsAt && crosses(toMinutes(column.breakStartsAt), toMinutes(column.breakEndsAt))) {
    return false
  }
  return !eventsOf(column).some((event) => !event.isCancelled && crosses(event.startMinute, event.endMinute))
}
