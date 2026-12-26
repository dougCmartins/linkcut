import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useAuthStore } from '../auth.store'
import { LoginStep } from '../auth.model'
import { identityRoutes, installFakeIdentityApi, PASSWORD, RIGHT_CODE, sessionBody, USER } from './fakeIdentityApi'
import { envelope, holdFirstRequest, installFakeApi, type FakeHandler } from '@/utils/testFetch'
import { delayStoredWrites, installFakeTabLocks } from '@/utils/testTabLock'
import { http } from '@/http/client'

function expiredAccessSession() {
  const now = Date.now()
  return {
    accessToken: 'access-1',
    refreshToken: 'refresh-1',
    accessExpiresAt: now - 1,
    refreshExpiresAt: now + 60_000,
    user: { id: 7, tenantId: 3, name: 'Rafael', email: 'rafael@linkcut.app', phoneMasked: null, role: 'owner', twoFactorChannel: null },
  }
}

describe('auth store', () => {
  beforeEach(() => {
    sessionStorage.clear()
    localStorage.clear()
    setActivePinia(createPinia())
  })

  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('refreshes an expired access token only once for parallel callers', async () => {
    // Arrange
    const { calls } = installFakeIdentityApi()
    const auth = useAuthStore()
    auth.session = expiredAccessSession()

    // Act
    const results = await Promise.all([auth.ensureSession(), auth.ensureSession(), auth.ensureSession()])

    // Assert
    expect(results).toEqual([true, true, true])
    expect(calls.filter((call) => call.path === '/token/refresh')).toHaveLength(1)
    expect(auth.session?.accessToken).toBe('access-2')
  })

  it('logout clears the local session even if the API call fails', async () => {
    // Arrange
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('offline')))
    const auth = useAuthStore()
    auth.session = { ...expiredAccessSession(), accessExpiresAt: Date.now() + 60_000 }

    // Act
    await auth.logout()

    // Assert
    expect(auth.session).toBeNull()
    expect(localStorage.getItem('linkcut.session')).toBeNull()
  })

  it('logout revokes the tokens on the server with the current access token', async () => {
    // Arrange
    const { calls } = installFakeIdentityApi()
    const auth = useAuthStore()
    auth.session = { ...expiredAccessSession(), accessExpiresAt: Date.now() + 60_000 }

    // Act
    await auth.logout()

    // Assert
    const logoutCall = calls.find((call) => call.path === '/logout')
    expect(logoutCall?.headers.Authorization).toBe('Bearer access-1')
    expect(logoutCall?.body).toEqual({ refresh_token: 'refresh-1' })
    expect(auth.session).toBeNull()
  })

  it('after the right code the login stays on the code step (no e-mail form flashing before the dashboard)', async () => {
    // Arrange
    installFakeIdentityApi({ preferredChannel: 'email' })
    const auth = useAuthStore()
    await auth.submitCredentials({ email: 'rafael@linkcut.app', password: PASSWORD }, 'rafael')

    // Act
    const signedIn = await auth.submitCode(RIGHT_CODE)

    // Assert
    expect(signedIn).toBe(true)
    expect(auth.step).toBe(LoginStep.Code)
    expect(auth.session?.accessToken).toBe('access-1')
  })

  it('keeps the session after the browser closes (in-app browsers close all the time)', async () => {
    // Arrange
    installFakeIdentityApi({ preferredChannel: 'email' })
    await useAuthStore().submitCredentials({ email: 'rafael@linkcut.app', password: PASSWORD }, 'rafael')
    await useAuthStore().submitCode(RIGHT_CODE)

    // Act: a new page load (new Pinia) reads what was stored.
    sessionStorage.clear()
    setActivePinia(createPinia())

    // Assert
    expect(useAuthStore().session?.refreshToken).toBe('refresh-1')
  })

  it('changePassword stores the new pair from the answer and stays signed in', async () => {
    // Arrange
    const { calls } = installFakeApi({ 'POST /me/password': () => ({ status: 200, body: sessionBody('access-5', 'refresh-5') }) })
    const auth = useAuthStore()
    auth.session = { ...expiredAccessSession(), accessExpiresAt: Date.now() + 60_000 }

    // Act
    await auth.changePassword({ currentPassword: 'old-secret', password: 'new-secret-1' })

    // Assert
    expect(calls.at(-1)).toMatchObject({ method: 'POST', path: '/me/password', body: { current_password: 'old-secret', password: 'new-secret-1' } })
    expect(auth.session?.accessToken).toBe('access-5')
    expect(auth.session?.refreshToken).toBe('refresh-5')
    expect(JSON.parse(localStorage.getItem('linkcut.session') ?? '{}').accessToken).toBe('access-5')
  })

  it('a stale tab adopts the newer stored pair when its refresh is refused and keeps localStorage', async () => {
    // Arrange: another tab changed the password and stored the new pair; this tab still holds the revoked one.
    installFakeApi({ 'POST /token/refresh': () => envelope('INVALID_REFRESH_TOKEN', 401) })
    const auth = useAuthStore()
    auth.session = expiredAccessSession()
    const newer = { ...expiredAccessSession(), accessToken: 'access-9', refreshToken: 'refresh-9', accessExpiresAt: Date.now() + 60_000 }
    localStorage.setItem('linkcut.session', JSON.stringify(newer))

    // Act
    const recovered = await auth.ensureSession()

    // Assert
    expect(recovered).toBe(true)
    expect(auth.session?.refreshToken).toBe('refresh-9')
    expect(JSON.parse(localStorage.getItem('linkcut.session') ?? '{}').refreshToken).toBe('refresh-9')
  })

  it('a refresh that fails after a newer session was set in this tab does not overwrite it', async () => {
    // Arrange
    installFakeApi({ 'POST /token/refresh': () => envelope('INVALID_REFRESH_TOKEN', 401) })
    const auth = useAuthStore()
    auth.session = expiredAccessSession()
    const pending = auth.ensureSession()

    // Act: the password change stores the new pair while the refresh is in flight.
    auth.session = { ...expiredAccessSession(), accessToken: 'access-9', refreshToken: 'refresh-9', accessExpiresAt: Date.now() + 60_000 }
    const recovered = await pending

    // Assert
    expect(recovered).toBe(true)
    expect(auth.session?.refreshToken).toBe('refresh-9')
  })

  it('does not adopt the stored pair of another user: the stale tab ends its session', async () => {
    // Arrange: after a logout and another person's sign-in in a different tab.
    installFakeApi({ 'POST /token/refresh': () => envelope('INVALID_REFRESH_TOKEN', 401) })
    const auth = useAuthStore()
    auth.session = expiredAccessSession()
    const other = expiredAccessSession()
    localStorage.setItem(
      'linkcut.session',
      JSON.stringify({ ...other, refreshToken: 'refresh-8', accessExpiresAt: Date.now() + 60_000, user: { ...other.user, id: 8 } }),
    )

    // Act
    const recovered = await auth.ensureSession()

    // Assert
    expect(recovered).toBe(false)
    expect(auth.session).toBeNull()
    expect(localStorage.getItem('linkcut.session')).toBeNull()
  })

  it('clears the stored session when the refresh is refused and nothing newer is stored', async () => {
    // Arrange
    installFakeApi({ 'POST /token/refresh': () => envelope('INVALID_REFRESH_TOKEN', 401) })
    const auth = useAuthStore()
    auth.session = expiredAccessSession()
    localStorage.setItem('linkcut.session', JSON.stringify(expiredAccessSession()))

    // Act
    const recovered = await auth.ensureSession()

    // Assert
    expect(recovered).toBe(false)
    expect(auth.session).toBeNull()
    expect(localStorage.getItem('linkcut.session')).toBeNull()
  })

  it('a refresh that fails after a logout in this tab does not report a session', async () => {
    // Arrange
    installFakeApi({ 'POST /token/refresh': () => envelope('INVALID_REFRESH_TOKEN', 401), 'POST /logout': () => ({ status: 204 }) })
    const auth = useAuthStore()
    auth.session = expiredAccessSession()
    const pending = auth.ensureSession()

    // Act
    await auth.logout()
    const recovered = await pending

    // Assert
    expect(recovered).toBe(false)
    expect(auth.session).toBeNull()
  })

  it('a write of the previous account is not repeated with the token of the account that signed in meanwhile', async () => {
    // Arrange
    const { calls } = installFakeApi({
      'POST /products': () => envelope('UNAUTHENTICATED', 401),
      'POST /token/refresh': () => envelope('INVALID_REFRESH_TOKEN', 401),
      'POST /logout': () => ({ status: 204 }),
    })
    const refresh = holdFirstRequest('/token/refresh')
    const auth = useAuthStore()
    const previous = expiredAccessSession()
    const next = { ...previous, accessToken: 'access-8', refreshToken: 'refresh-8', user: { ...previous.user, id: 8, tenantId: 4 } }
    auth.session = previous
    const write = http('/products', { method: 'POST', body: {} }).catch((error: unknown) => error)

    await refresh.started()

    // Act
    await auth.logout()
    auth.startSession(next)
    refresh.release()
    const caught = await write

    // Assert
    expect(caught).toMatchObject({ code: 'UNAUTHENTICATED' })
    expect(calls.filter((call) => call.path === '/products').map((call) => call.headers.Authorization)).toEqual(['Bearer access-1'])
    expect(auth.session?.accessToken).toBe('access-8')
  })

  it.each([
    { meanwhile: 'a logout', next: null },
    { meanwhile: 'another account signing in', next: { id: 8, accessToken: 'access-8', refreshToken: 'refresh-8' } },
    { meanwhile: 'the same account signing in again', next: { id: 7, accessToken: 'access-9', refreshToken: 'refresh-9' } },
  ])('a refresh that succeeds after $meanwhile does not bring the old session back', async ({ next }) => {
    // Arrange
    installFakeIdentityApi()
    const refresh = holdFirstRequest('/token/refresh')
    const auth = useAuthStore()
    const previous = expiredAccessSession()
    auth.session = previous
    const pending = auth.ensureSession()
    await refresh.started()

    // Act
    await auth.logout()
    if (next) auth.startSession({ ...previous, ...next, user: { ...previous.user, id: next.id } })
    refresh.release()
    const hasSession = await pending

    // Assert
    expect(hasSession).toBe(Boolean(next))
    expect(auth.session?.accessToken).toBe(next?.accessToken)
    expect(JSON.parse(localStorage.getItem('linkcut.session') ?? 'null')?.accessToken).toBe(next?.accessToken)
  })

  it('a new session renews on its own, without waiting for the refresh of the previous one', async () => {
    // Arrange
    const { calls } = installFakeIdentityApi()
    const refresh = holdFirstRequest('/token/refresh')
    const auth = useAuthStore()
    const previous = expiredAccessSession()
    auth.session = previous
    const pending = auth.ensureSession()
    await refresh.started()
    auth.session = { ...previous, refreshToken: 'refresh-8', user: { ...previous.user, id: 8 } }

    // Act
    const renewals = Promise.all([auth.ensureSession(), auth.ensureSession()])
    await Promise.resolve()
    const sentMeanwhile = calls.filter((call) => call.path === '/token/refresh').map((call) => call.body?.refresh_token)
    refresh.release()
    await Promise.all([renewals, pending])

    // Assert
    expect(sentMeanwhile).toEqual(['refresh-8'])
    expect(auth.session?.accessToken).toBe('access-2')
  })

  it('requests refused at the same time share one refresh and are all repeated with the new token', async () => {
    // Arrange
    const guarded: FakeHandler = (call) =>
      call.headers.Authorization === 'Bearer access-2' ? { status: 200, body: { ok: true } } : envelope('UNAUTHENTICATED', 401)
    const { calls } = installFakeApi({ ...identityRoutes(), 'GET /tenant': guarded, 'POST /products': guarded })
    const auth = useAuthStore()
    auth.session = expiredAccessSession()

    // Act
    const answers = await Promise.all([http('/tenant'), http('/products', { method: 'POST', body: {} })])

    // Assert
    expect(answers.map((answer) => answer.data)).toEqual([{ ok: true }, { ok: true }])
    expect(calls.filter((call) => call.path === '/token/refresh')).toHaveLength(1)
    expect(calls.filter((call) => call.path === '/products')).toHaveLength(2)
  })
})

