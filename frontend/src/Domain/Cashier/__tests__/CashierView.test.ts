import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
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
/** Lets every answer already on its way reach the screen. */
const settle = () => new Promise((resolve) => setTimeout(resolve, 20))
const NO_SALES = /Nenhuma venda em dinheiro foi registrada/
const outsideWarning = (cents: number) => `${money(cents)} em dinheiro recebido fora do caixa.`
const closingOutsideWarning = (cents: number) =>
  `${money(cents)} em dinheiro recebido fora do caixa não entra no saldo previsto. Se estiver na gaveta, ` +
  'a diferença do fechamento vai incluir esse valor. Para incluir, desista do fechamento e toque em "Incluir no caixa".'

async function renderOpenSession(overrides: Partial<CashSessionBody> = {}) {
  installFakeCashierApi({ session: sessionBody(overrides) })
  const view = renderWithPlugins(CashierView)
  await screen.findByText('Saldo previsto')
  return view
}

/** No cash sale in the session, and some cash received outside it. */
async function renderWithCashOutside() {
  installFakeCashierApi({ session: sessionBody({ cash_sales_in_cents: 0 }), unassigned: { total_in_cents: 4_500, count: 2 } })
  renderWithPlugins(CashierView)
  await screen.findByText('Saldo previsto')
}

