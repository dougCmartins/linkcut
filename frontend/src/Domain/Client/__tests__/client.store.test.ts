import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia } from 'pinia'
import { useClientStore } from '../client.store'
import { CLIENT, clientSessionBody } from './fakeClientApi'
import { envelope, holdFirstRequest, installFakeApi, type FakeHandler } from '@/utils/testFetch'
import { delayStoredWrites, installFakeTabLocks } from '@/utils/testTabLock'

describe('client store in two tabs of the same browser', () => {
  const KEY = 'linkcut.client-session'
  const REFRESH = '/client/token/refresh'
  const VALID = 60_000
  const EXPIRED = -1

  /** The nth pair of the session, whose access token expires `accessIn` ms from now. */
  function pair(n: number, accessIn: number) {
    return {
      refreshExpiresAt: Date.now() + 60_000,
      client: { id: 11, name: 'Ana Souza', email: 'ana@example.com', phone: '11912345678', hasAccount: true, emailsEnabled: true },
      accessToken: `access-${n}`,
      refreshToken: `refresh-${n}`,
      accessExpiresAt: Date.now() + accessIn,
    }
  }

  const store = (session: unknown) => localStorage.setItem(KEY, JSON.stringify(session))
  const stored = () => JSON.parse(localStorage.getItem(KEY) ?? 'null') as ReturnType<typeof pair> | null
  /** A page load: its own memory, the same localStorage. */
  const openTab = () => useClientStore(createPinia())

  /** Like the backend: each refresh token works once and a reused one ends the whole session. */
  function installRotatingApi(extraRoutes: Record<string, FakeHandler> = {}, first = 1) {
    let current = first
    let isRevoked = false
    const { calls } = installFakeApi({
      [`POST ${REFRESH}`]: (call) => {
        if (isRevoked || call.body?.refresh_token !== `refresh-${current}`) {
          isRevoked = true
          return envelope('INVALID_REFRESH_TOKEN', 401)
        }
        current += 1
        return { status: 201, body: clientSessionBody(`access-${current}`, `refresh-${current}`) }
      },
      'POST /client/logout': () => ({ status: 204 }),
      ...extraRoutes,
    })
    return { refreshed: () => calls.filter((call) => call.path === REFRESH).map((call) => call.body?.refresh_token) }
  }

  beforeEach(() => {
    sessionStorage.clear()
    localStorage.clear()
  })

  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('renewing at the same time sends one refresh and leaves both signed in with the same pair', async () => {
    // Arrange
    installFakeTabLocks()
    const { refreshed } = installRotatingApi()
    store(pair(1, EXPIRED))
    const [first, second] = [openTab(), openTab()]

    // Act
    const results = await Promise.all([first.ensureSession(), second.ensureSession()])

    // Assert
    expect(refreshed()).toEqual(['refresh-1'])
    expect(results).toEqual([true, true])
    expect([first.session?.refreshToken, second.session?.refreshToken, stored()?.refreshToken]).toEqual(['refresh-2', 'refresh-2', 'refresh-2'])
  })

  it('renewing at the same time sends one refresh even if the new pair takes a while to reach the other tab', async () => {
    // Arrange
    installFakeTabLocks()
    const { refreshed } = installRotatingApi()
    store(pair(1, EXPIRED))
    const [first, second] = [openTab(), openTab()]
    delayStoredWrites(KEY, 50)

    // Act
    const results = await Promise.all([first.ensureSession(), second.ensureSession()])

    // Assert
    expect(refreshed()).toEqual(['refresh-1'])
    expect(results).toEqual([true, true])
    expect(second.session?.refreshToken).toBe('refresh-2')
  })

  it('a stale tab adopts the valid stored pair without calling the API, even if its own refresh token expired', async () => {
    // Arrange
    const { refreshed } = installRotatingApi()
    store({ ...pair(1, EXPIRED), refreshExpiresAt: Date.now() - 1 })
    const stale = openTab()
    store(pair(2, VALID))

    // Act
    const hasSession = await stale.ensureSession()

    // Assert
    expect(hasSession).toBe(true)
    expect(refreshed()).toEqual([])
    expect(stale.session?.refreshToken).toBe('refresh-2')
    expect(stored()?.refreshToken).toBe('refresh-2')
  })

  it('a stale tab renews once with the stored token when that access also expired (no locks: parallel callers share it)', async () => {
    // Arrange
    const { refreshed } = installRotatingApi({}, 2)
    store(pair(1, EXPIRED))
    const stale = openTab()
    store(pair(2, EXPIRED))

    // Act
    const results = await Promise.all([stale.ensureSession(), stale.ensureSession()])

    // Assert
    expect(results).toEqual([true, true])
    expect(refreshed()).toEqual(['refresh-2'])
    expect(stale.session?.refreshToken).toBe('refresh-3')
  })

  it('never adopts the stored pair of another client', async () => {
    // Arrange
    const { refreshed } = installRotatingApi()
    const own = pair(1, EXPIRED)
    store(own)
    const tab = openTab()
    store({ ...pair(8, VALID), client: { ...own.client, id: 12 } })

    // Act
    await tab.ensureSession()

    // Assert
    expect(refreshed()).toEqual(['refresh-1'])
    expect(tab.session?.refreshToken).toBe('refresh-2')
  })

  it('a logout while waiting for the other tab does not bring the session back in either tab', async () => {
    // Arrange
    installFakeTabLocks()
    const { refreshed } = installRotatingApi()
    const refresh = holdFirstRequest(REFRESH)
    store(pair(1, EXPIRED))
    const [first, second] = [openTab(), openTab()]
    const renewing = first.ensureSession()
    await refresh.started()
    const waiting = second.ensureSession()

    // Act
    await second.logout()
    refresh.release()
    const results = await Promise.all([renewing, waiting])

    // Assert
    expect(results).toEqual([false, false])
    expect(refreshed()).toEqual(['refresh-1'])
    expect([first.session, second.session, stored()]).toEqual([null, null, null])
  })

  it('a logout in another tab during the wait ends the waiting tab without calling the API', async () => {
    // Arrange
    installFakeTabLocks()
    const { refreshed } = installRotatingApi()
    const refresh = holdFirstRequest(REFRESH)
    store(pair(1, EXPIRED))
    const [first, waitingTab, leaving] = [openTab(), openTab(), openTab()]
    const renewing = first.ensureSession()
    await refresh.started()
    const waiting = waitingTab.ensureSession()

    // Act
    await leaving.logout()
    refresh.release()
    const results = await Promise.all([renewing, waiting])

    // Assert
    expect(results).toEqual([false, false])
    expect(refreshed()).toEqual(['refresh-1'])
    expect([waitingTab.session, stored()]).toEqual([null, null])
  })

  it('a pair stored by another tab during the refresh (password change) wins over the renewed one', async () => {
    // Arrange
    installRotatingApi()
    const refresh = holdFirstRequest(REFRESH)
    store(pair(1, EXPIRED))
    const tab = openTab()
    const pending = tab.ensureSession()
    await refresh.started()

    // Act
    store(pair(9, VALID))
    refresh.release()
    const hasSession = await pending

    // Assert
    expect(hasSession).toBe(true)
    expect(tab.session?.refreshToken).toBe('refresh-9')
    expect(stored()?.refreshToken).toBe('refresh-9')
  })

  it('adopting the stored pair does not write it again', async () => {
    // Arrange
    installRotatingApi()
    store(pair(1, EXPIRED))
    const stale = openTab()
    store(pair(2, VALID))
    const setItem = vi.spyOn(Storage.prototype, 'setItem')

    // Act
    await stale.ensureSession()
    const writes = setItem.mock.calls.length
    setItem.mockRestore()

    // Assert
    expect(stale.session?.refreshToken).toBe('refresh-2')
    expect(writes).toBe(0)
  })

  it('an account that signed in while waiting is left alone and does not wait for the previous one', async () => {
    // Arrange
    installFakeTabLocks()
    const { refreshed } = installRotatingApi()
    const refresh = holdFirstRequest(REFRESH)
    store(pair(1, EXPIRED))
    const [first, second] = [openTab(), openTab()]
    const renewing = first.ensureSession()
    await refresh.started()
    const waiting = second.ensureSession()
    const next = pair(8, VALID)

    // Act
    second.session = { ...next, client: { ...next.client, id: 99 } }
    const hasSession = await second.ensureSession()
    refresh.release()
    await Promise.all([renewing, waiting])

    // Assert
    expect(hasSession).toBe(true)
    expect(second.session?.refreshToken).toBe('refresh-8')
    expect(refreshed()).toEqual(['refresh-1'])
  })

  it('without locks, a refused refresh adopts the pair another tab stored meanwhile', async () => {
    // Arrange
    installFakeApi({ [`POST ${REFRESH}`]: () => envelope('INVALID_REFRESH_TOKEN', 401) })
    const refresh = holdFirstRequest(REFRESH)
    store(pair(1, EXPIRED))
    const tab = openTab()
    const pending = tab.ensureSession()
    await refresh.started()

    // Act
    store(pair(2, VALID))
    refresh.release()
    const hasSession = await pending

    // Assert
    expect(hasSession).toBe(true)
    expect(tab.session?.refreshToken).toBe('refresh-2')
    expect(stored()?.refreshToken).toBe('refresh-2')
  })

  it('updating the profile in a stale tab keeps the newer stored pair', async () => {
    // Arrange
    installRotatingApi({ 'PATCH /client/me': () => ({ status: 200, body: CLIENT }) })
    const old = pair(1, VALID)
    store({ ...old, client: { ...old.client, name: 'Old name' } })
    const stale = openTab()
    store(pair(2, VALID))

    // Act
    await stale.updateProfile({ name: 'Ana Souza', phone: '11912345678' })

    // Assert
    expect(stored()?.refreshToken).toBe('refresh-2')
    expect(stale.session?.refreshToken).toBe('refresh-2')
    expect(stored()?.client.name).toBe(CLIENT.name)
  })
})
