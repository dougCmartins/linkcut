import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useTabStore } from '../tab.store'
import { LoadStatus } from '@/types/loadStatus'
import { envelope, holdFirstRequest } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'
import { useTwoUnits } from '@/Domain/Cashier/__tests__/fakeCashierApi'
import { installFakeSalesApi, tabBody } from './fakeSalesApi'

describe('tab store', () => {
  beforeEach(() => setActivePinia(createPinia()))

  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('loads open and closed tabs', async () => {
    // Arrange
    const { calls } = installFakeSalesApi({ open: [tabBody({ id: 1 })], closed: [tabBody({ id: 2, status: 'closed' })] })
    const store = useTabStore()

    // Act
    await store.load()

    // Assert
    expect(calls.map((call) => call.path)).toEqual(['/sales/tabs?status=open', '/sales/tabs?status=closed'])
    expect(store.openTabs.map((tab) => tab.id)).toEqual([1])
    expect(store.closedTodayTabs.map((tab) => tab.id)).toEqual([2])
    expect(store.status).toBe(LoadStatus.Ready)
  })

  it('keeps nothing of the previous load when the next one fails', async () => {
    // Arrange
    installFakeSalesApi({ open: [tabBody()] })
    const store = useTabStore()
    await store.load()
    installFakeSalesApi({}, { 'GET /sales/tabs': () => envelope('SERVER_ERROR', 500) })

    // Act
    await store.load()

    // Assert
    expect(store.openTabs).toEqual([])
    expect(store.status).toBe(LoadStatus.Failed)
  })

  it('forgets the tabs when the unit changes', async () => {
    // Arrange
    installFakeSalesApi({ open: [tabBody()], closed: [tabBody({ id: 2, status: 'closed' })] })
    renderWithPlugins({ template: '<div />' })
    const organization = useTwoUnits()
    const store = useTabStore()
    await store.load()

    // Act
    await organization.selectUnit(11).catch(() => undefined)

    // Assert
    expect(store.openTabs).toEqual([])
    expect(store.closedTodayTabs).toEqual([])
    expect(store.status).toBe(LoadStatus.Idle)
  })

  it('drops a load answered after the unit changes', async () => {
    // Arrange
    installFakeSalesApi({ open: [tabBody()] })
    const held = holdFirstRequest('/sales/tabs?status=open')
    renderWithPlugins({ template: '<div />' })
    const organization = useTwoUnits()
    const store = useTabStore()
    const loading = store.load()
    await held.started()

    // Act
    await organization.selectUnit(11).catch(() => undefined)
    held.release()
    await loading

    // Assert
    expect(store.openTabs).toEqual([])
    expect(store.status).toBe(LoadStatus.Idle)
  })
})
