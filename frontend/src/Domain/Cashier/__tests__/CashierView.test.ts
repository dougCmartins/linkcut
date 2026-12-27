import { afterEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import CashierView from '../CashierView.vue'
import type { CashSessionBody } from '../cashier.api'
import { setHttpUnitIdProvider } from '@/http/client'
import { formatBRL } from '@/utils/currency'
import { envelope, holdFirstRequest } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'
import { cashierBody, installFakeCashierApi, movementBody, sessionBody, useTwoUnits } from './fakeCashierApi'

const plain = (text: string | null) => (text ?? '').replace(/\s/g, ' ')
const money = (cents: number) => plain(formatBRL(cents))
const field = () => screen.getByLabelText('Valor inicial em dinheiro') as HTMLInputElement
const NO_SALES = /Nenhuma venda em dinheiro foi registrada/

async function renderOpenSession(overrides: Partial<CashSessionBody> = {}) {
  installFakeCashierApi({ session: sessionBody(overrides) })
  const view = renderWithPlugins(CashierView)
  await screen.findByText('Saldo previsto')
  return view
}

describe('CashierView', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
    setHttpUnitIdProvider(null)
  })

  it('shows the opening form with the suggested amount', async () => {
    // Arrange
    const { calls } = installFakeCashierApi({ suggested_opening_in_cents: 3_000 })

    // Act
    renderWithPlugins(CashierView)
    await screen.findByRole('button', { name: 'Abrir caixa' })

    // Assert
    expect(field().value).toBe('30,00')
    expect(plain(screen.getByText(/do último caixa/).textContent)).toContain(money(3_000))
    expect(screen.getByLabelText('Observação (opcional)')).toBeTruthy()

    // Act
    await fireEvent.update(field(), '')
    await fireEvent.click(screen.getByRole('button', { name: 'Abrir caixa' }))

    // Assert
    await screen.findByText('Saldo previsto')
    expect(calls.at(-1)?.body).toEqual({ opening_in_cents: 0, note: null })
  })

  it('hides the hint and shows zero when nothing was left', async () => {
    // Arrange
    installFakeCashierApi()

    // Act
    renderWithPlugins(CashierView)
    await screen.findByRole('button', { name: 'Abrir caixa' })

    // Assert
    expect(field().value).toBe('0,00')
    expect(screen.queryByText(/do último caixa/)).toBeNull()
  })

  it('shows loading and error', async () => {
    // Arrange
    let isDown = true
    installFakeCashierApi(
      {},
      { 'GET /cashier/current': () => (isDown ? envelope('SERVER_ERROR', 500) : { status: 200, body: cashierBody() }) },
    )

    // Act
    renderWithPlugins(CashierView)

    // Assert
    expect(screen.getByRole('status').textContent).toContain('Carregando o caixa')
    expect((await screen.findByRole('alert')).textContent).toContain('Não foi possível carregar o caixa.')

    // Act
    isDown = false
    await fireEvent.click(screen.getByRole('button', { name: 'Tentar de novo' }))

    // Assert
    expect(await screen.findByRole('button', { name: 'Abrir caixa' })).toBeTruthy()
  })

  it('shows the summary and the movements', async () => {
    // Arrange / Act
    await renderOpenSession({
      cash_sales_in_cents: 4_000,
      supplies_in_cents: 5_000,
      withdrawals_in_cents: 1_000,
      expenses_in_cents: 700,
      advances_in_cents: 300,
      expected_in_cents: 17_000,
      movements: [
        movementBody({ id: 2, kind: 'advance', amount_in_cents: 300, description: null, staff_id: 2, staff_name: 'Bia' }),
        movementBody(),
      ],
    })

    // Assert
    for (const [label, cents] of [
      ['Saldo previsto', 17_000],
      ['Entradas', 5_000],
      ['Saídas', 2_000],
    ] as const) {
      expect(plain(screen.getByText(label).closest('article')!.textContent)).toContain(money(cents))
    }
    expect(screen.getByText('Saldo previsto').closest('article')!.className).toContain('bg-accent')
    for (const [label, cents] of [
      ['Valor inicial', 10_000],
      ['Vendas em dinheiro registradas', 4_000],
    ] as const) {
      expect(plain(screen.getByText(label).closest('div')!.textContent)).toContain(money(cents))
    }
    expect(screen.getAllByRole('listitem')).toHaveLength(2)
    expect(screen.getByText('Bia')).toBeTruthy()
    expect(screen.getByText('Troco')).toBeTruthy()
    expect(screen.queryByText(NO_SALES)).toBeNull()
  })

  it('amounts carry a sign and the label, not only a color', async () => {
    // Arrange / Act
    await renderOpenSession({
      movements: [movementBody(), movementBody({ id: 2, kind: 'withdrawal', amount_in_cents: 1_000 })],
    })

    // Assert
    const [supply, withdrawal] = screen.getAllByRole('listitem')
    expect(plain(supply!.textContent)).toContain('Reposição')
    expect(plain(supply!.textContent)).toContain(`+${money(5_000)}`)
    expect(plain(withdrawal!.textContent)).toContain('Sangria')
    expect(plain(withdrawal!.textContent)).toContain(`−${money(1_000)}`)
    for (const row of [supply!, withdrawal!]) {
      expect(row.querySelector('p.tabular-nums')!.className).toContain('text-ink')
      const colored = row.querySelectorAll('[class*="success"], [class*="danger"]')
      expect(colored).toHaveLength(1)
      expect(colored[0]!.getAttribute('aria-hidden')).toBe('true')
    }
  })

  it('warns about a session left open', async () => {
    // Arrange / Act
    await renderOpenSession({ business_date: '2026-10-16', is_from_previous_day: true })

    // Assert
    expect(screen.getByText(/Este caixa está aberto desde 16 de out/)).toBeTruthy()
    expect(screen.queryByText(/Você reabriu/)).toBeNull()
  })

  it('a reopened session of another day shows only its own warning', async () => {
    // Arrange / Act
    await renderOpenSession({
      business_date: '2026-10-16',
      is_from_previous_day: true,
      reopened_at: '2026-10-17T11:00:00+00:00',
    })

    // Assert
    expect(screen.getByText(/Você reabriu o caixa de 16 de out/)).toBeTruthy()
    expect(screen.queryByText(/Este caixa está aberto desde/)).toBeNull()
  })

  it('explains the difference when no cash sale was recorded', async () => {
    // Arrange / Act
    await renderOpenSession({ cash_sales_in_cents: 0 })

    // Assert
    expect(screen.getByText(NO_SALES)).toBeTruthy()
  })

  it('shows the register already open when the API refuses the opening', async () => {
    // Arrange
    const { openElsewhere } = installFakeCashierApi()
    renderWithPlugins(CashierView)
    await screen.findByRole('button', { name: 'Abrir caixa' })
    openElsewhere()

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Abrir caixa' }))

    // Assert
    expect(await screen.findByText('Saldo previsto')).toBeTruthy()
    expect((await screen.findByRole('alert')).textContent).toContain('Já existe um caixa aberto.')
    expect(screen.queryByRole('button', { name: 'Abrir caixa' })).toBeNull()
  })

  it('does not keep the button disabled by an opening of the previous unit', async () => {
    // Arrange
    const { calls } = installFakeCashierApi()
    const held = holdFirstRequest('/cashier/sessions')
    renderWithPlugins(CashierView)
    const organization = useTwoUnits()
    const submit = () => screen.getByRole('button', { name: 'Abrir caixa' }) as HTMLButtonElement
    await screen.findByRole('button', { name: 'Abrir caixa' })
    await fireEvent.click(submit())
    await held.started()
    expect(submit().disabled).toBe(true)

    // Act
    await organization.selectUnit(11).catch(() => undefined)
    await vi.waitFor(() => expect(calls.filter((call) => call.path === '/cashier/current').at(-1)?.headers['X-Unit']).toBe('11'))

    // Assert
    await vi.waitFor(() => expect(submit().disabled).toBe(false))
    held.release()
  })

  it('reloads when the unit changes', async () => {
    // Arrange
    const { calls } = installFakeCashierApi({}, {
      'GET /cashier/current': ({ headers }) => ({
        status: 200,
        body: cashierBody({ suggested_opening_in_cents: headers['X-Unit'] === '11' ? 2_000 : 1_000 }),
      }),
    })
    renderWithPlugins(CashierView)
    const organization = useTwoUnits()
    await vi.waitFor(() => expect(field().value).toBe('10,00'))

    // Act
    await organization.selectUnit(11).catch(() => undefined)

    // Assert
    await vi.waitFor(() => expect(field().value).toBe('20,00'))
    expect(calls.filter((call) => call.path === '/cashier/current').at(-1)?.headers['X-Unit']).toBe('11')
  })
})
