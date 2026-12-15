import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import SecuritySettingsTab from '../SecuritySettingsTab.vue'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import { USER, identityRoutes, sessionBody } from '@/Domain/Identity/__tests__/fakeIdentityApi'
import { ApiErrorCode } from '@/types/apiErrorCode'
import { envelope, installFakeApi, type FakeCall, type FakeHandler } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'

function signedInSession(role: 'owner' | 'barber') {
  const now = Date.now()
  return {
    accessToken: 'access-1',
    refreshToken: 'refresh-1',
    accessExpiresAt: now + 60_000,
    refreshExpiresAt: now + 120_000,
    user: {
      id: 7,
      tenantId: 3,
      name: 'Rafael',
      email: 'rafael@linkcut.app',
      phoneMasked: null,
      role,
      twoFactorChannel: null,
      availableChannels: [],
    },
  }
}

function renderTab(role: 'owner' | 'barber' = 'owner', passwordRoute?: FakeHandler) {
  const api = installFakeApi({
    ...identityRoutes(),
    'GET /me': () => ({ status: 200, body: { ...USER, role } }),
    'GET /organization/ownership-transfer': () => ({ status: 200, body: { pending: null, candidates: [], incoming: null } }),
    ...(passwordRoute ? { 'POST /me/password': passwordRoute } : {}),
  })
  renderWithPlugins(SecuritySettingsTab, {}, () => {
    useAuthStore().session = signedInSession(role)
  })
  return api
}

const submitButton = () => screen.getByRole('button', { name: 'Trocar senha' }) as HTMLButtonElement

describe('SecuritySettingsTab password card', () => {
  beforeEach(() => {
    sessionStorage.clear()
    localStorage.clear()
  })

  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it.each(['owner', 'barber'] as const)('shows the password card to the %s', async (role) => {
    // Arrange
    renderTab(role)

    // Act
    const button = await screen.findByRole('button', { name: 'Trocar senha' })

    // Assert
    expect(button).toBeTruthy()
    expect(screen.getByLabelText('Senha atual')).toBeTruthy()
  })

  it.each([
    { case: 'both fields empty', current: '', next: '', disabled: true },
    { case: 'only the new password', current: '', next: 'longenough', disabled: true },
    { case: 'a new password with fewer than 8 characters', current: 'old-secret', next: 'short', disabled: true },
    { case: 'a current password and a new one with 8+ characters', current: 'old-secret', next: 'longenough', disabled: false },
  ])('button disabled is $disabled with $case', async ({ current, next, disabled }) => {
    // Arrange
    renderTab()
    await screen.findByRole('button', { name: 'Trocar senha' })

    // Act
    await fireEvent.update(screen.getByLabelText('Senha atual'), current)
    await fireEvent.update(screen.getByLabelText('Nova senha'), next)

    // Assert
    expect(submitButton().disabled).toBe(disabled)
  })

  it('shows the wrong current password text on a current_password field error', async () => {
    // Arrange
    renderTab('owner', () => envelope(ApiErrorCode.ValidationFailed, 422, null, { current_password: ['invalid'] }))
    await screen.findByRole('button', { name: 'Trocar senha' })
    await fireEvent.update(screen.getByLabelText('Senha atual'), 'wrong-one')
    await fireEvent.update(screen.getByLabelText('Nova senha'), 'longenough')

    // Act
    await fireEvent.click(submitButton())

    // Assert
    expect((await screen.findByRole('alert')).textContent).toBe('Senha atual incorreta.')
    expect((screen.getByLabelText('Senha atual') as HTMLInputElement).value).toBe('wrong-one')
  })

  it('clears the fields on success and keeps this device signed in with the new tokens', async () => {
    // Arrange
    let call: FakeCall | null = null
    renderTab('barber', (received) => {
      call = received
      return { status: 200, body: sessionBody('access-9', 'refresh-9') }
    })
    await screen.findByRole('button', { name: 'Trocar senha' })
    await fireEvent.update(screen.getByLabelText('Senha atual'), 'old-secret')
    await fireEvent.update(screen.getByLabelText('Nova senha'), 'longenough')

    // Act
    await fireEvent.click(submitButton())

    // Assert
    expect(await screen.findByText(/Senha alterada/)).toBeTruthy()
    expect((screen.getByLabelText('Senha atual') as HTMLInputElement).value).toBe('')
    expect((screen.getByLabelText('Nova senha') as HTMLInputElement).value).toBe('')
    expect(call).toMatchObject({ body: { current_password: 'old-secret', password: 'longenough' } })
    const auth = useAuthStore()
    expect(auth.session?.accessToken).toBe('access-9')
    expect(auth.session?.refreshToken).toBe('refresh-9')
    expect(JSON.parse(localStorage.getItem('linkcut.session') ?? '{}').refreshToken).toBe('refresh-9')
  })
})
