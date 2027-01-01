import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen, within } from '@testing-library/vue'
import { defineComponent, h, nextTick } from 'vue'
import { RouterView } from 'vue-router'
import CashSessionView from '../CashSessionView.vue'
import { setHttpUnitIdProvider } from '@/http/client'
import { formatBRL } from '@/utils/currency'
import { holdFirstRequest } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'
import { installFakeCashierApi, movementBody, sessionBody, useTwoUnits } from './fakeCashierApi'
import type { CashierBody } from '../cashier.api'

const PAST = sessionBody({
  id: 7,
  status: 'closed',
  business_date: '2026-10-02',
  counted_in_cents: 10_500,
  difference_in_cents: 500,
  carry_over_in_cents: 0,
  movements: [movementBody()],
})

const plain = (text: string | null) => (text ?? '').replace(/\s/g, ' ')
const money = (cents: number) => plain(formatBRL(cents))
/** The text of a label and the value beside it. */
const pair = (label: string) => plain(screen.getByText(label).parentElement!.textContent)

/** The detail on its own address; the other screens are empty here. */
async function renderDetail(current: Partial<CashierBody> = {}, past = PAST) {
  const api = installFakeCashierApi(current, {}, { sessions: [past] })
  const Screen = defineComponent(() => () => h(RouterView, null, {
    default: ({ route }: { route: { name?: unknown } }) => (route.name === 'cashier-session' ? h(CashSessionView) : null),
  }))
  const view = renderWithPlugins(Screen)
  await view.router.push('/painel/caixa/historico/7')
  await screen.findByRole('button', { name: 'Reabrir caixa' })
  const reopenings = () => api.calls.filter((call) => call.path === '/cashier/sessions/7/reopen')
  return { ...view, reopenings }
}

async function confirmReopen(): Promise<void> {
  await fireEvent.click(screen.getByRole('button', { name: 'Reabrir caixa' }))
  await fireEvent.click(screen.getByRole('button', { name: 'Reabrir' }))
}

