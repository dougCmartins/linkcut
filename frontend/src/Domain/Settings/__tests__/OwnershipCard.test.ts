import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import OwnershipCard from '../OwnershipCard.vue'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import { USER } from '@/Domain/Identity/__tests__/fakeIdentityApi'
import { envelope, installFakeApi, type FakeHandler } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'

const EXPIRES_AT = '2026-12-22T12:00:00-03:00'
const OWNER = { user_id: 7, name: 'Rafael' }
const TARGET = { user_id: 9, name: 'Bruno' }
const TRANSFER = { id: 1, status: 'pending', from_user: OWNER, to_user: TARGET, expires_at: EXPIRES_AT }
const EMPTY = { pending: null, candidates: [], incoming: null }
const WITH_CANDIDATE = { ...EMPTY, candidates: [{ user_id: 9, name: 'Bruno', unit_name: 'Centro' }] }

function session(role: 'owner' | 'barber') {
  const now = Date.now()
  return {
    accessToken: 'access-1',
    refreshToken: 'refresh-1',
    accessExpiresAt: now + 60_000,
    refreshExpiresAt: now + 120_000,
    user: { id: 7, tenantId: 3, name: 'Rafael', email: 'r@linkcut.app', phoneMasked: null, role, twoFactorChannel: null, availableChannels: [] },
  }
}

/** `states` are the answers of the successive GET calls; the last one repeats. */
function renderCard(role: 'owner' | 'barber', states: unknown[], routes: Record<string, FakeHandler> = {}) {
  let reads = 0
  const api = installFakeApi({
    'GET /organization/ownership-transfer': () => ({ status: 200, body: states[Math.min(reads++, states.length - 1)] }),
    // After accepting, the card re-reads the profile: the barber who accepted comes back as the owner.
    'GET /me': () => ({ status: 200, body: { ...USER, role: role === 'barber' ? 'owner' : role } }),
    ...routes,
  })
  renderWithPlugins(OwnershipCard, {}, () => {
    useAuthStore().session = session(role)
  })
  return api
}

async function pickTarget(name: string): Promise<void> {
  await fireEvent.click(await screen.findByRole('combobox', { name: 'Passar a conta para…' }))
  await fireEvent.click(await screen.findByRole('option', { name }))
}

