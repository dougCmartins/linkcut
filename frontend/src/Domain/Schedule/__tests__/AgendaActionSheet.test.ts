import { afterEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import AgendaActionSheet from '../AgendaActionSheet.vue'
import type { AgendaBlock, AgendaColumn } from '../agendaGrid.model'
import type { AgendaSheet } from '../agendaSheetTarget'
import { installFakeApi } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'

const block = (overrides: Partial<AgendaBlock> = {}): AgendaBlock => ({
  id: 9,
  startsAt: '11:00',
  endsAt: '12:00',
  note: 'Curso',
  recurring: false,
  multiDay: false,
  ...overrides,
})

const column: AgendaColumn = {
  staffId: 3,
  staffName: 'Ana',
  isOpen: true,
  opensAt: '09:00',
  closesAt: '18:00',
  breakStartsAt: null,
  breakEndsAt: null,
  canBlock: true,
  appointments: [],
  blocks: [],
}

const FREE: AgendaSheet = { mode: 'block', column, time: '14:00' }
const blocked = (overrides: Partial<AgendaBlock> = {}): AgendaSheet => ({ mode: 'unblock', column, block: block(overrides) })

function renderSheet(sheet: AgendaSheet) {
  const api = installFakeApi({
    'POST /team/staff/:staffId/blocks': () => ({
      status: 201,
      body: { id: 50, starts_at: '2026-12-24 14:00', ends_at: '2026-12-24 14:30', recurrence: null, weekdays: null, note: 'Médico', conflicting_bookings: 1 },
    }),
    'DELETE /team/staff/:staffId/blocks/:id': () => ({ status: 204 }),
  })
  const done = vi.fn()
  renderWithPlugins(AgendaActionSheet, { props: { sheet, date: '2026-12-24', done } })
  return { done, ...api }
}

const button = (name: string) => screen.getByRole('button', { name }) as HTMLButtonElement
const field = (label: string) => screen.getByLabelText(label) as HTMLInputElement

describe('AgendaActionSheet', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('starts on the tapped time and ends 30 minutes later', () => {
    // Arrange & Act
    renderSheet(FREE)

    // Assert
    expect(screen.getByRole('dialog', { name: 'Bloquear horário' })).toBeTruthy()
    expect(screen.getByText('Ana · Quinta-feira, 24 de dezembro')).toBeTruthy()
    expect([field('Início').value, field('Fim').value]).toEqual(['14:00', '14:30'])
    expect(field('Início').getAttribute('step')).toBe('900')
  })

  it('sends the block of the grid day with the note', async () => {
    // Arrange
    const { calls, done } = renderSheet(FREE)
    await fireEvent.update(field('Observação (opcional)'), ' Médico ')

    // Act
    await fireEvent.click(button('Salvar'))

    // Assert
    await vi.waitFor(() => expect(done).toHaveBeenCalledWith(1))
    expect(calls).toHaveLength(1)
    expect(calls[0]).toMatchObject({
      method: 'POST',
      path: '/team/staff/3/blocks',
      body: { starts_at: '2026-12-24 14:00', ends_at: '2026-12-24 14:30', recurrence: null, weekdays: null, note: 'Médico' },
    })
  })

  it.each(['14:00', '13:00'])('shows an error and sends nothing when the end is %s', async (end) => {
    // Arrange
    const { calls } = renderSheet(FREE)
    await fireEvent.update(field('Fim'), end)

    // Act
    await fireEvent.click(button('Salvar'))

    // Assert
    expect(screen.getByRole('alert').textContent).toContain('O fim do bloqueio precisa ser depois do início.')
    expect(calls).toHaveLength(0)
  })

  it.each(['Início', 'Fim'])('asks for both times, not for a day, when "%s" is empty', async (label) => {
    // Arrange
    const { calls } = renderSheet(FREE)
    await fireEvent.update(field(label), '')

    // Act
    await fireEvent.click(button('Salvar'))

    // Assert
    expect(screen.getByRole('alert').textContent).toBe('Informe o início e o fim.')
    expect(calls).toHaveLength(0)
  })

  it('shows the interval and unblocks on "Desbloquear"', async () => {
    // Arrange
    const { calls, done } = renderSheet(blocked())

    // Act
    await fireEvent.click(button('Desbloquear'))

    // Assert
    expect(screen.getByText('11:00 às 12:00')).toBeTruthy()
    expect(screen.getByText('Curso')).toBeTruthy()
    await vi.waitFor(() => expect(done).toHaveBeenCalledWith(null))
    expect(calls[0]).toMatchObject({ method: 'DELETE', path: '/team/staff/3/blocks/9' })
  })

  it.each([
    { kind: 'one-off', overrides: {}, weekly: false, multiDay: false },
    { kind: 'weekly', overrides: { recurring: true }, weekly: true, multiDay: false },
    { kind: 'multi-day', overrides: { multiDay: true }, weekly: false, multiDay: true },
  ])('warns what unblocking a $kind block removes', ({ overrides, weekly, multiDay }) => {
    // Arrange & Act
    renderSheet(blocked(overrides))

    // Assert
    expect(screen.queryByText(/remove todas as semanas/) !== null).toBe(weekly)
    expect(screen.queryByText(/remove o bloqueio inteiro/) !== null).toBe(multiDay)
  })

  it.each([
    ['Salvar', FREE],
    ['Desbloquear', blocked()],
  ])('disables "%s" while sending, so a double tap sends once', async (name, sheet) => {
    // Arrange
    const { calls, done } = renderSheet(sheet)

    // Act
    void fireEvent.click(button(name))
    await fireEvent.click(button(name))
    const disabledWhileSending = button(name).disabled

    // Assert
    expect(disabledWhileSending).toBe(true)
    await vi.waitFor(() => expect(done).toHaveBeenCalledTimes(1))
    expect(calls).toHaveLength(1)
  })

  it('limits the height of the content and scrolls inside it', () => {
    // Arrange & Act
    renderSheet(FREE)

    // Assert
    const content = screen.getByTestId('agenda-sheet-content')
    expect(content.className).toContain('max-h-[70dvh]')
    expect(content.className).toContain('overflow-y-auto')
  })
})
