import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { waitFor } from '@testing-library/vue'
import App from '@/App.vue'
import { useCashierStore } from '../cashier.store'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import { LoadStatus } from '@/types/loadStatus'
import { holdFirstRequest, installFakeApi } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'
import { installFakeCashierApi, sessionBody, TODAY, useTwoUnits } from './fakeCashierApi'

describe('cashier store', () => {
  beforeEach(() => setActivePinia(createPinia()))

  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
    localStorage.clear()
  })

  it('clear drops the previous unit', async () => {
    // Arrange
    installFakeCashierApi({ session: sessionBody(), suggested_opening_in_cents: 3_000 })
    const store = useCashierStore()
    await store.load()
    expect(store.today).toBe(TODAY)

    // Act
    store.clear()

    // Assert
    expect(store.session).toBeNull()
    expect(store.today).toBeNull()
    expect(store.suggestedOpeningInCents).toBe(0)
    expect(store.status).toBe(LoadStatus.Idle)
  })

  it('clear drops the cash outside the session of the previous unit', async () => {
    // Arrange
    installFakeCashierApi({ session: sessionBody(), unassigned: { total_in_cents: 4_500, count: 2 } })
    const store = useCashierStore()
    await store.load()
    expect(store.unassigned).toEqual({ totalInCents: 4_500, count: 2 })

    // Act
    store.clear()

    // Assert
    expect(store.unassigned).toEqual({ totalInCents: 0, count: 0 })
  })

  it('ignores a late response of the previous unit', async () => {
    // Arrange
    installFakeCashierApi({ session: sessionBody() })
    const held = holdFirstRequest('/cashier/current')
    const store = useCashierStore()
    const loading = store.load()
    await held.started()

    // Act
    store.clear()
    held.release()
    await loading

    // Assert
    expect(store.session).toBeNull()
    expect(store.status).toBe(LoadStatus.Idle)
  })

  it('is cleared when the user leaves', async () => {
    // Arrange
    installFakeApi({})
    renderWithPlugins(App, {}, () => {
      useAuthStore().startSession({
        accessToken: 'a',
        refreshToken: 'r',
        accessExpiresAt: Date.now() + 60_000,
        refreshExpiresAt: Date.now() + 120_000,
        user: {
          id: 7,
          tenantId: 10,
          name: 'Rafa',
          email: 'rafa@example.com',
          phoneMasked: null,
          role: 'owner',
          twoFactorChannel: null,
          availableChannels: [],
        },
      })
    })
    const store = useCashierStore()
    store.today = TODAY

    // Act
    useAuthStore().forget()

    // Assert
    await waitFor(() => expect(store.today).toBeNull())
  })

  it('is cleared when the unit changes', async () => {
    // Arrange
    installFakeCashierApi({ session: sessionBody() })
    renderWithPlugins({ template: '<div />' })
    const organization = useTwoUnits()
    const store = useCashierStore()
    await store.load()

    // Act
    const switching = organization.selectUnit(11)
    const sessionRightAfterSwitch = store.session
    // The other reloads of the switch have no fake route here; only the cashier matters.
    await switching.catch(() => undefined)

    // Assert
    expect(sessionRightAfterSwitch).toBeNull()
    expect(store.session).toBeNull()
  })

  it('drops an opening answered after the unit changes', async () => {
    // Arrange
    installFakeCashierApi()
    const held = holdFirstRequest('/cashier/sessions')
    renderWithPlugins({ template: '<div />' })
    const organization = useTwoUnits()
    const store = useCashierStore()
    await store.load()
    const opening = store.open({ openingInCents: 1_000, note: null })
    await held.started()

    // Act
    await organization.selectUnit(11).catch(() => undefined)
    const todayRightAfterSwitch = store.today
    held.release()
    await opening

    // Assert
    expect(todayRightAfterSwitch).toBeNull()
    expect(store.session).toBeNull()
    expect(store.today).toBeNull()
  })

  it('drops a closing answered after the unit changes', async () => {
    // Arrange
    installFakeCashierApi({ session: sessionBody() })
    const held = holdFirstRequest('/cashier/current/close')
    renderWithPlugins({ template: '<div />' })
    const organization = useTwoUnits()
    const store = useCashierStore()
    await store.load()
    const closing = store.close({ countedInCents: 10_000, carryOverInCents: 0, note: null })
    await held.started()

    // Act
    await organization.selectUnit(11).catch(() => undefined)
    held.release()
    await closing

    // Assert
    expect(store.closedSession).toBeNull()
    expect(store.session).toBeNull()
  })

  it('forgets the closed session when the unit changes', async () => {
    // Arrange
    installFakeCashierApi({ session: sessionBody() })
    renderWithPlugins({ template: '<div />' })
    const organization = useTwoUnits()
    const store = useCashierStore()
    await store.load()
    await store.close({ countedInCents: 10_000, carryOverInCents: 0, note: null })
    expect(store.closedSession).not.toBeNull()

    // Act
    await organization.selectUnit(11).catch(() => undefined)

    // Assert
    expect(store.closedSession).toBeNull()
  })
})
