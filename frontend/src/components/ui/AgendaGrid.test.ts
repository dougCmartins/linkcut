import { describe, expect, it } from 'vitest'
import { fireEvent, render, screen, within } from '@testing-library/vue'
import { h } from 'vue'
import AgendaGrid, { type AgendaGridColumn, type AgendaGridEvent } from './AgendaGrid.vue'

const CLOSED_LABEL = 'Sem horário de trabalho neste dia'

const column = (overrides: Partial<AgendaGridColumn> = {}): AgendaGridColumn => ({
  id: 1,
  title: 'Ana',
  closed: false,
  closedLabel: CLOSED_LABEL,
  openFrom: 9 * 60,
  openTo: 12 * 60,
  disabledRanges: [],
  selectable: true,
  ...overrides,
})

const event = (overrides: Partial<AgendaGridEvent> = {}): AgendaGridEvent => ({
  id: 1,
  kind: 'appointment',
  startMinute: 10 * 60,
  endMinute: 11 * 60,
  offsetMinutes: 2 * 60,
  heightMinutes: 60,
  lane: 0,
  lanes: 1,
  span: 1,
  occupies: true,
  ...overrides,
})

function renderGrid(columns: AgendaGridColumn[], events: Record<number, AgendaGridEvent[]> = {}) {
  return render(AgendaGrid, {
    props: { columns, events, startMinute: 8 * 60, endMinute: 13 * 60 },
    slots: {
      event: (props: { event: AgendaGridEvent }) => h('span', `${props.event.kind} ${props.event.id}`),
    },
  })
}

const cell = (name: string) => screen.getByRole('button', { name })
const boxOf = (text: string) => screen.getByText(text).parentElement as HTMLElement

describe('AgendaGrid', () => {
  it('draws one time axis, a header per column and each event at its time with a proportional height', () => {
    // Arrange
    const columns = [column(), column({ id: 2, title: 'Bia' }), column({ id: 3, title: 'Caio' })]

    // Act
    renderGrid(columns, {
      1: [event()],
      2: [event({ id: 2, offsetMinutes: 30, heightMinutes: 90 })],
    })

    // Assert
    expect(screen.getAllByTestId('agenda-axis')).toHaveLength(1)
    expect(within(screen.getByTestId('agenda-axis')).getByText('10:00')).toBeTruthy()
    expect(screen.getAllByTestId('agenda-column-header').map((header) => header.textContent?.trim())).toEqual([
      'Ana',
      'Bia',
      'Caio',
    ])
    expect(boxOf('appointment 1').style.top).toBe('11rem')
    expect(boxOf('appointment 1').style.height).toBe('5.5rem')
    expect(boxOf('appointment 2').style.top).toBe('2.75rem')
    expect(boxOf('appointment 2').style.height).toBe('8.25rem')
  })

  it('emits slot-select with the column and the time of a free slot', async () => {
    // Arrange
    const { emitted } = renderGrid([column({ id: 7 })])

    // Act
    await fireEvent.click(cell('Ana, 09:30'))

    // Assert
    expect(emitted('slot-select')).toEqual([[{ columnId: 7, time: '09:30' }]])
  })

  it('greys a closed column, shows its text and emits nothing', async () => {
    // Arrange
    const { emitted } = renderGrid([column({ closed: true })])

    // Act
    await fireEvent.click(cell('Ana, 10:00'))

    // Assert
    expect(screen.getByText(CLOSED_LABEL)).toBeTruthy()
    expect(screen.getByTestId('agenda-column').className).toContain('bg-raised')
    expect(emitted('slot-select')).toBeUndefined()
  })

  it('emits nothing out of the working hours or in the break, which is labelled', async () => {
    // Arrange
    const { emitted } = renderGrid([column({ disabledRanges: [{ from: 10 * 60, to: 11 * 60, label: 'Intervalo' }] })])

    // Act
    for (const time of ['08:30', '12:00', '10:00', '10:30']) await fireEvent.click(cell(`Ana, ${time}`))

    // Assert
    expect(emitted('slot-select')).toBeUndefined()
    expect(cell('Ana, 08:30').className).toContain('bg-raised')
    expect(cell('Ana, 10:00').className).toContain('bg-raised')
    expect(cell('Ana, 09:00').className).not.toContain('bg-raised')
    expect(screen.getByText('Intervalo').style.top).toBe('11rem')
    expect(screen.getByText('Intervalo').style.height).toBe('5.5rem')
  })

  it('emits nothing in a column that is not selectable or over a time that is taken', async () => {
    // Arrange
    const { emitted } = renderGrid([column({ selectable: false }), column({ id: 2, title: 'Bia' })], { 2: [event()] })

    // Act
    await fireEvent.click(cell('Ana, 09:00'))
    await fireEvent.click(cell('Bia, 10:30'))

    // Assert
    expect(emitted('slot-select')).toBeUndefined()
  })

  it('keeps the events of a closed column over the grey, with the closed text still there', () => {
    // Arrange
    const columns = [column({ closed: true, openFrom: null, openTo: null })]

    // Act
    renderGrid(columns, { 1: [event()] })

    // Assert
    expect(within(screen.getByTestId('agenda-column')).getByText('appointment 1')).toBeTruthy()
    expect(within(screen.getByTestId('agenda-column-header')).getByText(CLOSED_LABEL)).toBeTruthy()
  })

  it('applies the lane of each event, also when two kinds share an id', () => {
    // Arrange
    const events = [event({ lanes: 3, span: 2 }), event({ kind: 'block', lane: 2, lanes: 3 })]

    // Act
    renderGrid([column()], { 1: events })

    // Assert
    expect(boxOf('appointment 1').style.left).toBe('0%')
    expect(parseFloat(boxOf('appointment 1').style.width)).toBeCloseTo(66.67, 1)
    expect(parseFloat(boxOf('block 1').style.left)).toBeCloseTo(66.67, 1)
    expect(parseFloat(boxOf('block 1').style.width)).toBeCloseTo(33.33, 1)
  })

  it('still selects the slot under an event that does not take its time', async () => {
    // Arrange
    const cancelled = event({ lane: 2, lanes: 3, occupies: false })
    const { emitted } = renderGrid([column()], { 1: [cancelled] })

    // Act
    await fireEvent.click(cell('Ana, 10:00'))

    // Assert
    expect(emitted('slot-select')).toEqual([[{ columnId: 1, time: '10:00' }]])
  })

  it('keeps axis and header sticky in a single scroller with the minimum column and row sizes', () => {
    // Arrange
    const columns = [column(), column({ id: 2, title: 'Bia' })]

    // Act
    const { container } = renderGrid(columns)

    // Assert
    const scroller = container.firstElementChild as HTMLElement
    expect(scroller.className).toContain('overflow-auto')
    expect(scroller.className).toContain('overscroll-x-contain')
    expect(container.querySelectorAll('[class*="overflow-auto"], [class*="overflow-x-auto"]')).toHaveLength(1)
    expect(screen.getByTestId('agenda-header').className).toContain('sticky top-0')
    expect(screen.getByTestId('agenda-axis').className).toContain('sticky left-0')
    for (const element of screen.getAllByTestId('agenda-column')) expect(element.className).toContain('min-w-[140px]')
    for (const element of screen.getAllByTestId('agenda-column-header')) {
      expect(element.className).toContain('min-w-[140px]')
    }
    expect(cell('Ana, 08:00').className).toContain('h-11')
  })
})
