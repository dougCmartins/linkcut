import { afterEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, within } from '@testing-library/vue'
import userEvent from '@testing-library/user-event'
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
  variant: 'appointment',
  label: 'Confirmado',
  tone: 'border border-accent bg-accent/15 text-ink',
  ariaLabel: 'Rui, Corte, 10:00-11:00, confirmado',
  interactive: true,
  ...overrides,
})

function renderGrid(columns: AgendaGridColumn[], events: Record<number, AgendaGridEvent[]> = {}) {
  return render(AgendaGrid, {
    props: {
      columns,
      events,
      startMinute: 8 * 60,
      endMinute: 13 * 60,
      cellLabels: { free: 'livre', freeLocked: 'livre, sem permissão', taken: 'ocupado', outOfHours: 'fora do horário' },
    },
    slots: {
      event: (props: { event: AgendaGridEvent }) => h('span', `${props.event.kind} ${props.event.id}`),
    },
  })
}

const cell = (name: string) => screen.getByRole('button', { name: new RegExp(`^${name}, `) })
const boxOf = (text: string) => screen.getByText(text).closest('[data-testid="agenda-event"]') as HTMLElement
const button = (name: string) => screen.getByRole('button', { name })
const focused = () => document.activeElement?.getAttribute('aria-label')
const tabStops = (container: Element) => container.querySelectorAll('[tabindex="0"]')

/** Ana has a break at 11:00 and an appointment from 10:00 to 11:00; Bia is free. */
function renderForKeyboard() {
  return renderGrid(
    [
      column({ disabledRanges: [{ from: 11 * 60, to: 11 * 60 + 30, label: 'Intervalo' }] }),
      column({ id: 2, title: 'Bia' }),
    ],
    { 1: [event()] },
  )
}

async function pressFrom(name: string, keys: string) {
  button(name).focus()
  await userEvent.keyboard(keys)
}

const APPOINTMENT = 'Rui, Corte, 10:00-11:00, confirmado'

