import { ApiError, isEnvelope } from './apiError'
import { ApiErrorCode } from '@/types/apiErrorCode'

/**
 * Small fetch client for the linkcut API.
 * - success: returns { data } where data is the response body (the API never wraps successes);
 * - error: throws ApiError built from the error envelope;
 * - authenticated calls send the Bearer token and, on 401, try one silent refresh before giving up.
 */

export interface HttpResponse<T> {
  data: T
}

export interface HttpOptions {
  method?: 'GET' | 'POST' | 'PATCH' | 'PUT' | 'DELETE'
  /** JSON body, or FormData for file uploads (the browser sets the multipart header). */
  body?: unknown
  /**
   * Sends the access token and refreshes it once on 401. Default: true (the barber's session).
   * "client" uses the client-area session instead; false sends no token.
   */
  auth?: boolean | AuthRealm
  /** "blob" for file downloads (e.g. CSV). Errors are still read as the JSON envelope. Default: "json". */
  responseType?: 'json' | 'blob'
}

/** Supplied by the auth store, so the client does not depend on it. */
export interface HttpAuthHandlers {
  accessToken: () => string | null
  /** Who is signed in: a request is never repeated with the token of another account. */
  accountId: () => number | null
  /** Gets a new access token; resolves false when the session is over. */
  refresh: () => Promise<boolean>
  /** Called when the session cannot be recovered (e.g. go to the login). */
  onSessionExpired: () => void
}

/** Two independent sessions: the barber's (panel) and the client's (client area). */
export type AuthRealm = 'barber' | 'client'

const authHandlers: Record<AuthRealm, HttpAuthHandlers | null> = { barber: null, client: null }

/** Active panel unit (X-Unit). Null skips the header so the API uses the main unit. */
let unitIdProvider: (() => number | null) | null = null
/** Told when the API refuses the unit that was sent, so its owner stops using it. */
let onUnitForbidden: ((unitId: number) => void) | null = null

export function setHttpAuthHandlers(handlers: HttpAuthHandlers | null, realm: AuthRealm = 'barber'): void {
  authHandlers[realm] = handlers
}

export function setHttpUnitIdProvider(
  provider: (() => number | null) | null,
  onForbidden: ((unitId: number) => void) | null = null,
): void {
  unitIdProvider = provider
  onUnitForbidden = onForbidden
}

function handlersFor(options: HttpOptions): HttpAuthHandlers | null {
  if (options.auth === false) return null
  return authHandlers[options.auth === 'client' ? 'client' : 'barber']
}

const baseUrl = () => (import.meta.env.VITE_API_URL ?? '').replace(/\/$/, '')

function newRequestId(): string {
  return typeof crypto !== 'undefined' && 'randomUUID' in crypto
    ? crypto.randomUUID()
    : `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 10)}`
}

/** The unit sent as X-Unit: only on the barber's session. */
function unitIdFor(options: HttpOptions): number | null {
  if (options.auth === false || options.auth === 'client') return null
  return unitIdProvider?.() ?? null
}

async function send<T>(path: string, options: HttpOptions, unitId: number | null): Promise<HttpResponse<T>> {
  const headers: Record<string, string> = { Accept: 'application/json', 'X-Request-Id': newRequestId() }
  const isForm = options.body instanceof FormData
  if (options.body !== undefined && !isForm) headers['Content-Type'] = 'application/json'
  const token = handlersFor(options)?.accessToken()
  if (token) headers.Authorization = `Bearer ${token}`
  if (unitId) headers['X-Unit'] = String(unitId)

  let response: Response
  try {
    response = await fetch(`${baseUrl()}${path}`, {
      method: options.method ?? 'GET',
      headers,
      body: options.body === undefined || isForm ? (options.body as FormData | undefined) : JSON.stringify(options.body),
    })
  } catch {
    throw ApiError.network()
  }

  if (response.status === 204) return { data: undefined as T }
  if (response.ok && options.responseType === 'blob') return { data: (await response.blob()) as T }
  const body: unknown = await response.json().catch(() => null)
  if (!response.ok) {
    throw isEnvelope(body)
      ? new ApiError(body.code, response.status, body)
      : new ApiError(ApiErrorCode.ServerError, response.status)
  }
  return { data: body as T }
}

/** Who is signed in on the session the request uses. */
function accountIdFor(options: HttpOptions): number | null {
  return handlersFor(options)?.accountId() ?? null
}

/** What a request was made for: read once, so no later send goes to another unit or account. */
interface RequestOwner {
  unitId: number | null
  accountId: number | null
}

/** On 401, renews the session once and repeats, unless the account changed meanwhile (the request is not theirs). */
async function sendOnSession<T>(path: string, options: HttpOptions, { unitId, accountId }: RequestOwner): Promise<HttpResponse<T>> {
  try {
    return await send<T>(path, options, unitId)
  } catch (caught) {
    const handlers = handlersFor(options)
    if (!handlers || !(caught instanceof ApiError) || caught.status !== 401) throw caught
    if (accountIdFor(options) !== accountId) throw caught
    const isRenewed = await handlers.refresh()
    const current = accountIdFor(options)
    // A refused refresh leaves nobody signed in; somebody else there is a new session, which is not over.
    if (!isRenewed && (current === null || current === accountId)) handlers.onSessionExpired()
    if (!isRenewed || current !== accountId) throw caught
    return send<T>(path, options, unitId)
  }
}

/**
 * The unit and the account are read once, here: every send of this request goes to the ones it was made for, even
 * if the user switches meanwhile.
 * A refused unit (e.g. the barber moved to another one) is dropped and the read repeated once without it.
 * Writes are never repeated: they could land on a unit the user did not choose.
 */
export async function http<T>(path: string, options: HttpOptions = {}): Promise<HttpResponse<T>> {
  const unitId = unitIdFor(options)
  const accountId = accountIdFor(options)
  try {
    return await sendOnSession<T>(path, options, { unitId, accountId })
  } catch (caught) {
    const isRead = (options.method ?? 'GET') === 'GET'
    const isRefused = caught instanceof ApiError && caught.code === ApiErrorCode.UnitForbidden
    if (!unitId || !onUnitForbidden || !isRead || !isRefused || accountIdFor(options) !== accountId) throw caught
    onUnitForbidden(unitId)
    return sendOnSession<T>(path, options, { unitId: null, accountId })
  }
}
