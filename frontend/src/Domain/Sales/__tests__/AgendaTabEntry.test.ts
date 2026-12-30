import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import DashboardView from '@/Dashboard/DashboardView.vue'
import { signInAs } from '@/Dashboard/__tests__/panelFixtures'
import { createFinanceRoutes } from '@/Domain/Finance/__tests__/fakeFinanceApi'
import { createScheduleRoutes, requestRow, type RequestRow } from '@/Domain/Schedule/__tests__/fakeScheduleApi'
import { installFakeSettingsApi } from '@/Domain/Settings/__tests__/fakeSettingsApi'
import { renderWithPlugins } from '@/utils/testRender'
import { envelope, holdFirstRequest, type FakeHandler } from '@/utils/testFetch'
import { tabBody } from './fakeSalesApi'

const TODAY = '2026-12-30'
const FROM_BOOKING = 'POST /sales/tabs/from-booking/:id'
const buttonName = 'Comanda de Ana Souza às 09:00'

const appointment = (overrides: Partial<RequestRow> = {}) =>
  requestRow({ id: 5, client_name: 'Ana Souza', date: TODAY, starts_at: '09:00', status: 'confirmed', ...overrides })

function installFakeApis(requests: RequestRow[], openTab: FakeHandler = () => ({ status: 201, body: tabBody({ id: 33, booking_request_id: 5 }) })) {
  return installFakeSettingsApi(undefined, {
    ...createFinanceRoutes({ today: TODAY }).routes,
    ...createScheduleRoutes({ today: TODAY, requests }).routes,
    'GET /team/staff': () => ({ status: 200, body: [] }),
    // The shared fake leaves cancelled times out of today's agenda; the API lists them.
    'GET /schedule/today': () => ({ status: 200, body: requests }),
    [FROM_BOOKING]: openTab,
  })
}

describe('AgendaTabEntry', () => {
  beforeEach(() => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date(2026, 11, 30, 8, 0))
  })

  afterEach(() => {
    vi.useRealTimers()
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it.each([
    ["opens the tab of today's appointment", 'owner'],
    ['lets a team barber open it too', 'barber'],
  ] as const)('%s', async (_name, role) => {
    // Arrange
    const { calls } = installFakeApis([appointment()])
    const { router } = renderWithPlugins(DashboardView, {}, () => signInAs(role))
    const button = await screen.findByRole('button', { name: buttonName })

    // Act
    await fireEvent.click(button)

    // Assert
    await vi.waitFor(() => expect(router.currentRoute.value.path).toBe('/painel/comandas/33'))
    const posts = calls.filter((call) => call.method === 'POST').map((call) => call.path)
    expect(posts).toEqual(['/sales/tabs/from-booking/5'])
  })

  it('does not show the button on completed or cancelled appointments', async () => {
    // Arrange
    installFakeApis([
      appointment(),
      appointment({ id: 6, client_name: 'Caio Rocha', starts_at: '10:00', status: 'completed' }),
      { ...appointment({ id: 7, client_name: 'Davi Lima', starts_at: '11:00' }), status: 'cancelled' as RequestRow['status'] },
    ])

    // Act
    renderWithPlugins(DashboardView, {}, () => signInAs('owner'))
    await screen.findByText('Davi Lima')

    // Assert
    const names = screen.getAllByRole('button', { name: /^Comanda/ }).map((button) => button.getAttribute('aria-label'))
    expect(names).toEqual([buttonName])
  })

  it.each([
    ['the API refuses (409)', () => envelope('INVALID_STATUS_TRANSITION', 409), 'Este pedido já foi atualizado. Atualize a página.'],
    [
      'the network fails',
      () => {
        throw new TypeError('offline')
      },
      'Sem conexão com o servidor. Verifique a internet e tente de novo.',
    ],
  ] as [string, FakeHandler, string][])('stays on the dashboard with an error when %s', async (_label, handler, message) => {
    // Arrange
    installFakeApis([appointment()], handler)
    const { router } = renderWithPlugins(DashboardView, {}, () => signInAs('owner'))
    const start = router.currentRoute.value.path
    const button = await screen.findByRole('button', { name: buttonName })

    // Act
    await fireEvent.click(button)

    // Assert
    const alert = await screen.findByRole('alert')
    expect(alert.textContent?.trim()).toBe(message)
    expect(router.currentRoute.value.path).toBe(start)
    await vi.waitFor(() => expect((screen.getByRole('button', { name: buttonName }) as HTMLButtonElement).disabled).toBe(false))
  })
  const tabPosts = (calls: { method: string; path: string }[]) => calls.filter((call) => call.method === 'POST').map((call) => call.path)
  /** Lets an answer that was released reach the screen. */
  const settle = () => new Promise((resolve) => setTimeout(resolve, 50))

  it('asks for the tab once when the button is tapped twice', async () => {
    // Arrange
    const { calls } = installFakeApis([appointment()])
    const held = holdFirstRequest('/sales/tabs/from-booking/5')
    const { router } = renderWithPlugins(DashboardView, {}, () => signInAs('owner'))
    const button = await screen.findByRole('button', { name: buttonName })

    // Act: both taps land before the screen redraws the button as disabled
    button.click()
    button.click()
    await held.started()
    await settle()
    held.release()

    // Assert
    await vi.waitFor(() => expect(router.currentRoute.value.path).toBe('/painel/comandas/33'))
    expect(tabPosts(calls)).toEqual(['/sales/tabs/from-booking/5'])
  })

  it('blocks only the button of the appointment whose tab is opening', async () => {
    // Arrange
    installFakeApis([appointment(), appointment({ id: 6, client_name: 'Caio Rocha', starts_at: '10:00' })])
    const held = holdFirstRequest('/sales/tabs/from-booking/5')
    renderWithPlugins(DashboardView, {}, () => signInAs('owner'))
    const button = (name: string) => screen.getByRole('button', { name }) as HTMLButtonElement
    await screen.findByRole('button', { name: buttonName })

    // Act
    await fireEvent.click(button(buttonName))
    await held.started()

    // Assert
    expect(button(buttonName).disabled).toBe(true)
    expect(button('Comanda de Caio Rocha às 10:00').disabled).toBe(false)
    held.release()
  })

  it('does not take the screen when the answer arrives after the dashboard was left', async () => {
    // Arrange
    const { calls } = installFakeApis([appointment()])
    const held = holdFirstRequest('/sales/tabs/from-booking/5')
    const { router, unmount } = renderWithPlugins(DashboardView, {}, () => signInAs('owner'))
    const push = vi.spyOn(router, 'push')
    await fireEvent.click(await screen.findByRole('button', { name: buttonName }))
    await held.started()

    // Act
    unmount()
    held.release()
    await vi.waitFor(() => expect(tabPosts(calls)).toHaveLength(1))
    await settle()

    // Assert
    expect(push).not.toHaveBeenCalled()
  })
})
