import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import * as clientApi from './client.api'
import type { ClientAppointment, ClientProfile, ClientSession } from './client.model'
import { setHttpAuthHandlers } from '@/http/client'
import { useApiErrors } from '@/composables/useApiErrors'
import { ApiErrorCode } from '@/types/apiErrorCode'
import { withTabLock } from '@/utils/tabLock'

/** Kept across visits (localStorage): clients come back weeks later to book again. */
const SESSION_KEY = 'linkcut.client-session'

function readSession(): ClientSession | null {
  try {
    const raw = localStorage.getItem(SESSION_KEY)
    return raw ? (JSON.parse(raw) as ClientSession) : null
  } catch {
    return null
  }
}

function writeSession(session: ClientSession | null): void {
  try {
    if (session) localStorage.setItem(SESSION_KEY, JSON.stringify(session))
    else localStorage.removeItem(SESSION_KEY)
  } catch {
    // Storage blocked: the session lasts while the page is open.
  }
}

const isSameAccount = (one: ClientSession, other: ClientSession): boolean => one.client.id === other.client.id

/** The client's session, separate from the barber's (its own storage and its own token in the HTTP client). */
export const useClientStore = defineStore('client', () => {
  const apiErrors = useApiErrors()
  const session = ref<ClientSession | null>(readSession())
  let sessionExpiredListener: (() => void) | null = null
  /**
   * One refresh at a time per refresh token: two parallel ones would look like a reused (stolen) token, and a session
   * opened meanwhile never waits for the refresh of the previous one. Other tabs are held back by withTabLock.
   */
  const refreshes = new Map<string, Promise<boolean>>()

  /** The client's appointments at every barbershop (shared by "Meus horários" and "Barbearias"). */
  const appointments = ref<ClientAppointment[]>([])
  const appointmentsLoaded = ref(false)

  const client = computed(() => session.value?.client ?? null)
  const isSignedIn = computed(() => Boolean(session.value) && session.value!.refreshExpiresAt > Date.now())

  function setSession(next: ClientSession | null): void {
    session.value = next
    writeSession(next)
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

  function hasValidAccess(): boolean {
    return Boolean(session.value) && session.value!.accessExpiresAt > Date.now()
  }

  /** Runs with the tab lock held; `requested` and `wasStored` (false when storage is blocked) are from before the wait. */
  async function renew(requested: ClientSession, wasStored: boolean): Promise<boolean> {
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
      const renewed = await clientApi.refreshSession(current.refreshToken)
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
      if (session.value?.refreshToken !== current.refreshToken) return Boolean(session.value)
      // Without tab locks, or after a password change in another tab, the newer pair may only be there now.
      if (adoptStored()) return true
      // Offline: keep the session to try again later; refused by the API: it is over.
      if (apiErrors.errorCode(caught) !== ApiErrorCode.NetworkError) setSession(null)
      return false
    }
  }

  async function doRefresh(): Promise<boolean> {
    const requested = session.value
    if (!requested) return false
    const wasStored = readSession() !== null
    // One lock per account: a new sign-in never waits for the previous account's refresh.
    return withTabLock(`${SESSION_KEY}.${requested.client.id}`, () => renew(requested, wasStored))
  }

  function refreshAccess(): Promise<boolean> {
    // Before the token is read, so parallel callers in a stale tab share the refresh of the adopted pair.
    if (adoptStored() && hasValidAccess()) return Promise.resolve(true)
    const token = session.value?.refreshToken ?? ''
    const running = refreshes.get(token) ?? doRefresh().finally(() => refreshes.delete(token))
    refreshes.set(token, running)
    return running
  }

  async function ensureSession(): Promise<boolean> {
    return hasValidAccess() || refreshAccess()
  }

  async function login(email: string, password: string): Promise<void> {
    setSession(await clientApi.login(email.trim(), password))
  }

  /** Google's one-time code, same storage as the password login. */
  async function exchangeGoogle(code: string, nonce: string): Promise<void> {
    setSession(await clientApi.exchangeGoogle(code, nonce))
  }

  /** Completes the sign-up or sets a new password with the code from the e-mail. */
  async function setPassword(...args: Parameters<typeof clientApi.setPassword>): Promise<void> {
    setSession(await clientApi.setPassword(...args))
  }

  function forget(): void {
    setSession(null)
    appointments.value = []
    appointmentsLoaded.value = false
  }

  async function logout(): Promise<void> {
    const current = session.value
    try {
      if (current) await clientApi.logout(current.refreshToken)
    } catch {
      // Offline or already expired: the server tokens expire on their own.
    } finally {
      forget()
    }
  }

  async function loadAppointments(): Promise<void> {
    appointments.value = await clientApi.fetchAppointments()
    appointmentsLoaded.value = true
  }

  /** Cached for the session: switching tabs does not reload the list. */
  async function ensureAppointments(): Promise<void> {
    if (!appointmentsLoaded.value) await loadAppointments()
  }

  /** Cancels and reloads (the API is the source of truth for the status). */
  async function cancelAppointment(id: number): Promise<void> {
    await clientApi.cancelAppointment(id)
    await loadAppointments()
  }

  function keepProfile(profile: ClientProfile): void {
    // A stale tab must not write its old pair back over the newer one.
    adoptStored()
    if (session.value) setSession({ ...session.value, client: profile })
  }

  async function updateProfile(input: { name: string; phone: string }): Promise<void> {
    keepProfile(await clientApi.updateProfile(input))
  }

  async function setEmailsEnabled(enabled: boolean): Promise<void> {
    keepProfile(await clientApi.updateEmailPreference(enabled))
  }

  /** The other devices are signed out; this one keeps going with the new session. */
  async function changePassword(input: { currentPassword: string; password: string }): Promise<void> {
    setSession(await clientApi.changePassword(input))
  }

  /** LGPD: after the API confirms, nothing of the client stays in this browser. */
  async function deleteAccount(password: string): Promise<void> {
    await clientApi.deleteAccount(password)
    forget()
  }

  function onSessionExpired(listener: () => void): void {
    sessionExpiredListener = listener
  }

  setHttpAuthHandlers(
    {
      accessToken: () => session.value?.accessToken ?? null,
      accountId: () => session.value?.client.id ?? null,
      refresh: refreshAccess,
      onSessionExpired: () => {
        forget()
        sessionExpiredListener?.()
      },
    },
    'client',
  )

  return {
    session,
    client,
    isSignedIn,
    ensureSession,
    login,
    exchangeGoogle,
    setPassword,
    logout,
    onSessionExpired,
    appointments,
    appointmentsLoaded,
    loadAppointments,
    ensureAppointments,
    cancelAppointment,
    updateProfile,
    setEmailsEnabled,
    changePassword,
    deleteAccount,
  }
})
