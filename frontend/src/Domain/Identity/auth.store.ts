import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import * as authApi from './auth.api'
import { LoginStep, type CodeDelivery, type Credentials, type LoginChallenge, type Session, type SessionUser } from './auth.model'
import type { TwoFactorChannel } from '@/types/twoFactorChannel'
import { ApiErrorCode } from '@/types/apiErrorCode'
import { setHttpAuthHandlers } from '@/http/client'
import { ApiError } from '@/http/apiError'
import { useApiErrors } from '@/composables/useApiErrors'
import { setObservabilityUser } from '@/observability/sentry'
import { logSecurityEvent } from '@/utils/logger'
import { withTabLock } from '@/utils/tabLock'

/**
 * The session survives closing the browser (localStorage), like the client's: barbers often open the panel from
 * in-app browsers (Instagram, WhatsApp) that close all the time. The refresh token rotates on every use and the
 * strict CSP blocks injected scripts; "Sair" and a password change end it everywhere.
 */
const SESSION_KEY = 'linkcut.session'

/** Errors that end the login attempt and send the barber back to the first step. */
const RESTART_ERRORS: string[] = [ApiErrorCode.TooManyAttempts, ApiErrorCode.ChallengeExpired, ApiErrorCode.SendLimitReached]

export interface LoginError {
  /** i18n key under `errors.api`. */
  code: string
  attemptsLeft: number | null
}

function readSession(): Session | null {
  try {
    // Sessions opened before the move to localStorage are carried over once.
    const raw = localStorage.getItem(SESSION_KEY) ?? sessionStorage.getItem(SESSION_KEY)
    return raw ? (JSON.parse(raw) as Session) : null
  } catch {
    return null
  }
}

function writeSession(session: Session | null): void {
  try {
    if (session) localStorage.setItem(SESSION_KEY, JSON.stringify(session))
    else localStorage.removeItem(SESSION_KEY)
    sessionStorage.removeItem(SESSION_KEY)
  } catch {
    // Storage blocked: the session lasts while the page is open.
  }
}

const isSameAccount = (one: Session, other: Session): boolean =>
  one.user.id === other.user.id && one.user.tenantId === other.user.tenantId

