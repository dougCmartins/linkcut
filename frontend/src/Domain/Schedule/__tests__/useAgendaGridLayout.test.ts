import { describe, expect, it } from 'vitest'
import type { AgendaAppointment, AgendaAppointmentStatus, AgendaBlock, AgendaColumn } from '../agendaGrid.model'
import { gridWindow, isSlotFree, layoutColumn } from '../useAgendaGridLayout'
import { toMinutes } from '@/utils/time'

const column = (overrides: Partial<AgendaColumn> = {}): AgendaColumn => ({
  staffId: 1,
  staffName: 'Bruno',
  isOpen: true,
  opensAt: '09:00',
  closesAt: '18:00',
  breakStartsAt: null,
  breakEndsAt: null,
  canBlock: true,
  appointments: [],
  blocks: [],
  ...overrides,
})

const closed = (overrides: Partial<AgendaColumn> = {}) => column({ isOpen: false, opensAt: null, closesAt: null, ...overrides })

const appointment = (id: number, startsAt: string, endsAt: string, status: AgendaAppointmentStatus = 'confirmed'): AgendaAppointment => ({
  id,
  staffId: 1,
  clientName: 'Ana',
  clientWhatsapp: null,
  serviceName: 'Corte',
  startsAt,
  endsAt,
  status,
  canCancel: false,
  isFitIn: false,
  seriesId: null,
})

const block = (id: number, startsAt: string, endsAt: string): AgendaBlock => ({
  id,
  startsAt,
  endsAt,
  note: null,
  recurring: false,
  multiDay: false,
})

const span = (from: string, to: string) => ({ startMinute: toMinutes(from), endMinute: toMinutes(to) })

const placesOf = (target: AgendaColumn) =>
  layoutColumn(target, gridWindow([target])).map(({ id, lane, lanes, span: width }) => ({ id, lane, lanes, span: width }))

describe('gridWindow', () => {
  it('goes from the earliest opening to the latest closing', () => {
    // Arrange
    const columns = [column({ opensAt: '10:00', closesAt: '20:00' }), column({ opensAt: '08:00', closesAt: '17:00' })]

    // Act
    const window = gridWindow(columns)

    // Assert
    expect(window).toEqual(span('08:00', '20:00'))
  })

  it('grows to hold an appointment outside the hours', () => {
    // Arrange
    const columns = [column({ appointments: [appointment(1, '07:00', '07:30')] })]

    // Act
    const window = gridWindow(columns)

    // Assert
    expect(window).toEqual(span('07:00', '18:00'))
  })

  it('grows to hold a block outside the hours', () => {
    // Arrange
    const columns = [column({ blocks: [block(1, '19:00', '21:00')] })]

    // Act
    const window = gridWindow(columns)

    // Assert
    expect(window).toEqual(span('09:00', '21:00'))
  })

  it('uses the appointments when no column is open', () => {
    // Arrange
    const columns = [closed({ appointments: [appointment(1, '10:00', '11:00'), appointment(2, '14:00', '15:00')] })]

    // Act
    const window = gridWindow(columns)

    // Assert
    expect(window).toEqual(span('10:00', '15:00'))
  })

  it('shows 08:00 to 18:00 when there is nothing', () => {
    // Arrange
    const columns = [closed()]

    // Act
    const window = gridWindow(columns)

    // Assert
    expect(window).toEqual(span('08:00', '18:00'))
  })

  it('rounds outwards to whole slots', () => {
    // Arrange
    const columns = [column({ opensAt: '09:15', closesAt: '17:45' })]

    // Act
    const window = gridWindow(columns)

    // Assert
    expect(window).toEqual(span('09:00', '18:00'))
  })

  it('holds the drawn height of a short event at the end', () => {
    // Arrange
    const columns = [column({ appointments: [appointment(1, '17:45', '18:00')] })]

    // Act
    const window = gridWindow(columns)

    // Assert
    expect(window).toEqual(span('09:00', '18:30'))
  })

  it('never goes past 24:00, keeping a short event at the end of the day inside', () => {
    // Arrange
    const target = column({ blocks: [block(1, '23:45', '23:59')] })

    // Act
    const window = gridWindow([target])
    const [event] = layoutColumn(target, window)

    // Assert
    expect(window.endMinute).toBe(24 * 60)
    expect(event).toMatchObject({ startMinute: toMinutes('23:45'), heightMinutes: 30 })
    expect(window.startMinute + event!.offsetMinutes + event!.heightMinutes).toBe(24 * 60)
  })
})

