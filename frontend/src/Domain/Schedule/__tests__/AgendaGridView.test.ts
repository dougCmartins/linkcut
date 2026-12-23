import { afterEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen, waitFor, within } from '@testing-library/vue'
import AgendaGridView from '../AgendaGridView.vue'
import { agendaStatusStyle } from '../agendaStatusStyle'
import { useOrganizationStore } from '@/Domain/Tenant/organization.store'
import { envelope, installFakeApi, type FakeCall, type FakeHandler } from '@/utils/testFetch'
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

  it('opens nothing yet on a tap on a free slot or an event', async () => {
    // Arrange
    const { calls, router } = renderView()
    await columnsOnScreen()

    // Act
    await fireEvent.click(button('Ana, 09:00, livre'))
    await fireEvent.click(button(RUI))

    // Assert
    expect(screen.queryByRole('dialog')).toBeNull()
    expect(router.currentRoute.value.query).toEqual({})
    expect(gridCalls(calls)).toHaveLength(1)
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
