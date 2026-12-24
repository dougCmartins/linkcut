import { afterEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen, waitFor, within } from '@testing-library/vue'
import { defineComponent, h } from 'vue'
import { RouterView } from 'vue-router'
import { installFakeSettingsApi, createTestSettings } from '@/Domain/Settings/__tests__/fakeSettingsApi'
import { useAppointmentNewStore } from '../appointmentNew.store'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import { addDays, formatLongDate, fromIsoDate, toIsoDate } from '@/utils/date'
import { envelope, type FakeHandler } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'

const permissions = (seePrices: boolean) => ({
  see_prices: seePrices,
  see_own_commission: true,
  see_unit_agenda: true,
  manage_own_blocks: false,
})
const member = (id: number, userId: number, name: string, seePrices = true) => ({
  id,
  tenant_id: 3,
  user_id: userId,
  name,
  avatar: null,
  active: true,
  pending_invite: false,
  permissions: permissions(seePrices),
})

const CREATED = {
  id: 77,
  client_name: 'Bruno Lima',
  client_whatsapp: '11999990000',
  service_id: 1,
  service_name: 'Corte',
  duration_minutes: 45,
  date: '2026-12-21',
  starts_at: '09:00',
  ends_at: '09:45',
  status: 'confirmed',
  client_distance_meters: null,
  service_ids: [1],
  price_in_cents: 5000,
  client_notes: null,
  staff_id: 2,
}

interface Options {
  role?: 'owner' | 'barber'
  seePrices?: boolean
  hidePrices?: boolean
  noServices?: boolean
  noTeamRecord?: boolean
  routes?: Record<string, FakeHandler>
  query?: Record<string, string>
}

async function renderScreen(options: Options = {}) {
  const role = options.role ?? 'owner'
  const settings = createTestSettings()
  if (options.noServices) settings.schedule.services = []
  if (options.hidePrices) settings.schedule.services = settings.schedule.services.map((s) => ({ ...s, priceInCents: null as unknown as number }))
  const team = [member(1, 7, 'Dona Rafa'), member(2, 8, 'Bruno', options.seePrices ?? false)]
  const { calls } = installFakeSettingsApi(settings, {
    'GET /team/staff': () => ({ status: 200, body: options.noTeamRecord ? [member(1, 7, 'Dona Rafa')] : team }),
    'GET /schedule/free-times': () => ({ status: 200, body: { staff_id: 2, date: '2026-12-21', is_open: true, times: ['09:00', '09:30'] } }),
    'GET /schedule/clients': () => ({
      status: 200,
      body: [{ name: 'Bruno Lima', whatsapp: '11999990000', email: 'b@x.com' }],
    }),
    'POST /schedule/appointments': () => ({
      status: 201,
      body: { ...CREATED, price_in_cents: options.hidePrices ? null : 5000 },
    }),
    'POST /schedule/appointments/series': () => ({
      status: 201,
      body: {
        series_id: 7,
        created: [CREATED, { ...CREATED, id: 78, date: '2027-01-04', series_id: 7 }],
        skipped: [{ date: '2026-12-28', code: 'SLOT_UNAVAILABLE' }],
      },
    }),
    ...options.routes,
  })
  const rendered = renderWithPlugins(
    defineComponent({ render: () => h(RouterView) }),
    {},
    () => {
      useAuthStore().startSession({
        accessToken: 'a',
        refreshToken: 'r',
        accessExpiresAt: Date.now() + 60_000,
        refreshExpiresAt: Date.now() + 120_000,
        user: { id: role === 'owner' ? 7 : 8, tenantId: 3, name: role, email: `${role}@example.com`, phoneMasked: null, role, twoFactorChannel: null },
      })
    },
  )
  await rendered.router.push({ path: '/painel/agenda/novo', query: options.query })
  await rendered.router.isReady()
  await screen.findByRole('heading', { name: 'Novo agendamento' })
  await waitFor(() => expect(screen.queryByRole('status')).toBeNull())
  return { ...rendered, calls }
}

async function pickDay() {
  const days = within(screen.getByRole('radiogroup', { name: 'Dia' })).getAllByRole('radio')
  await fireEvent.click(days[1]!)
}

async function fillClient() {
  await fireEvent.update(screen.getByLabelText('Nome do cliente'), 'Bruno Lima')
  await fireEvent.update(screen.getByLabelText('WhatsApp'), '11999990000')
}