describe('CashSessionView', () => {
  beforeEach(() => localStorage.clear())

  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
    setHttpUnitIdProvider(null)
  })

  it('shows the summary of the closed session', async () => {
    // Arrange / Act: every amount is different, so none can stand in for another
    await renderDetail(
      {},
      {
        ...PAST,
        opening_in_cents: 10_000,
        cash_sales_in_cents: 20_000,
        supplies_in_cents: 3_000,
        withdrawals_in_cents: 4_000,
        expenses_in_cents: 1_500,
        advances_in_cents: 2_500,
        expected_in_cents: 25_000,
        counted_in_cents: 25_700,
        difference_in_cents: 700,
        carry_over_in_cents: 6_000,
      },
    )

    // Assert
    expect(pair('Saldo previsto')).toContain(money(25_000))
    const rows = screen.getAllByRole('term').map((term) => plain(term.parentElement!.textContent))
    expect(rows).toEqual([
      `Valor inicial${money(10_000)}`,
      `Vendas em dinheiro registradas${money(20_000)}`,
      `Reposição${money(3_000)}`,
      `Sangria${money(4_000)}`,
      `Despesa${money(1_500)}`,
      `Vale${money(2_500)}`,
      `Contado${money(25_700)}`,
      `DiferençaSobra de ${money(700)}`,
      `Fica para o próximo caixa${money(6_000)}`,
    ])
  })

  it('lists the cash sales', async () => {
    // Arrange: local times, so the shown hour does not depend on the zone of the machine
    const sale = { id: 31, tab_id: 12, client_name: 'Ana', amount_in_cents: 2_000, paid_at: new Date(2026, 9, 2, 14, 30).toISOString() }
    const unnamed = { id: 30, tab_id: 11, client_name: null, amount_in_cents: 500, paid_at: new Date(2026, 9, 2, 9, 5).toISOString() }

    // Act
    await renderDetail({}, { ...PAST, cash_payments: [sale, unnamed] })

    // Assert
    const section = screen.getByRole('region', { name: 'Vendas em dinheiro' })
    const [first, second] = within(section).getAllByRole('listitem')
    for (const text of ['Ana', 'Comanda nº 12 · 14:30', money(2_000)]) expect(plain(first!.textContent)).toContain(text)
    for (const text of ['Cliente não informado', 'Comanda nº 11 · 09:05', money(500)]) {
      expect(plain(second!.textContent)).toContain(text)
    }
  })

  it('says when the session has no cash sale', async () => {
    // Arrange / Act
    await renderDetail({}, { ...PAST, cash_payments: [] })

    // Assert
    const section = screen.getByRole('region', { name: 'Vendas em dinheiro' })
    expect(within(section).getByText('Nenhuma venda em dinheiro neste caixa.')).toBeTruthy()
    expect(within(section).queryByRole('listitem')).toBeNull()
  })

  it('reopens after confirming', async () => {
    // Arrange
    const { router, reopenings } = await renderDetail()
    expect(screen.getByText('Fechado')).toBeTruthy()
    expect(screen.getByText('Troco')).toBeTruthy()
    expect(screen.queryByRole('button', { name: /^Remover/ })).toBeNull()

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Reabrir caixa' }))
    await fireEvent.click(screen.getByRole('button', { name: 'Desistir' }))

    // Assert
    expect(reopenings()).toHaveLength(0)
    await vi.waitFor(() => expect(document.activeElement).toBe(screen.getByRole('button', { name: 'Reabrir caixa' })))

    // Act
    await confirmReopen()

    // Assert
    await vi.waitFor(() => expect(router.currentRoute.value.name).toBe('cashier'))
    expect(reopenings().map((call) => call.method)).toEqual(['POST'])
  })

  it('shows the already open error', async () => {
    // Arrange
    const { router } = await renderDetail({ session: sessionBody({ id: 8 }) })

    // Act
    await confirmReopen()

    // Assert
    expect((await screen.findByRole('alert')).textContent?.trim()).toBe('Já existe um caixa aberto. Feche-o antes.')
    expect(router.currentRoute.value.name).toBe('cashier-session')
    expect((screen.getByRole('button', { name: 'Reabrir caixa' }) as HTMLButtonElement).disabled).toBe(false)
  })

  it('stays where she went when the reopening answers after leaving', async () => {
    // Arrange
    const { router, reopenings } = await renderDetail()
    const held = holdFirstRequest('/cashier/sessions/7/reopen')
    await confirmReopen()
    await held.started()

    // Act
    await router.push('/painel/caixa/historico')
    held.release()
    await vi.waitFor(() => expect(reopenings()).toHaveLength(1))
    await new Promise((resolve) => setTimeout(resolve, 20))

    // Assert
    expect(router.currentRoute.value.path).toBe('/painel/caixa/historico')
  })

  it('leaves the detail when the unit changes', async () => {
    // Arrange
    const { router } = await renderDetail()
    const organization = useTwoUnits()
    await new Promise((resolve) => setTimeout(resolve, 0))
    // The first unit of the visit does not send away who opened the address directly.
    expect(router.currentRoute.value.name).toBe('cashier-session')

    // Act
    await organization.selectUnit(11).catch(() => undefined)

    // Assert
    await vi.waitFor(() => expect(router.currentRoute.value.path).toBe('/painel/caixa'))
  })

  it('leaves the detail when the API refuses the unit', async () => {
    // Arrange: the store first drops the refused unit, and only then takes the main one
    const { router } = await renderDetail()
    const organization = useTwoUnits()
    await nextTick()

    // Act
    organization.activeUnitId = null
    await nextTick()
    organization.activeUnitId = 11

    // Assert
    await vi.waitFor(() => expect(router.currentRoute.value.path).toBe('/painel/caixa'))
  })
})
