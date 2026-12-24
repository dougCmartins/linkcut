import { afterEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen, waitFor, within } from '@testing-library/vue'
import { flushPromises } from '@vue/test-utils'
import AgendaGridView from '../AgendaGridView.vue'
import { agendaStatusStyle } from '../agendaStatusStyle'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import { useOrganizationStore } from '@/Domain/Tenant/organization.store'
import { i18n } from '@/i18n'
import { envelope, holdFirstRequest, installFakeApi, type FakeCall, type FakeHandler } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'

const TODAY = '2026-12-23'

const appointment = (id: number, staffId: number, clientName: string, startsAt: string, endsAt: string, status = 'confirmed') => ({
  id,
  staff_id: staffId,
  client_name: clientName,
  client_whatsapp: null,
  service_name: 'Corte',
  starts_at: startsAt,
  ends_at: endsAt,
  status,
  can_cancel: true,
  can_answer: status === 'pending',
  is_fit_in: false,
  series_id: null,
})

const block = (id: number, startsAt: string, endsAt: string, note: string | null = null) => ({
  id,
  starts_at: startsAt,
  ends_at: endsAt,
  note,
  recurring: false,
  multi_day: false,
})

const column = (staffId: number, name: string, overrides: Record<string, unknown> = {}) => ({
  staff_id: staffId,
  staff_name: name,
  is_open: true,
  opens_at: '09:00',
  closes_at: '12:00',
  break_starts_at: null,
  break_ends_at: null,
  can_block: true,
  appointments: [],
  blocks: [],
  ...overrides,
})

const THREE_COLUMNS = [
  column(1, 'Ana', { appointments: [appointment(1, 1, 'Rui', '10:00', '11:00')] }),
  column(2, 'Bia', { appointments: [appointment(2, 2, 'Caio', '09:30', '10:30', 'pending')] }),
  column(3, 'Davi', { is_open: false, opens_at: null, closes_at: null, can_block: false }),
]

const grid = (columns: unknown[], date = TODAY): ReturnType<FakeHandler> => ({ status: 200, body: { date, columns } })

function renderView(handler: (call: FakeCall) => ReturnType<FakeHandler> = () => grid(THREE_COLUMNS), before?: () => void) {
  const api = installFakeApi({ 'GET /schedule/grid': handler })
  const rendered = renderWithPlugins(AgendaGridView, {}, before)
  return { ...rendered, ...api }
}

/** Answers the asked day, or today. */
const byDate = (call: FakeCall) => grid(THREE_COLUMNS, call.query.get('date') ?? TODAY)

const gridCalls = (calls: FakeCall[]) => calls.filter((call) => call.path.startsWith('/schedule/grid')).map((call) => call.path)
const button = (name: string) => screen.getByRole('button', { name }) as HTMLButtonElement
const columnsOnScreen = () => screen.findAllByTestId('agenda-column')
const boxOf = (name: string) => button(name).closest('[data-testid="agenda-event"]') as HTMLElement

function returnToTab(state: DocumentVisibilityState = 'visible'): void {
  vi.spyOn(document, 'visibilityState', 'get').mockReturnValue(state)
  document.dispatchEvent(new Event('visibilitychange'))
}

const RUI = 'Rui, Corte, 10:00-11:00, confirmado'
const CAIO = 'Caio, Corte, 09:30-10:30, aguardando'