async function fillAsOwner() {
  await fireEvent.click(await screen.findByRole('radio', { name: /Bruno/ }))
  await fireEvent.click(screen.getByRole('checkbox', { name: /Corte/ }))
  await pickDay()
  await fireEvent.click(await screen.findByRole('radio', { name: '09:00' }))
  await fillClient()
}

describe('AppointmentNewView', () => {
  afterEach(() => {
    vi.useRealTimers()
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('AC77: the barber has the own professional fixed and no fit-in option; the owner picks the professional', async () => {
    // Arrange / Act
    await renderScreen({ role: 'barber' })

    // Assert
    expect(screen.getByText('Bruno')).toBeTruthy()
    expect(screen.queryByRole('radiogroup', { name: 'Profissional' })).toBeNull()
    expect(screen.queryByRole('switch', { name: 'Encaixe' })).toBeNull()
  })

  it('AC77: the owner picks the professional and sees the fit-in switch', async () => {
    // Arrange / Act
    await renderScreen({ role: 'owner' })

    // Assert
    expect(await screen.findByRole('radiogroup', { name: 'Profissional' })).toBeTruthy()
    expect(screen.queryByRole('radio', { name: /Qualquer/ })).toBeNull()
    expect(screen.getByRole('switch', { name: 'Encaixe' })).toBeTruthy()
  })

  it('AC78: books with the exact body, the time comes from the free times, and shows the result', async () => {
    // Arrange
    const { calls } = await renderScreen()
    await fillAsOwner()

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Agendar' }))

    // Assert
    await screen.findByText('Agendamento criado.')
    expect(screen.getByText(/segunda-feira, 21 de dezembro, às 09:00/)).toBeTruthy()
    const free = calls.find((call) => call.path.startsWith('/schedule/free-times'))!
    expect(free.query.get('staff_id')).toBe('2')
    expect(free.query.getAll('service_ids[]')).toEqual(['1'])
    const post = calls.find((call) => call.method === 'POST' && call.path === '/schedule/appointments')!
    expect(post.body).toEqual({
      staff_id: 2,
      service_ids: [1],
      date: post.body!.date,
      time: '09:00',
      client_name: 'Bruno Lima',
      client_whatsapp: '11999990000',
      client_email: null,
      fit_in: false,
    })
    expect(String(post.body!.date)).toMatch(/^\d{4}-\d{2}-\d{2}$/)
  })

  it('AC79: fit-in swaps the free times for a time field, warns and sends fit_in true', async () => {
    // Arrange
    const { calls } = await renderScreen()
    await fireEvent.click(await screen.findByRole('radio', { name: /Bruno/ }))
    await fireEvent.click(screen.getByRole('checkbox', { name: /Corte/ }))
    await pickDay()
    await screen.findByRole('radio', { name: '09:00' })

    // Act
    await fireEvent.click(screen.getByRole('switch', { name: 'Encaixe' }))
    await fireEvent.update(screen.getByLabelText('Hora do encaixe'), '23:00')
    await fillClient()
    await fireEvent.click(screen.getByRole('button', { name: 'Agendar' }))

    // Assert
    expect(screen.queryByRole('radiogroup', { name: 'Horário' })).toBeNull()
    await screen.findByText('Agendamento criado.')
    const post = calls.find((call) => call.method === 'POST')!
    expect(post.body).toMatchObject({ fit_in: true, time: '23:00' })
  })

  it('AC79: shows the warning about clashes and working hours when fit-in is on', async () => {
    // Arrange
    await renderScreen()
    expect(screen.queryByText('Ignora choque de horário e jornada.')).toBeNull()

    // Act
    await fireEvent.click(screen.getByRole('switch', { name: 'Encaixe' }))

    // Assert
    expect(screen.getByText('Ignora choque de horário e jornada.')).toBeTruthy()
  })

  it('AC80: searches clients from 2 characters (with delay), fills the fields and keeps typing by hand possible', async () => {
    // Arrange
    vi.useFakeTimers({ shouldAdvanceTime: true })
    const { calls } = await renderScreen()
    const search = screen.getByLabelText('Buscar cliente')

    // Act
    await fireEvent.update(search, 'B')
    await vi.advanceTimersByTimeAsync(500)
    const callsWithOne = calls.filter((call) => call.path.startsWith('/schedule/clients')).length
    await fireEvent.update(search, 'Br')
    await vi.advanceTimersByTimeAsync(500)
    await fireEvent.click(await screen.findByRole('button', { name: /Bruno Lima/ }))

    // Assert
    expect(callsWithOne).toBe(0)
    expect(calls.filter((call) => call.path.startsWith('/schedule/clients?q=Br'))).toHaveLength(1)
    expect((screen.getByLabelText('Nome do cliente') as HTMLInputElement).value).toBe('Bruno Lima')
    expect((screen.getByLabelText('WhatsApp') as HTMLInputElement).value).toBe('11999990000')
    expect((screen.getByLabelText('E-mail (opcional)') as HTMLInputElement).value).toBe('b@x.com')
    expect(screen.getByText('Sem e-mail, o cliente não recebe o aviso do agendamento.')).toBeTruthy()
    await fireEvent.update(screen.getByLabelText('Nome do cliente'), 'Outro nome')
    expect((screen.getByLabelText('Nome do cliente') as HTMLInputElement).value).toBe('Outro nome')
  })

  it('AC82: on SLOT_UNAVAILABLE keeps the data and shows the alert', async () => {
    // Arrange
    await renderScreen({ routes: { 'POST /schedule/appointments': () => envelope('SLOT_UNAVAILABLE', 409) } })
    await fillAsOwner()

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Agendar' }))

    // Assert
    expect((await screen.findByRole('alert')).textContent).toContain('Este horário acabou de ser ocupado')
    expect((screen.getByLabelText('Nome do cliente') as HTMLInputElement).value).toBe('Bruno Lima')
    expect(screen.getByRole('radio', { name: '09:00' }).getAttribute('aria-checked')).toBe('true')
  })

  it('AC82: an error from the free times search shows the alert and keeps the filled fields', async () => {
    // Arrange
    await renderScreen({ routes: { 'GET /schedule/free-times': () => envelope('STAFF_SERVICE_UNAVAILABLE', 409) } })
    await fillClient()

    // Act
    await fireEvent.click(await screen.findByRole('radio', { name: /Bruno/ }))
    await fireEvent.click(screen.getByRole('checkbox', { name: /Corte/ }))
    await pickDay()

    // Assert
    expect((await screen.findByRole('alert')).textContent).toContain('Este barbeiro não faz')
    expect((screen.getByLabelText('Nome do cliente') as HTMLInputElement).value).toBe('Bruno Lima')
    expect(screen.getByRole('checkbox', { name: /Corte/ }).getAttribute('aria-checked')).toBe('true')
  })

  it('AC83: after booking, offers "Avisar no WhatsApp" with the first name, day and time', async () => {
    // Arrange
    await renderScreen()
    await fillAsOwner()

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Agendar' }))

    // Assert
    const link = (await screen.findByRole('link', { name: 'Avisar no WhatsApp' })) as HTMLAnchorElement
    const text = decodeURIComponent(link.href.split('?text=')[1]!)
    expect(link.href).toContain('https://wa.me/5511999990000')
    expect(text).toContain('Oi, Bruno!')
    expect(text).toContain('21 de dezembro')
    expect(text).toContain('09:00')
  })

  it('AC87: every field is found by its label', async () => {
    // Arrange / Act
    await renderScreen()

    // Assert
    for (const label of ['Buscar cliente', 'Nome do cliente', 'WhatsApp', 'E-mail (opcional)']) {
      expect(screen.getByLabelText(label)).toBeTruthy()
    }
    expect(screen.getByRole('radiogroup', { name: 'Dia' })).toBeTruthy()
    expect(screen.getByRole('switch', { name: 'Encaixe' })).toBeTruthy()
    expect(screen.getByRole('button', { name: 'Agendar' })).toBeTruthy()
  })

  it('AC-T7b: a unit without services shows the empty state', async () => {
    // Arrange / Act
    await renderScreen({ noServices: true })

    // Assert
    expect(await screen.findByText('Cadastre um serviço antes de agendar.')).toBeTruthy()
  })

  it('AC-T7b: a closed day shows "fechado"', async () => {
    // Arrange
    await renderScreen({ routes: { 'GET /schedule/free-times': () => ({ status: 200, body: { staff_id: 2, date: 'x', is_open: false, times: [] } }) } })

    // Act
    await fireEvent.click(await screen.findByRole('radio', { name: /Bruno/ }))
    await fireEvent.click(screen.getByRole('checkbox', { name: /Corte/ }))
    await pickDay()

    // Assert
    expect(await screen.findByText('Fechado neste dia.')).toBeTruthy()
  })

  it('AC-T7b: an open day with no free time shows "tudo ocupado"', async () => {
    // Arrange
    await renderScreen({ routes: { 'GET /schedule/free-times': () => ({ status: 200, body: { staff_id: 2, date: 'x', is_open: true, times: [] } }) } })

    // Act
    await fireEvent.click(await screen.findByRole('radio', { name: /Bruno/ }))
    await fireEvent.click(screen.getByRole('checkbox', { name: /Corte/ }))
    await pickDay()

    // Assert
    expect(await screen.findByText('Tudo ocupado neste dia.')).toBeTruthy()
  })

  it('AC-T7b: shows a status while the free times and the client search load', async () => {
    // Arrange
    await renderScreen()

    // Act
    useAppointmentNewStore().isLoadingTimes = true
    useAppointmentNewStore().isSearching = true

    // Assert
    expect((await screen.findByText('Buscando horários…')).getAttribute('role')).toBe('status')
    expect(screen.getByText('Buscando clientes…').getAttribute('role')).toBe('status')
  })

  it('AC-T7c: the barber without seePrices sees no money, before and after booking', async () => {
    // Arrange
    const { container } = await renderScreen({ role: 'barber', seePrices: false, hidePrices: true })

    // Act
    const before = container.textContent ?? ''
    await fireEvent.click(screen.getByRole('checkbox', { name: /Corte/ }))
    await pickDay()
    await fireEvent.click(await screen.findByRole('radio', { name: '09:00' }))
    await fillClient()
    const selected = container.textContent ?? ''
    await fireEvent.click(screen.getByRole('button', { name: 'Agendar' }))
    await screen.findByText('Agendamento criado.')

    // Assert
    expect(before).not.toContain('R$')
    expect(selected).not.toContain('R$')
    expect(container.textContent).not.toContain('R$')
  })

  it('AC-T7c: the barber with seePrices sees the price of each service', async () => {
    // Arrange / Act
    const { container } = await renderScreen({ role: 'barber', seePrices: true })

    // Assert
    expect(container.textContent).toMatch(/R\$\s*50,00/)
  })

  it('AC-T7c: the owner sees the price of each service', async () => {
    // Arrange / Act
    const { container } = await renderScreen({ role: 'owner' })

    // Assert
    expect(container.textContent).toMatch(/R\$\s*50,00/)
  })

  it('AC-T7c: a barber with no team record counts as without the key', async () => {
    // Arrange / Act
    const { container } = await renderScreen({ role: 'barber', noTeamRecord: true })

    // Assert
    expect(container.textContent).not.toContain('R$')
    expect(screen.getByText('Seu usuário não está na equipe desta barbearia. Fale com a dona para poder agendar.')).toBeTruthy()
  })

  it('IMPORTANT 1: after "Novo agendamento" the barber is still the professional and sees free times again', async () => {
    // Arrange
    await renderScreen({ role: 'barber', seePrices: true })
    await fireEvent.click(screen.getByRole('checkbox', { name: /Corte/ }))
    await pickDay()
    await fireEvent.click(await screen.findByRole('radio', { name: '09:00' }))
    await fillClient()
    await fireEvent.click(screen.getByRole('button', { name: 'Agendar' }))
    await screen.findByText('Agendamento criado.')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Novo agendamento' }))
    await fireEvent.click(screen.getByRole('checkbox', { name: /Corte/ }))
    await pickDay()

    // Assert
    expect(await screen.findByRole('radio', { name: '09:00' })).toBeTruthy()
  })

  it('AC81: with "Repetir" on sends the series with periodicity and occurrences and lists created and skipped dates', async () => {
    // Arrange
    const { calls } = await renderScreen()
    await fillAsOwner()
    await fireEvent.click(screen.getByRole('switch', { name: 'Repetir' }))
    await fireEvent.click(screen.getByRole('radio', { name: 'A cada 2 semanas' }))
    await fireEvent.update(screen.getByLabelText('Quantidade de agendamentos'), '3')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Agendar' }))

    // Assert
    await screen.findByText('Série criada.')
    const post = calls.find((call) => call.method === 'POST' && call.path === '/schedule/appointments/series')!
    expect(post.body).toEqual({
      staff_id: 2,
      service_ids: [1],
      date: post.body!.date,
      time: '09:00',
      client_name: 'Bruno Lima',
      client_whatsapp: '11999990000',
      client_email: null,
      periodicity: 'biweekly',
      occurrences: 3,
    })
    expect(calls.some((call) => call.method === 'POST' && call.path === '/schedule/appointments')).toBe(false)
    expect(screen.getByText(/segunda-feira, 4 de janeiro, 09:00/)).toBeTruthy()
    expect(screen.getByText(/28 de dezembro: Este horário acabou de ser ocupado/)).toBeTruthy()
  })

  it('AC83: after a series offers "Avisar no WhatsApp" listing the booked dates', async () => {
    // Arrange
    await renderScreen()
    await fillAsOwner()
    await fireEvent.click(screen.getByRole('switch', { name: 'Repetir' }))

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Agendar' }))

    // Assert
    const link = (await screen.findByRole('link', { name: 'Avisar no WhatsApp' })) as HTMLAnchorElement
    const text = decodeURIComponent(link.href.split('?text=')[1]!)
    expect(text).toContain('Oi, Bruno!')
    expect(text).toContain('- segunda-feira, 21 de dezembro')
    expect(text).toContain('- segunda-feira, 4 de janeiro')
  })

  it('AC82: a series refused by the API keeps the data and shows the alert', async () => {
    // Arrange
    await renderScreen({ routes: { 'POST /schedule/appointments/series': () => envelope('SLOT_UNAVAILABLE', 409) } })
    await fillAsOwner()
    await fireEvent.click(screen.getByRole('switch', { name: 'Repetir' }))
    await fireEvent.update(screen.getByLabelText('Quantidade de agendamentos'), '5')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Agendar' }))

    // Assert
    expect((await screen.findByRole('alert')).textContent).toContain('Este horário acabou de ser ocupado')
    expect((screen.getByLabelText('Nome do cliente') as HTMLInputElement).value).toBe('Bruno Lima')
    expect((screen.getByLabelText('Quantidade de agendamentos') as HTMLInputElement).value).toBe('5')
    expect(screen.getByRole('radio', { name: '09:00' }).getAttribute('aria-checked')).toBe('true')
  })

  it('AC-T11a: with fit-in on "Repetir" is disabled, and turning fit-in on drops a "Repetir" already on', async () => {
    // Arrange
    await renderScreen()
    await fireEvent.click(screen.getByRole('switch', { name: 'Repetir' }))
    expect(screen.getByLabelText('Quantidade de agendamentos')).toBeTruthy()

    // Act
    await fireEvent.click(screen.getByRole('switch', { name: 'Encaixe' }))

    // Assert
    const repeat = screen.getByRole('switch', { name: 'Repetir' })
    expect(repeat.matches(':disabled')).toBe(true)
    expect(repeat.getAttribute('aria-checked')).toBe('false')
    expect(screen.queryByLabelText('Quantidade de agendamentos')).toBeNull()
  })

  it('AC81: a quantity outside 2 to 12 blocks the submit', async () => {
    // Arrange
    await renderScreen()
    await fillAsOwner()
    await fireEvent.click(screen.getByRole('switch', { name: 'Repetir' }))

    // Act
    await fireEvent.update(screen.getByLabelText('Quantidade de agendamentos'), '13')

    // Assert
    expect((screen.getByRole('button', { name: 'Agendar' }) as HTMLButtonElement).disabled).toBe(true)
  })
})

describe('AppointmentNewView: opened from the grid', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  const inDays = (days: number) => addDays(toIsoDate(new Date()), days)
  const checkedDay = () => within(screen.getByRole('radiogroup', { name: 'Dia' })).queryByRole('radio', { checked: true })
  const dayCount = () => within(screen.getByRole('radiogroup', { name: 'Dia' })).getAllByRole('radio').length
  const checked = (name: string | RegExp) => screen.getByRole('radio', { name }).getAttribute('aria-checked')
  const service = () => screen.getByRole('checkbox', { name: /Corte/ })
  const freeTimeCalls = (calls: { path: string }[]) => calls.filter((call) => call.path.startsWith('/schedule/free-times'))

  it('AC-T16a: fills the professional, the day and the time of the query', async () => {
    // Arrange
    const date = inDays(1)
    const { calls } = await renderScreen({ query: { staff: '2', date, time: '09:30' } })
    const hintBefore = await screen.findByText(/Horário da agenda: 09:30/)

    // Act
    await fireEvent.click(service())

    // Assert
    expect(hintBefore).toBeTruthy()
    await waitFor(() => expect(checked('09:30')).toBe('true'))
    expect(checked(/Bruno/)).toBe('true')
    expect(checkedDay()).toBeTruthy()
    expect(freeTimeCalls(calls)[0]!.path).toContain(`staff_id=2&date=${date}`)
    expect(screen.queryByText(/Horário da agenda/)).toBeNull()
  })

  it('AC-T16a: keeps a day past the booking window, shown with its month', async () => {
    // Arrange
    const date = inDays(90)
    const { calls } = await renderScreen({ query: { staff: '2', date, time: '09:00' } })
    const window = createTestSettings().schedule.bookingWindowDays

    // Act
    await fireEvent.click(service())
    await screen.findByRole('radio', { name: '09:00' })

    // Assert
    expect(dayCount()).toBe(window + 1)
    expect(checkedDay()).toBeTruthy()
    expect(freeTimeCalls(calls)[0]!.path).toContain(`date=${date}`)
    expect(screen.getByText(new RegExp(formatLongDate(fromIsoDate(date)), 'i'))).toBeTruthy()
  })

  it('AC-T16a: does not choose a time that is no longer free, and says so', async () => {
    // Arrange
    await renderScreen({ query: { staff: '2', date: inDays(1), time: '15:00' } })

    // Act
    await fireEvent.click(service())
    await screen.findByRole('radio', { name: '09:00' })

    // Assert
    expect(await screen.findByText('15:00 não está livre. Escolha outro horário.')).toBeTruthy()
    expect(within(screen.getByRole('radiogroup', { name: 'Horário' })).queryByRole('radio', { checked: true })).toBeNull()
  })

  it('AC-T16a: a time picked by the user is not replaced by the one of the query', async () => {
    // Arrange
    await renderScreen({ query: { staff: '2', date: inDays(1), time: '09:30' } })
    await fireEvent.click(service())
    await fireEvent.click(await screen.findByRole('radio', { name: '09:00' }))

    // Act: the services change and the times are looked up again.
    await fireEvent.click(screen.getByRole('checkbox', { name: /Barba/ }))
    await screen.findByRole('radio', { name: '09:00' })

    // Assert
    expect(checked('09:30')).toBe('false')
  })

  it('AC-T16a: turning fit-in on keeps the time of the query', async () => {
    // Arrange
    await renderScreen({ query: { staff: '2', date: inDays(1), time: '15:00' } })

    // Act
    await fireEvent.click(screen.getByRole('switch', { name: 'Encaixe' }))

    // Assert
    await waitFor(() => expect((screen.getByLabelText('Hora do encaixe') as HTMLInputElement).value).toBe('15:00'))
  })

  it.each([
    { kind: 'unknown values', query: { staff: '99', date: '2026-02-31', time: '25:00' } },
    { kind: 'texts', query: { staff: 'ana', date: 'amanhã', time: 'cedo' } },
    { kind: 'a past day', query: { date: '2020-01-01' } },
  ])('AC-T16a: ignores $kind without an error', async ({ query }) => {
    // Arrange / Act
    await renderScreen({ query: query as Record<string, string> })

    // Assert
    expect(screen.queryByRole('alert')).toBeNull()
    expect(within(screen.getByRole('radiogroup', { name: 'Profissional' })).queryByRole('radio', { checked: true })).toBeNull()
    expect(checkedDay()).toBeNull()
    expect(dayCount()).toBe(createTestSettings().schedule.bookingWindowDays)
    expect(screen.queryByText(/Horário da agenda/)).toBeNull()
  })

  it('AC-T16a: the barber stays the professional even with the staff of a colleague', async () => {
    // Arrange
    const { calls } = await renderScreen({ role: 'barber', query: { staff: '1', date: inDays(1), time: '09:00' } })

    // Act
    await fireEvent.click(service())

    // Assert
    await waitFor(() => expect(checked('09:00')).toBe('true'))
    expect(screen.getByText('Bruno')).toBeTruthy()
    expect(freeTimeCalls(calls)[0]!.path).toContain('staff_id=2&')
  })
})
