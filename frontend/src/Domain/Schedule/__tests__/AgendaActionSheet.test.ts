import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import { createPinia, setActivePinia } from 'pinia'
import AgendaActionSheet from '../AgendaActionSheet.vue'
import type { AgendaAppointment, AgendaBlock, AgendaColumn } from '../agendaGrid.model'
import type { AgendaSheet } from '../agendaSheetTarget'
import { i18n } from '@/i18n'
import { buildWhatsappUrl } from '@/utils/phone'
import { envelope, installFakeApi } from '@/utils/testFetch'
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

describe('AgendaActionSheet: appointment', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  const appointment = (overrides: Partial<AgendaAppointment> = {}): AgendaAppointment => ({
    id: 7,
    staffId: 3,
    clientName: 'Rui Prado',
    clientWhatsapp: '11912345678',
    serviceName: 'Corte',
    startsAt: '10:00',
    endsAt: '10:30',
    status: 'confirmed',
    canCancel: true,
    canAnswer: false,
    isFitIn: false,
    seriesId: null,
    ...overrides,
  })

  const cancelledBody = {
    id: 7, client_name: 'Rui Prado', client_whatsapp: '11912345678', service_id: 1, service_name: 'Corte', duration_minutes: 30,
    date: '2026-12-24', starts_at: '10:00', ends_at: '10:30', status: 'cancelled', client_distance_meters: null,
  }

  function renderAppointment(overrides: Partial<AgendaAppointment> = {}, fail?: string) {
    const api = installFakeApi({
      'POST /schedule/requests/:id/cancel': () => (fail ? envelope(fail, 409) : { status: 200, body: cancelledBody }),
    })
    const sheet: AgendaSheet = { mode: 'appointment', column, appointment: appointment(overrides) }
    renderWithPlugins(AgendaActionSheet, { props: { sheet, date: '2026-12-24', done: vi.fn() } })
    return api
  }

  const CANCEL = 'Cancelar agendamento'
  const CONFIRM = 'Toque de novo para confirmar'
  const notifyLink = () => screen.queryByRole('link', { name: 'Avisar no WhatsApp' })

  async function cancelTwice(): Promise<void> {
    await fireEvent.click(button(CANCEL))
    await fireEvent.click(button(CONFIRM))
  }

  it('AC23: shows client, service, time and status, and asks to confirm on the first tap', async () => {
    // Arrange
    const { calls } = renderAppointment()

    // Act
    await fireEvent.click(button(CANCEL))

    // Assert
    expect(screen.getByRole('dialog', { name: 'Atendimento' })).toBeTruthy()
    for (const text of ['Rui Prado', 'Corte', '10:00 às 10:30', 'Confirmado']) expect(screen.getByText(text)).toBeTruthy()
    expect(button(CONFIRM).className).toContain('text-danger')
    expect(calls).toHaveLength(0)
  })

  it('AC23: cancels on the second tap, disabled while sending, and shows it cancelled', async () => {
    // Arrange
    const { calls } = renderAppointment()

    // Act
    await fireEvent.click(button(CANCEL))
    void fireEvent.click(button(CONFIRM))
    await Promise.resolve()
    const disabledWhileSending = button(CANCEL).disabled

    // Assert
    expect(disabledWhileSending).toBe(true)
    expect(await screen.findByText('Cancelado')).toBeTruthy()
    expect(screen.queryByRole('button', { name: CANCEL })).toBeNull()
    expect(calls).toEqual([expect.objectContaining({ method: 'POST', path: '/schedule/requests/7/cancel' })])
  })

  it.each(['completed', 'cancelled'] as const)('AC23: has no cancel button nor WhatsApp when %s', (status) => {
    // Arrange & Act
    renderAppointment({ status, canCancel: false })

    // Assert
    expect(screen.queryByRole('button', { name: CANCEL })).toBeNull()
    expect(notifyLink()).toBeNull()
  })

  it('M1: asks to confirm in a live region outside the button', async () => {
    // Arrange
    renderAppointment()
    const region = screen.getByTestId('agenda-sheet-prompt')
    const before = region.textContent?.trim()

    // Act
    await fireEvent.click(button(CANCEL))

    // Assert
    expect(before).toBe('')
    expect(region.textContent?.trim()).toBe(CONFIRM)
    expect(region.getAttribute('aria-live')).toBe('polite')
    expect(region.closest('button')).toBeNull()
    expect(button(CONFIRM).querySelector('[aria-live]')).toBeNull()
  })

  it.each([
    { contact: 'with', clientWhatsapp: '11912345678', target: () => notifyLink() },
    { contact: 'without', clientWhatsapp: null, target: () => screen.getByRole('dialog') },
  ])('M1: announces the cancellation and keeps the focus in the sheet $contact WhatsApp', async ({ clientWhatsapp, target }) => {
    // Arrange
    renderAppointment({ clientWhatsapp })
    const status = screen.getByRole('status')
    await fireEvent.click(button(CANCEL))
    button(CONFIRM).focus()

    // Act
    await fireEvent.click(button(CONFIRM))

    // Assert
    await vi.waitFor(() => expect(document.activeElement).toBe(target()))
    expect(status.textContent?.trim()).toBe('Cancelado')
    expect(status.closest('button')).toBeNull()
  })

  it('AC30: leaves the focus where it is when it moved elsewhere while sending', async () => {
    // Arrange
    renderAppointment()
    await fireEvent.click(button(CANCEL))

    // Act
    void fireEvent.click(button(CONFIRM))
    button('Fechar').focus()

    // Assert
    expect(await screen.findByRole('link', { name: 'Avisar no WhatsApp' })).toBeTruthy()
    expect(document.activeElement).toBe(button('Fechar'))
  })

  it('AC23b: offers "Avisar no WhatsApp" with the message after cancelling, and sends nothing else', async () => {
    // Arrange
    const { calls } = renderAppointment()
    const before = notifyLink()

    // Act
    await cancelTwice()

    // Assert
    expect(before).toBeNull()
    const link = await screen.findByRole('link', { name: 'Avisar no WhatsApp' })
    const message = 'Oi, Rui! Passando para avisar que seu horário de quinta-feira, 24 de dezembro, às 10:00, foi cancelado.'
    expect(link.getAttribute('href')).toBe(buildWhatsappUrl('11912345678', message))
    expect(calls).toHaveLength(1)
  })

  it('AC23b: without the client WhatsApp there is no button', async () => {
    // Arrange
    renderAppointment({ clientWhatsapp: null })

    // Act
    await cancelTwice()

    // Assert
    expect(await screen.findByText('Cancelado')).toBeTruthy()
    expect(notifyLink()).toBeNull()
  })

  it('AC-T10a: without can_cancel shows only the details', () => {
    // Arrange & Act
    renderAppointment({ canCancel: false, clientWhatsapp: null })

    // Assert
    for (const text of ['Rui Prado', 'Corte', '10:00 às 10:30', 'Confirmado']) expect(screen.getByText(text)).toBeTruthy()
    expect(screen.getAllByRole('button').map((item) => item.getAttribute('aria-label'))).toEqual(['Fechar'])
    expect(screen.queryByRole('link')).toBeNull()
  })

  it('offers only "Cancelar agendamento" for an occurrence of a series', () => {
    // Arrange & Act
    renderAppointment({ seriesId: 4 })

    // Assert
    expect(button(CANCEL)).toBeTruthy()
    expect(screen.queryByRole('button', { name: /série/i })).toBeNull()
  })

  it('shows the refusal, keeps the appointment and asks to confirm again', async () => {
    // Arrange
    renderAppointment({}, 'INVALID_STATUS_TRANSITION')

    // Act
    await cancelTwice()

    // Assert
    expect((await screen.findByRole('alert')).textContent).toContain('Este pedido já foi atualizado.')
    expect(screen.getByText('Confirmado')).toBeTruthy()
    expect(button(CANCEL).disabled).toBe(false)
    expect(notifyLink()).toBeNull()
  })

  it('M3: keeps the focus in the sheet when the API refuses the cancellation', async () => {
    // Arrange
    renderAppointment({}, 'INVALID_STATUS_TRANSITION')
    const dialog = screen.getByRole('dialog')
    await fireEvent.click(button(CANCEL))
    // The browser drops the focus of a button disabled while sending; jsdom does not, so it is dropped here.
    dialog.blur()
    const dropped = document.activeElement

    // Act
    await fireEvent.click(button(CONFIRM))

    // Assert
    expect(dropped).toBe(document.body)
    await vi.waitFor(() => expect(document.activeElement).toBe(dialog))
    expect(screen.getByRole('alert').textContent).toContain('Este pedido já foi atualizado.')
  })
})