export const useAuthStore = defineStore('auth', () => {
  const apiErrors = useApiErrors()
  const session = ref<Session | null>(readSession())
  const step = ref<LoginStep>(LoginStep.Credentials)
  const challenge = ref<LoginChallenge | null>(null)
  const delivery = ref<CodeDelivery | null>(null)
  const isBusy = ref(false)
  const error = ref<LoginError | null>(null)
  let sessionExpiredListener: (() => void) | null = null
  /**
   * One refresh at a time per refresh token: two parallel ones would look like a reused (stolen) token, and a session
   * opened meanwhile never waits for the refresh of the previous one. Other tabs are held back by withTabLock.
   */
  const refreshes = new Map<string, Promise<boolean>>()

  const user = computed(() => session.value?.user ?? null)

  function setSession(next: Session | null): void {
    session.value = next
    writeSession(next)
    setObservabilityUser(next ? { id: next.user.id, tenantId: next.user.tenantId } : null)
  }

  /**
   * Takes the pair another tab stored for this same account: it is newer, and the one in memory was already used.
   * Never another account's pair: after a logout and a new sign-in elsewhere this tab must end.
   * Only in memory: writing it again could bring back a session that another tab has just ended.
   */
  function adoptStored(): boolean {
    const current = session.value
    const stored = readSession()
    if (!current || !stored || stored.refreshToken === current.refreshToken || !isSameAccount(stored, current)) return false
    session.value = stored
    return true
  }

  function setUser(next: SessionUser): void {
    // A stale tab must not write its old pair back over the newer one.
    adoptStored()
    if (session.value) setSession({ ...session.value, user: next })
  }

  function hasValidAccess(now = Date.now()): boolean {
    return Boolean(session.value) && session.value!.accessExpiresAt > now
  }

  function resetLogin(): void {
    step.value = LoginStep.Credentials
    challenge.value = null
    delivery.value = null
  }

  /** Runs an API call with the busy flag and turns failures into a translated error. */
  async function run(action: () => Promise<void>, event: string): Promise<boolean> {
    isBusy.value = true
    error.value = null
    try {
      await action()
      return true
    } catch (caught) {
      const code = apiErrors.errorCode(caught)
      const attemptsLeft = apiErrors.attemptsLeft(caught)
      error.value = { code: apiErrors.messageKey(caught), attemptsLeft }
      logSecurityEvent(event, { reason: code, attemptsLeft, requestId: apiErrors.requestId(caught) })
      if (RESTART_ERRORS.includes(code)) resetLogin()
      return false
    } finally {
      isBusy.value = false
    }
  }

  /** With a default channel saved in the settings, the code is sent right away (no channel step). */
  async function submitCredentials(credentials: Credentials, slug: string | null = null): Promise<boolean> {
    const isAccepted = await run(async () => {
      challenge.value = await authApi.login(credentials, slug)
      step.value = LoginStep.Channel
    }, 'login.credentials_rejected')
    const preferred = challenge.value?.preferredChannel
    const canUsePreferred = preferred && challenge.value?.destinations[preferred]
    return isAccepted && canUsePreferred ? requestCode(preferred) : isAccepted
  }

  function requestCode(channel: TwoFactorChannel): Promise<boolean> {
    return run(async () => {
      if (!challenge.value) throw new ApiError(ApiErrorCode.ChallengeExpired, 410)
      delivery.value = await authApi.sendCode(challenge.value.challengeId, channel)
      step.value = LoginStep.Code
    }, 'login.code_not_sent')
  }

  function resendCode(): Promise<boolean> {
    return delivery.value ? requestCode(delivery.value.channel) : Promise.resolve(false)
  }

  function changeChannel(): void {
    error.value = null
    step.value = LoginStep.Channel
  }

  function submitCode(code: string): Promise<boolean> {
    return run(async () => {
      if (!challenge.value) throw new ApiError(ApiErrorCode.ChallengeExpired, 410)
      // The login steps are reset only when the login page closes: resetting here would show the e-mail form
      // again while the dashboard is still loading.
      setSession(await authApi.verifyCode(challenge.value.challengeId, code))
    }, 'login.code_rejected')
  }

  function restart(): void {
    error.value = null
    resetLogin()
  }

  /** Runs with the tab lock held; `requested` and `wasStored` (false when storage is blocked) are from before the wait. */
  async function renew(requested: Session, wasStored: boolean): Promise<boolean> {
    adoptStored()
    const current = session.value
    // Signed out, or in as somebody else, during the wait: nothing to renew for the previous session.
    if (!current || !isSameAccount(current, requested)) return Boolean(current)
    // Signed out in another tab during the wait.
    if (wasStored && !readSession()) {
      setSession(null)
      return false
    }
    // Another tab renewed it during the wait.
    if (current.refreshToken !== requested.refreshToken && hasValidAccess()) return true
    if (current.refreshExpiresAt <= Date.now()) {
      setSession(null)
      return false
    }
    try {
      const renewed = await authApi.refreshSession(current.refreshToken)
      // Signed out, or in again, meanwhile: the answer belongs to a session that is over.
      if (session.value?.refreshToken !== current.refreshToken) return Boolean(session.value)
      // Signed out in another tab meanwhile: storing the answer would bring the session back.
      if (wasStored && !readSession()) {
        setSession(null)
        return false
      }
      // A password change in another tab meanwhile revoked the renewed pair: its own pair is the good one.
      if (adoptStored()) return true
      setSession(renewed)
      return true
    } catch (caught) {
      logSecurityEvent('session.refresh_failed', { reason: apiErrors.errorCode(caught) })
      if (session.value?.refreshToken !== current.refreshToken) return Boolean(session.value)
      // Without tab locks, or after a password change in another tab, the newer pair may only be there now.
      if (adoptStored()) return true
      setSession(null)
      return false
    }
  }

  async function doRefresh(): Promise<boolean> {
    const requested = session.value
    if (!requested) return false
    const wasStored = readSession() !== null
    // One lock per account: a new sign-in never waits for the previous account's refresh.
    return withTabLock(`${SESSION_KEY}.${requested.user.id}`, () => renew(requested, wasStored))
  }

  function refreshAccess(): Promise<boolean> {
    // Before the token is read, so parallel callers in a stale tab share the refresh of the adopted pair.
    if (adoptStored() && hasValidAccess()) return Promise.resolve(true)
    const token = session.value?.refreshToken ?? ''
    const running = refreshes.get(token) ?? doRefresh().finally(() => refreshes.delete(token))
    refreshes.set(token, running)
    return running
  }

  /** True when there is a usable session, refreshing the access token if needed. */
  async function ensureSession(): Promise<boolean> {
    return hasValidAccess() || refreshAccess()
  }

  /** Revokes the tokens on the server, then always clears the local session (even offline). */
  async function logout(): Promise<void> {
    const current = session.value
    try {
      if (current) await authApi.logout(current.refreshToken)
    } catch {
      // Offline or already expired: the server tokens expire on their own.
    } finally {
      setSession(null)
      restart()
    }
  }

  /** Ends the session in this browser only (the account no longer exists on the server). */
  function forget(): void {
    setSession(null)
    restart()
  }

  /** Opens a session obtained elsewhere (the sign-up answers with one: the e-mail was just confirmed). */
  function startSession(next: Session): void {
    setSession(next)
    resetLogin()
  }

  /** Reloads the user from the API (e.g. the default 2FA channel). */
  async function refreshProfile(): Promise<void> {
    setUser(await authApi.fetchMe())
  }

  async function updateTwoFactorChannel(channel: TwoFactorChannel | null): Promise<void> {
    setUser(await authApi.updateTwoFactorChannel(channel))
  }

  /** The old tokens die on the server: keeps the user signed in here with the new pair from the answer. */
  async function changePassword(input: { currentPassword: string; password: string }): Promise<void> {
    setSession(await authApi.changePassword(input))
  }

  /** Called by the router guard: where to go when the session cannot be recovered mid-page. */
  function onSessionExpired(listener: () => void): void {
    sessionExpiredListener = listener
  }

  setHttpAuthHandlers({
    accessToken: () => session.value?.accessToken ?? null,
    accountId: () => session.value?.user.id ?? null,
    refresh: refreshAccess,
    onSessionExpired: () => {
      setSession(null)
      sessionExpiredListener?.()
    },
  })

  return {
    session,
    user,
    step,
    challenge,
    delivery,
    isBusy,
    error,
    hasValidAccess,
    submitCredentials,
    requestCode,
    resendCode,
    changeChannel,
    submitCode,
    restart,
    ensureSession,
    logout,
    forget,
    startSession,
    refreshProfile,
    updateTwoFactorChannel,
    changePassword,
    onSessionExpired,
  }
})