describe('AgendaGridView', () => {
  afterEach(() => {
    vi.restoreAllMocks()
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
    localStorage.clear()
  })

  it('draws one time axis, three headers and each appointment at its time', async () => {
    // Arrange & Act
    renderView()

    // Assert
    const [ana, bia] = await columnsOnScreen()
    expect(screen.getAllByTestId('agenda-axis')).toHaveLength(1)
    expect(screen.getAllByTestId('agenda-column-header').map((header) => header.querySelector('p')?.textContent)).toEqual(['Ana', 'Bia', 'Davi'])
    expect(within(ana!).getByRole('button', { name: RUI })).toBeTruthy()
    expect(within(bia!).getByRole('button', { name: CAIO })).toBeTruthy()
    expect(boxOf(RUI).style.top).toBe('5.5rem')
    expect(boxOf(CAIO).style.top).toBe('2.75rem')
    expect(boxOf(RUI).textContent).toContain('Rui · Corte')
  })

  it('asks today without date and shows the date of the answer', async () => {
    // Arrange & Act
    const { calls } = renderView()

    // Assert
    expect(await screen.findByText('Quarta-feira, 23 de dezembro')).toBeTruthy()
    expect(gridCalls(calls)).toEqual(['/schedule/grid'])
  })

  it.each([
    ['Dia anterior', '/schedule/grid?date=2026-12-22'],
    ['Próximo dia', '/schedule/grid?date=2026-12-24'],
    ['Hoje', '/schedule/grid'],
  ])('"%s" asks %s and shows the skeleton meanwhile', async (name, path) => {
    // Arrange
    const { calls } = renderView(byDate)
    await columnsOnScreen()

    // Act
    await fireEvent.click(button(name))

    // Assert
    const skeleton = screen.getByRole('status', { name: 'Carregando a agenda…' })
    expect(skeleton.className).toContain('h-[70dvh]')
    expect(button('Hoje').disabled).toBe(true)
    await columnsOnScreen()
    expect(gridCalls(calls).at(-1)).toBe(path)
  })

  it('keeps the previous grid with the error, and retry asks the day that failed', async () => {
    // Arrange
    let isDown = false
    const { calls } = renderView((call) => (isDown ? envelope('SERVER_ERROR', 500) : byDate(call)))
    await columnsOnScreen()
    isDown = true
    await fireEvent.click(button('Próximo dia'))
    await screen.findByRole('alert')
    const columnsWithError = screen.getAllByTestId('agenda-column')
    isDown = false

    // Act
    await fireEvent.click(button('Tentar de novo'))

    // Assert
    expect(columnsWithError).toHaveLength(3)
    expect(await screen.findByText('Quinta-feira, 24 de dezembro')).toBeTruthy()
    expect(gridCalls(calls).at(-1)).toBe('/schedule/grid?date=2026-12-24')
    expect(screen.queryByRole('alert')).toBeNull()
  })

  it('shows the error with "Tentar de novo" when the first load fails', async () => {
    // Arrange & Act
    renderView(() => envelope('SERVER_ERROR', 500))

    // Assert
    expect((await screen.findByRole('alert')).textContent).toBeTruthy()
    expect(button('Tentar de novo')).toBeTruthy()
    expect(screen.queryByTestId('agenda-column')).toBeNull()
  })

  it('explains an empty day', async () => {
    // Arrange & Act
    renderView(() => grid([]))

    // Assert
    expect(await screen.findByText('Nenhuma agenda para mostrar neste dia. Se você atende nesta unidade, peça à dona para conferir seu cadastro na equipe.')).toBeTruthy()
    expect(screen.queryByTestId('agenda-axis')).toBeNull()
  })

  it('has a legend with the six states, each sample hidden from screen readers', async () => {
    // Arrange & Act
    renderView()
    await columnsOnScreen()

    // Assert
    const items = within(screen.getByRole('list', { name: 'Legenda' })).getAllByRole('listitem')
    expect(items.map((item) => item.textContent?.trim())).toEqual(['Confirmado', 'Aguardando', 'Concluído', 'Cancelado', 'Bloqueado', 'Intervalo'])
    for (const item of items) expect(item.querySelector('span')?.getAttribute('aria-hidden')).toBe('true')
    expect(screen.getByRole('list', { name: 'Legenda' }).className).toContain('flex-wrap')
  })

  it('draws each event with the classes of the status map, and leaves the time of a cancelled one free', async () => {
    // Arrange
    const appointments = [
      appointment(1, 1, 'Rui', '09:00', '09:30', 'pending'),
      appointment(2, 1, 'Caio', '09:30', '10:00', 'confirmed'),
      appointment(3, 1, 'Edu', '10:00', '10:30', 'completed'),
      appointment(4, 1, 'Fabio', '10:30', '11:00', 'cancelled'),
    ]

    // Act
    renderView(() => grid([column(1, 'Ana', { appointments, blocks: [block(9, '11:00', '12:00', 'Curso')] })]))
    await columnsOnScreen()

    // Assert
    const drawn = {
      pending: 'Rui, Corte, 09:00-09:30, aguardando',
      confirmed: 'Caio, Corte, 09:30-10:00, confirmado',
      completed: 'Edu, Corte, 10:00-10:30, concluído',
      cancelled: 'Fabio, Corte, 10:30-11:00, cancelado',
      block: 'Bloqueado, 11:00-12:00, Curso',
    } as const
    for (const [state, name] of Object.entries(drawn)) {
      for (const token of agendaStatusStyle[state as keyof typeof drawn].classes.split(' ')) {
        expect(button(name).classList.contains(token)).toBe(true)
      }
    }
    expect(button('Ana, 10:30, livre')).toBeTruthy()
    expect(button('Ana, 09:00, ocupado')).toBeTruthy()
  })

  it('greys a closed column and labels the break', async () => {
    // Arrange & Act
    renderView(() =>
      grid([
        column(1, 'Ana', { break_starts_at: '10:00', break_ends_at: '11:00' }),
        column(2, 'Bia', { is_open: false, opens_at: null, closes_at: null }),
      ]),
    )
    await columnsOnScreen()

    // Assert
    expect(button('Ana, 10:00, intervalo').className).toContain('bg-raised')
    expect(button('Bia, 10:00, sem horário de trabalho neste dia')).toBeTruthy()
  })

  it('passes can_block as selectable per column and makes a block interactive only with it', async () => {
    // Arrange & Act
    renderView(() =>
      grid([
        column(1, 'Ana', { blocks: [block(1, '10:00', '10:30')] }),
        column(2, 'Bia', {
          can_block: false,
          blocks: [block(2, '10:00', '10:30')],
          appointments: [appointment(5, 2, 'Rui', '11:00', '11:30')],
        }),
      ]),
    )
    const [ana, bia] = await columnsOnScreen()

    // Assert
    const disabled = (columnElement: HTMLElement, name: string) =>
      within(columnElement).getByRole('button', { name }).getAttribute('aria-disabled')
    expect(disabled(ana!, 'Ana, 09:00, livre')).toBe('false')
    expect(disabled(bia!, 'Bia, 09:00, livre, sem permissão para bloquear')).toBe('true')
    expect(disabled(ana!, 'Bloqueado, 10:00-10:30')).toBe('false')
    expect(disabled(bia!, 'Bloqueado, 10:00-10:30')).toBe('true')
    expect(disabled(bia!, 'Rui, Corte, 11:00-11:30, confirmado')).toBe('false')
  })

  it('reloads the day on screen when the tab comes back, without the skeleton', async () => {
    // Arrange
    const { calls } = renderView(byDate)
    await columnsOnScreen()
    await fireEvent.click(button('Próximo dia'))
    await screen.findByText('Quinta-feira, 24 de dezembro')
    await columnsOnScreen()

    // Act
    returnToTab()

    // Assert
    expect(gridCalls(calls).at(-1)).toBe('/schedule/grid?date=2026-12-24')
    expect(gridCalls(calls)).toHaveLength(3)
    await Promise.resolve()
    expect(screen.queryByRole('status')).toBeNull()
    expect(screen.getAllByTestId('agenda-column')).toHaveLength(3)
  })

  it('does not reload for a hidden tab, during a load or after leaving the screen', async () => {
    // Arrange
    const { calls, unmount } = renderView()
    returnToTab() // the first load is still in flight
    await columnsOnScreen()

    // Act
    returnToTab('hidden')
    unmount()
    returnToTab()

    // Assert
    expect(gridCalls(calls)).toHaveLength(1)
  })

  it('drops the grid of the previous unit and loads the new one', async () => {
    // Arrange
    const unit = (id: number, isMain: boolean) => ({ id, name: `Unidade ${id}`, slug: `u${id}`, isMain })
    const { calls } = renderView(
      (call) => grid([column(1, call.headers['X-Unit'] === '2' ? 'Zeca' : 'Ana')]),
      () => {
        const organization = useOrganizationStore()
        organization.organization = { id: 1, type: 'multi_unit', name: 'Rede', slug: 'rede', units: [unit(1, true), unit(2, false)] }
        organization.activeUnitId = 1
      },
    )
    await screen.findByText('Ana')

    // Act
    // The other stores also reload; this fake API only knows the grid.
    await useOrganizationStore()
      .selectUnit(2)
      .catch(() => undefined)

    // Assert
    expect(await screen.findByText('Zeca')).toBeTruthy()
    await waitFor(() => expect(screen.queryByText('Ana')).toBeNull())
    expect(gridCalls(calls)).toHaveLength(2)
  })
})