describe('AgendaActionSheet: pending request', () => {
  beforeEach(() => setActivePinia(createPinia()))
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  const pending: AgendaAppointment = {
    id: 7,
    staffId: 3,
    clientName: 'Rui Prado',
    clientWhatsapp: '11912345678',
    serviceName: 'Corte',
    startsAt: '10:00',
    endsAt: '10:30',
    status: 'pending',
    canCancel: true,
    canAnswer: true,
    isFitIn: false,
    seriesId: null,
  }

  const answer = (status: string) => ({
    status: 200,
    body: {
      id: 7, client_name: 'Rui Prado', client_whatsapp: '11912345678', service_id: 1, service_name: 'Corte', duration_minutes: 30,
      date: '2026-12-24', starts_at: '10:00', ends_at: '10:30', status, client_distance_meters: null,
    },
  })

  function renderRequest(overrides: Partial<AgendaAppointment> = {}, fail?: { code: string; status: number }) {
    const api = installFakeApi({
      'PATCH /schedule/requests/:id/accept': () => (fail ? envelope(fail.code, fail.status) : answer('confirmed')),
      'PATCH /schedule/requests/:id/reject': () => (fail ? envelope(fail.code, fail.status) : answer('rejected')),
      'GET /schedule/grid': () => ({ status: 200, body: { date: '2026-12-24', columns: [] } }),
    })
    const sheet: AgendaSheet = { mode: 'appointment', column, appointment: { ...pending, ...overrides } }
    renderWithPlugins(AgendaActionSheet, { props: { sheet, date: '2026-12-24', done: vi.fn() } })
    return api
  }

  const ACCEPT = 'Confirmar'
  const REJECT = 'Recusar'
  const REJECT_AGAIN = 'Toque de novo para recusar'
  const CANCEL = 'Cancelar agendamento'
  const queryButton = (name: string) => screen.queryByRole('button', { name })

  it('B-0017: offers "Confirmar" and "Recusar", and no cancel, to who may answer', () => {
    // Arrange & Act
    renderRequest()

    // Assert
    expect(button(ACCEPT).className).not.toContain('text-danger')
    expect(button(REJECT).className).toContain('text-danger')
    expect(queryButton(CANCEL)).toBeNull()
  })

  it.each([
    { status: 'pending', canAnswer: false, canCancel: false },
    { status: 'confirmed', canAnswer: false, canCancel: true },
    { status: 'completed', canAnswer: false, canCancel: false },
    { status: 'cancelled', canAnswer: false, canCancel: false },
  ] as const)('B-0017: has no answer buttons when $status without can_answer', (flags) => {
    // Arrange & Act
    renderRequest(flags)

    // Assert
    expect(queryButton(ACCEPT)).toBeNull()
    expect(queryButton(REJECT)).toBeNull()
    expect(queryButton(CANCEL) !== null).toBe(flags.canCancel)
  })

  it('B-0017: confirms once on a double tap, busy while sending, then offers only the cancel', async () => {
    // Arrange
    const { calls } = renderRequest()

    // Act
    void fireEvent.click(button(ACCEPT))
    await fireEvent.click(button(ACCEPT))
    const busy = [button(ACCEPT).disabled, button(REJECT).disabled]

    // Assert
    expect(busy).toEqual([true, true])
    expect(await screen.findByText('Confirmado')).toBeTruthy()
    expect(button(CANCEL).disabled).toBe(false)
    expect(queryButton(ACCEPT)).toBeNull()
    expect(queryButton(REJECT)).toBeNull()
    expect(calls).toEqual([expect.objectContaining({ method: 'PATCH', path: '/schedule/requests/7/accept' })])
  })

  it('B-0017: tells a screen reader that the request was confirmed', async () => {
    // Arrange
    renderRequest()
    const status = screen.getByRole('status')
    const before = status.textContent?.trim()

    // Act
    await fireEvent.click(button(ACCEPT))

    // Assert: the same element changes its text, or it would not be read out.
    await vi.waitFor(() => expect(status.textContent?.trim()).toBe('Confirmado'))
    expect(before).toBe('Aguardando')
    expect(document.body.contains(status)).toBe(true)
  })

  it('B-0017: rejects only on the second tap, once', async () => {
    // Arrange
    const { calls } = renderRequest()

    // Act
    await fireEvent.click(button(REJECT))
    const sentOnFirstTap = calls.length
    void fireEvent.click(button(REJECT_AGAIN))
    await Promise.resolve()
    await fireEvent.click(button(REJECT))

    // Assert
    expect(sentOnFirstTap).toBe(0)
    await vi.waitFor(() => expect(queryButton(REJECT)).toBeNull())
    expect(queryButton(ACCEPT)).toBeNull()
    expect(calls).toEqual([expect.objectContaining({ method: 'PATCH', path: '/schedule/requests/7/reject' })])
  })

  it.each([
    { code: 'BOOKING_FORBIDDEN', status: 403, key: 'errors.api.bookingForbidden' },
    { code: 'INVALID_STATUS_TRANSITION', status: 409, key: 'agendaGrid.alreadyAnswered' },
  ])('B-0017: shows the refusal $code in the sheet and lets try again', async ({ code, status, key }) => {
    // Arrange
    renderRequest({}, { code, status })

    // Act
    await fireEvent.click(button(ACCEPT))

    // Assert
    expect((await screen.findByRole('alert')).textContent?.trim()).toBe(i18n.global.t(key))
    expect(button(ACCEPT).disabled).toBe(false)
  })
})
