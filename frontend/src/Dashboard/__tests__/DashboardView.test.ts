import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen, within } from '@testing-library/vue'
import DashboardView from '../DashboardView.vue'
import { renderWithPlugins } from '@/utils/testRender'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import { fetchMonthToDateFinances } from '@/Domain/Finance/monthToDate.api'
import { formatBRL } from '@/utils/currency'
import { createTestSettings, installFakeSettingsApi } from '@/Domain/Settings/__tests__/fakeSettingsApi'
import { emptyAddress } from '@/Domain/Settings/settings.model'
import { useSettingsStore } from '@/Domain/Settings/settings.store'
import { createFinanceRoutes, type RevenueRow } from '@/Domain/Finance/__tests__/fakeFinanceApi'
import { createScheduleRoutes, requestRow, type RequestRow } from '@/Domain/Schedule/__tests__/fakeScheduleApi'

const TODAY = '2026-10-17'

/** Settings, Finance and Schedule fakes together; concluding moves the fake revenue, like the API. */
function installFakeApis(requests?: RequestRow[]) {
  const finance = createFinanceRoutes({ today: TODAY })
  const schedule = createScheduleRoutes({
    today: TODAY,
    requests,
    onComplete: (row, price, cost) =>
      finance.state.history.push({
        id: 10_000 + row.id,
        date: row.date,
        time: row.starts_at,
        client_name: row.client_name,
        service_name: row.service_name,
        price_in_cents: price,
        cost_in_cents: cost,
      } satisfies RevenueRow),
    onReopen: (row) => {
      finance.state.history = finance.state.history.filter((entry) => entry.id !== 10_000 + row.id)
    },
  })
  installFakeSettingsApi(undefined, { ...finance.routes, ...schedule.routes })
  return { finance, schedule }
}

/** The dashboard is the owner's: the session says so (the role comes from the API in production). */
function signInAsOwner(): void {
  const now = Date.now()
  useAuthStore().session = {
    accessToken: 'access',
    refreshToken: 'refresh',
    accessExpiresAt: now + 60_000,
    refreshExpiresAt: now + 120_000,
    user: { id: 7, tenantId: 3, name: 'Rafael Costa', email: 'rafael@linkcut.app', phoneMasked: null, role: 'owner', twoFactorChannel: null },
  }
}