describe('AgendaGridView: block and unblock sheet', () => {
  afterEach(() => {
    vi.restoreAllMocks()
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
    localStorage.clear()
  })

  const BLOCK = 'Bloqueado, 11:00-11:30'
  const SAVED = 'Bloqueado, 09:00-09:30'
  const created = (conflicting: number) => ({
    status: 201,
    body: { id: 50, starts_at: `${TODAY} 09:00`, ends_at: `${TODAY} 09:30`, recurrence: null, weekdays: null, note: null, conflicting_bookings: conflicting },
  })

  /** A grid whose blocks follow what is created and deleted. */
  function renderBlocking(options: { columns?: ReturnType<typeof column>[]; conflicts?: number; fail?: string; path?: string } = {}) {
    let blocks = [block(9, '11:00', '11:30')]
    const columns = () => options.columns ?? [column(1, 'Ana', { blocks })]
    const api = installFakeApi({
      'GET /schedule/grid': (call) => grid(columns(), call.query.get('date') ?? TODAY),
      'POST /team/staff/:staffId/blocks': () => {
        if (options.fail) return envelope(options.fail, 403)
        blocks = [...blocks, block(50, '09:00', '09:30')]
        return created(options.conflicts ?? 0)
      },
      'DELETE /team/staff/:staffId/blocks/:id': (call) => {
        if (options.fail) return envelope(options.fail, 403)
        blocks = blocks.filter((item) => item.id !== Number(call.params.id))
        return { status: 204 }
      },
    })
    const rendered = renderWithPlugins(AgendaGridView)
    return { ...rendered, ...api }
  }

  const sheet = () => screen.queryByRole('dialog')
  const query = (router: ReturnType<typeof renderBlocking>['router']) => router.currentRoute.value.query
  const writes = (calls: FakeCall[]) => calls.filter((call) => call.method !== 'GET')

  async function openFreeSlot(name = 'Ana, 09:00, livre'): Promise<void> {
    await columnsOnScreen()
    await fireEvent.click(button(name))
    await screen.findByRole('dialog')
  }

  it('blocks the tapped time on the day of the grid and shows the block', async () => {
    // Arrange
    const { calls, router } = renderBlocking()
    await columnsOnScreen()
    await fireEvent.click(button('Próximo dia'))
    await screen.findByText('Quinta-feira, 24 de dezembro')
    await openFreeSlot()
    const opened = query(router)

    // Act
    await fireEvent.click(button('Salvar'))

    // Assert
    expect(opened).toEqual({ folha: 'bloquear.1.0900.2026-12-24' })
    expect(await screen.findByRole('button', { name: SAVED })).toBeTruthy()
    expect(sheet()).toBeNull()
    await waitFor(() => expect(query(router)).toEqual({}))
    expect(writes(calls)[0]).toMatchObject({
      method: 'POST',
      path: '/team/staff/1/blocks',
      body: { starts_at: '2026-12-24 09:00', ends_at: '2026-12-24 09:30', recurrence: null, weekdays: null, note: null },
    })
    expect(gridCalls(calls).at(-1)).toBe('/schedule/grid?date=2026-12-24')
    expect(screen.queryByRole('status')).toBeNull()
  })

  it('warns how many bookings the new block covers', async () => {
    // Arrange
    renderBlocking({ conflicts: 2 })
    await openFreeSlot()

    // Act
    await fireEvent.click(button('Salvar'))

    // Assert
    expect((await screen.findByRole('status')).textContent).toContain('há 2 agendamentos nesse horário')
  })

  it('unblocks a tapped block', async () => {
    // Arrange
    const { calls, router } = renderBlocking()
    await columnsOnScreen()
    await fireEvent.click(button(BLOCK))
    await screen.findByRole('dialog')
    const opened = query(router)

    // Act
    await fireEvent.click(button('Desbloquear'))

    // Assert
    expect(opened).toEqual({ folha: 'desbloquear.1.9' })
    await waitFor(() => expect(screen.queryByRole('button', { name: BLOCK })).toBeNull())
    expect(sheet()).toBeNull()
    expect(writes(calls)[0]).toMatchObject({ method: 'DELETE', path: '/team/staff/1/blocks/9' })
  })

  it.each([
    ['OWNER_REQUIRED', 'ownerRequired'],
    ['STAFF_FORBIDDEN', 'staffForbidden'],
  ] as const)('keeps the sheet open with the %s message and the grid unchanged', async (code, key) => {
    // Arrange
    const { calls } = renderBlocking({ fail: code })
    await openFreeSlot()

    // Act
    await fireEvent.click(button('Salvar'))

    // Assert
    expect((await within(sheet()!).findByRole('alert')).textContent).toBe(i18n.global.t(`errors.api.${key}`))
    expect(screen.queryByRole('button', { name: SAVED })).toBeNull()
    expect(gridCalls(calls)).toHaveLength(1)
  })

  it('keeps the sheet open with the message when unblocking fails', async () => {
    // Arrange
    renderBlocking({ fail: 'STAFF_FORBIDDEN' })
    await columnsOnScreen()
    await fireEvent.click(button(BLOCK))
    await screen.findByRole('dialog')

    // Act
    await fireEvent.click(button('Desbloquear'))

    // Assert
    expect((await within(sheet()!).findByRole('alert')).textContent).toBe(i18n.global.t('errors.api.staffForbidden'))
    expect(screen.getByRole('button', { name: BLOCK })).toBeTruthy()
  })

  it.each([
    { name: 'without manage_own_blocks, on the own column', canBlock: [false, false], tapped: 0, opens: false },
    { name: 'with manage_own_blocks, on the own column', canBlock: [true, false], tapped: 0, opens: true },
    { name: "with manage_own_blocks, on a colleague's column", canBlock: [true, false], tapped: 1, opens: false },
  ])('barber $name: a free time and a block open the sheet = $opens', async ({ canBlock, tapped, opens }) => {
    // Arrange
    const names = ['Ana', 'Bia']
    const columns = names.map((name, index) =>
      column(index + 1, name, { can_block: canBlock[index], blocks: [block(index + 1, '11:00', '11:30')] }),
    )
    const api = installFakeApi({ 'GET /schedule/grid': () => grid(columns) })
    const { router } = renderWithPlugins(AgendaGridView, {}, () => {
      useAuthStore().session = { user: { id: 7, role: 'barber' } } as never
    })
    const column_ = (await columnsOnScreen())[tapped]!
    const free = opens ? `${names[tapped]}, 09:00, livre` : `${names[tapped]}, 09:00, livre, sem permissão para bloquear`

    // Act
    await fireEvent.click(within(column_).getByRole('button', { name: free }))
    await flushPromises()
    const afterFreeTap = sheet() !== null
    if (afterFreeTap) await fireEvent.click(button('Fechar'))
    await waitFor(() => expect(sheet()).toBeNull())
    await fireEvent.click(within(column_).getByRole('button', { name: BLOCK }))
    await flushPromises()

    // Assert
    expect(afterFreeTap).toBe(opens)
    expect(sheet() !== null).toBe(opens)
    expect('folha' in router.currentRoute.value.query).toBe(opens)
    expect(api.calls.every((call) => call.method === 'GET')).toBe(true)
  })

  it('closes the sheet when the phone goes back', async () => {
    // Arrange
    const { router } = renderBlocking()
    await router.push('/painel/agenda')
    await openFreeSlot()

    // Act
    router.back()

    // Assert
    await waitFor(() => expect(sheet()).toBeNull())
    expect(query(router)).toEqual({})
    expect(router.currentRoute.value.path).toBe('/painel/agenda')
  })

  it.each([`bloquear.1.0900.${TODAY}`, 'desbloquear.1.9'])('opens %s from the URL once the grid is loaded', async (value) => {
    // Arrange
    const { router } = renderBlocking()

    // Act
    await router.push({ query: { folha: value } })

    // Assert
    expect(await screen.findByRole('dialog')).toBeTruthy()
    expect(query(router)).toEqual({ folha: value })
  })

  it.each(['desbloquear.1.999', `bloquear.2.0900.${TODAY}`, 'qualquer'])('drops %s from the URL: nothing in the grid matches', async (value) => {
    // Arrange
    const { router } = renderBlocking()

    // Act
    await router.push({ query: { folha: value } })
    await columnsOnScreen()

    // Assert
    await waitFor(() => expect(query(router)).toEqual({}))
    expect(sheet()).toBeNull()
  })

  it("drops tomorrow's free time on a reload over today's grid, sending nothing", async () => {
    // Arrange
    const { calls, router } = renderBlocking()

    // Act
    await router.push({ query: { folha: 'bloquear.1.0900.2026-12-24' } })
    const beforeTheGrid = query(router)
    await columnsOnScreen()

    // Assert
    expect(beforeTheGrid).toEqual({ folha: 'bloquear.1.0900.2026-12-24' })
    await waitFor(() => expect(query(router)).toEqual({}))
    expect(sheet()).toBeNull()
    expect(writes(calls)).toEqual([])
  })

  it('closes the sheet on a unit switch, even with the same column in the new unit', async () => {
    // Arrange
    const unit = (id: number, isMain: boolean) => ({ id, name: `Unidade ${id}`, slug: `u${id}`, isMain })
    const api = installFakeApi({ 'GET /schedule/grid': () => grid([column(1, 'Ana')]) })
    const { router } = renderWithPlugins(AgendaGridView, {}, () => {
      const organization = useOrganizationStore()
      organization.organization = { id: 1, type: 'multi_unit', name: 'Rede', slug: 'rede', units: [unit(1, true), unit(2, false)] }
      organization.activeUnitId = 1
    })
    await openFreeSlot()

    // Act
    await useOrganizationStore()
      .selectUnit(2)
      .catch(() => undefined)
    await waitFor(() => expect(gridCalls(api.calls)).toHaveLength(2))
    await columnsOnScreen()

    // Assert
    expect(sheet()).toBeNull()
    await waitFor(() => expect(query(router)).toEqual({}))
  })
})

