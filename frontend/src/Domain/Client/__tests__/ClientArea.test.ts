import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import ClientAppointmentsView from '../ClientAppointmentsView.vue'
import ClientBarbershopsView from '../ClientBarbershopsView.vue'
import ClientProfileView from '../ClientProfileView.vue'
import { useClientStore } from '../client.store'
import { APPOINTMENTS, CLIENT, clientSessionBody, installFakeClientApi } from './fakeClientApi'
import { envelope, holdFirstRequest, type FakeCall } from '@/utils/testFetch'
import { http } from '@/http/client'
import { renderWithPlugins } from '@/utils/testRender'
import * as download from '@/utils/download'

async function renderSignedIn(component: Parameters<typeof renderWithPlugins>[0], path: string) {
  const rendered = renderWithPlugins(component, {}, () => {
    const now = Date.now()
    const body = clientSessionBody()
    useClientStore().session = {
      accessToken: body.access_token,
      refreshToken: body.refresh_token,
      accessExpiresAt: now + 60_000,
      refreshExpiresAt: now + 120_000,
      client: { id: 11, name: 'Ana Souza', email: 'ana@example.com', phone: '11912345678', hasAccount: true, emailsEnabled: true },
    }
  })
  await rendered.router.push(path)
  await rendered.router.isReady()
  return rendered
}