describe('AgendaGrid', () => {
  // jsdom has no scrollIntoView: a test that fakes it never leaks it to the next one.
  afterEach(() => {
    delete (Element.prototype as Partial<Element>).scrollIntoView
  })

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
    const [ana, bia, caio] = screen.getAllByTestId('agenda-column')
    expect(within(ana!).getByText('appointment 1')).toBeTruthy()
    expect(within(bia!).getByText('appointment 2')).toBeTruthy()
    expect(within(caio!).queryByTestId('agenda-event')).toBeNull()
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

  it('names a slot covered by an event as taken', () => {
    // Arrange & Act
    renderGrid([column()], { 1: [event()] })

    // Assert
    expect(cell('Ana, 10:00').getAttribute('aria-label')).toBe('Ana, 10:00, ocupado')
    expect(cell('Ana, 10:30').getAttribute('aria-label')).toBe('Ana, 10:30, ocupado')
  })

  it('gives each appointment status its own classes and a text label', () => {
    // Arrange
    const tones = {
      Aguardando: 'border border-dashed border-accent bg-accent/15 text-ink',
      Confirmado: 'border border-accent bg-accent/15 text-ink',
      Concluído: 'border border-success bg-success/15 text-ink',
      Cancelado: 'border border-line bg-raised/60 text-muted line-through',
    }
    const events = Object.entries(tones).map(([label, tone], index) =>
      event({ id: index, label, tone, ariaLabel: label, heightMinutes: 60 }),
    )

    // Act
    renderGrid([column()], { 1: events })

    // Assert
    for (const [label, tone] of Object.entries(tones)) {
      expect(button(label).textContent).toContain(label)
      for (const name of tone.split(' ')) expect(button(label).classList.contains(name)).toBe(true)
    }
    expect(new Set(Object.keys(tones).map((label) => button(label).className)).size).toBe(4)
  })

  it('draws a block with its label, the line border and no stripes', () => {
    // Arrange
    const block = event({ kind: 'block', variant: 'block', label: 'Bloqueado', tone: 'bg-raised', ariaLabel: 'Bloqueio' })

    // Act
    renderGrid([column()], { 1: [block] })

    // Assert
    expect(button('Bloqueio').textContent).toContain('Bloqueado')
    expect(button('Bloqueio').classList.contains('border-line')).toBe(true)
    expect(button('Bloqueio').outerHTML).not.toContain('gradient')
  })

  it('truncates a short block and keeps the whole label for screen readers beside an abbreviation', () => {
    // Arrange
    const short = event({ endMinute: 10 * 60 + 30, heightMinutes: 30 })

    // Act
    renderGrid([column()], { 1: [short] })

    // Assert
    expect(within(button(APPOINTMENT)).getByText('Confirmado').className).toContain('sr-only')
    expect(within(button(APPOINTMENT)).getByText('Conf.').getAttribute('aria-hidden')).toBe('true')
    expect(within(button(APPOINTMENT)).getByText('appointment 1').parentElement?.className).toContain('truncate')
  })

  it('emits event-select with the id and the kind', async () => {
    // Arrange
    const { emitted } = renderGrid([column()], { 1: [event({ id: 9 })] })

    // Act
    await fireEvent.click(button(APPOINTMENT))

    // Assert
    expect(emitted('event-select')).toEqual([[{ eventId: 9, kind: 'appointment' }]])
  })

  it('emits nothing and does not look clickable when the event is not interactive', async () => {
    // Arrange
    const { emitted } = renderGrid([column()], { 1: [event({ interactive: false })] })

    // Act
    await fireEvent.click(button(APPOINTMENT))

    // Assert
    expect(emitted('event-select')).toBeUndefined()
    expect(button(APPOINTMENT).getAttribute('aria-disabled')).toBe('true')
    expect(button(APPOINTMENT).className).toContain('cursor-default')
    expect(button(APPOINTMENT).className).not.toContain('hover:')
  })

  it('writes the closed and break labels in ink, readable over the grey', () => {
    // Arrange / Act
    renderGrid([column({ disabledRanges: [{ from: 11 * 60, to: 11 * 60 + 30, label: 'Intervalo' }] }), column({ id: 2, closed: true })])

    // Assert
    for (const label of ['Intervalo', CLOSED_LABEL]) {
      expect(screen.getByText(label).classList.contains('text-ink')).toBe(true)
      expect(screen.getByText(label).classList.contains('text-muted')).toBe(false)
    }
  })

  it('brings the item reached by the arrows fully into view, clear of the panel menu', async () => {
    // Arrange
    renderForKeyboard()
    const scrolled: [Element, unknown][] = []
    Element.prototype.scrollIntoView = vi.fn(function (this: Element, options?: unknown) {
      scrolled.push([this, options])
    })

    // Act
    await pressFrom('Ana, 09:00, livre', '{ArrowDown}')

    // Assert
    expect(scrolled).toEqual([[button('Ana, 09:30, livre'), { block: 'nearest', inline: 'nearest' }]])
    for (const item of [button('Ana, 09:30, livre'), button(APPOINTMENT)]) expect(item.className).toContain('--bottom-nav-offset')
  })

  it('has a single tab stop that follows the focus', async () => {
    // Arrange
    const { container } = renderForKeyboard()
    const first = [...tabStops(container)]

    // Act
    await userEvent.tab()
    await userEvent.keyboard('{ArrowRight}{ArrowDown}')

    // Assert
    expect(first).toEqual([button('Ana, 08:00, fora do horário')])
    expect([...tabStops(container)]).toEqual([button('Bia, 08:30, fora do horário')])
  })

  it.each([
    ['{ArrowDown}', 'Ana, 09:00, livre', 'Ana, 09:30, livre'],
    ['{ArrowUp}', 'Ana, 09:30, livre', 'Ana, 09:00, livre'],
    ['{ArrowRight}', 'Ana, 09:30, livre', 'Bia, 09:30, livre'],
    ['{ArrowLeft}', 'Bia, 09:30, livre', 'Ana, 09:30, livre'],
    ['{Home}', 'Ana, 09:30, livre', 'Ana, 08:00, fora do horário'],
    ['{End}', 'Ana, 09:30, livre', 'Ana, 12:30, fora do horário'],
    ['{ArrowDown}', 'Ana, 09:30, livre', APPOINTMENT],
    ['{ArrowDown}', APPOINTMENT, 'Ana, 11:00, intervalo'],
    ['{ArrowUp}', APPOINTMENT, 'Ana, 09:30, livre'],
    ['{ArrowLeft}', 'Bia, 10:30, livre', APPOINTMENT],
    ['{ArrowLeft}{ArrowRight}', 'Bia, 10:30, livre', 'Bia, 10:30, livre'],
  ])('moves with %s from "%s" to "%s"', async (keys, from, to) => {
    // Arrange
    const { container } = renderForKeyboard()

    // Act
    await pressFrom(from, keys)

    // Assert
    expect(focused()).toBe(to)
    expect([...tabStops(container)]).toEqual([button(to)])
  })

  it('reaches an event that does not take its time and the free slot under it', async () => {
    // Arrange
    renderGrid([column()], { 1: [event({ occupies: false, ariaLabel: 'Cancelado' })] })

    // Act
    await pressFrom('Ana, 10:00, livre', '{ArrowDown}')
    const first = focused()
    await userEvent.keyboard('{ArrowDown}')

    // Assert
    expect(first).toBe('Cancelado')
    expect(focused()).toBe('Ana, 10:30, livre')
  })

  it.each(['{Enter}', ' '])('activates the free slot and the event with "%s"', async (key) => {
    // Arrange
    const { emitted } = renderForKeyboard()

    // Act
    await pressFrom('Ana, 09:00, livre', key)
    await pressFrom(APPOINTMENT, key)

    // Assert
    expect(emitted('slot-select')).toEqual([[{ columnId: 1, time: '09:00' }]])
    expect(emitted('event-select')).toEqual([[{ eventId: 1, kind: 'appointment' }]])
  })

  it.each([
    ['closed', { closed: true }, `Ana, 09:30, ${CLOSED_LABEL.toLocaleLowerCase()}`],
    ['out of the working hours', { openFrom: 10 * 60 }, 'Ana, 09:30, fora do horário'],
    ['in the break', { disabledRanges: [{ from: 9 * 60 + 30, to: 10 * 60, label: 'Intervalo' }] }, 'Ana, 09:30, intervalo'],
    ['not selectable', { selectable: false }, 'Ana, 09:30, livre, sem permissão'],
  ])('focuses a slot %s, names why and activates nothing', async (_case, overrides, name) => {
    // Arrange
    const { emitted } = renderGrid([column(overrides)])
    cell('Ana, 09:00').focus()

    // Act
    await userEvent.keyboard('{ArrowDown}{Enter} ')

    // Assert
    expect(focused()).toBe(name)
    expect(button(name).getAttribute('aria-disabled')).toBe('true')
    expect(emitted('slot-select')).toBeUndefined()
  })
})