describe('layoutColumn', () => {
  it('places an event by the minute, from the top of the grid', () => {
    // Arrange
    const target = column({ appointments: [appointment(1, '10:15', '11:00')] })

    // Act
    const [event] = layoutColumn(target, span('09:00', '18:00'))

    // Assert
    expect(event).toMatchObject({ kind: 'appointment', offsetMinutes: 75, heightMinutes: 45, lane: 0, lanes: 1, span: 1 })
  })

  it('splits the width equally between crossing events', () => {
    // Arrange
    const target = column({ appointments: [appointment(1, '10:00', '11:00')], blocks: [block(2, '10:30', '11:30')] })

    // Act
    const places = placesOf(target)

    // Assert
    expect(places).toEqual([
      { id: 1, lane: 0, lanes: 2, span: 1 },
      { id: 2, lane: 1, lanes: 2, span: 1 },
    ])
  })

  it('reuses a free lane: three events in two lanes', () => {
    // Arrange
    const target = column({
      appointments: [appointment(1, '10:00', '12:00'), appointment(2, '10:00', '11:00'), appointment(3, '11:00', '12:00')],
    })

    // Act
    const places = placesOf(target)

    // Assert
    expect(places).toEqual([
      { id: 1, lane: 0, lanes: 2, span: 1 },
      { id: 2, lane: 1, lanes: 2, span: 1 },
      { id: 3, lane: 1, lanes: 2, span: 1 },
    ])
  })

  it('keeps the full width for events that only touch', () => {
    // Arrange
    const target = column({ appointments: [appointment(1, '10:00', '10:30'), appointment(2, '10:30', '11:00')] })

    // Act
    const places = placesOf(target)

    // Assert
    expect(places).toEqual([
      { id: 1, lane: 0, lanes: 1, span: 1 },
      { id: 2, lane: 0, lanes: 1, span: 1 },
    ])
  })

  it('puts a cancelled event in a third on the right', () => {
    // Arrange
    const target = column({ appointments: [appointment(1, '10:00', '10:30', 'cancelled')] })

    // Act
    const places = placesOf(target)

    // Assert
    expect(places).toEqual([{ id: 1, lane: 2, lanes: 3, span: 1 }])
  })

  it('leaves two thirds to the event that crosses a cancelled one', () => {
    // Arrange
    const target = column({
      appointments: [appointment(1, '10:00', '10:30', 'cancelled'), appointment(2, '10:00', '10:30')],
    })

    // Act
    const places = placesOf(target)

    // Assert
    expect(places).toEqual([
      { id: 1, lane: 2, lanes: 3, span: 1 },
      { id: 2, lane: 0, lanes: 3, span: 2 },
    ])
  })

  it('splits the third between cancelled events that cross', () => {
    // Arrange
    const target = column({
      appointments: [appointment(1, '10:00', '10:30', 'cancelled'), appointment(2, '10:00', '10:30', 'cancelled')],
    })

    // Act
    const places = placesOf(target)

    // Assert
    expect(places).toEqual([
      { id: 1, lane: 4, lanes: 6, span: 1 },
      { id: 2, lane: 5, lanes: 6, span: 1 },
    ])
  })

  it('draws an event under 30 minutes with the height of 30', () => {
    // Arrange
    const target = column({ appointments: [appointment(1, '10:00', '10:15')] })

    // Act
    const [event] = layoutColumn(target, span('09:00', '18:00'))

    // Assert
    expect(event).toMatchObject({ heightMinutes: 30, endMinute: toMinutes('10:15') })
  })
})

describe('isSlotFree', () => {
  it('is free inside the hours with nothing on it', () => {
    // Arrange
    const target = column()

    // Act
    const free = isSlotFree(target, toMinutes('10:00'))

    // Assert
    expect(free).toBe(true)
  })

  it.each(['pending', 'confirmed', 'completed'] as const)('is taken by a %s appointment', (status) => {
    // Arrange
    const target = column({ appointments: [appointment(1, '10:15', '10:45', status)] })

    // Act
    const free = isSlotFree(target, toMinutes('10:00'))

    // Assert
    expect(free).toBe(false)
  })

  it('stays free under a cancelled appointment', () => {
    // Arrange
    const target = column({ appointments: [appointment(1, '10:00', '10:30', 'cancelled')] })

    // Act
    const free = isSlotFree(target, toMinutes('10:00'))

    // Assert
    expect(free).toBe(true)
  })

  it('is taken by a block', () => {
    // Arrange
    const target = column({ blocks: [block(1, '10:00', '11:00')] })

    // Act
    const free = isSlotFree(target, toMinutes('10:30'))

    // Assert
    expect(free).toBe(false)
  })

  it('is taken by the break', () => {
    // Arrange
    const target = column({ breakStartsAt: '12:00', breakEndsAt: '13:00' })

    // Act
    const free = isSlotFree(target, toMinutes('12:30'))

    // Assert
    expect(free).toBe(false)
  })

  it.each(['08:30', '18:00'])('is not free at %s, outside the hours', (time) => {
    // Arrange
    const target = column()

    // Act
    const free = isSlotFree(target, toMinutes(time))

    // Assert
    expect(free).toBe(false)
  })

  it('is not free on a closed column', () => {
    // Arrange
    const target = closed()

    // Act
    const free = isSlotFree(target, toMinutes('10:00'))

    // Assert
    expect(free).toBe(false)
  })
})