describe('client area 2.0', () => {
  beforeEach(() => {
    localStorage.clear()
  })

  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('shows each barbershop with its logo, or its initials when it has none', async () => {
    // Arrange
    installFakeClientApi()

    // Act
    const { container } = await renderSignedIn(ClientBarbershopsView, '/account')

    // Assert
    await screen.findByRole('heading', { name: 'Navalha' })
    expect(container.querySelector('img[src="/storage/images/navalha.webp"]')).toBeTruthy()
    expect(screen.getByText('RC')).toBeTruthy()
  })

  it('inside a barbershop, shows only its appointments, the menu and "Agendar"', async () => {
    // Arrange
    installFakeClientApi()

    // Act
    await renderSignedIn(ClientAppointmentsView, '/navalha/account')

    // Assert
    expect(await screen.findByText('Barba')).toBeTruthy()
    expect(screen.queryByText('Corte')).toBeNull()
    const menu = screen.getByRole('navigation', { name: 'Menu da sua conta' })
    expect(menu.querySelector('[aria-current="page"]')?.textContent).toContain('Horários')
    expect(screen.getByRole('link', { name: 'Agendar' }).getAttribute('href')).toBe('/navalha/account/book')
  })

  it('"Minhas barbearias" goes back to the client area of the barbershop the client came from', async () => {
    // Arrange
    installFakeClientApi()
    localStorage.setItem('linkcut.visited-slug', 'rafael')

    // Act
    await renderSignedIn(ClientBarbershopsView, '/account')

    // Assert
    const back = await screen.findByRole('link', { name: 'Voltar para a barbearia' })
    expect(back.getAttribute('href')).toBe('/rafael/account')
  })

  it('shows "Produtos" in the menu only when the barbershop has an active product', async () => {
    // Arrange
    const withProducts = APPOINTMENTS.map((item) => ({ ...item, has_products: item.barbershop.slug === 'navalha' }))
    installFakeClientApi({ 'GET /client/appointments': () => ({ status: 200, body: withProducts }) })

    // Act
    const navalha = await renderSignedIn(ClientAppointmentsView, '/navalha/account')
    const productsLink = await screen.findByRole('link', { name: 'Produtos' })

    // Assert
    expect(productsLink.getAttribute('href')).toBe('/navalha/account/products')

    // Act
    navalha.unmount()
    await renderSignedIn(ClientAppointmentsView, '/rafael/account')
    await screen.findByText('Corte')

    // Assert
    expect(screen.queryByRole('link', { name: 'Produtos' })).toBeNull()
  })

  it('cancels an upcoming appointment after asking, and shows it cancelled', async () => {
    // Arrange
    let cancelled = false
    const { calls } = installFakeClientApi({
      'POST /client/appointments/2/cancel': () => {
        cancelled = true
        return { status: 204 }
      },
      'GET /client/appointments': () => ({
        status: 200,
        body: APPOINTMENTS.map((item) => (item.id === 2 && cancelled ? { ...item, status: 'cancelled' } : item)),
      }),
    })
    await renderSignedIn(ClientAppointmentsView, '/navalha/account')
    await screen.findByText('Barba')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Cancelar horário' }))
    await fireEvent.click(screen.getByRole('button', { name: 'Sim, cancelar' }))

    // Assert
    expect(await screen.findByText('Cancelado')).toBeTruthy()
    expect(calls.some((call: FakeCall) => call.method === 'POST' && call.path === '/client/appointments/2/cancel')).toBe(true)
    expect(screen.getByText('Nenhum horário marcado.')).toBeTruthy()
  })

  it('explains when it is too late to cancel from the app', async () => {
    // Arrange
    installFakeClientApi({ 'POST /client/appointments/2/cancel': () => envelope('CANCELLATION_TOO_LATE', 409) })
    await renderSignedIn(ClientAppointmentsView, '/navalha/account')
    await screen.findByText('Barba')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Cancelar horário' }))
    await fireEvent.click(screen.getByRole('button', { name: 'Sim, cancelar' }))

    // Assert
    expect((await screen.findByRole('alert')).textContent).toContain('fale com a barbearia pelo WhatsApp')
  })

  it('offers "Adicionar à agenda" for upcoming appointments', async () => {
    // Arrange
    installFakeClientApi()

    // Act
    await renderSignedIn(ClientAppointmentsView, '/navalha/account')
    await screen.findByText('Barba')

    // Assert
    const google = new URL(screen.getByRole('link', { name: 'Google' }).getAttribute('href')!)
    expect(google.searchParams.get('dates')).toBe('20991021T150000/20991021T153000')
    expect(screen.getByRole('link', { name: 'Outro app (.ics)' }).getAttribute('href')).toMatch(/^data:text\/calendar/)
  })

  it('"Minhas barbearias" lists every barbershop where the client booked, each opening its client area', async () => {
    // Arrange
    installFakeClientApi()

    // Act
    await renderSignedIn(ClientBarbershopsView, '/account')

    // Assert
    expect(await screen.findByRole('heading', { name: 'Navalha' })).toBeTruthy()
    expect(screen.getByRole('heading', { name: 'Rafael Costa' })).toBeTruthy()
    const openLinks = screen.getAllByRole('link', { name: 'Abrir' }).map((link) => link.getAttribute('href'))
    expect(openLinks).toEqual(['/navalha/account', '/rafael/account'])
  })

  it('saves name and WhatsApp in "Minha conta"', async () => {
    // Arrange
    const { calls } = installFakeClientApi({
      'PATCH /client/me': (call: FakeCall) => ({
        status: 200,
        body: { ...CLIENT, name: call.body?.name, phone: '11988887777', emails_enabled: true },
      }),
    })
    await renderSignedIn(ClientProfileView, '/rafael/account/profile')

    // Act
    await fireEvent.update(screen.getByLabelText('Nome'), 'Ana Lima')
    await fireEvent.update(screen.getByLabelText('WhatsApp'), '(11) 98888-7777')
    await fireEvent.click(screen.getByRole('button', { name: 'Salvar dados' }))

    // Assert
    expect(await screen.findByText('Dados salvos.')).toBeTruthy()
    expect(calls.at(-1)?.body).toEqual({ name: 'Ana Lima', phone: '(11) 98888-7777' })
    expect(useClientStore().client?.name).toBe('Ana Lima')
  })

  it('says when the current password is wrong', async () => {
    // Arrange
    installFakeClientApi({
      'PUT /client/me/password': () => envelope('VALIDATION_FAILED', 422, null, { current_password: ['current_password'] }),
    })
    await renderSignedIn(ClientProfileView, '/rafael/account/profile')

    // Act
    await fireEvent.update(screen.getByLabelText('Senha atual'), 'errada123')
    await fireEvent.update(screen.getByLabelText('Nova senha'), 'novasenha1')
    await fireEvent.click(screen.getByRole('button', { name: 'Trocar senha' }))

    // Assert
    expect(await screen.findByText('Senha atual incorreta.')).toBeTruthy()
  })

  it('changing the password keeps this device signed in with the new session', async () => {
    // Arrange
    installFakeClientApi({
      'PUT /client/me/password': () => ({ status: 200, body: clientSessionBody('client-access-new', 'client-refresh-new') }),
    })
    await renderSignedIn(ClientProfileView, '/rafael/account/profile')

    // Act
    await fireEvent.update(screen.getByLabelText('Senha atual'), 'segredo123')
    await fireEvent.update(screen.getByLabelText('Nova senha'), 'novasenha1')
    await fireEvent.click(screen.getByRole('button', { name: 'Trocar senha' }))

    // Assert
    expect(await screen.findByText('Senha alterada. Os outros aparelhos foram desconectados.')).toBeTruthy()
    expect(useClientStore().session?.refreshToken).toBe('client-refresh-new')
  })

  it('deletes the account with the password and forgets the session', async () => {
    // Arrange
    const { calls } = installFakeClientApi({ 'DELETE /client/me': () => ({ status: 204 }) })
    const { router } = await renderSignedIn(ClientProfileView, '/rafael/account/profile')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Excluir minha conta' }))
    await fireEvent.update(screen.getByLabelText('Digite sua senha para confirmar'), 'segredo123')
    await fireEvent.click(screen.getByRole('button', { name: 'Excluir definitivamente' }))

    // Assert
    await vi.waitFor(() => expect(router.currentRoute.value.name).toBe('barbershop-client-login'))
    expect(router.currentRoute.value.params.slug).toBe('rafael')
    expect(router.currentRoute.value.query.conta).toBe('excluida')
    expect(calls.at(-1)).toMatchObject({ method: 'DELETE', path: '/client/me', body: { password: 'segredo123' } })
    expect(useClientStore().session).toBeNull()
    expect(localStorage.getItem('linkcut.client-session')).toBeNull()
  })

  it('"Baixar meus dados" downloads the account and appointments as JSON', async () => {
    // Arrange
    const exported = { client: { email: 'ana@example.com' }, appointments: [] }
    installFakeClientApi({ 'GET /client/me/export': () => ({ status: 200, body: exported }) })
    const save = vi.spyOn(download, 'downloadJson').mockImplementation(() => undefined)
    await renderSignedIn(ClientProfileView, '/rafael/account/profile')

    // Act
    await fireEvent.click(await screen.findByRole('button', { name: /Baixar meus dados/ }))

    // Assert
    await vi.waitFor(() => expect(save).toHaveBeenCalledWith('linkcut-meus-dados.json', exported))
    save.mockRestore()
  })

  it('a write of the previous client is not repeated with the token of the client who signed in meanwhile', async () => {
    // Arrange
    const { calls } = installFakeClientApi({ 'DELETE /client/me': () => envelope('UNAUTHENTICATED', 401) })
    await renderSignedIn(ClientProfileView, '/rafael/account/profile')
    const store = useClientStore()
    const previous = store.session!

    // Act: the other client is already signed in when the 401 of the first one arrives.
    const write = store.deleteAccount('segredo123').catch((error: unknown) => error)
    store.session = { ...previous, accessToken: 'client-access-12', client: { ...previous.client, id: 12 } }
    const caught = await write

    // Assert
    expect(caught).toMatchObject({ code: 'UNAUTHENTICATED' })
    expect(calls.filter((call) => call.method === 'DELETE')).toHaveLength(1)
    expect(calls.filter((call) => call.path === '/client/token/refresh')).toHaveLength(0)
    expect(store.session?.accessToken).toBe('client-access-12')
  })

  it.each([
    { outcome: 'refused', answer: () => envelope('INVALID_REFRESH_TOKEN', 401) },
    { outcome: 'accepted', answer: () => ({ status: 201, body: clientSessionBody('client-access-2', 'client-refresh-2') }) },
  ])('a refresh of the previous client $outcome late leaves the session opened meanwhile alone', async ({ answer }) => {
    // Arrange
    const { calls } = installFakeClientApi({
      'DELETE /client/me': () => envelope('UNAUTHENTICATED', 401),
      'POST /client/token/refresh': answer,
    })
    await renderSignedIn(ClientProfileView, '/rafael/account/profile')
    const refresh = holdFirstRequest('/client/token/refresh')
    const store = useClientStore()
    const previous = store.session!
    const write = store.deleteAccount('segredo123').catch((error: unknown) => error)
    await refresh.started()

    // Act
    store.session = {
      ...previous,
      accessToken: 'client-access-12',
      refreshToken: 'client-refresh-12',
      client: { ...previous.client, id: 12 },
    }
    refresh.release()
    const caught = await write

    // Assert
    expect(caught).toMatchObject({ code: 'UNAUTHENTICATED' })
    expect(calls.filter((call) => call.method === 'DELETE')).toHaveLength(1)
    expect(store.session?.accessToken).toBe('client-access-12')
  })

  it('client requests refused at the same time share one refresh and are all repeated', async () => {
    // Arrange
    const guarded = (call: FakeCall) =>
      call.headers.Authorization === 'Bearer client-access-2' ? { status: 200, body: { ok: true } } : envelope('UNAUTHENTICATED', 401)
    const { calls } = installFakeClientApi({ 'GET /client/first': guarded, 'GET /client/second': guarded })
    await renderSignedIn(ClientProfileView, '/rafael/account/profile')

    // Act
    const answers = await Promise.all([http('/client/first', { auth: 'client' }), http('/client/second', { auth: 'client' })])

    // Assert
    expect(answers.map((answer) => answer.data)).toEqual([{ ok: true }, { ok: true }])
    expect(calls.filter((call) => call.path === '/client/token/refresh')).toHaveLength(1)
  })
})
