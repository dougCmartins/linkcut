import { afterEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import { defineComponent, h } from 'vue'
import { RouterView } from 'vue-router'
import { installFakeSettingsApi } from '@/Domain/Settings/__tests__/fakeSettingsApi'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import type { FakeCall } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'

const staff = (id: number, userId: number, manageOwnBlocks: boolean) => ({
  id,
  tenant_id: 3,
  user_id: userId,
  name: `Staff ${id}`,
  avatar: null,
  active: true,
  pending_invite: false,
  permissions: { see_prices: true, see_own_commission: true, see_unit_agenda: true, manage_own_blocks: manageOwnBlocks },
})

function installApi(manageOwnBlocks: boolean, conflicting: number | null = null) {
  let blocks = [{ id: 4, staff_id: 2, starts_at: '2026-11-26 13:00', ends_at: '2026-11-26 18:00', recurrence: null, weekdays: null, note: 'Curso' }]
  return installFakeSettingsApi(undefined, {
    'GET /team/staff': () => ({ status: 200, body: [staff(1, 7, false), staff(2, 8, manageOwnBlocks)] }),
    'GET /team/staff/:id/blocks': () => ({ status: 200, body: blocks }),
    'POST /team/staff/:id/blocks': ({ body }: FakeCall) => {
      const created = { id: 5, staff_id: 2, ...(body as object) }
      blocks = [...blocks, created as (typeof blocks)[number]]
      return { status: 201, body: { ...created, conflicting_bookings: conflicting } }
    },
    'DELETE /team/staff/:id/blocks/:blockId': () => ({ status: 204 }),
  })
}

/** Renders the app's router outlet so the view mounts on its own route, as in the app. */
const Outlet = defineComponent({ render: () => h(RouterView) })

async function renderAs(role: 'owner' | 'barber') {
  const rendered = renderWithPlugins(Outlet, {}, () => {
    useAuthStore().startSession({
      accessToken: 'a',
      refreshToken: 'r',
      accessExpiresAt: Date.now() + 60_000,
      refreshExpiresAt: Date.now() + 120_000,
      user: { id: role === 'owner' ? 7 : 8, tenantId: 3, name: role, email: `${role}@example.com`, phoneMasked: null, role, twoFactorChannel: null },
    })
  })
  await rendered.router.push('/painel/minha-agenda')
  await rendered.router.isReady()
  return rendered
}

describe('MyAgendaView', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('loads only the own blocks of a barber with the key (no hours, no services)', async () => {
    // Arrange
    const { calls } = installApi(true)

    // Act
    await renderAs('barber')
    await screen.findByText('Curso', { exact: false })

    // Assert
    const reads = calls.filter((call) => call.path.startsWith('/team/staff/')).map((call) => `${call.method} ${call.path}`)
    expect(reads).toEqual(['GET /team/staff/2/blocks'])
    expect(screen.queryByText('Horário por período')).toBeNull()
    expect(calls.some((call) => call.path.includes('hour-overrides'))).toBe(false)
    expect(screen.queryByText('Horários')).toBeNull()
  })

  it('adds and removes a block, warning about the bookings it overlaps', async () => {
    // Arrange
    const { calls } = installApi(true, 2)
    await renderAs('barber')
    await screen.findByText('Curso', { exact: false })

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Bloquear horário' }))
    await fireEvent.click(screen.getByRole('button', { name: 'Bloquear' }))
    const warning = await screen.findByRole('status')
    await fireEvent.click(screen.getAllByRole('button', { name: 'Desbloquear' })[0]!)

    // Assert
    expect(warning.textContent).toContain('2 agendamentos')
    expect(calls.some((call) => call.method === 'POST' && call.path === '/team/staff/2/blocks')).toBe(true)
    await vi.waitFor(() => expect(calls.some((call) => call.method === 'DELETE' && call.path === '/team/staff/2/blocks/4')).toBe(true))
  })

  it('sends a barber without the key back to the panel without loading blocks', async () => {
    // Arrange
    const { calls } = installApi(false)

    // Act
    const { router } = await renderAs('barber')

    // Assert
    await vi.waitFor(() => expect(router.currentRoute.value.name).toBe('dashboard'))
    expect(calls.some((call) => call.path.endsWith('/blocks'))).toBe(false)
  })

  it('sends the owner back to the panel', async () => {
    // Arrange
    const { calls } = installApi(true)

    // Act
    const { router } = await renderAs('owner')

    // Assert
    await vi.waitFor(() => expect(router.currentRoute.value.name).toBe('dashboard'))
    expect(calls.some((call) => call.path.endsWith('/blocks'))).toBe(false)
  })
})
