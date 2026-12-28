import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import CashierHistoryView from '../CashierHistoryView.vue'
import { setHttpUnitIdProvider } from '@/http/client'
import { formatBRL } from '@/utils/currency'
import { envelope, holdFirstRequest, type FakeHandler } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'
import { installFakeCashierApi, movementBody, sessionBody, TODAY, useTwoUnits, type FakeHistory } from './fakeCashierApi'

const plain = (text: string | null) => (text ?? '').replace(/\s/g, ' ')
const money = (cents: number) => plain(formatBRL(cents))
const items = () => screen.queryAllByRole('listitem').map((item) => plain(item.textContent))
const tab = (name: string) => fireEvent.click(screen.getByRole('tab', { name }))
const settle = () => new Promise((resolve) => setTimeout(resolve, 20))

const closedSession = (id: number, day: string) =>
  sessionBody({ id, status: 'closed', business_date: day, expected_in_cents: 12_000, counted_in_cents: 11_500, difference_in_cents: -500 })

function render(history: FakeHistory = {}, routes: Record<string, FakeHandler> = {}) {
  const api = installFakeCashierApi({}, routes, history)
  const view = renderWithPlugins(CashierHistoryView)
  const asked = (path: string) => api.calls.filter((call) => call.path.startsWith(`${path}?`)).map((call) => call.query)
  return { ...api, ...view, asked }
}