describe('AgendaGridView: appointment sheet and cancellation', () => {
  afterEach(() => {
    vi.restoreAllMocks()
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
    localStorage.clear()
  })

  const CANCELLED = 'Rui, Corte, 10:00-11:00, cancelado'
  const answer = {
    status: 200,
    body: {
      id: 1, client_name: 'Rui', client_whatsapp: '11912345678', service_id: 1, service_name: 'Corte', duration_minutes: 60,
      date: TODAY, starts_at: '10:00', ends_at: '11:00', status: 'cancelled', client_distance_meters: null,
    },
  }

  function renderCancelling(fail?: string) {
    const api = installFakeApi({
      'GET /schedule/grid': (call) => grid(THREE_COLUMNS, call.query.get('date') ?? TODAY),
      'POST /schedule/requests/:id/cancel': () => (fail ? envelope(fail, 409) : answer),
    })
    return { ...renderWithPlugins(AgendaGridView), ...api }
  }

  /** Holds the answer of the cancellation until `release`. */
  function holdCancel() {
    const fake = globalThis.fetch
    let release: () => void = () => {}
    const held = new Promise<void>((resolve) => (release = resolve))
    vi.stubGlobal('fetch', async (...args: Parameters<typeof fetch>) => {
      if (String(args[0]).endsWith('/cancel')) await held
      return fake(...args)
    })
    return () => release()
  }

  const sheet = () => screen.queryByRole('dialog')

  async function openRui(): Promise<void> {
    await columnsOnScreen()
    await fireEvent.click(button(RUI))
    await screen.findByRole('dialog')
  }

  async function cancelTwice(): Promise<void> {
    await fireEvent.click(button('Cancelar agendamento'))
    await fireEvent.click(button('Toque de novo para confirmar'))
  }

  it('AC-T10b: a tap on an appointment opens ?folha=atendimento.<id>', async () => {
    // Arrange
    const { router } = renderCancelling()

    // Act
    await openRui()

    // Assert
    expect(router.currentRoute.value.query).toEqual({ folha: 'atendimento.1' })
  })

  it('AC-T10b: drops an appointment that is not in the grid of the day', async () => {
    // Arrange
    const { router } = renderCancelling()

    // Act
    await router.push({ query: { folha: 'atendimento.999' } })
    await columnsOnScreen()

    // Assert
    await waitFor(() => expect(router.currentRoute.value.query).toEqual({}))
    expect(sheet()).toBeNull()
  })

  it('AC-T10c: shows it cancelled without loading the grid again, and frees the time to block', async () => {
    // Arrange
    const { calls, router } = renderCancelling()
    await openRui()

    // Act
    await cancelTwice()
    await screen.findByRole('button', { name: CANCELLED })
    await fireEvent.click(button('Fechar'))
    await waitFor(() => expect(sheet()).toBeNull())
    await fireEvent.click(button('Ana, 10:00, livre'))
    await screen.findByRole('dialog', { name: 'Bloquear horário' })

    // Assert
    expect(router.currentRoute.value.query).toEqual({ folha: `bloquear.1.1000.${TODAY}` })
    expect(gridCalls(calls)).toHaveLength(1)
  })

  it('AC24: keeps the sheet open with the message and the grid unchanged when someone cancelled it first', async () => {
    // Arrange
    const { calls } = renderCancelling('INVALID_STATUS_TRANSITION')
    await openRui()

    // Act
    await cancelTwice()

    // Assert
    expect((await within(sheet()!).findByRole('alert')).textContent?.trim()).toBe(i18n.global.t('errors.api.invalidStatusTransition'))
    expect(screen.getAllByRole('alert')).toHaveLength(1)
    expect(screen.getByRole('button', { name: RUI })).toBeTruthy()
    expect(gridCalls(calls)).toHaveLength(1)
  })

  it('tells the refusal on the page when the sheet was closed while sending', async () => {
    // Arrange
    renderCancelling('INVALID_STATUS_TRANSITION')
    const release = holdCancel()
    await openRui()
    await cancelTwice()
    await fireEvent.click(button('Fechar'))
    await waitFor(() => expect(sheet()).toBeNull())

    // Act
    release()

    // Assert
    const alert = await screen.findByRole('alert')
    expect(alert.textContent).toContain('Rui (Quarta-feira, 23 de dezembro, às 10:00)')
    expect(alert.textContent).toContain(i18n.global.t('errors.api.invalidStatusTransition'))
  })

  it('drops the refusal on the page when the day changes', async () => {
    // Arrange
    renderCancelling('INVALID_STATUS_TRANSITION')
    const release = holdCancel()
    await openRui()
    await cancelTwice()
    await fireEvent.click(button('Fechar'))
    await waitFor(() => expect(sheet()).toBeNull())
    release()
    await screen.findByRole('alert')

    // Act
    await fireEvent.click(button('Próximo dia'))
    await screen.findByText('Quinta-feira, 24 de dezembro')

    // Assert
    expect(screen.queryByRole('alert')).toBeNull()
  })

  it('a late answer does not change the sheet or the day opened meanwhile', async () => {
    // Arrange
    const { router } = renderCancelling()
    const release = holdCancel()
    await openRui()
    await cancelTwice()
    await fireEvent.click(button('Fechar'))
    await waitFor(() => expect(sheet()).toBeNull())
    await fireEvent.click(button('Próximo dia'))
    await screen.findByText('Quinta-feira, 24 de dezembro')
    await columnsOnScreen()
    await fireEvent.click(button(CAIO))
    await screen.findByRole('dialog')

    // Act
    release()
    await screen.findByRole('button', { name: CANCELLED })

    // Assert
    expect(router.currentRoute.value.query).toEqual({ folha: 'atendimento.2' })
    expect(within(sheet()!).getByText('Caio')).toBeTruthy()
    expect(within(sheet()!).getByRole('button', { name: 'Confirmar' })).toBeTruthy()
    expect(within(sheet()!).queryByRole('link')).toBeNull()
  })
})