describe('DashboardView', () => {
  beforeEach(() => {
    installFakeApis()
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date(2026, 9, 17, 18, 0))
  })

  afterEach(() => {
    vi.useRealTimers()
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('links to the public page of the barbershop in the same tab (a new one closes in-app browsers)', async () => {
    // Arrange & Act
    renderWithPlugins(DashboardView, {}, signInAsOwner)

    // Assert
    const link = await screen.findByRole('link', { name: /Ver minha página/ })
    await vi.waitFor(() => expect(link.getAttribute('href')).toBe('/rafael'))
    expect(link.getAttribute('target')).toBeNull()
  })

  it("shows today's date and that the numbers are month to date", () => {
    // Arrange & Act
    renderWithPlugins(DashboardView, {}, signInAsOwner)

    // Assert
    expect(screen.getByText('Sábado, 17 de outubro')).toBeTruthy()
    expect(screen.getByText('Resumo de outubro')).toBeTruthy()
    expect(screen.getByText('Mês até hoje')).toBeTruthy()
  })

  it('shows the month-to-date revenue from the history and links to it', async () => {
    // Arrange
    const finances = await fetchMonthToDateFinances()

    // Act
    renderWithPlugins(DashboardView, {}, signInAsOwner)

    // Assert
    const expectedLabel = `Faturamento do mês até hoje: ${formatBRL(finances.revenueInCents)}. Ver histórico`
    const link = await screen.findByRole('link', { name: (name) => name === expectedLabel })
    expect(link.getAttribute('href')).toBe('/painel/historico')
  })

  it('shows an empty agenda message when nothing is confirmed for today', async () => {
    // Arrange
    installFakeApis([])

    // Act
    renderWithPlugins(DashboardView, {}, signInAsOwner)

    // Assert
    expect(await screen.findByText(/Nenhum atendimento para hoje/)).toBeTruthy()
  })

  it('shows placeholders, not "nothing here", while the agenda loads', () => {
    // Arrange & Act
    renderWithPlugins(DashboardView, {}, signInAsOwner)

    // Assert
    expect(screen.queryByText(/Nenhum atendimento para hoje/)).toBeNull()
    expect(screen.queryByText(/Nenhuma solicitação/)).toBeNull()
  })

  it('an accepted request for another day goes to "Próximos atendimentos"', async () => {
    // Arrange
    installFakeApis([requestRow({ id: 7, client_name: 'Caio Rocha', date: '2026-10-19', starts_at: '09:00' })])
    renderWithPlugins(DashboardView, {}, signInAsOwner)
    const pending = await screen.findByRole('heading', { name: 'Caio Rocha' })

    // Act
    await fireEvent.click(within(pending.closest('article') as HTMLElement).getByRole('button', { name: /Aceitar/ }))

    // Assert
    const upcoming = await screen.findByRole('region', { name: 'Próximos atendimentos' })
    expect(within(upcoming).getByText('Caio Rocha')).toBeTruthy()
    expect(within(upcoming).getByText(/19\/10/)).toBeTruthy()
  })

  it('accept → agenda → conclude adds the price to the revenue, and undo takes it back', async () => {
    // Arrange
    const { schedule } = installFakeApis([requestRow({ id: 5, client_name: 'Ana Souza', date: TODAY, starts_at: '09:00' })])
    const revenueBefore = (await fetchMonthToDateFinances()).revenueInCents
    const revenueLink = (cents: number) => (name: string) => name === `Faturamento do mês até hoje: ${formatBRL(cents)}. Ver histórico`
    renderWithPlugins(DashboardView, {}, signInAsOwner)
    await screen.findByRole('link', { name: revenueLink(revenueBefore) })

    // Act
    const pendingCard = (await screen.findByText('Ana Souza')).closest('article') as HTMLElement
    await fireEvent.click(within(pendingCard).getByRole('button', { name: 'Aceitar' }))
    await fireEvent.click(await screen.findByRole('button', { name: 'Concluir atendimento de Ana Souza às 09:00' }))

    // Assert
    await screen.findByRole('link', { name: revenueLink(revenueBefore + 5000) })
    expect(screen.getByText('1 de 1 concluídos')).toBeTruthy()
    expect(screen.getByText(/Atendimento concluído · R\$\s50,00 no faturamento/)).toBeTruthy()

    // Act (undo)
    await fireEvent.click(screen.getByRole('button', { name: 'Desfazer' }))

    // Assert (undo)
    await screen.findByRole('link', { name: revenueLink(revenueBefore) })
    expect(schedule.requests[0]?.status).toBe('confirmed')
    expect(screen.getByText('0 de 1 concluídos')).toBeTruthy()
  })

  it('lists the pending requests from the API with the service price', async () => {
    // Arrange & Act (App.vue loads the barber's settings on dashboard pages)
    renderWithPlugins(DashboardView, {}, signInAsOwner)
    await useSettingsStore().ensureLoaded()

    // Assert
    const card = (await screen.findByText('Bruno Lima')).closest('article') as HTMLElement
    expect(within(card).getByText('Barba')).toBeTruthy()
    expect(within(card).getByText(/R\$\s40,00/)).toBeTruthy()
    expect(screen.getByText('Pedro Martins')).toBeTruthy()
  })

  it('a new request shows up without reloading the page when the push arrives', async () => {
    // Arrange
    const worker = new EventTarget()
    Object.defineProperty(navigator, 'serviceWorker', { value: worker, configurable: true })
    const requests = [requestRow({ id: 1, client_name: 'Bruno Lima', starts_at: '10:00' })]
    installFakeApis(requests)
    renderWithPlugins(DashboardView, {}, signInAsOwner)
    await screen.findByText('Bruno Lima')

    // Act: a client books on the public page, and the push reaches this browser
    requests.push(requestRow({ id: 2, client_name: 'Jose Novo', starts_at: '11:00' }))
    worker.dispatchEvent(new MessageEvent('message', { data: { type: 'linkcut:push', tag: 'booking' } }))

    // Assert
    expect(await screen.findByText('Jose Novo')).toBeTruthy()
    expect(screen.getByText('Bruno Lima')).toBeTruthy()
  })

  it("a visit with several services shows its total and the client's note", async () => {
    // Arrange
    installFakeApis([
      requestRow({
        id: 8,
        client_name: 'Caio Rocha',
        service_name: 'Corte + Barba',
        service_ids: [1, 2],
        price_in_cents: 9000,
        client_notes: 'Cabelo cacheado',
      }),
    ])

    // Act
    renderWithPlugins(DashboardView, {}, signInAsOwner)

    // Assert
    const card = (await screen.findByText('Caio Rocha')).closest('article') as HTMLElement
    expect(within(card).getByText('Corte + Barba')).toBeTruthy()
    expect(within(card).getByText(/R\$\s90,00/)).toBeTruthy()
    expect(within(card).getByText(/Cabelo cacheado/)).toBeTruthy()
  })

  it('asks the barber for the address when the barbershop has none', async () => {
    // Arrange
    const settings = createTestSettings()
    settings.profile.address = emptyAddress()
    installFakeSettingsApi(settings, { ...createFinanceRoutes({ today: TODAY }).routes, ...createScheduleRoutes({ today: TODAY }).routes })

    // Act
    renderWithPlugins(DashboardView, {}, signInAsOwner)
    await useSettingsStore().ensureLoaded()

    // Assert
    const link = await screen.findByRole('link', { name: 'Cadastrar endereço' })
    expect(link.getAttribute('href')).toBe('/painel/configuracoes?aba=link')
    expect(screen.getByText(/Cadastre o endereço da barbearia/)).toBeTruthy()
  })

  it('shows the API message when a request was already answered elsewhere', async () => {
    // Arrange
    const { schedule } = installFakeApis()
    renderWithPlugins(DashboardView, {}, signInAsOwner)
    const card = (await screen.findByText('Bruno Lima')).closest('article') as HTMLElement
    schedule.requests[0]!.status = 'rejected'

    // Act
    await fireEvent.click(within(card).getByRole('button', { name: 'Aceitar' }))

    // Assert
    expect(await screen.findByText('Este pedido já foi atualizado. Atualize a página.')).toBeTruthy()
    await vi.waitFor(() => expect(screen.queryByText('Bruno Lima')).toBeNull())
  })

  it('the margin tooltip explains the calculation with the month numbers', async () => {
    // Arrange
    const { revenueInCents, expenses } = await fetchMonthToDateFinances()
    const profit = revenueInCents - expenses.totalInCents
    const margin = `${((profit / revenueInCents) * 100).toFixed(1).replace('.', ',')}%`
    renderWithPlugins(DashboardView, {}, signInAsOwner)
    const button = await screen.findByRole('button', { name: 'Como a margem é calculada' })
    await screen.findByText(margin)

    // Act
    await fireEvent.click(button)

    // Assert
    const tooltip = screen.getByRole('tooltip')
    const text = tooltip.textContent!.replace(/\s/g, ' ')
    expect(text).toContain('Margem = Lucro ÷ Faturamento × 100')
    expect(text).toContain(`${formatBRL(profit)} ÷ ${formatBRL(revenueInCents)} × 100 = ${margin}`.replace(/\s/g, ' '))
    expect(text).toContain(`Custos dos atendimentos${formatBRL(expenses.serviceCostsInCents)}`.replace(/\s/g, ' '))
    expect(text).toContain('Acima de 25% é saudável')
  })

  it('links the expenses card to the expenses screen', async () => {
    // Arrange
    const { expenses } = await fetchMonthToDateFinances()

    // Act
    renderWithPlugins(DashboardView, {}, signInAsOwner)

    // Assert
    const expectedLabel = `Despesas do mês até hoje: ${formatBRL(expenses.totalInCents)}. Ver e cadastrar despesas`
    const link = await screen.findByRole('link', { name: (name) => name === expectedLabel })
    expect(link.getAttribute('href')).toBe('/painel/despesas')
  })

  it('"Sair" goes back to the sign-in page of the barbershop', async () => {
    // Arrange
    const { router } = renderWithPlugins(DashboardView, {}, signInAsOwner)
    await screen.findByRole('link', { name: /Ver minha página/ })
    await vi.waitFor(() => expect(screen.getByRole('link', { name: /Ver minha página/ }).getAttribute('href')).toBe('/rafael'))

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Sair' }))

    // Assert
    await vi.waitFor(() => expect(router.currentRoute.value.path).toBe('/rafael/panel/login'))
  })

  function signInAsBarber(): void {
    const now = Date.now()
    useAuthStore().session = {
      accessToken: 'access',
      refreshToken: 'refresh',
      accessExpiresAt: now + 60_000,
      refreshExpiresAt: now + 120_000,
      user: { id: 8, tenantId: 3, name: 'Bruno', email: 'bruno@linkcut.app', phoneMasked: null, role: 'barber', twoFactorChannel: null },
    }
  }

  const barberStaffRoute = {
    'GET /team/staff': () => ({
      status: 200,
      body: [
        {
          id: 2,
          tenant_id: 3,
          user_id: 8,
          name: 'Bruno',
          avatar: null,
          active: true,
          pending_invite: false,
          permissions: { see_prices: true, see_own_commission: true, see_unit_agenda: true, manage_own_blocks: false },
        },
      ],
    }),
  }

  it('the expenses card links to the expenses screen only for the owner', async () => {
    // Arrange
    const { expenses } = await fetchMonthToDateFinances()
    const expenseLinks = () => screen.queryAllByRole('link').filter((link) => link.getAttribute('href') === '/painel/despesas')
    installFakeSettingsApi(undefined, {
      ...createFinanceRoutes({ today: TODAY }).routes,
      ...createScheduleRoutes({ today: TODAY }).routes,
      ...barberStaffRoute,
    })

    // Act
    const barber = renderWithPlugins(DashboardView, {}, signInAsBarber)
    await screen.findByText((_, el) => el?.children.length === 0 && el.textContent?.replace(/\s/g, ' ') === formatBRL(expenses.totalInCents).replace(/\s/g, ' '))
    const barberLinks = expenseLinks().length
    barber.unmount()
    renderWithPlugins(DashboardView, {}, signInAsOwner)
    await screen.findByRole('link', { name: (name) => name.startsWith('Despesas do mês até hoje') })

    // Assert
    expect(barberLinks).toBe(0)
    expect(expenseLinks().map((link) => link.getAttribute('href'))).toEqual(['/painel/despesas'])
  })

  it('the missing-address notice is for the owner only', async () => {
    // Arrange
    const settings = createTestSettings()
    settings.profile.address = emptyAddress()
    installFakeSettingsApi(settings, {
      ...createFinanceRoutes({ today: TODAY }).routes,
      ...createScheduleRoutes({ today: TODAY }).routes,
      ...barberStaffRoute,
    })

    // Act
    const barber = renderWithPlugins(DashboardView, {}, signInAsBarber)
    await useSettingsStore().ensureLoaded()
    await screen.findByRole('button', { name: 'Sair' })
    const barberNotice = screen.queryByText(/Cadastre o endereço da barbearia/)
    barber.unmount()
    renderWithPlugins(DashboardView, {}, signInAsOwner)
    await useSettingsStore().ensureLoaded()

    // Assert
    expect(barberNotice).toBeNull()
    expect(await screen.findByText(/Cadastre o endereço da barbearia/)).toBeTruthy()
  })

  it('shows the sections in order, with the agenda first and no list of links', async () => {
    // Arrange
    const settings = createTestSettings()
    settings.profile.address = emptyAddress()
    const requests = [
      requestRow({ id: 1, client_name: 'Lucas Andrade', date: TODAY, starts_at: '19:00', status: 'confirmed' }),
      requestRow({ id: 2, client_name: 'Caio Rocha', date: '2026-10-19', starts_at: '09:00', status: 'confirmed' }),
    ]
    const teamMember = (id: number, userId: number | null) => ({
      ...barberStaffRoute['GET /team/staff']().body[0]!,
      id,
      user_id: userId,
    })
    installFakeSettingsApi(settings, {
      ...createFinanceRoutes({ today: TODAY }).routes,
      ...createScheduleRoutes({ today: TODAY, requests }).routes,
      'GET /team/staff': () => ({ status: 200, body: [teamMember(1, 7), teamMember(2, null)] }),
    })

    // Act
    const { container } = renderWithPlugins(DashboardView, {}, signInAsOwner)
    await useSettingsStore().ensureLoaded()
    await screen.findByText('Caio Rocha')
    const filter = await screen.findByRole('combobox', { name: 'Barbeiro' })
    const notice = screen.getByText(/Cadastre o endereço da barbearia/)
    const headings = screen.getAllByRole('heading', { level: 2 })

    // Assert
    expect(headings.map((heading) => heading.textContent?.trim())).toEqual([
      'Agenda de hoje',
      'Solicitações Pendentes',
      'Resumo de outubro',
      'Próximos atendimentos',
    ])
    expect(notice.compareDocumentPosition(filter) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy()
    expect(filter.compareDocumentPosition(headings[0]!) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy()
    const hrefs = Array.from(container.querySelectorAll('a'), (link) => link.getAttribute('href'))
    for (const removed of ['/painel/agenda/novo', '/painel/agenda', '/painel/comissao', '/painel/minha-agenda', '/painel/equipe']) {
      expect(hrefs).not.toContain(removed)
    }
  })

  it('hides the whole month summary from a barber without the prices key', async () => {
    // Arrange
    const [staff] = barberStaffRoute['GET /team/staff']().body
    const { calls } = installFakeSettingsApi(undefined, {
      ...createFinanceRoutes({ today: TODAY }).routes,
      ...createScheduleRoutes({ today: TODAY }).routes,
      'GET /team/staff': () => ({ status: 200, body: [{ ...staff!, permissions: { ...staff!.permissions, see_prices: false } }] }),
    })

    // Act
    renderWithPlugins(DashboardView, {}, signInAsBarber)
    await screen.findByText('Bruno Lima')
    await vi.waitFor(() => expect(calls.some((call) => call.path === '/team/staff')).toBe(true))

    // Assert
    expect(screen.queryByText('Resumo de outubro')).toBeNull()
    expect(screen.queryByText('Faturamento')).toBeNull()
    expect(screen.queryByText('Margem')).toBeNull()
  })

  it.each([
    ['a healthy margin', [], 'Saudável', 'Abaixo de 25%'],
    ['a margin below 25%', [{ id: 1, name: 'Rent', amount_in_cents: 100_000_000, due_day: 1 }], 'Abaixo de 25%', 'Saudável'],
  ])('warns about %s in the summary', async (_label, fixed, shown, hidden) => {
    // Arrange
    installFakeSettingsApi(undefined, {
      ...createFinanceRoutes({ today: TODAY, fixed }).routes,
      ...createScheduleRoutes({ today: TODAY }).routes,
    })

    // Act
    renderWithPlugins(DashboardView, {}, signInAsOwner)

    // Assert
    expect(await screen.findByText(shown)).toBeTruthy()
    expect(screen.queryByText(hidden)).toBeNull()
  })

})
