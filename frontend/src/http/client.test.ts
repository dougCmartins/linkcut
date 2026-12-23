import { afterEach, describe, expect, it, vi } from 'vitest'
import { http, setHttpAuthHandlers, setHttpUnitIdProvider } from './client'
import { ApiError } from './apiError'
import { envelope, installFakeApi } from '@/utils/testFetch'

describe('http client', () => {
  afterEach(() => {
    setHttpAuthHandlers(null)
    setHttpAuthHandlers(null, 'client')
    setHttpUnitIdProvider(null)
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('returns the body as data and sends Accept, X-Request-Id and the Bearer token', async () => {
    // Arrange
    const { calls } = installFakeApi({ 'GET /me': () => ({ status: 200, body: { id: 1 } }) })
    setHttpAuthHandlers({ accessToken: () => 'token-1', refresh: vi.fn(), onSessionExpired: vi.fn() })

    // Act
    const response = await http<{ id: number }>('/me')

    // Assert
    expect(response.data).toEqual({ id: 1 })
    expect(calls[0]?.headers).toMatchObject({ Accept: 'application/json', Authorization: 'Bearer token-1' })
    expect(calls[0]?.headers['X-Request-Id']).toBeTruthy()
  })

  it('sends X-Unit on barber requests when a unit is selected', async () => {
    // Arrange
    const { calls } = installFakeApi({
      'GET /me': () => ({ status: 200, body: { id: 1 } }),
      'GET /client/appointments': () => ({ status: 200, body: [] }),
    })
    setHttpAuthHandlers({ accessToken: () => 'token-1', refresh: vi.fn(), onSessionExpired: vi.fn() })
    setHttpAuthHandlers({ accessToken: () => 'client-token', refresh: vi.fn(), onSessionExpired: vi.fn() }, 'client')
    setHttpUnitIdProvider(() => 42)

    // Act
    await http('/me')
    await http('/client/appointments', { auth: 'client' })

    // Assert
    expect(calls[0]?.headers['X-Unit']).toBe('42')
    expect(calls[1]?.headers['X-Unit']).toBeUndefined()
  })

  it('never repeats a write refused with UNIT_FORBIDDEN (it could land on another unit)', async () => {
    // Arrange
    const { calls } = installFakeApi({ 'POST /products': () => envelope('UNIT_FORBIDDEN', 403) })
    const onForbidden = vi.fn()
    setHttpUnitIdProvider(() => 42, onForbidden)

    // Act
    const caught = await http('/products', { method: 'POST', body: {} }).catch((error: unknown) => error)

    // Assert
    expect(caught).toMatchObject({ code: 'UNIT_FORBIDDEN', status: 403 })
    expect(calls).toHaveLength(1)
    expect(onForbidden).not.toHaveBeenCalled()
  })

  it('repeats a refused read only once', async () => {
    // Arrange
    const { calls } = installFakeApi({ 'GET /tenant': () => envelope('UNIT_FORBIDDEN', 403) })
    const onForbidden = vi.fn()
    setHttpUnitIdProvider(() => 42, onForbidden)

    // Act
    const caught = await http('/tenant').catch((error: unknown) => error)

    // Assert
    expect(caught).toMatchObject({ code: 'UNIT_FORBIDDEN' })
    expect(calls).toHaveLength(2)
    expect(onForbidden).toHaveBeenCalledExactlyOnceWith(42)
  })

  it('keeps the client session apart: auth "client" sends the client token and refreshes it', async () => {
    // Arrange
    let clientToken = 'client-old'
    const { calls } = installFakeApi({
      'GET /client/appointments': (call) =>
        call.headers.Authorization === 'Bearer client-new' ? { status: 200, body: [] } : envelope('UNAUTHENTICATED', 401),
    })
    const barberRefresh = vi.fn()
    setHttpAuthHandlers({ accessToken: () => 'barber-token', refresh: barberRefresh, onSessionExpired: vi.fn() })
    setHttpAuthHandlers(
      { accessToken: () => clientToken, refresh: vi.fn(async () => ((clientToken = 'client-new'), true)), onSessionExpired: vi.fn() },
      'client',
    )

    // Act
    await http('/client/appointments', { auth: 'client' })

    // Assert
    expect(calls.map((call) => call.headers.Authorization)).toEqual(['Bearer client-old', 'Bearer client-new'])
    expect(barberRefresh).not.toHaveBeenCalled()
  })

  it('throws the error envelope as an ApiError', async () => {
    // Arrange
    installFakeApi({ 'POST /login': () => envelope('INVALID_CREDENTIALS', 401) })

    // Act
    const caught = await http('/login', { method: 'POST', body: {}, auth: false }).catch((error: unknown) => error)

    // Assert
    expect(caught).toBeInstanceOf(ApiError)
    expect(caught).toMatchObject({ code: 'INVALID_CREDENTIALS', status: 401, requestId: 'req-test' })
  })

  it('turns a failed connection into NETWORK_ERROR', async () => {
    // Arrange
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')))

    // Act
    const caught = await http('/me').catch((error: unknown) => error)

    // Assert
    expect(caught).toMatchObject({ code: 'NETWORK_ERROR', status: 0 })
  })

  it('refreshes once on 401 and repeats the request with the new token', async () => {
    // Arrange
    let token = 'old'
    const { calls } = installFakeApi({
      'GET /me': (call) =>
        call.headers.Authorization === 'Bearer new' ? { status: 200, body: { id: 1 } } : envelope('UNAUTHENTICATED', 401),
    })
    const refresh = vi.fn(async () => {
      token = 'new'
      return true
    })
    setHttpAuthHandlers({ accessToken: () => token, refresh, onSessionExpired: vi.fn() })

    // Act
    const response = await http<{ id: number }>('/me')

    // Assert
    expect(response.data).toEqual({ id: 1 })
    expect(refresh).toHaveBeenCalledTimes(1)
    expect(calls).toHaveLength(2)
  })

  it('ends the session when the refresh is refused', async () => {
    // Arrange
    installFakeApi({ 'GET /me': () => envelope('UNAUTHENTICATED', 401) })
    const onSessionExpired = vi.fn()
    setHttpAuthHandlers({ accessToken: () => 'old', refresh: vi.fn(async () => false), onSessionExpired })

    // Act
    const caught = await http('/me').catch((error: unknown) => error)

    // Assert
    expect(caught).toMatchObject({ code: 'UNAUTHENTICATED' })
    expect(onSessionExpired).toHaveBeenCalledTimes(1)
  })

  it('never refreshes public calls (login, refresh itself)', async () => {
    // Arrange
    installFakeApi({ 'POST /token/refresh': () => envelope('INVALID_REFRESH_TOKEN', 401) })
    const refresh = vi.fn()
    setHttpAuthHandlers({ accessToken: () => 'old', refresh, onSessionExpired: vi.fn() })

    // Act
    await http('/token/refresh', { method: 'POST', body: {}, auth: false }).catch(() => undefined)

    // Assert
    expect(refresh).not.toHaveBeenCalled()
  })
})
