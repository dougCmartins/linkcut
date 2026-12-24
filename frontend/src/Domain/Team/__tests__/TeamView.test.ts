import { describe, expect, it } from 'vitest'
import { fireEvent, screen, waitFor, within } from '@testing-library/vue'
import userEvent from '@testing-library/user-event'
import { renderWithPlugins } from '@/utils/testRender'
import { envelope, installFakeApi, type FakeHandler } from '@/utils/testFetch'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import TeamView from '../TeamView.vue'

type StaffBody = {
  id: number
  tenant_id: number
  user_id: number | null
  name: string
  avatar: string | null
  active: boolean
  pending_invite: boolean
  permissions: Record<string, boolean>
}

function installTeamApi(count: number, extra: Record<string, FakeHandler> = {}, avatars: Array<string | null> = []) {
  const members: StaffBody[] = Array.from({ length: count }, (_, i) => ({
    id: i + 1,
    tenant_id: 3,
    user_id: i === 0 ? 7 : null,
    name: i === 0 ? 'Owner' : `Barber ${i}`,
    avatar: avatars[i] ?? null,
    active: true,
    pending_invite: i > 0,
    permissions: { see_prices: false, see_own_commission: false, see_unit_agenda: false, manage_own_blocks: false },
  }))
  return installFakeApi({
    'GET /team/staff': () => ({ status: 200, body: members }),
    'PATCH /team/staff/:id/permissions': ({ params, body }) => ({
      status: 200,
      body: { ...members.find((item) => String(item.id) === params.id)!, permissions: { ...(body as Record<string, unknown>) } },
    }),
    'POST /team/staff': ({ body }) => ({
      status: 201,
      body: {
        id: members.length + 1,
        tenant_id: 3,
        user_id: null,
        name: (body as { name: string }).name,
        avatar: null,
        active: true,
        pending_invite: true,
        permissions: { see_prices: false, see_own_commission: false, see_unit_agenda: false, manage_own_blocks: false },
      },
    }),
    'PUT /team/staff/:id/photo': ({ params, body }) => {
      const member = members.find((item) => String(item.id) === params.id)
      if (!member) return envelope('NOT_FOUND', 404)
      member.avatar = (body as { image_id: number | null }).image_id === null ? null : `https://cdn.test/images/${(body as { image_id: number }).image_id}.webp`
      return { status: 200, body: { ...member } }
    },
    ...extra,
  })
}

function ownerSession() {
  return {
    accessToken: 'a',
    refreshToken: 'r',
    accessExpiresAt: Date.now() + 60_000,
    refreshExpiresAt: Date.now() + 120_000,
    user: {
      id: 7,
      tenantId: 3,
      name: 'Owner',
      email: 'owner@example.com',
      phoneMasked: null,
      role: 'owner' as const,
      twoFactorChannel: null,
      availableChannels: [],
    },
  }
}

function pngFile(): File {
  return new File([new Uint8Array([137, 80, 78, 71])], 'foto.png', { type: 'image/png' })
}