describe('AgendaGridView: answering a request', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  const ALREADY_ANSWERED = 'Este pedido já tinha sido respondido ou cancelado. Confira a situação dele na agenda.'
  const CAIO_CONFIRMED = 'Caio, Corte, 09:30-10:30, confirmado'

  /** The API of the day; `onServer` is what Caio's request has become (null: rejected, so not in the grid). */
  function renderAnswering(options: { fail?: string; onServer?: () => string | null } = {}) {
    const respond = (status: string) => () =>
      options.fail
        ? envelope(options.fail, 409)
        : {
            status: 200,
            body: {
              id: 2, client_name: 'Caio', client_whatsapp: '11912345678', service_id: 1, service_name: 'Corte', duration_minutes: 60,
              date: TODAY, starts_at: '09:30', ends_at: '10:30', status, client_distance_meters: null,
            },
          }
    let loads = 0
    const api = installFakeApi({
      'GET /schedule/grid': () => {
        const status = loads++ && options.onServer ? options.onServer() : 'pending'
        const appointments = status ? [appointment(2, 2, 'Caio', '09:30', '10:30', status)] : []
        return grid([column(2, 'Bia', { appointments })])
      },
      'PATCH /schedule/requests/:id/accept': respond('confirmed'),
      'PATCH /schedule/requests/:id/reject': respond('rejected'),
    })
    return { ...renderWithPlugins(AgendaGridView), ...api }
  }

  /** Holds the answer of the accept until the returned function is called. */
  function holdAccept(): () => void {
    const fake = fetch
    let release = (): void => {}
    const held = new Promise<void>((resolve) => (release = resolve))
    vi.stubGlobal('fetch', async (...args: Parameters<typeof fetch>) => {
      if (String(args[0]).endsWith('/accept')) await held
      return fake(...args)
    })
    return () => release()
  }

  const sheet = () => screen.queryByRole('dialog')

  async function openCaio(): Promise<void> {
    await columnsOnScreen()
    await fireEvent.click(button(CAIO))
    await screen.findByRole('dialog')
  }

  it('B-0017: the block turns confirmed at once, without loading the grid again', async () => {
    // Arrange
    const { calls } = renderAnswering()
    await openCaio()

    // Act
    await fireEvent.click(button('Confirmar'))

    // Assert
    expect(await screen.findByRole('button', { name: CAIO_CONFIRMED })).toBeTruthy()
    expect(within(sheet()!).getByRole('button', { name: 'Cancelar agendamento' })).toBeTruthy()
    expect(gridCalls(calls)).toHaveLength(1)
  })

  it('B-0017: a rejected request leaves the grid and its sheet closes', async () => {
    // Arrange
    const { router } = renderAnswering()
    await openCaio()

    // Act
    await fireEvent.click(button('Recusar'))
    await fireEvent.click(button('Toque de novo para recusar'))

    // Assert
    await waitFor(() => expect(sheet()).toBeNull())
    expect(screen.queryByRole('button', { name: /^Caio/ })).toBeNull()
    await waitFor(() => expect(router.currentRoute.value.query).toEqual({}))
    expect(screen.queryByRole('alert')).toBeNull()
  })

  it('B-0017: tells a screen reader that the request was rejected', async () => {
    // Arrange
    renderAnswering()
    await openCaio()
    const announcement = screen.getByTestId('agenda-announcement')
    const before = announcement.textContent?.trim()

    // Act
    await fireEvent.click(button('Recusar'))
    await fireEvent.click(button('Toque de novo para recusar'))

    // Assert
    await waitFor(() =>
      expect(announcement.textContent?.trim()).toBe('Horário de Caio (Quarta-feira, 23 de dezembro, às 09:30) recusado.'),
    )
    expect(before).toBe('')
    expect(announcement.getAttribute('aria-live')).toBe('polite')
  })

  it('B-0017: already confirmed elsewhere, the sheet shows the refusal and the real status', async () => {
    // Arrange
    renderAnswering({ fail: 'INVALID_STATUS_TRANSITION', onServer: () => 'confirmed' })
    await openCaio()

    // Act
    await fireEvent.click(button('Confirmar'))

    // Assert
    expect(await screen.findByRole('button', { name: CAIO_CONFIRMED })).toBeTruthy()
    expect(within(sheet()!).getByRole('alert').textContent?.trim()).toBe(ALREADY_ANSWERED)
    expect(within(sheet()!).getByRole('button', { name: 'Cancelar agendamento' })).toBeTruthy()
  })

  it('B-0017: already rejected elsewhere, the block leaves and the refusal goes to the page', async () => {
    // Arrange
    renderAnswering({ fail: 'INVALID_STATUS_TRANSITION', onServer: () => null })
    await openCaio()

    // Act
    await fireEvent.click(button('Confirmar'))

    // Assert
    await waitFor(() => expect(sheet()).toBeNull())
    expect((await screen.findByRole('alert')).textContent?.trim()).toBe(`Não foi possível confirmar o horário de Caio (Quarta-feira, 23 de dezembro, às 09:30). ${ALREADY_ANSWERED}`)
  })

  it('B-0017: tells the refusal on the page when the sheet was closed while sending', async () => {
    // Arrange
    renderAnswering({ fail: 'BOOKING_FORBIDDEN' })
    const release = holdAccept()
    await openCaio()
    await fireEvent.click(button('Confirmar'))
    await fireEvent.click(button('Fechar'))
    await waitFor(() => expect(sheet()).toBeNull())

    // Act
    release()

    // Assert
    const alert = await screen.findByRole('alert')
    expect(alert.textContent).toContain('Não foi possível confirmar o horário de Caio (Quarta-feira, 23 de dezembro, às 09:30)')
    expect(alert.textContent).toContain(i18n.global.t('errors.api.bookingForbidden'))
  })
})

