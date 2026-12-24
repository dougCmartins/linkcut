import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import { createPinia, setActivePinia } from 'pinia'
import AgendaActionSheet from '../AgendaActionSheet.vue'
import type { AgendaAppointment, AgendaBlock, AgendaColumn } from '../agendaGrid.model'
import type { AgendaSheet } from '../agendaSheetTarget'
import { i18n } from '@/i18n'
import { buildWhatsappUrl } from '@/utils/phone'
import { envelope, installFakeApi, type FakeHandler } from '@/utils/testFetch'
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

describe('AgendaActionSheet: book here', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('AC88: a free time offers "Agendar aqui" with staff, date and time, besides blocking', () => {
    // Arrange & Act
    renderSheet(FREE)

    // Assert
    const link = screen.getByRole('link', { name: 'Agendar aqui' })
    expect(link.getAttribute('href')).toBe('/painel/agenda/novo?staff=3&date=2026-12-24&time=14:00')
    expect(button('Salvar')).toBeTruthy()
  })

  it('M1: keeps the focus on the sheet, not on "Agendar aqui", when the block is refused', async () => {
    // Arrange
    installFakeApi({ 'POST /team/staff/:staffId/blocks': () => envelope('STAFF_FORBIDDEN', 403) })
    renderWithPlugins(AgendaActionSheet, { props: { sheet: FREE, date: '2026-12-24', done: vi.fn() } })
    const dialog = screen.getByRole('dialog')
    await vi.waitFor(() => expect(document.activeElement).toBe(dialog))
    // The browser drops the focus of a button disabled while sending; jsdom does not, so it is dropped here.
    dialog.blur()

    // Act
    await fireEvent.click(button('Salvar'))
    await screen.findByRole('alert')

    // Assert
    await vi.waitFor(() => expect(document.activeElement).toBe(dialog))
  })

  it('AC88: a block has no "Agendar aqui"', () => {
    // Arrange & Act
    renderSheet(blocked())

    // Assert
    expect(screen.queryByRole('link', { name: 'Agendar aqui' })).toBeNull()
  })
})