describe('CashierHistoryView', () => {
  beforeEach(() => localStorage.clear())

  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
    setHttpUnitIdProvider(null)
  })

  it('lists sessions and movements of the period', async () => {
    // Arrange / Act
    render({
      sessions: [sessionBody({ id: 2 }), closedSession(1, '2026-10-02'), closedSession(3, '2026-09-30')],
      movements: [movementBody(), movementBody({ id: 2, kind: 'withdrawal', amount_in_cents: 1_000, description: 'Cofre' })],
    })
    await screen.findByText('Aberto')

    // Assert
    expect(items()).toHaveLength(2)
    expect(items()[1]).toContain('Fechado')
    expect(items()[1]).toContain(money(12_000))
    expect(items()[1]).toContain(money(11_500))
    expect(items()[1]).toContain(`Falta de ${money(500)}`)
    expect(screen.getAllByRole('link').map((link) => link.getAttribute('href'))).toContain('/painel/caixa/historico/1')
    const panel = screen.getByRole('tabpanel')
    expect(panel.id).toBe(screen.getByRole('tab', { name: 'Caixas' }).getAttribute('aria-controls'))

    // Act
    await tab('Movimentos')

    // Assert
    await screen.findByText('Cofre')
    expect(items()).toHaveLength(2)
    expect(screen.getByRole('tabpanel').id).toBe('cashier-history-panel-movements')
    const totals = plain(screen.getByRole('heading', { name: 'Total por tipo' }).closest('section')!.textContent)
    expect(totals).toContain(`Reposição${money(5_000)}`)
    expect(totals).toContain(`Sangria${money(1_000)}`)
  })

  it('loads the next slice', async () => {
    // Arrange
    const { asked } = render({ sessions: [closedSession(2, TODAY), closedSession(1, '2026-10-02')], pageSize: 1 })
    const more = await screen.findByRole('button', { name: 'Carregar mais' })
    expect(items()).toHaveLength(1)

    // Act
    await fireEvent.click(more)

    // Assert
    await vi.waitFor(() => expect(items()).toHaveLength(2))
    expect(asked('/cashier/sessions').map((query) => query.get('cursor'))).toEqual([null, '1'])
    expect(screen.queryByRole('button', { name: 'Carregar mais' })).toBeNull()
  })

  it('filters movements by kind', async () => {
    // Arrange
    const { asked } = render({
      movements: [movementBody(), movementBody({ id: 2, kind: 'withdrawal', description: 'Cofre' })],
    })
    await tab('Movimentos')
    await screen.findByText('Cofre')
    expect(screen.getByRole('radio', { name: 'Todos' }).getAttribute('aria-checked')).toBe('true')

    // Act
    await fireEvent.click(screen.getByRole('radio', { name: 'Sangria' }))

    // Assert
    await vi.waitFor(() => expect(items()).toHaveLength(1))
    expect(items()[0]).toContain('Cofre')
    expect(asked('/cashier/movements').at(-1)?.get('kind')).toBe('withdrawal')

    // Act
    await fireEvent.click(screen.getByRole('radio', { name: 'Todos' }))

    // Assert
    await vi.waitFor(() => expect(items()).toHaveLength(2))
    expect(asked('/cashier/movements').at(-1)?.has('kind')).toBe(false)
  })

  it('asks again when the period changes', async () => {
    // Arrange
    const { asked } = render({ sessions: [closedSession(2, TODAY), closedSession(1, '2026-10-02')] })
    await vi.waitFor(() => expect(items()).toHaveLength(2))

    // Act
    await fireEvent.click(screen.getByRole('radio', { name: 'Semana' }))

    // Assert
    await vi.waitFor(() => expect(items()).toHaveLength(1))
    const query = asked('/cashier/sessions').at(-1)!
    expect([query.get('from'), query.get('to'), query.get('cursor')]).toEqual(['2026-10-12', TODAY, null])
  })

  it('keeps the totals when more movements are loaded', async () => {
    // Arrange
    const { asked } = render({
      movements: [movementBody(), movementBody({ id: 2, kind: 'withdrawal', amount_in_cents: 1_000, description: 'Cofre' })],
      pageSize: 1,
    })
    await tab('Movimentos')
    const more = await screen.findByRole('button', { name: 'Carregar mais' })
    const totals = () => plain(screen.getByRole('heading', { name: 'Total por tipo' }).closest('section')!.textContent)
    const firstTotals = totals()
    expect(firstTotals).toContain(`Sangria${money(1_000)}`)

    // Act
    await fireEvent.click(more)

    // Assert
    await vi.waitFor(() => expect(items()).toHaveLength(2))
    expect(asked('/cashier/movements').at(-1)?.get('cursor')).toBe('1')
    expect(totals()).toBe(firstTotals)
  })

  it('starts the period from the API today', async () => {
    // Arrange / Act
    const { asked, calls } = render()
    await screen.findByText('Nenhum caixa neste período.')

    // Assert
    expect(calls[0]!.path).toBe('/cashier/current')
    expect(asked('/cashier/sessions')).toHaveLength(1)
    expect(asked('/cashier/sessions')[0]!.get('from')).toBe('2026-10-01')
    expect(asked('/cashier/sessions')[0]!.get('to')).toBe(TODAY)

    // Act
    await fireEvent.click(screen.getByRole('radio', { name: 'Personalizado' }))

    // Assert
    expect((screen.getByLabelText('Até') as HTMLInputElement).max).toBe(TODAY)
  })

  it('shows empty and error', async () => {
    // Arrange
    let isDown = true
    render(
      {},
      {
        'GET /cashier/sessions': () =>
          isDown ? envelope('SERVER_ERROR', 500) : { status: 200, body: { today: TODAY, items: [], next_cursor: null } },
      },
    )

    // Assert
    expect((await screen.findByRole('alert')).textContent).toContain('Não foi possível carregar o histórico.')

    // Act
    isDown = false
    await fireEvent.click(screen.getByRole('button', { name: 'Tentar de novo' }))

    // Assert
    expect(await screen.findByText('Nenhum caixa neste período.')).toBeTruthy()
    expect(screen.queryByRole('alert')).toBeNull()

    // Act
    await tab('Movimentos')

    // Assert
    expect(await screen.findByText('Nenhum movimento neste período.')).toBeTruthy()
  })

  it('reloads when the unit changes', async () => {
    // Arrange: the first answer of the previous unit is still on its way
    const api = installFakeCashierApi({}, {}, { sessions: [closedSession(1, TODAY)] })
    const held = holdFirstRequest(`/cashier/sessions?from=2026-10-01&to=${TODAY}`)
    renderWithPlugins(CashierHistoryView)
    const organization = useTwoUnits()
    setHttpUnitIdProvider(() => organization.activeUnitId)
    await held.started()

    // Act
    await organization.selectUnit(11).catch(() => undefined)

    // Assert
    await screen.findByText('Fechado')
    held.release()
    await settle()
    expect(items()).toHaveLength(1)
    const sessions = api.calls.filter((call) => call.path.startsWith('/cashier/sessions?'))
    expect(sessions[0]!.headers['X-Unit']).toBe('11')
  })
})