describe('TeamView', () => {
  it('owner can open invite form and send an invite', async () => {
    // Arrange
    installTeamApi(1)
    renderWithPlugins(TeamView, {}, () => {
      useAuthStore().startSession({
        accessToken: 'a',
        refreshToken: 'r',
        accessExpiresAt: Date.now() + 60_000,
        refreshExpiresAt: Date.now() + 120_000,
        user: {
          id: 7,
          tenantId: 3,
          name: 'Owner',
          email: 'owner@example.com',
          phoneMasked: null,
          role: 'owner',
          twoFactorChannel: null,
          availableChannels: [],
        },
      })
    })

    // Act
    await waitFor(() => expect(screen.getByText('Owner')).toBeTruthy())
    await userEvent.click(screen.getByRole('button', { name: /Adicionar barbeiro/i }))
    await userEvent.type(screen.getByLabelText(/Nome/i), 'João')
    await userEvent.type(screen.getByLabelText(/E-mail/i), 'joao@example.com')
    await userEvent.click(screen.getByRole('button', { name: /Enviar convite/i }))

    // Assert
    await waitFor(() => expect(screen.getByText('João')).toBeTruthy())
  })

  it('each barber has an "Agenda" link for the owner, and none for a barber', async () => {
    // Arrange
    installTeamApi(2)
    const session = (role: 'owner' | 'barber') => ({
      accessToken: 'a',
      refreshToken: 'r',
      accessExpiresAt: Date.now() + 60_000,
      refreshExpiresAt: Date.now() + 120_000,
      user: { id: 7, tenantId: 3, name: role, email: `${role}@example.com`, phoneMasked: null, role, twoFactorChannel: null },
    })

    // Act
    const owner = renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(session('owner')))
    const link = await screen.findByRole('link', { name: 'Agenda de Owner' })
    const ownerLinks = screen.getAllByRole('link', { name: /^Agenda de/ }).length
    owner.unmount()
    renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(session('barber')))
    await waitFor(() => expect(screen.getByText('Owner')).toBeTruthy())

    // Assert
    expect(link.getAttribute('href')).toBe('/painel/equipe/1/agenda')
    expect(ownerLinks).toBe(2)
    expect(screen.queryByRole('link', { name: /^Agenda de/ })).toBeNull()
  })

  it('the owner picks what the barber sees of their commission: nothing, only the final value or everything', async () => {
    // Arrange
    const { calls } = installTeamApi(2)
    renderWithPlugins(TeamView, {}, () =>
      useAuthStore().startSession({
        accessToken: 'a',
        refreshToken: 'r',
        accessExpiresAt: Date.now() + 60_000,
        refreshExpiresAt: Date.now() + 120_000,
        user: { id: 7, tenantId: 3, name: 'Owner', email: 'owner@example.com', phoneMasked: null, role: 'owner', twoFactorChannel: null },
      }),
    )
    const select = await screen.findByRole('combobox', { name: 'Comissão que ele vê' })

    // Act
    const before = select.textContent
    await userEvent.click(select)
    const choices = screen.getAllByRole('option').map((option) => option.textContent?.trim())
    await userEvent.click(screen.getByRole('option', { name: 'Tudo, com os descontos' }))

    // Assert
    expect(before).toContain('Nada')
    expect(choices).toEqual(['Nada', 'Só o valor final', 'Tudo, com os descontos'])
    await waitFor(() => expect(calls.some((call) => call.method === 'PATCH')).toBe(true))
    expect(calls.find((call) => call.method === 'PATCH')?.body).toMatchObject({ commission_view: 'full', see_own_commission: true })
    await waitFor(() => expect(select.textContent).toContain('Tudo, com os descontos'))
  })

  it('the owner turns on "manage own blocks" and the toggle shows the saved value', async () => {
    // Arrange
    const { calls } = installTeamApi(2)
    renderWithPlugins(TeamView, {}, () =>
      useAuthStore().startSession({
        accessToken: 'a',
        refreshToken: 'r',
        accessExpiresAt: Date.now() + 60_000,
        refreshExpiresAt: Date.now() + 120_000,
        user: { id: 7, tenantId: 3, name: 'Owner', email: 'owner@example.com', phoneMasked: null, role: 'owner', twoFactorChannel: null },
      }),
    )
    const toggle = await screen.findByRole('switch', { name: 'Pode gerenciar os próprios bloqueios' })

    // Act
    const before = toggle.getAttribute('aria-checked')
    await userEvent.click(toggle)

    // Assert
    expect(before).toBe('false')
    await waitFor(() => expect(calls.some((call) => call.method === 'PATCH')).toBe(true))
    expect(calls.find((call) => call.method === 'PATCH')?.body).toMatchObject({ manage_own_blocks: true })
    await waitFor(() => expect(toggle.getAttribute('aria-checked')).toBe('true'))
  })

  it('an owner working alone gets "full access" on their own record, with no permission controls', async () => {
    // Arrange
    installTeamApi(1)
    renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(ownerSession()))

    // Act
    await screen.findByText('Owner')

    // Assert
    expect(screen.queryByRole('switch')).toBeNull()
    expect(screen.queryByRole('combobox')).toBeNull()
    expect(screen.getByText('Administrador: acesso total')).toBeTruthy()
  })

  it('an owner with a team gets permission controls only on the other barbers, pending invites included', async () => {
    // Arrange
    installTeamApi(3)
    renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(ownerSession()))

    // Act
    const card = async (name: string) => within((await screen.findByText(name)).closest('li')!)
    const own = await card('Owner')
    const others = [await card('Barber 1'), await card('Barber 2')]

    // Assert
    expect(own.queryByRole('switch')).toBeNull()
    expect(own.queryByRole('combobox')).toBeNull()
    expect(own.getByText('Administrador: acesso total')).toBeTruthy()
    for (const other of others) {
      expect(other.getAllByRole('switch')).toHaveLength(3)
      expect(other.getByRole('combobox', { name: 'Comissão que ele vê' })).toBeTruthy()
      expect(other.queryByText('Administrador: acesso total')).toBeNull()
    }
  })

  it('shows each barber photo or initial', async () => {
    // Arrange
    const photoUrl = 'https://cdn.test/images/11.webp'
    installTeamApi(2, {}, [photoUrl, null])
    renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(ownerSession()))

    // Act
    await waitFor(() => expect(screen.getByText('Owner')).toBeTruthy())

    // Assert
    const images = [...document.querySelectorAll('img')].map((image) => image.getAttribute('src'))
    expect(images).toContain(photoUrl)
    expect(screen.getByText('B')).toBeTruthy()
  })

  it('only the owner sees the change photo control', async () => {
    // Arrange
    installTeamApi(1)
    const session = (role: 'owner' | 'barber') => ({
      accessToken: 'a',
      refreshToken: 'r',
      accessExpiresAt: Date.now() + 60_000,
      refreshExpiresAt: Date.now() + 120_000,
      user: { id: 7, tenantId: 3, name: role, email: `${role}@example.com`, phoneMasked: null, role, twoFactorChannel: null },
    })

    // Act
    const owner = renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(session('owner')))
    await screen.findByRole('button', { name: /Enviar imagem/i })
    const ownerControls = screen.getAllByRole('button', { name: /Enviar imagem/i }).length
    owner.unmount()
    renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(session('barber')))
    await waitFor(() => expect(screen.getByText('Owner')).toBeTruthy())

    // Assert
    expect(ownerControls).toBe(1)
    expect(screen.queryByRole('button', { name: /Enviar imagem/i })).toBeNull()
  })

  it('keeps the previous photo when the upload fails', async () => {
    // Arrange
    const previousUrl = 'https://cdn.test/images/11.webp'
    installTeamApi(1, { 'POST /settings/images': () => envelope('VALIDATION_FAILED', 422) }, [previousUrl])
    renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(ownerSession()))
    await waitFor(() => expect(screen.getByText('Owner')).toBeTruthy())
    const before = [...document.querySelectorAll('img')].map((image) => image.getAttribute('src'))
    expect(before).toContain(previousUrl)

    // Act
    const input = document.querySelector<HTMLInputElement>('input[type="file"]')!
    await fireEvent.change(input, { target: { files: [pngFile()] } })

    // Assert
    expect(await screen.findByText('Imagem recusada. Use um arquivo JPG, PNG ou WebP de até 5 MB.')).toBeTruthy()
    const after = [...document.querySelectorAll('img')].map((image) => image.getAttribute('src'))
    expect(after).toContain(previousUrl)
  })

  describe('trash (Ativos | Removidos)', () => {
    const permissions = { see_prices: false, see_own_commission: false, see_unit_agenda: false, manage_own_blocks: false }
    const member = (id: number, name: string, extra: Partial<StaffBody> & { removed_at?: string | null } = {}) => ({
      id,
      tenant_id: 3,
      user_id: id === 1 ? 7 : 100 + id,
      name,
      avatar: null,
      active: true,
      pending_invite: false,
      removed_at: null,
      permissions,
      ...extra,
    })
    const barberSession = () => ({ ...ownerSession(), user: { ...ownerSession().user, id: 102, role: 'barber' as const } })

    function installTrashApi(handlers: Record<string, FakeHandler> = {}) {
      const rows = [
        member(1, 'Owner'),
        member(2, 'Ativo Barber'),
        member(3, 'Gone Barber', { active: false, removed_at: '2026-12-01T10:00:00+00:00' }),
      ]
      return installFakeApi({
        'GET /team/staff': () => ({ status: 200, body: rows }),
        'PATCH /team/staff/:id/active': ({ params, body }) => {
          const row = rows.find((item) => String(item.id) === params.id)!
          const active = (body as { active: boolean }).active
          Object.assign(row, { active, removed_at: active ? null : '2026-12-12T10:00:00+00:00' })
          return { status: 200, body: { ...row } }
        },
        ...handlers,
      })
    }

    it('the owner sees the two tabs, splitting active from removed by removed_at', async () => {
      // Arrange
      installTrashApi()
      renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(ownerSession()))
      await screen.findByText('Ativo Barber')

      // Act
      const activeShown = screen.queryByText('Gone Barber')
      await userEvent.click(screen.getByRole('tab', { name: /Removidos/ }))

      // Assert
      expect(screen.getByRole('tab', { name: /Ativos/ })).toBeTruthy()
      expect(activeShown).toBeNull()
      expect(screen.getByText('Gone Barber')).toBeTruthy()
      expect(screen.queryByText('Ativo Barber')).toBeNull()
    })

    it('shows the empty state when nobody was removed', async () => {
      // Arrange
      installFakeApi({ 'GET /team/staff': () => ({ status: 200, body: [member(1, 'Owner')] }) })
      renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(ownerSession()))
      await screen.findByText('Owner')

      // Act
      await userEvent.click(screen.getByRole('tab', { name: /Removidos/ }))

      // Assert
      expect(screen.getByText('Nenhum barbeiro removido.')).toBeTruthy()
    })

    it('"Remover" asks for confirmation, then moves the barber to Removidos', async () => {
      // Arrange
      const { calls } = installTrashApi()
      renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(ownerSession()))
      await screen.findByText('Ativo Barber')

      // Act
      await userEvent.click(screen.getByRole('button', { name: 'Remover Ativo Barber' }))
      const askedBeforeConfirm = calls.filter((call) => call.method === 'PATCH' && call.path.endsWith('/active')).length
      await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Remover' }))

      // Assert
      expect(askedBeforeConfirm).toBe(0)
      expect(await screen.findByText('Ativo Barber foi removido.')).toBeTruthy()
      expect(screen.queryByRole('dialog')).toBeNull()
      expect(screen.queryByText('Ativo Barber', { selector: 'p.font-semibold' })).toBeNull()
    })

    it('the 409 for upcoming appointments lists them and keeps the barber', async () => {
      // Arrange
      installTrashApi({
        'PATCH /team/staff/:id/active': () =>
          envelope('STAFF_HAS_UPCOMING_APPOINTMENTS', 409, {
            appointments: [{ id: 9, date: '2026-12-20', starts_at: '10:00', client_name: 'Cliente Nove' }],
          }),
      })
      renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(ownerSession()))
      await screen.findByText('Ativo Barber')

      // Act
      await userEvent.click(screen.getByRole('button', { name: 'Remover Ativo Barber' }))
      await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Remover' }))

      // Assert
      const dialog = await screen.findByRole('dialog')
      expect(await within(dialog).findByText(/Cliente Nove/)).toBeTruthy()
      expect(within(dialog).getByText(/10:00/)).toBeTruthy()
      expect(within(dialog).getByRole('alert')).toBeTruthy()
      expect(screen.getByText('Ativo Barber')).toBeTruthy()
    })

    it('does not offer "Remover" on the owner own record', async () => {
      // Arrange
      installTrashApi()
      renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(ownerSession()))

      // Act
      await screen.findByText('Ativo Barber')

      // Assert
      expect(screen.queryByRole('button', { name: 'Remover Owner' })).toBeNull()
    })

    it('"Restaurar" brings the barber back to Ativos', async () => {
      // Arrange
      installTrashApi()
      renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(ownerSession()))
      await screen.findByText('Ativo Barber')
      await userEvent.click(screen.getByRole('tab', { name: /Removidos/ }))

      // Act
      await userEvent.click(screen.getByRole('button', { name: 'Restaurar Gone Barber' }))

      // Assert
      expect(await screen.findByText('Gone Barber foi restaurado.')).toBeTruthy()
      expect(screen.getByText('Nenhum barbeiro removido.')).toBeTruthy()
      await userEvent.click(screen.getByRole('tab', { name: /Ativos/ }))
      expect(screen.getByText('Gone Barber')).toBeTruthy()
    })

    it('a 409 STAFF_ACTIVE_ELSEWHERE on restore shows the translated message and keeps the barber removed', async () => {
      // Arrange
      installTrashApi({ 'PATCH /team/staff/:id/active': () => envelope('STAFF_ACTIVE_ELSEWHERE', 409) })
      renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(ownerSession()))
      await screen.findByText('Ativo Barber')
      await userEvent.click(screen.getByRole('tab', { name: /Removidos/ }))

      // Act
      await userEvent.click(screen.getByRole('button', { name: 'Restaurar Gone Barber' }))

      // Assert
      expect(await screen.findByText('Este barbeiro já está ativo em outra unidade. Nada mudou.')).toBeTruthy()
      expect(screen.getByRole('button', { name: 'Restaurar Gone Barber' })).toBeTruthy()
    })

    it('a 422 on restore shows an error and keeps the barber removed', async () => {
      // Arrange
      installTrashApi({ 'PATCH /team/staff/:id/active': () => envelope('VALIDATION_FAILED', 422) })
      renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(ownerSession()))
      await screen.findByText('Ativo Barber')
      await userEvent.click(screen.getByRole('tab', { name: /Removidos/ }))

      // Act
      await userEvent.click(screen.getByRole('button', { name: 'Restaurar Gone Barber' }))

      // Assert
      expect(await screen.findByRole('alert')).toBeTruthy()
      expect(screen.getByRole('button', { name: 'Restaurar Gone Barber' })).toBeTruthy()
    })

    it('a barber sees no tabs, no "Remover" and no "Restaurar"', async () => {
      // Arrange
      installTrashApi()
      renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(barberSession()))

      // Act
      await screen.findByText('Ativo Barber')

      // Assert
      expect(screen.queryByRole('tab')).toBeNull()
      expect(screen.queryByRole('button', { name: /^Remover/ })).toBeNull()
      expect(screen.queryByRole('button', { name: /^Restaurar/ })).toBeNull()
    })
  })

  describe('staff profile (phone, birthday)', () => {
    const profileBody = (extra: Record<string, unknown> = {}) => ({
      id: 2,
      tenant_id: 3,
      user_id: 55,
      name: 'Ativo Barber',
      avatar: null,
      active: true,
      pending_invite: false,
      removed_at: null,
      phone: null,
      birthday: null,
      permissions: { see_prices: false, see_own_commission: false, see_unit_agenda: false, manage_own_blocks: false },
      ...extra,
    })
    const asSession = (role: 'owner' | 'barber') => ({ ...ownerSession(), user: { ...ownerSession().user, id: 102, role } })

    it('the owner saves phone and birthday and sees them on the card', async () => {
      // Arrange
      const api = installFakeApi({
        'GET /team/staff': () => ({ status: 200, body: [profileBody()] }),
        'PATCH /team/staff/:id': ({ body }) => ({ status: 200, body: profileBody(body as Record<string, unknown>) }),
      })
      renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(asSession('owner')))
      await screen.findByText('Ativo Barber')

      // Act
      await userEvent.click(screen.getByRole('button', { name: 'Editar ficha de Ativo Barber' }))
      await userEvent.type(await screen.findByLabelText('Telefone'), '11999998888')
      await fireEvent.update(screen.getByLabelText('Aniversário'), '1990-05-17')
      await userEvent.click(screen.getByRole('button', { name: 'Salvar' }))

      // Assert
      expect(await screen.findByText('Telefone: 11999998888')).toBeTruthy()
      expect(api.calls.find((call) => call.method === 'PATCH')?.body).toEqual({ phone: '11999998888', birthday: '1990-05-17' })
      await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull())
    })

    it('shows the 422 of each field under that field and keeps the form open', async () => {
      // Arrange
      installFakeApi({
        'GET /team/staff': () => ({ status: 200, body: [profileBody()] }),
        'PATCH /team/staff/:id': () =>
          envelope('VALIDATION_FAILED', 422, null, { phone: ['regex'], birthday: ['before'] }),
      })
      renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(asSession('owner')))
      await screen.findByText('Ativo Barber')

      // Act
      await userEvent.click(screen.getByRole('button', { name: 'Editar ficha de Ativo Barber' }))
      await userEvent.type(await screen.findByLabelText('Telefone'), '123')
      await userEvent.click(screen.getByRole('button', { name: 'Salvar' }))

      // Assert
      const phone = await screen.findByLabelText('Telefone')
      expect(phone.getAttribute('aria-invalid')).toBe('true')
      expect(screen.getByText('Telefone inválido. Use de 10 a 15 números, com DDD.')).toBeTruthy()
      expect(screen.getByLabelText('Aniversário').getAttribute('aria-invalid')).toBe('true')
      expect(screen.getByText('Data inválida. Use uma data passada, a partir de 1900.')).toBeTruthy()
      expect(screen.getByRole('dialog')).toBeTruthy()
    })

    it('a barber sees their own phone and birthday and no "Editar ficha" button', async () => {
      // Arrange
      installFakeApi({
        'GET /team/staff': () => ({ status: 200, body: [profileBody({ phone: '11999998888', birthday: '1990-05-17' })] }),
      })
      renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(asSession('barber')))

      // Act
      await screen.findByText('Ativo Barber')

      // Assert
      expect(screen.getByText('Telefone: 11999998888')).toBeTruthy()
      expect(screen.queryByRole('button', { name: /Editar ficha/ })).toBeNull()
    })

    it('the owner clears both fields and the PATCH sends nulls', async () => {
      // Arrange
      const api = installFakeApi({
        'GET /team/staff': () => ({ status: 200, body: [profileBody({ phone: '11999998888', birthday: '1990-05-17' })] }),
        'PATCH /team/staff/:id': ({ body }) => ({ status: 200, body: profileBody(body as Record<string, unknown>) }),
      })
      renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(asSession('owner')))
      await screen.findByText('Ativo Barber')
      await userEvent.click(screen.getByRole('button', { name: 'Editar ficha de Ativo Barber' }))

      // Act
      await userEvent.clear(await screen.findByLabelText('Telefone'))
      await fireEvent.update(screen.getByLabelText('Aniversário'), '')
      await userEvent.click(screen.getByRole('button', { name: 'Salvar' }))

      // Assert
      await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull())
      expect(api.calls.find((call) => call.method === 'PATCH')?.body).toEqual({ phone: null, birthday: null })
    })

    it('a barber opening ?ficha=<id> by the address gets no form', async () => {
      // Arrange
      installFakeApi({
        'GET /team/staff': () => ({ status: 200, body: [profileBody()] }),
      })
      const { router } = renderWithPlugins(TeamView, {}, () => useAuthStore().startSession(asSession('barber')))
      await router.push({ query: { ficha: '2' } })

      // Act
      await screen.findByText('Ativo Barber')

      // Assert
      expect(screen.queryByRole('dialog')).toBeNull()
      expect(screen.queryByLabelText('Telefone')).toBeNull()
    })
  })
})
