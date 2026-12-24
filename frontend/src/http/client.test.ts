import { afterEach, describe, expect, it, vi } from 'vitest'
import { http, setHttpAuthHandlers, setHttpUnitIdProvider } from './client'
import { ApiError } from './apiError'
import { envelope, installFakeApi, type FakeCall, type FakeHandler } from '@/utils/testFetch'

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
    setHttpAuthHandlers({ accessToken: () => 'token-1', accountId: () => 1, refresh: vi.fn(), onSessionExpired: vi.fn() })

    // Act
    const response = await http<{ id: number }>('/me')

    // Assert
    expect(response.data).toEqual({ id: 1 })
    expect(calls[0]?.headers).toMatchObject({ Accept: 'application/json', Authorization: 'Bearer token-1' })
    expect(calls[0]?.headers['X-Request-Id']).toBeTruthy()
  })

  it('sends X-Unit only on barber requests when a unit is selected', async () => {
    // Arrange
    const { calls } = installFakeApi({
      'GET /me': () => ({ status: 200, body: { id: 1 } }),
      'GET /client/appointments': () => ({ status: 200, body: [] }),
      'GET /public/rafael': () => ({ status: 200, body: {} }),
    })
    setHttpAuthHandlers({ accessToken: () => 'token-1', accountId: () => 1, refresh: vi.fn(), onSessionExpired: vi.fn() })
    setHttpAuthHandlers({ accessToken: () => 'client-token', accountId: () => 1, refresh: vi.fn(), onSessionExpired: vi.fn() }, 'client')
    setHttpUnitIdProvider(() => 42)

    // Act
    await http('/me')
    await http('/client/appointments', { auth: 'client' })
    await http('/public/rafael', { auth: false })

    // Assert
    expect(calls[0]?.headers['X-Unit']).toBe('42')
    expect(calls[1]?.headers['X-Unit']).toBeUndefined()
    expect(calls[2]?.headers['X-Unit']).toBeUndefined()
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
    setHttpAuthHandlers({ accessToken: () => 'barber-token', accountId: () => 1, refresh: barberRefresh, onSessionExpired: vi.fn() })
    setHttpAuthHandlers(
      { accessToken: () => clientToken, accountId: () => 1, refresh: vi.fn(async () => ((clientToken = 'client-new'), true)), onSessionExpired: vi.fn() },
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
    setHttpAuthHandlers({ accessToken: () => token, accountId: () => 1, refresh, onSessionExpired: vi.fn() })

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
    setHttpAuthHandlers({ accessToken: () => 'old', accountId: () => 1, refresh: vi.fn(async () => false), onSessionExpired })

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
    setHttpAuthHandlers({ accessToken: () => 'old', accountId: () => 1, refresh, onSessionExpired: vi.fn() })

    // Act
    await http('/token/refresh', { method: 'POST', body: {}, auth: false }).catch(() => undefined)

    // Assert
    expect(refresh).not.toHaveBeenCalled()
  })

  describe('when the owner switches unit while the session is renewed', () => {
    /** Expired session: every call gets 401 until the refresh, which runs `during` before it answers. */
    function expiredSession(during: () => void) {
      let token = 'old'
      const onSessionExpired = vi.fn()
      const refresh = vi.fn(async () => {
        during()
        token = 'new'
        return true
      })
      setHttpAuthHandlers({ accessToken: () => token, accountId: () => 1, refresh, onSessionExpired })
      return { refresh, onSessionExpired }
    }
    const unlessExpired = (answer: FakeHandler): FakeHandler => (call) =>
      call.headers.Authorization === 'Bearer new' ? answer(call) : envelope('UNAUTHENTICATED', 401)
    const unitsSent = (calls: FakeCall[]) => calls.map((call) => call.headers['X-Unit'])

    it('repeats a write on the unit it was made for', async () => {
      // Arrange
      let activeUnit = 10
      const { calls } = installFakeApi({ 'POST /products': unlessExpired(() => ({ status: 201, body: {} })) })
      setHttpUnitIdProvider(() => activeUnit)
      expiredSession(() => (activeUnit = 11))

      // Act
      await http('/products', { method: 'POST', body: { name: 'Pomada' } })

      // Assert
      expect(unitsSent(calls)).toEqual(['10', '10'])
    })

    it('repeats a file upload on the unit it was made for', async () => {
      // Arrange
      let activeUnit = 10
      const { calls } = installFakeApi({ 'POST /settings/logo': unlessExpired(() => ({ status: 200, body: {} })) })
      setHttpUnitIdProvider(() => activeUnit)
      expiredSession(() => (activeUnit = 11))
      const body = new FormData()
      body.append('logo', new Blob(['x']), 'logo.png')

      // Act
      await http('/settings/logo', { method: 'POST', body })

      // Assert
      expect(unitsSent(calls)).toEqual(['10', '10'])
      expect(calls[1]?.form?.has('logo')).toBe(true)
    })

    it('keeps a write without unit when one is chosen meanwhile', async () => {
      // Arrange
      let activeUnit: number | null = null
      const { calls } = installFakeApi({ 'POST /products': unlessExpired(() => ({ status: 201, body: {} })) })
      setHttpUnitIdProvider(() => activeUnit)
      expiredSession(() => (activeUnit = 11))

      // Act
      await http('/products', { method: 'POST', body: {} })

      // Assert
      expect(unitsSent(calls)).toEqual([undefined, undefined])
    })

    it('a read refused after the refresh reports the unit that was sent and is repeated once without it', async () => {
      // Arrange
      let activeUnit = 10
      const { calls } = installFakeApi({
        'GET /tenant': unlessExpired((call) =>
          call.headers['X-Unit'] ? envelope('UNIT_FORBIDDEN', 403) : { status: 200, body: { id: 1 } },
        ),
      })
      const onForbidden = vi.fn()
      setHttpUnitIdProvider(() => activeUnit, onForbidden)
      expiredSession(() => (activeUnit = 11))

      // Act
      const response = await http('/tenant')

      // Assert
      expect(response.data).toEqual({ id: 1 })
      expect(unitsSent(calls)).toEqual(['10', '10', undefined])
      expect(onForbidden).toHaveBeenCalledExactlyOnceWith(10)
    })

    it('a write refused after the refresh is not repeated on another unit', async () => {
      // Arrange
      let activeUnit = 10
      const { calls } = installFakeApi({ 'POST /products': unlessExpired(() => envelope('UNIT_FORBIDDEN', 403)) })
      setHttpUnitIdProvider(() => activeUnit, vi.fn())
      expiredSession(() => (activeUnit = 11))

      // Act
      const caught = await http('/products', { method: 'POST', body: {} }).catch((error: unknown) => error)

      // Assert
      expect(caught).toMatchObject({ code: 'UNIT_FORBIDDEN' })
      expect(unitsSent(calls)).toEqual(['10', '10'])
    })
  })

  describe('when another account signs in while a request is in flight', () => {
    /** Account 1 makes the request; account 2 is signed in by the time `answer` replies. */
    function switchedBy(route: string, answer: ReturnType<FakeHandler>) {
      let account = 1
      const refresh = vi.fn(async () => true)
      const onSessionExpired = vi.fn()
      setHttpAuthHandlers({ accessToken: () => `token-${account}`, accountId: () => account, refresh, onSessionExpired })
      const { calls } = installFakeApi({
        [route]: () => {
          account = 2
          return answer
        },
      })
      return { calls, refresh, onSessionExpired }
    }

    it('a read refused by unit is not repeated and leaves the unit of the new account alone', async () => {
      // Arrange
      const { calls } = switchedBy('GET /tenant', envelope('UNIT_FORBIDDEN', 403))
      const onForbidden = vi.fn()
      setHttpUnitIdProvider(() => 10, onForbidden)

      // Act
      const caught = await http('/tenant').catch((error: unknown) => error)

      // Assert
      expect(caught).toMatchObject({ code: 'UNIT_FORBIDDEN' })
      expect(calls.map((call) => call.headers.Authorization)).toEqual(['Bearer token-1'])
      expect(onForbidden).not.toHaveBeenCalled()
    })

    it('a late 401 neither renews nor ends the session of the new account', async () => {
      // Arrange
      const { calls, refresh, onSessionExpired } = switchedBy('POST /products', envelope('UNAUTHENTICATED', 401))
      refresh.mockResolvedValue(false)

      // Act
      const caught = await http('/products', { method: 'POST', body: {} }).catch((error: unknown) => error)

      // Assert
      expect(caught).toMatchObject({ code: 'UNAUTHENTICATED' })
      expect(calls).toHaveLength(1)
      expect(refresh).not.toHaveBeenCalled()
      expect(onSessionExpired).not.toHaveBeenCalled()
    })

    it('a refused refresh does not end the session opened meanwhile', async () => {
      // Arrange
      let account = 1
      installFakeApi({ 'GET /me': () => envelope('UNAUTHENTICATED', 401) })
      const refresh = vi.fn(async () => {
        account = 2
        return false
      })
      const onSessionExpired = vi.fn()
      setHttpAuthHandlers({ accessToken: () => 'old', accountId: () => account, refresh, onSessionExpired })

      // Act
      const caught = await http('/me').catch((error: unknown) => error)

      // Assert
      expect(caught).toMatchObject({ code: 'UNAUTHENTICATED' })
      expect(onSessionExpired).not.toHaveBeenCalled()
    })
  })
})
