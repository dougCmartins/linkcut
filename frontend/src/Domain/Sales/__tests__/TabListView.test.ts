import { afterEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import TabListView from '../TabListView.vue'
import { useTabStore } from '../tab.store'
import { envelope, holdFirstRequest, type FakeHandler } from '@/utils/testFetch'
import { useTwoUnits } from '@/Domain/Cashier/__tests__/fakeCashierApi'
import { renderWithPlugins } from '@/utils/testRender'
import { installFakeSalesApi, tabBody } from './fakeSalesApi'

const spaced = (text: string | null) => text?.replace(/\s/g, ' ') ?? ''
/** Lets every answer already on its way reach the screen. */
const settle = () => new Promise((resolve) => setTimeout(resolve, 20))
const newSaleButton = () => screen.getByRole('button', { name: 'Nova venda' }) as HTMLButtonElement

/** Each unit has its own open tab, named after it. */
const tabsByUnit: FakeHandler = ({ query, headers }) => ({
  status: 200,
  body: query.get('status') === 'closed' ? [] : [tabBody({ client_name: headers['X-Unit'] === '11' ? 'Cliente Centro' : 'Cliente Matriz' })],
})

function renderInFirstUnit() {
  let organization!: ReturnType<typeof useTwoUnits>
  const view = renderWithPlugins(TabListView, {}, () => (organization = useTwoUnits()))
  return { ...view, organization }
}

describe('TabListView', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('shows loading, empty, error and the list', async () => {
    // Arrange
    installFakeSalesApi({}, { 'GET /sales/tabs': () => envelope('SERVER_ERROR', 500) })

    // Act
    const { container } = renderWithPlugins(TabListView)

    // Assert
    expect(screen.getByRole('status').textContent).toContain('Carregando as comandas')
    expect((await screen.findByRole('alert')).textContent).toContain('Não foi possível carregar as comandas.')

    // Act
    installFakeSalesApi()
    await fireEvent.click(screen.getByRole('button', { name: 'Tentar de novo' }))

    // Assert
    expect(await screen.findByText('Nenhuma comanda aberta.')).toBeTruthy()

    // Act
    installFakeSalesApi({ open: [tabBody({ client_name: 'Ana' })] })
    await fireEvent.click(screen.getByRole('tab', { name: 'Fechadas hoje' }))
    expect(await screen.findByText('Nenhuma comanda fechada hoje.')).toBeTruthy()
    await useTabStore().load()
    await fireEvent.click(screen.getByRole('tab', { name: 'Abertas' }))

    // Assert
    expect(await screen.findByText('Ana')).toBeTruthy()
    expect(spaced(container.textContent)).toContain('Venda avulsa · 30 de dez · 1 item')
    expect(spaced(screen.getByRole('link', { name: /Ana/ }).textContent)).toContain('R$ 30,00')
    expect(screen.getByRole('link', { name: /Ana/ }).getAttribute('href')).toBe('/painel/comandas/1')
  })

  it('switches between open and closed today', async () => {
    // Arrange
    installFakeSalesApi({
      open: [tabBody({ id: 1, client_name: 'Ana' })],
      closed: [tabBody({ id: 2, status: 'closed', client_name: 'Bruno', booking_request_id: 5 })],
    })
    renderWithPlugins(TabListView)
    await screen.findByText('Ana')

    // Act
    await fireEvent.click(screen.getByRole('tab', { name: 'Fechadas hoje' }))

    // Assert
    expect(screen.getByText('Bruno')).toBeTruthy()
    expect(screen.queryByText('Ana')).toBeNull()
    expect(screen.getByText('Total fechado hoje')).toBeTruthy()
    expect(screen.getByRole('tab', { name: 'Fechadas hoje' }).getAttribute('aria-selected')).toBe('true')
  })

  it('new sale opens the tab screen', async () => {
    // Arrange
    const { calls } = installFakeSalesApi()
    const { router } = renderWithPlugins(TabListView)
    await screen.findByText('Nenhuma comanda aberta.')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Nova venda' }))

    // Assert
    await vi.waitFor(() => expect(router.currentRoute.value.fullPath).toBe('/painel/comandas/9'))
    expect(calls.filter((call) => call.method === 'POST').map((call) => call.path)).toEqual(['/sales/tabs'])
  })

  it('shows the translated error when the new sale is refused', async () => {
    // Arrange
    installFakeSalesApi({}, { 'POST /sales/tabs': () => envelope('OWNER_REQUIRED', 403) })
    const { router } = renderWithPlugins(TabListView)
    await screen.findByText('Nenhuma comanda aberta.')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Nova venda' }))

    // Assert
    expect((await screen.findByRole('alert')).textContent).toContain('Só a dona da conta')
    expect(router.currentRoute.value.fullPath).not.toContain('/painel/comandas/')
  })

  it('does not repeat the kind of a tab without a client', async () => {
    // Arrange
    installFakeSalesApi({ open: [tabBody()] })

    // Act
    renderWithPlugins(TabListView)

    // Assert
    const link = await screen.findByRole('link', { name: /Venda avulsa/ })
    expect(link.textContent?.match(/Venda avulsa/g)).toHaveLength(1)
    expect(spaced(link.textContent)).toContain('30 de dez · 1 item')
  })

  it('reloads with the new unit when the unit changes', async () => {
    // Arrange
    const { calls } = installFakeSalesApi({}, { 'GET /sales/tabs': tabsByUnit })
    const { organization } = renderInFirstUnit()
    await screen.findByText('Cliente Matriz')

    // Act
    await organization.selectUnit(11).catch(() => undefined)

    // Assert
    expect(await screen.findByText('Cliente Centro')).toBeTruthy()
    expect(screen.queryByText('Cliente Matriz')).toBeNull()
    const reads = calls.filter((call) => call.path.startsWith('/sales/tabs'))
    expect(reads.map((call) => call.headers['X-Unit'])).toEqual(['10', '10', '11', '11'])
  })

  it('drops the late list of the previous unit', async () => {
    // Arrange
    installFakeSalesApi({}, { 'GET /sales/tabs': tabsByUnit })
    const held = holdFirstRequest('/sales/tabs?status=open')
    const { organization } = renderInFirstUnit()
    await held.started()
    await organization.selectUnit(11).catch(() => undefined)
    await screen.findByText('Cliente Centro')

    // Act
    held.release()
    await settle()

    // Assert
    expect(screen.getByText('Cliente Centro')).toBeTruthy()
    expect(screen.queryByText('Cliente Matriz')).toBeNull()
  })

  it('is not locked nor shown an error by a new sale of the previous unit', async () => {
    // Arrange
    const { calls } = installFakeSalesApi(
      {},
      {
        'POST /sales/tabs': ({ headers }) =>
          headers['X-Unit'] === '11' ? { status: 201, body: tabBody({ id: 9 }) } : envelope('SERVER_ERROR', 500),
      },
    )
    const sales = () => calls.filter((call) => call.method === 'POST' && call.path === '/sales/tabs')
    const held = holdFirstRequest('/sales/tabs')
    const { organization, router } = renderInFirstUnit()
    await screen.findByText('Nenhuma comanda aberta.')
    await fireEvent.click(newSaleButton())
    await held.started()
    expect(newSaleButton().disabled).toBe(true)

    // Act
    await organization.selectUnit(11).catch(() => undefined)

    // Assert
    await vi.waitFor(() => expect(newSaleButton().disabled).toBe(false))

    // Act: the late refusal arrives while the new unit is creating its own sale
    const heldInNewUnit = holdFirstRequest('/sales/tabs')
    await fireEvent.click(newSaleButton())
    await heldInNewUnit.started()
    held.release()
    await vi.waitFor(() => expect(sales()).toHaveLength(1))
    await settle()

    // Assert
    expect(screen.queryByRole('alert')).toBeNull()
    expect(newSaleButton().disabled).toBe(true)

    // Act
    heldInNewUnit.release()

    // Assert
    await vi.waitFor(() => expect(router.currentRoute.value.fullPath).toBe('/painel/comandas/9'))
  })

  it('does not open the tab of a new sale answered after the screen is left', async () => {
    // Arrange
    installFakeSalesApi()
    const held = holdFirstRequest('/sales/tabs')
    const { router, unmount } = renderWithPlugins(TabListView)
    await screen.findByText('Nenhuma comanda aberta.')
    await fireEvent.click(newSaleButton())
    await held.started()
    const push = vi.spyOn(router, 'push')

    // Act
    unmount()
    held.release()
    await settle()

    // Assert
    expect(push).not.toHaveBeenCalled()
  })
})
