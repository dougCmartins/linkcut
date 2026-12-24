import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useAuthStore } from '../auth.store'
import { LoginStep } from '../auth.model'
import { identityRoutes, installFakeIdentityApi, PASSWORD, RIGHT_CODE, sessionBody } from './fakeIdentityApi'
import { envelope, holdFirstRequest, installFakeApi, type FakeHandler } from '@/utils/testFetch'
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