describe('AgendaGridView: fit-in and series', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
    localStorage.clear()
  })

  const occurrence = (overrides: Record<string, unknown> = {}) => ({ ...appointment(1, 1, 'Rui', '10:00', '11:00'), series_id: 4, ...overrides })

  it('AC88: a fit-in shows "Encaixe" on the event, also to screen readers', async () => {
    // Arrange
    const columns = [column(1, 'Ana', { appointments: [occurrence({ is_fit_in: true }), appointment(2, 1, 'Caio', '11:00', '12:00')] })]

    // Act
    renderView(() => grid(columns))
    await columnsOnScreen()

    // Assert
    const fitIn = button(`${RUI}, encaixe`)
    expect(within(fitIn).getByText('Encaixe')).toBeTruthy()
    expect(fitIn.textContent).toContain('Rui · Corte')
    expect(button('Caio, Corte, 11:00-12:00, confirmado').textContent).not.toContain('Encaixe')
  })

  it('M4: offers "Agendar aqui" from the unit\'s today on, not on a past day', async () => {
    // Arrange
    renderView(byDate)
    await columnsOnScreen()
    const bookHere = () => screen.queryByRole('link', { name: 'Agendar aqui' })
    const openFree = async () => {
      await fireEvent.click(button('Ana, 09:00, livre'))
      await screen.findByRole('dialog')
    }
    await openFree()
    const onToday = bookHere()
    await fireEvent.click(button('Fechar'))
    await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull())

    // Act
    await fireEvent.click(button('Dia anterior'))
    await screen.findByText('Terça-feira, 22 de dezembro')
    await columnsOnScreen()
    await openFree()

    // Assert
    expect(onToday).not.toBeNull()
    expect(bookHere()).toBeNull()
    expect(button('Salvar')).toBeTruthy()
  })

  it('AC-T16b: the grid comes back updated after a series is cancelled, with the sheet open', async () => {
    // Arrange
    let status = 'confirmed'
    const api = installFakeApi({
      'GET /schedule/grid': () => grid([column(1, 'Ana', { appointments: [occurrence({ status, can_cancel: status === 'confirmed' })] })]),
      'POST /schedule/series/:id/cancel': () => {
        status = 'cancelled'
        return { status: 200, body: { cancelled: 4, kept: 0 } }
      },
    })
    renderWithPlugins(AgendaGridView)
    await columnsOnScreen()
    await fireEvent.click(button(RUI))
    await screen.findByRole('dialog')

    // Act
    await fireEvent.click(button('Cancelar a série…'))
    await fireEvent.click(button('Cancelar os horários'))
    await fireEvent.click(button('Toque de novo para confirmar'))

    // Assert
    await screen.findByRole('button', { name: 'Rui, Corte, 10:00-11:00, cancelado' })
    expect(within(screen.getByRole('dialog')).getByText('Cancelados: 4. Mantidos: 0.')).toBeTruthy()
    expect(screen.queryByRole('button', { name: 'Cancelar esta' })).toBeNull()
    expect(gridCalls(api.calls)).toHaveLength(2)
  })

  it('AC-T16b: tells on the page a series refusal that arrives with the sheet closed', async () => {
    // Arrange
    installFakeApi({
      'GET /schedule/grid': () => grid([column(1, 'Ana', { appointments: [occurrence()] })]),
      'POST /schedule/series/:id/cancel': () => envelope('SERIES_NOT_FOUND', 404),
    })
    const held = holdFirstRequest('/schedule/series/4/cancel')
    renderWithPlugins(AgendaGridView)
    await columnsOnScreen()
    await fireEvent.click(button(RUI))
    await screen.findByRole('dialog')
    await fireEvent.click(button('Cancelar a série…'))
    await fireEvent.click(button('Cancelar os horários'))
    await fireEvent.click(button('Toque de novo para confirmar'))
    await fireEvent.click(button('Fechar'))
    await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull())

    // Act
    held.release()

    // Assert
    const alert = await screen.findByRole('alert')
    expect(alert.textContent).toContain('Não foi possível cancelar a série de Rui')
    expect(alert.textContent).toContain(i18n.global.t('errors.api.seriesNotFound'))
  })
})
