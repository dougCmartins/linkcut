import { describe, expect, it } from 'vitest'
import type { AgendaBlock, AgendaColumn, AgendaGrid } from '../agendaGrid.model'
import { formatSheetTarget, parseSheetTarget, resolveSheet, type AgendaSheetTarget } from '../agendaSheetTarget'

const block: AgendaBlock = { id: 9, startsAt: '11:00', endsAt: '11:30', note: null, recurring: false, multiDay: false }

const column = (staffId: number, canBlock: boolean): AgendaColumn => ({
  staffId,
  staffName: 'Ana',
  isOpen: true,
  opensAt: '09:00',
  closesAt: '12:00',
  breakStartsAt: null,
  breakEndsAt: null,
  canBlock,
  appointments: [],
  blocks: [block],
})

const grid: AgendaGrid = { date: '2026-12-23', columns: [column(1, true), column(2, false)] }

const VALID: [string, AgendaSheetTarget][] = [
  ['bloquear.1.0930.2026-12-23', { mode: 'block', staffId: 1, time: '09:30', date: '2026-12-23' }],
  ['desbloquear.1.9', { mode: 'unblock', staffId: 1, blockId: 9 }],
  ['atendimento.7', { mode: 'appointment', appointmentId: 7 }],
]

describe('agendaSheetTarget', () => {
  it.each(VALID)('reads and writes %s', (value, target) => {
    // Arrange & Act
    const parsed = parseSheetTarget(value)
    const written = formatSheetTarget(target)

    // Assert
    expect(parsed).toEqual(target)
    expect(written).toBe(value)
  })

  it.each([
    '',
    '1',
    'qualquer',
    'bloquear.1',
    'bloquear.1.0900',
    'bloquear.1.2460.2026-12-23',
    'bloquear.a.0900.2026-12-23',
    'bloquear.1.0900.x',
    'desbloquear.1.',
    'atendimento.',
    'atendimento.1.2',
  ])(
    'reads nothing from "%s"',
    (value) => {
      // Arrange & Act
      const parsed = parseSheetTarget(value)

      // Assert
      expect(parsed).toBeNull()
    },
  )

  it('finds the column and the block in the grid', () => {
    // Arrange & Act
    const free = resolveSheet('bloquear.1.0930.2026-12-23', grid)
    const blocked = resolveSheet('desbloquear.1.9', grid)

    // Assert
    expect(free).toEqual({ mode: 'block', column: grid.columns[0], time: '09:30' })
    expect(blocked).toEqual({ mode: 'unblock', column: grid.columns[0], block })
  })

  it('finds an appointment even in a column without permission to block', () => {
    // Arrange
    const appointment = {
      id: 7, staffId: 2, clientName: 'Rui', clientWhatsapp: null, serviceName: 'Corte', startsAt: '10:00', endsAt: '10:30',
      status: 'confirmed' as const, canCancel: false, canAnswer: false, isFitIn: false, seriesId: null,
    }
    const booked: AgendaGrid = { ...grid, columns: [column(1, true), { ...column(2, false), appointments: [appointment] }] }

    // Act
    const sheet = resolveSheet('atendimento.7', booked)

    // Assert
    expect(sheet).toEqual({ mode: 'appointment', column: booked.columns[1], appointment })
  })

  it.each([
    ['an appointment not in the grid of the day', 'atendimento.99'],
    ['a column without permission', 'bloquear.2.0930.2026-12-23'],
    ['a block of a column without permission', 'desbloquear.2.9'],
    ['a column not in the grid', 'bloquear.3.0930.2026-12-23'],
    ['a block that does not exist', 'desbloquear.1.10'],
    ['a free time of another day', 'bloquear.1.0930.2026-12-24'],
  ])('resolves nothing for %s', (_, value) => {
    // Arrange & Act
    const sheet = resolveSheet(value, grid)

    // Assert
    expect(sheet).toBeNull()
  })
})