describe('OwnershipCard', () => {
  beforeEach(() => {
    sessionStorage.clear()
    localStorage.clear()
  })

  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('shows the loading state before the answer', async () => {
    // Arrange
    renderCard('owner', [WITH_CANDIDATE])

    // Act / Assert
    expect(screen.getByText('Carregando…')).toBeTruthy()
    expect(await screen.findByRole('combobox', { name: 'Passar a conta para…' })).toBeTruthy()
  })

  it('lets the owner request the change with the password', async () => {
    // Arrange
    const api = renderCard('owner', [WITH_CANDIDATE, { ...EMPTY, pending: TRANSFER }], {
      'POST /organization/ownership-transfer': () => ({ status: 201, body: TRANSFER }),
    })
    await pickTarget('Bruno (Centro)')
    await fireEvent.update(screen.getByLabelText('Sua senha'), 'segredo123')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Passar a conta para…' }))

    // Assert
    expect(await screen.findByText(/Pedido enviado\. Bruno/)).toBeTruthy()
    expect(api.calls.find((call) => call.method === 'POST')).toMatchObject({
      path: '/organization/ownership-transfer',
      body: { to_user_id: 9, password: 'segredo123' },
    })
    expect(screen.getByRole('button', { name: 'Cancelar pedido' })).toBeTruthy()
  })

  it('keeps the submit disabled until a barber and the password are filled', async () => {
    // Arrange
    renderCard('owner', [WITH_CANDIDATE])
    await pickTarget('Bruno (Centro)')

    // Act
    const before = (screen.getByRole('button', { name: 'Passar a conta para…' }) as HTMLButtonElement).disabled
    await fireEvent.update(screen.getByLabelText('Sua senha'), 'x')

    // Assert
    expect(before).toBe(true)
    expect((screen.getByRole('button', { name: 'Passar a conta para…' }) as HTMLButtonElement).disabled).toBe(false)
  })

  it('lets the owner cancel the pending request', async () => {
    // Arrange
    const api = renderCard('owner', [{ ...EMPTY, pending: TRANSFER }, WITH_CANDIDATE], {
      'POST /organization/ownership-transfer/cancel': () => ({ status: 200, body: { ...TRANSFER, status: 'canceled' } }),
    })

    // Act
    await fireEvent.click(await screen.findByRole('button', { name: 'Cancelar pedido' }))

    // Assert
    expect(await screen.findByText('Pedido cancelado.')).toBeTruthy()
    expect(api.calls.some((call) => call.method === 'POST' && call.path === '/organization/ownership-transfer/cancel')).toBe(true)
    expect(screen.getByRole('combobox', { name: 'Passar a conta para…' })).toBeTruthy()
  })

  it('warns the owner with no other barber that there is nobody to receive the account', async () => {
    // Arrange
    renderCard('owner', [EMPTY])

    // Act
    const warning = await screen.findByText(/barbeiro individual/)

    // Assert
    expect(warning).toBeTruthy()
    expect(screen.queryByRole('combobox')).toBeNull()
  })

  it('shows the invite to the target barber, who accepts with the password and becomes the owner', async () => {
    // Arrange
    const api = renderCard('barber', [{ ...EMPTY, incoming: { ...TRANSFER, from_user: TARGET, to_user: OWNER } }, EMPTY], {
      'POST /organization/ownership-transfer/accept': () => ({ status: 200, body: { ...TRANSFER, status: 'accepted' } }),
    })
    await fireEvent.update(await screen.findByLabelText('Sua senha para aceitar'), 'segredo123')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Aceitar' }))

    // Assert
    expect(await screen.findByText('Você agora é o dono da conta.')).toBeTruthy()
    expect(api.calls.find((call) => call.path === '/organization/ownership-transfer/accept')?.body).toEqual({ password: 'segredo123' })
    expect(useAuthStore().user?.role).toBe('owner')
  })

  it('lets the target barber decline the invite without a password', async () => {
    // Arrange
    const api = renderCard('barber', [{ ...EMPTY, incoming: { ...TRANSFER, from_user: TARGET, to_user: OWNER } }, EMPTY], {
      'POST /organization/ownership-transfer/decline': () => ({ status: 200, body: { ...TRANSFER, status: 'declined' } }),
    })

    // Act
    await fireEvent.click(await screen.findByRole('button', { name: 'Recusar' }))

    // Assert
    expect(await screen.findByText('Convite recusado.')).toBeTruthy()
    expect(api.calls.find((call) => call.path === '/organization/ownership-transfer/decline')?.body).toBeNull()
  })

  it('hides the card from a barber who is not the target', async () => {
    // Arrange
    const api = renderCard('barber', [EMPTY])

    // Act
    await vi.waitFor(() => expect(api.calls.some((call) => call.method === 'GET' && call.path === '/organization/ownership-transfer')).toBe(true))
    await new Promise((resolve) => setTimeout(resolve))

    // Assert
    expect(screen.queryByText('Dono da conta')).toBeNull()
  })

  it.each([
    ['OWNERSHIP_TRANSFER_INVALID_TARGET', 422, 'Escolha um barbeiro ativo da sua equipe para ser o dono da conta.'],
    ['OWNERSHIP_TRANSFER_PENDING', 409, 'Já existe um pedido de troca do dono da conta em andamento.'],
  ])('translates %s on the request', async (code, status, message) => {
    // Arrange
    renderCard('owner', [WITH_CANDIDATE], { 'POST /organization/ownership-transfer': () => envelope(code, status) })
    await pickTarget('Bruno (Centro)')
    await fireEvent.update(screen.getByLabelText('Sua senha'), 'segredo123')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Passar a conta para…' }))

    // Assert
    expect((await screen.findByRole('alert')).textContent).toBe(message)
  })

  it.each([
    ['OWNERSHIP_TRANSFER_NOT_FOUND', 404, 'Este pedido de troca do dono da conta não existe mais. Atualize a página.'],
    ['OWNERSHIP_TRANSFER_EXPIRED', 422, 'Este pedido de troca do dono da conta venceu. Peça um novo pedido a quem é o dono da conta.'],
  ])('translates %s on accept', async (code, status, message) => {
    // Arrange
    renderCard('barber', [{ ...EMPTY, incoming: { ...TRANSFER, from_user: TARGET, to_user: OWNER } }], {
      'POST /organization/ownership-transfer/accept': () => envelope(code, status),
    })
    await fireEvent.update(await screen.findByLabelText('Sua senha para aceitar'), 'segredo123')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Aceitar' }))

    // Assert
    expect((await screen.findByRole('alert')).textContent).toBe(message)
  })

  it('shows a wrong password under the field on the request, clears it and keeps the chosen barber', async () => {
    // Arrange
    renderCard('owner', [WITH_CANDIDATE], {
      'POST /organization/ownership-transfer': () => envelope('VALIDATION_FAILED', 422, null, { password: ['invalid'] }),
    })
    await pickTarget('Bruno (Centro)')
    await fireEvent.update(screen.getByLabelText('Sua senha'), 'errada123')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Passar a conta para…' }))

    // Assert
    expect(await screen.findByText('Senha incorreta.')).toBeTruthy()
    expect((screen.getByLabelText('Sua senha') as HTMLInputElement).value).toBe('')
    expect(screen.getByRole('combobox', { name: 'Passar a conta para…' }).textContent).toContain('Bruno')
  })

  it('shows a wrong password under the field on accept and clears it', async () => {
    // Arrange
    renderCard('barber', [{ ...EMPTY, incoming: { ...TRANSFER, from_user: TARGET, to_user: OWNER } }], {
      'POST /organization/ownership-transfer/accept': () => envelope('VALIDATION_FAILED', 422, null, { password: ['invalid'] }),
    })
    await fireEvent.update(await screen.findByLabelText('Sua senha para aceitar'), 'errada123')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Aceitar' }))

    // Assert
    expect(await screen.findByText('Senha incorreta.')).toBeTruthy()
    expect((screen.getByLabelText('Sua senha para aceitar') as HTMLInputElement).value).toBe('')
  })

  it('clears the accept password when declining fails and the invite stays', async () => {
    // Arrange
    renderCard('barber', [{ ...EMPTY, incoming: { ...TRANSFER, from_user: TARGET, to_user: OWNER } }], {
      'POST /organization/ownership-transfer/decline': () => envelope('SERVER_ERROR', 500),
    })
    await fireEvent.update(await screen.findByLabelText('Sua senha para aceitar'), 'segredo123')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Recusar' }))

    // Assert
    await screen.findByRole('alert')
    expect((screen.getByLabelText('Sua senha para aceitar') as HTMLInputElement).value).toBe('')
  })

  it('shows the translated error when canceling fails', async () => {
    // Arrange
    renderCard('owner', [{ ...EMPTY, pending: TRANSFER }], {
      'POST /organization/ownership-transfer/cancel': () => envelope('OWNERSHIP_TRANSFER_NOT_FOUND', 404),
    })

    // Act
    await fireEvent.click(await screen.findByRole('button', { name: 'Cancelar pedido' }))

    // Assert
    expect((await screen.findByRole('alert')).textContent).toBe('Este pedido de troca do dono da conta não existe mais. Atualize a página.')
  })

  it('shows the translated error when declining fails', async () => {
    // Arrange
    renderCard('barber', [{ ...EMPTY, incoming: { ...TRANSFER, from_user: TARGET, to_user: OWNER } }], {
      'POST /organization/ownership-transfer/decline': () => envelope('OWNERSHIP_TRANSFER_EXPIRED', 422),
    })

    // Act
    await fireEvent.click(await screen.findByRole('button', { name: 'Recusar' }))

    // Assert
    expect((await screen.findByRole('alert')).textContent).toContain('venceu')
  })

  it('shows only the load error, without success, when the reload after an action fails', async () => {
    // Arrange
    let reads = 0
    installFakeApi({
      'GET /organization/ownership-transfer': () => (reads++ === 0 ? { status: 200, body: { ...EMPTY, pending: TRANSFER } } : envelope('SERVER_ERROR', 500)),
      'POST /organization/ownership-transfer/cancel': () => ({ status: 200, body: TRANSFER }),
    })
    renderWithPlugins(OwnershipCard, {}, () => {
      useAuthStore().session = session('owner')
    })

    // Act
    await fireEvent.click(await screen.findByRole('button', { name: 'Cancelar pedido' }))

    // Assert
    expect(await screen.findByText('Não foi possível carregar o dono da conta.')).toBeTruthy()
    expect(screen.queryByText('Pedido cancelado.')).toBeNull()
  })

  it('shows an error with retry when the state does not load', async () => {
    // Arrange
    installFakeApi({
      'GET /organization/ownership-transfer': () => envelope('SERVER_ERROR', 500),
    })
    renderWithPlugins(OwnershipCard, {}, () => {
      useAuthStore().session = session('owner')
    })

    // Act
    const retry = await screen.findByRole('button', { name: 'Tentar de novo' })

    // Assert
    expect(retry).toBeTruthy()
    expect(screen.getByRole('alert').textContent).toBe('Não foi possível carregar o dono da conta.')
  })
})