describe('auth store in two tabs of the same browser', () => {
  const KEY = 'linkcut.session'
  const REFRESH = '/token/refresh'
  const VALID = 60_000
  const EXPIRED = -1

  /** The nth pair of the session, whose access token expires `accessIn` ms from now. */
  function pair(n: number, accessIn: number) {
    return {
      ...expiredAccessSession(),
      accessToken: `access-${n}`,
      refreshToken: `refresh-${n}`,
      accessExpiresAt: Date.now() + accessIn,
    }
  }

  const store = (session: unknown) => localStorage.setItem(KEY, JSON.stringify(session))
  const stored = () => JSON.parse(localStorage.getItem(KEY) ?? 'null') as ReturnType<typeof pair> | null
  /** A page load: its own memory, the same localStorage. */
  const openTab = () => useAuthStore(createPinia())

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
        return { status: 201, body: sessionBody(`access-${current}`, `refresh-${current}`) }
      },
      'POST /logout': () => ({ status: 204 }),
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

  it.each([
    { account: 'another user', other: { id: 8 } },
    { account: 'the same user id in another tenant', other: { tenantId: 9 } },
  ])('never adopts the stored pair of $account', async ({ other }) => {
    // Arrange
    const { refreshed } = installRotatingApi()
    const own = pair(1, EXPIRED)
    store(own)
    const tab = openTab()
    store({ ...pair(8, VALID), user: { ...own.user, ...other } })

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
    second.session = { ...next, user: { ...next.user, id: 99 } }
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
    installRotatingApi({ 'GET /me': () => ({ status: 200, body: USER }) })
    const old = pair(1, VALID)
    store({ ...old, user: { ...old.user, name: 'Old name' } })
    const stale = openTab()
    store(pair(2, VALID))

    // Act
    await stale.refreshProfile()

    // Assert
    expect(stored()?.refreshToken).toBe('refresh-2')
    expect(stale.session?.refreshToken).toBe('refresh-2')
    expect(stored()?.user.name).toBe(USER.name)
  })
})