describe('CashierView', () => {
  beforeEach(() => localStorage.clear())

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

  it('shows only the outside cash warning while cash is outside the session', async () => {
    // Arrange / Act
    await renderWithCashOutside()

    // Assert
    expect(plain(screen.getByText(/fora do caixa/).textContent).trim()).toBe(outsideWarning(4_500))
    expect(screen.getByRole('button', { name: 'Incluir no caixa' })).toBeTruthy()
    expect(screen.queryByText(NO_SALES)).toBeNull()
  })

  it('keeps the outside cash warning without the button while closing', async () => {
    // Arrange
    await renderWithCashOutside()

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Fechar caixa' }))

    // Assert
    expect(plain(screen.getByText(/fora do caixa/).textContent).trim()).toBe(closingOutsideWarning(4_500))
    expect(screen.queryByRole('button', { name: 'Incluir no caixa' })).toBeNull()
    const noSales = screen.getAllByText(NO_SALES)
    expect(noSales).toHaveLength(1)
    expect(noSales[0]!.closest('form')).not.toBeNull()
  })

  it('offers the inclusion again after giving up the closing', async () => {
    // Arrange
    await renderWithCashOutside()
    await fireEvent.click(screen.getByRole('button', { name: 'Fechar caixa' }))

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Desistir' }))

    // Assert
    expect(screen.getByRole('button', { name: 'Incluir no caixa' })).toBeTruthy()
    expect(screen.queryByText(/não entra no saldo previsto/)).toBeNull()
    expect(plain(screen.getByText(/fora do caixa/).textContent).trim()).toBe(outsideWarning(4_500))
    expect(screen.queryByText(NO_SALES)).toBeNull()
  })

  it('warns about cash outside the session by its count, not its total', async () => {
    // Arrange
    installFakeCashierApi({ session: sessionBody(), unassigned: { total_in_cents: 0, count: 1 } })

    // Act
    renderWithPlugins(CashierView)
    await screen.findByText('Saldo previsto')

    // Assert
    expect(plain(screen.getByText(/fora do caixa/).textContent).trim()).toBe(outsideWarning(0))
    expect(screen.getByRole('button', { name: 'Incluir no caixa' })).toBeTruthy()
  })

  it('shows the no-cash hint only once while closing', async () => {
    // Arrange
    await renderOpenSession({ cash_sales_in_cents: 0 })

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Fechar caixa' }))

    // Assert
    const noSales = screen.getAllByText(NO_SALES)
    expect(noSales).toHaveLength(1)
    expect(noSales[0]!.closest('form')).not.toBeNull()
  })

  it('includes the cash received outside the session', async () => {
    // Arrange
    const { calls } = installFakeCashierApi({ session: sessionBody(), unassigned: { total_in_cents: 4_500, count: 2 } })
    renderWithPlugins(CashierView)
    const include = await screen.findByRole('button', { name: 'Incluir no caixa' })
    expect(plain(screen.getByText(/fora do caixa/).textContent)).toContain(money(4_500))

    // Act
    await fireEvent.click(include)

    // Assert
    await vi.waitFor(() => expect(screen.queryByText(/fora do caixa/)).toBeNull())
    expect(screen.queryByRole('button', { name: 'Incluir no caixa' })).toBeNull()
    expect(plain(screen.getByText('Saldo previsto').closest('article')!.textContent)).toContain(money(14_500))
    expect(plain(screen.getByText('Vendas em dinheiro registradas').closest('div')!.textContent)).toContain(money(4_500))
    expect(calls.filter((call) => call.path === '/cashier/current/include-unassigned').map((call) => call.method)).toEqual(['POST'])
    await vi.waitFor(() => expect(document.activeElement).toBe(screen.getByRole('heading', { name: 'Movimentos' })))
  })

  it('sends the inclusion only once while it is on its way', async () => {
    // Arrange
    const { calls } = installFakeCashierApi({ session: sessionBody(), unassigned: { total_in_cents: 4_500, count: 1 } })
    const held = holdFirstRequest('/cashier/current/include-unassigned')
    renderWithPlugins(CashierView)
    const include = (await screen.findByRole('button', { name: 'Incluir no caixa' })) as HTMLButtonElement

    // Act
    await fireEvent.click(include)
    await held.started()
    await fireEvent.click(include)

    // Assert
    expect(include.disabled).toBe(true)

    // Act
    held.release()

    // Assert
    await vi.waitFor(() => expect(screen.queryByText(/fora do caixa/)).toBeNull())
    await settle()
    expect(calls.filter((call) => call.path === '/cashier/current/include-unassigned')).toHaveLength(1)
  })

  it('offers no inclusion when no cash is outside the session', async () => {
    // Arrange / Act
    await renderOpenSession()

    // Assert
    expect(screen.queryByText(/fora do caixa/)).toBeNull()
    expect(screen.queryByRole('button', { name: 'Incluir no caixa' })).toBeNull()
  })

  it('a reopened session offers only what the API reports as outside', async () => {
    // Arrange
    installFakeCashierApi({
      session: sessionBody({
        business_date: '2026-10-16',
        is_from_previous_day: true,
        reopened_at: '2026-10-17T11:00:00+00:00',
        cash_sales_in_cents: 2_000,
      }),
      unassigned: { total_in_cents: 1_700, count: 1 },
    })

    // Act
    renderWithPlugins(CashierView)
    await screen.findByText('Saldo previsto')

    // Assert
    expect(screen.getByText(/Você reabriu o caixa de 16 de out/)).toBeTruthy()
    expect(plain(screen.getByText(/fora do caixa/).textContent)).toContain(money(1_700))
    expect(screen.getByRole('button', { name: 'Incluir no caixa' })).toBeTruthy()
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
    const { calls } = installFakeCashierApi({}, {
      'GET /cashier/current': () => ({ status: 200, body: cashierBody() }),
      'POST /cashier/sessions': ({ headers }) =>
        headers['X-Unit'] === '11' ? { status: 200, body: cashierBody({ session: sessionBody() }) } : envelope('SERVER_ERROR', 500),
    })
    const openings = () => calls.filter((call) => call.path === '/cashier/sessions')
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

    // Act: the late refusal arrives while the new unit is opening its own register
    const heldInNewUnit = holdFirstRequest('/cashier/sessions')
    await fireEvent.click(submit())
    await heldInNewUnit.started()
    held.release()
    await vi.waitFor(() => expect(openings()).toHaveLength(1))
    await settle()

    // Assert
    expect(screen.queryByRole('alert')).toBeNull()
    expect(submit().disabled).toBe(true)

    // Act
    heldInNewUnit.release()

    // Assert
    expect(await screen.findByText('Saldo previsto')).toBeTruthy()
    expect(openings().map((call) => call.headers['X-Unit'])).toEqual([expect.not.stringMatching('11'), '11'])
  })

  it('offers to load again when the register open elsewhere cannot be read', async () => {
    // Arrange
    let isDown = false
    const { openElsewhere } = installFakeCashierApi()
    const answer = globalThis.fetch
    vi.stubGlobal('fetch', async (url: string, init: RequestInit = {}) =>
      isDown && url.endsWith('/cashier/current') ? new Response('{}', { status: 500 }) : answer(url, init),
    )
    renderWithPlugins(CashierView)
    await screen.findByRole('button', { name: 'Abrir caixa' })
    openElsewhere()
    isDown = true

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Abrir caixa' }))

    // Assert
    const retry = await screen.findByRole('button', { name: 'Tentar de novo' })
    await settle()
    expect(screen.getAllByRole('alert').map((alert) => alert.textContent)).toEqual(['Não foi possível carregar o caixa.'])

    // Act
    isDown = false
    await fireEvent.click(retry)

    // Assert
    expect(await screen.findByText('Saldo previsto')).toBeTruthy()
    expect(screen.queryByRole('alert')).toBeNull()
    expect((screen.getByRole('button', { name: 'Novo movimento' }) as HTMLButtonElement).disabled).toBe(false)
  })

  it('removes a movement after confirming', async () => {
    // Arrange
    const { calls } = installFakeCashierApi({
      session: sessionBody({ supplies_in_cents: 5_000, expected_in_cents: 15_000, movements: [movementBody()] }),
    })
    const removals = () => calls.filter((call) => call.method === 'DELETE')
    renderWithPlugins(CashierView)
    const remove = await screen.findByRole('button', { name: /^Remover Reposição de/ })
    expect(plain(remove.getAttribute('aria-label'))).toBe(`Remover Reposição de ${money(5_000)}`)
    expect(remove.className).toContain('size-11')

    // Act
    await fireEvent.click(remove)

    // Assert
    expect(screen.getByRole('group', { name: 'Remover este movimento?' })).toBeTruthy()
    expect(removals()).toHaveLength(0)

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Desistir' }))

    // Assert
    expect(screen.queryByRole('group', { name: 'Remover este movimento?' })).toBeNull()
    expect(removals()).toHaveLength(0)

    // Act
    await fireEvent.click(remove)
    await fireEvent.click(screen.getByRole('button', { name: 'Remover' }))

    // Assert
    expect(await screen.findByText('Nenhum movimento neste caixa.')).toBeTruthy()
    expect(removals().map((call) => call.path)).toEqual(['/cashier/current/movements/1'])
    expect(plain(screen.getByText('Saldo previsto').closest('article')!.textContent)).toContain(money(10_000))
    await vi.waitFor(() => expect(document.activeElement).toBe(screen.getByRole('heading', { name: 'Movimentos' })))
  })

  it('tells the day of the closed register that keeps the movement', async () => {
    // Arrange
    const { closeElsewhere } = installFakeCashierApi({
      session: sessionBody({ business_date: '2026-10-16', is_from_previous_day: true, movements: [movementBody()] }),
    })
    renderWithPlugins(CashierView)
    await fireEvent.click(await screen.findByRole('button', { name: /^Remover Reposição/ }))
    closeElsewhere()

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Remover' }))

    // Assert
    expect((await screen.findByRole('alert')).textContent?.trim()).toBe(
      'Esse dinheiro está no caixa de 16 de out, que já foi fechado. Reabra esse caixa primeiro.',
    )
    expect(screen.getByRole('button', { name: 'Abrir caixa' })).toBeTruthy()
  })

  it.each(['removing', 'a new movement', 'closing'])('drops the message of the last refusal when starting %s', async (action) => {
    // Arrange
    installFakeCashierApi(
      { session: sessionBody({ movements: [movementBody()] }) },
      { 'DELETE /cashier/current/movements/:id': () => envelope('SERVER_ERROR', 500) },
    )
    renderWithPlugins(CashierView)
    const remove = async () => {
      await fireEvent.click(await screen.findByRole('button', { name: /^Remover Reposição/ }))
      await fireEvent.click(screen.getByRole('button', { name: 'Remover' }))
    }
    await remove()
    await screen.findByRole('alert')
    await vi.waitFor(() => expect((screen.getByRole('button', { name: 'Fechar caixa' }) as HTMLButtonElement).disabled).toBe(false))
    const held = holdFirstRequest('/cashier/current/movements/1')

    // Act
    if (action === 'removing') await remove()
    else await fireEvent.click(screen.getByRole('button', { name: action === 'closing' ? 'Fechar caixa' : 'Novo movimento' }))

    // Assert
    expect(screen.queryByRole('alert')).toBeNull()
    held.release()
  })

  it('records a movement and shows it in the list', async () => {
    // Arrange
    await renderOpenSession()
    await fireEvent.click(screen.getByRole('button', { name: 'Novo movimento' }))
    await screen.findByRole('dialog', { name: 'Novo movimento' })

    // Act
    await fireEvent.update(screen.getByLabelText('Valor'), '25,00')
    await fireEvent.click(screen.getByRole('button', { name: 'Lançar' }))

    // Assert
    await vi.waitFor(() => expect(screen.queryByRole('dialog')).toBeNull())
    expect(plain(screen.getByRole('listitem').textContent)).toContain(`+${money(2_500)}`)
    expect(plain(screen.getByText('Saldo previsto').closest('article')!.textContent)).toContain(money(12_500))
  })

  it('fills the opening again after a closing', async () => {
    // Arrange: opened here with values that must not come back
    installFakeCashierApi({ suggested_opening_in_cents: 3_000 })
    renderWithPlugins(CashierView)
    await screen.findByRole('button', { name: 'Abrir caixa' })
    await fireEvent.update(field(), '99,00')
    await fireEvent.update(screen.getByLabelText('Observação (opcional)'), 'Antiga')
    await fireEvent.click(screen.getByRole('button', { name: 'Abrir caixa' }))
    await fireEvent.click(await screen.findByRole('button', { name: 'Fechar caixa' }))
    await fireEvent.update(screen.getByLabelText('Dinheiro contado'), '99,00')
    await fireEvent.update(screen.getByLabelText('Fica para o próximo caixa'), '12,00')
    await fireEvent.click(screen.getByRole('button', { name: 'Fechar caixa' }))
    await fireEvent.click(screen.getByRole('button', { name: 'Fechar' }))

    // Act
    await fireEvent.click(await screen.findByRole('button', { name: 'Abrir novo caixa' }))
    await screen.findByRole('button', { name: 'Abrir caixa' })

    // Assert
    expect(field().value).toBe('12,00')
    expect((screen.getByLabelText('Observação (opcional)') as HTMLInputElement).value).toBe('')
  })

  it('moves the focus to the opening form after a closing', async () => {
    // Arrange
    await renderOpenSession()
    await fireEvent.click(screen.getByRole('button', { name: 'Fechar caixa' }))
    await fireEvent.update(screen.getByLabelText('Dinheiro contado'), '100,00')
    await fireEvent.click(screen.getByRole('button', { name: 'Fechar caixa' }))
    await fireEvent.click(screen.getByRole('button', { name: 'Fechar' }))

    // Act
    await fireEvent.click(await screen.findByRole('button', { name: 'Abrir novo caixa' }))

    // Assert
    const title = await screen.findByRole('heading', { name: 'Abrir caixa' })
    await vi.waitFor(() => expect(document.activeElement).toBe(title))
  })

  it('moves the focus to "Tentar de novo" when the load for the next opening fails', async () => {
    // Arrange
    let isDown = false
    installFakeCashierApi(
      { session: sessionBody() },
      {
        'GET /cashier/current': () =>
          isDown ? envelope('SERVER_ERROR', 500) : { status: 200, body: cashierBody({ session: sessionBody() }) },
      },
    )
    renderWithPlugins(CashierView)
    await fireEvent.click(await screen.findByRole('button', { name: 'Fechar caixa' }))
    await fireEvent.update(screen.getByLabelText('Dinheiro contado'), '100,00')
    await fireEvent.click(screen.getByRole('button', { name: 'Fechar caixa' }))
    await fireEvent.click(screen.getByRole('button', { name: 'Fechar' }))
    const openNext = await screen.findByRole('button', { name: 'Abrir novo caixa' })
    isDown = true

    // Act
    await fireEvent.click(openNext)

    // Assert
    await vi.waitFor(() => expect(document.activeElement).toBe(screen.getByRole('button', { name: 'Tentar de novo' })))
  })

  it('closes the movement sheet when the unit changes', async () => {
    // Arrange
    const { calls } = installFakeCashierApi({ session: sessionBody() })
    renderWithPlugins(CashierView)
    const organization = useTwoUnits()
    await fireEvent.click(await screen.findByRole('button', { name: 'Novo movimento' }))
    await screen.findByRole('dialog', { name: 'Novo movimento' })

    // Act
    await organization.selectUnit(11).catch(() => undefined)

    // Assert
    await vi.waitFor(() => expect(calls.filter((call) => call.path === '/cashier/current').at(-1)?.headers['X-Unit']).toBe('11'))
    expect(await screen.findByText('Saldo previsto')).toBeTruthy()
    await settle()
    expect(screen.queryByRole('dialog')).toBeNull()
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