describe('AgendaActionSheet: series', () => {
  beforeEach(() => setActivePinia(createPinia()))
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  const occurrence: AgendaAppointment = {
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
    seriesId: 4,
  }

  function renderSeries(overrides: Partial<AgendaAppointment> = {}, answer: ReturnType<FakeHandler> = envelopeOrResult()) {
    const api = installFakeApi({ 'POST /schedule/series/:id/cancel': () => answer })
    const sheet: AgendaSheet = { mode: 'appointment', column, appointment: { ...occurrence, ...overrides } }
    renderWithPlugins(AgendaActionSheet, { props: { sheet, date: '2026-12-24', done: vi.fn() } })
    return api
  }

  function envelopeOrResult(cancelled = 3, kept = 1) {
    return { status: 200, body: { cancelled, kept } }
  }

  const SERIES = 'Cancelar a série…'
  const SEND = 'Cancelar os horários'
  const AGAIN = 'Toque de novo para confirmar'
  const message = (link: HTMLElement) => decodeURIComponent(link.getAttribute('href')!.split('?text=')[1]!)

  async function confirmSeries(): Promise<void> {
    await fireEvent.click(button(SEND))
    await fireEvent.click(button(AGAIN))
  }

  it('AC88: an occurrence of a series offers "Cancelar esta" and "Cancelar a série…"', () => {
    // Arrange & Act
    renderSeries()

    // Assert
    expect(button('Cancelar esta')).toBeTruthy()
    expect(button(SERIES).getAttribute('aria-expanded')).toBe('false')
    expect(screen.queryByRole('button', { name: 'Cancelar agendamento' })).toBeNull()
  })

  it.each([
    { why: 'may not cancel', overrides: { canCancel: false } },
    { why: 'is not of a series', overrides: { seriesId: null } },
  ])('AC-T16b: has no series option when the user $why', ({ overrides }) => {
    // Arrange & Act
    renderSeries(overrides)

    // Assert
    expect(screen.queryByRole('button', { name: SERIES })).toBeNull()
  })

  it('AC-T16b: asks to confirm, then cancels the whole series and tells the counts', async () => {
    // Arrange
    const { calls } = renderSeries()
    await fireEvent.click(button(SERIES))

    // Act
    await fireEvent.click(button(SEND))
    const sentOnFirstTap = calls.length
    const prompt = screen.getByTestId('agenda-sheet-prompt').textContent?.trim()
    button(AGAIN).focus()
    await fireEvent.click(button(AGAIN))

    // Assert
    expect(sentOnFirstTap).toBe(0)
    expect(prompt).toBe(`${AGAIN}. Vai cancelar a série: tudo a partir de hoje.`)
    const result = screen.getByTestId('agenda-sheet-series-result')
    await vi.waitFor(() => expect(result.textContent?.trim()).toBe('Cancelados: 3. Mantidos: 1.'))
    expect(result.getAttribute('aria-live')).toBe('polite')
    expect(calls).toEqual([expect.objectContaining({ method: 'POST', path: '/schedule/series/4/cancel', body: {} })])
    expect(screen.queryByRole('button', { name: SEND })).toBeNull()
    const link = screen.getByRole('link', { name: 'Avisar no WhatsApp' })
    expect(message(link)).toBe(
      'Oi, Rui! Passando para avisar que cancelamos 3 dos seus horários das 10:00. Me chame se quiser conferir se ficou algum marcado.',
    )
    await vi.waitFor(() => expect(document.activeElement).toBe(link))
  })

  it('AC-T16b: cancels only the period, which starts on the day of the occurrence', async () => {
    // Arrange
    const { calls } = renderSeries({}, envelopeOrResult(3, 0))
    await fireEvent.click(button(SERIES))
    await fireEvent.click(screen.getByRole('radio', { name: 'Um período' }))
    const from = field('De').value
    await fireEvent.update(field('Até (opcional)'), '2027-01-07')

    // Act
    await confirmSeries()

    // Assert
    expect(from).toBe('2026-12-24')
    const link = await screen.findByRole('link', { name: 'Avisar no WhatsApp' })
    expect(calls[0]?.body).toEqual({ from_date: '2026-12-24', to_date: '2027-01-07' })
    expect(message(link)).toContain('de quinta-feira, 24 de dezembro até quinta-feira, 7 de janeiro')
  })

  it.each([
    { from: '', to: '', error: 'Informe a data inicial.' },
    { from: '2026-12-24', to: '2026-12-23', error: 'A data final não pode ser antes da inicial.' },
  ])('AC-T16b: sends nothing for the period "$from" to "$to"', async ({ from, to, error }) => {
    // Arrange
    const { calls } = renderSeries()
    await fireEvent.click(button(SERIES))
    await fireEvent.click(screen.getByRole('radio', { name: 'Um período' }))
    await fireEvent.update(field('De'), from)
    await fireEvent.update(field('Até (opcional)'), to)

    // Act
    await fireEvent.click(button(SEND))

    // Assert
    expect(screen.getByRole('alert').textContent).toBe(error)
    expect(screen.queryByRole('button', { name: AGAIN })).toBeNull()
    expect(calls).toHaveLength(0)
  })

  it('I1: claims every upcoming time only when nothing was kept', async () => {
    // Arrange
    renderSeries({}, envelopeOrResult(3, 0))
    await fireEvent.click(button(SERIES))

    // Act
    await confirmSeries()

    // Assert
    const link = await screen.findByRole('link', { name: 'Avisar no WhatsApp' })
    expect(message(link)).toBe('Oi, Rui! Passando para avisar que seus próximos horários das 10:00 foram cancelados.')
  })

  it('I2: refuses a half-typed date, also between the two taps', async () => {
    // Arrange
    const { calls } = renderSeries()
    await fireEvent.click(button(SERIES))
    await fireEvent.click(screen.getByRole('radio', { name: 'Um período' }))
    await fireEvent.click(button(SEND))
    // What the browser reports for "07/01/aaaa": an empty value and badInput.
    Object.defineProperty(field('Até (opcional)'), 'validity', { value: { badInput: true }, configurable: true })

    // Act
    await fireEvent.click(button(AGAIN))

    // Assert
    expect(screen.getByRole('alert').textContent).toBe('Data incompleta. Complete ou apague.')
    expect(button(SEND)).toBeTruthy()
    expect(screen.getByTestId('agenda-sheet-prompt').textContent?.trim()).toBe('')
    expect(calls).toHaveLength(0)
  })

  it.each([
    { period: false, to: '', scope: 'tudo a partir de hoje' },
    { period: true, to: '', scope: 'a partir de quinta-feira, 24 de dezembro' },
    { period: true, to: '2027-01-07', scope: 'de quinta-feira, 24 de dezembro até quinta-feira, 7 de janeiro' },
  ])('I2: says "$scope" before the second tap', async ({ period, to, scope }) => {
    // Arrange
    renderSeries()
    await fireEvent.click(button(SERIES))
    if (period) {
      await fireEvent.click(screen.getByRole('radio', { name: 'Um período' }))
      await fireEvent.update(field('Até (opcional)'), to)
    }

    // Act
    await fireEvent.click(button(SEND))

    // Assert
    expect(screen.getByTestId('agenda-series-warning').textContent).toBe(`Vai cancelar a série: ${scope}.`)
    expect(screen.getByTestId('agenda-sheet-prompt').textContent).toContain(scope)
  })

  it('M2: announces the change from "this one" to the series and back', async () => {
    // Arrange
    renderSeries()
    const region = screen.getByTestId('agenda-sheet-prompt')
    await fireEvent.click(button(SERIES))
    await fireEvent.click(button('Cancelar esta'))
    const thisOne = region.textContent?.trim()

    // Act
    await fireEvent.click(button(SEND))
    const series = region.textContent?.trim()
    await fireEvent.click(button('Cancelar esta'))

    // Assert
    expect(thisOne).toBe('Toque de novo para cancelar só esta')
    expect(series).toBe(`${AGAIN}. Vai cancelar a série: tudo a partir de hoje.`)
    expect(region.textContent?.trim()).toBe(thisOne)
  })

  it('AC-T16b: only one cancellation waits for the second tap', async () => {
    // Arrange
    const { calls } = renderSeries()
    await fireEvent.click(button(SERIES))
    await fireEvent.click(button(SEND))

    // Act
    await fireEvent.click(button('Cancelar esta'))
    const afterThis = screen.getAllByRole('button', { name: AGAIN }).length
    await fireEvent.click(button(SEND))

    // Assert
    expect(afterThis).toBe(1)
    expect(screen.getAllByRole('button', { name: AGAIN })).toHaveLength(1)
    expect(button('Cancelar esta')).toBeTruthy()
    expect(calls).toHaveLength(0)
  })

  it('AC-T16b: a change of choice asks to confirm again', async () => {
    // Arrange
    renderSeries()
    await fireEvent.click(button(SERIES))
    await fireEvent.click(button(SEND))

    // Act
    await fireEvent.click(screen.getByRole('radio', { name: 'Um período' }))

    // Assert
    expect(button(SEND)).toBeTruthy()
    expect(screen.queryByRole('button', { name: AGAIN })).toBeNull()
  })

  it('AC-T16b: with nothing cancelled there is no WhatsApp message', async () => {
    // Arrange
    renderSeries({}, envelopeOrResult(0, 2))
    await fireEvent.click(button(SERIES))

    // Act
    await confirmSeries()

    // Assert
    expect(await screen.findByText('Cancelados: 0. Mantidos: 2.')).toBeTruthy()
    expect(screen.queryByRole('link')).toBeNull()
  })

  it('M8: a second cancel that cancels nothing keeps the message of the first', async () => {
    // Arrange
    let tries = 0
    installFakeApi({ 'POST /schedule/series/:id/cancel': () => envelopeOrResult(tries++ ? 0 : 3, 0) })
    const sheet: AgendaSheet = { mode: 'appointment', column, appointment: occurrence }
    renderWithPlugins(AgendaActionSheet, { props: { sheet, date: '2026-12-24', done: vi.fn() } })
    await fireEvent.click(button(SERIES))
    await confirmSeries()
    const first = message(await screen.findByRole('link', { name: 'Avisar no WhatsApp' }))

    // Act
    await fireEvent.click(button(SERIES))
    await confirmSeries()

    // Assert
    expect(await screen.findByText('Cancelados: 0. Mantidos: 0.')).toBeTruthy()
    expect(message(screen.getByRole('link', { name: 'Avisar no WhatsApp' }))).toBe(first)
  })

  it('M9: "Cancelar esta" on an occurrence cancels only that appointment', async () => {
    // Arrange
    const { calls } = installFakeApi({ 'POST /schedule/requests/:id/cancel': () => envelope('BOOKING_FORBIDDEN', 403) })
    const sheet: AgendaSheet = { mode: 'appointment', column, appointment: occurrence }
    renderWithPlugins(AgendaActionSheet, { props: { sheet, date: '2026-12-24', done: vi.fn() } })
    await fireEvent.click(button('Cancelar esta'))

    // Act
    await fireEvent.click(button(AGAIN))

    // Assert
    await screen.findByRole('alert')
    expect(calls.map((call) => `${call.method} ${call.path}`)).toEqual(['POST /schedule/requests/7/cancel'])
  })

  it('AC-T16b: shows the refusal of the API and keeps the choice to try again', async () => {
    // Arrange
    renderSeries({}, envelope('BOOKING_FORBIDDEN', 403))
    await fireEvent.click(button(SERIES))

    // Act
    await confirmSeries()

    // Assert
    expect((await screen.findByRole('alert')).textContent?.trim()).toBe(i18n.global.t('agendaGrid.series.forbidden'))
    expect(button(SEND).disabled).toBe(false)
    expect(screen.queryByRole('link')).toBeNull()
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
