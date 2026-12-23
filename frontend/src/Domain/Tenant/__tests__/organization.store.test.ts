import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import { createPinia, setActivePinia } from 'pinia'
import { useOrganizationStore } from '../organization.store'
import { useTenantStore } from '../tenant.store'
import { fetchCurrentTenant } from '../tenant.api'
import { useAgendaGridStore } from '@/Domain/Schedule/agendaGrid.store'
import { useSettingsStore } from '@/Domain/Settings/settings.store'
import { useTeamStore } from '@/Domain/Team/team.store'
import { installAuthGuard } from '@/Domain/Identity/auth.guard'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import { setHttpAuthHandlers, setHttpUnitIdProvider } from '@/http/client'
import { envelope, installFakeApi, type FakeCall } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'

const UNIT_KEY = 'linkcut.active-unit'
const MAIN = { id: 1, name: 'Matriz', slug: 'marca', is_main: true }
const BRANCH = { id: 2, name: 'Centro', slug: 'marca-centro', is_main: false }
const UNITS = [MAIN, BRANCH]
type Role = 'owner' | 'barber'

/** Same rule as the API's ResolveTenant: a barber only has their own unit, the owner any unit of the brand. */
function installBrandApi(user: { role: Role; homeUnitId: number }) {
  const unitsOfUser = () => (user.role === 'barber' ? UNITS.filter((unit) => unit.id === user.homeUnitId) : UNITS)
  const onUnit = (call: FakeCall, body: (unit: typeof MAIN) => unknown) => {
    const header = call.headers['X-Unit']
    const unit = header ? unitsOfUser().find((candidate) => candidate.id === Number(header)) : unitsOfUser()[0]
    return unit ? { status: 200, body: body(unit) } : envelope('UNIT_FORBIDDEN', 403)
  }
  return installFakeApi({
    'GET /organization': (call) =>
      onUnit(call, () => ({ id: 9, type: 'multi_unit', name: 'Marca', slug: 'marca', units: unitsOfUser() })),
    'GET /tenant': (call) => onUnit(call, (unit) => ({ id: unit.id, name: unit.name, slug: unit.slug, onboarded: true })),
    'GET /team/staff': (call) => onUnit(call, (unit) => [{ id: unit.id, name: `Equipe ${unit.name}`, active: true, permissions: {} }]),
    'GET /public/staff-invites/:token': () => ({
      status: 200,
      body: { name: 'João', email: 'joao@example.com', unit_name: 'Centro', expired: false, accepted: false },
    }),
    'POST /public/staff-invites/:token': () => ({
      status: 200,
      body: {
        access_token: 'a',
        token_type: 'Bearer',
        expires_in: 900,
        refresh_token: 'r',
        refresh_expires_in: 9000,
        user: {
          id: 7,
          tenant_id: user.homeUnitId,
          name: 'João',
          email: 'joao@example.com',
          phone_masked: null,
          role: user.role,
          two_factor_channel: null,
        },
      },
    }),
  })
}

/** A page load: fresh stores that only know what the browser stored. */
function openPanel() {
  setActivePinia(createPinia())
  return useOrganizationStore()
}

const unitsSent = (calls: FakeCall[]) => calls.map((call) => call.headers['X-Unit'])

describe('organization store: active unit', () => {
  beforeEach(() => localStorage.clear())
  afterEach(() => {
    setHttpAuthHandlers(null)
    setHttpUnitIdProvider(null)
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
    localStorage.clear()
  })

  it('a branch barber in a clean browser works on their own unit', async () => {
    // Arrange
    const { calls } = installBrandApi({ role: 'barber', homeUnitId: BRANCH.id })
    const store = openPanel()

    // Act
    await store.ensureLoaded()
    const tenant = await fetchCurrentTenant()

    // Assert
    expect(store.activeUnitId).toBe(BRANCH.id)
    expect(localStorage.getItem(UNIT_KEY)).toBe(String(BRANCH.id))
    expect(tenant.id).toBe(BRANCH.id)
    expect(unitsSent(calls)).toEqual([undefined, String(BRANCH.id)])
  })

  it('discards a stored unit that is no longer the barber\'s, even when /organization refuses it', async () => {
    // Arrange
    localStorage.setItem(UNIT_KEY, String(MAIN.id))
    const { calls } = installBrandApi({ role: 'barber', homeUnitId: BRANCH.id })
    const store = openPanel()

    // Act
    await store.ensureLoaded()

    // Assert
    expect(store.units.map((unit) => unit.id)).toEqual([BRANCH.id])
    expect(store.activeUnitId).toBe(BRANCH.id)
    expect(localStorage.getItem(UNIT_KEY)).toBe(String(BRANCH.id))
    expect(unitsSent(calls)).toEqual([String(MAIN.id), undefined])
  })

  it('recovers every call sent at the same time with the old unit', async () => {
    // Arrange
    localStorage.setItem(UNIT_KEY, String(MAIN.id))
    installBrandApi({ role: 'barber', homeUnitId: BRANCH.id })
    const store = openPanel()

    // Act
    const [tenant] = await Promise.all([useTenantStore().ensureLoaded(), store.ensureLoaded()])

    // Assert
    expect(tenant?.id).toBe(BRANCH.id)
    expect(store.activeUnitId).toBe(BRANCH.id)
  })

  it('follows a barber moved to another unit while the panel is open', async () => {
    // Arrange
    const user = { role: 'barber' as const, homeUnitId: MAIN.id }
    installBrandApi(user)
    const store = openPanel()
    await store.ensureLoaded()
    user.homeUnitId = BRANCH.id

    // Act
    const tenant = await fetchCurrentTenant()

    // Assert
    expect(tenant.id).toBe(BRANCH.id)
    await vi.waitFor(() => expect(store.activeUnit?.id).toBe(BRANCH.id))
    expect(store.activeUnitId).toBe(BRANCH.id)
  })

  it('reloads what was on screen from the old unit when the unit is discarded', async () => {
    // Arrange
    const user = { role: 'barber' as const, homeUnitId: MAIN.id }
    const { calls } = installBrandApi(user)
    const store = openPanel()
    const tenant = useTenantStore()
    const team = useTeamStore()
    const grid = useAgendaGridStore()
    await store.ensureLoaded()
    await Promise.all([tenant.ensureLoaded(), team.ensureLoaded(), useSettingsStore().ensureLoaded()])
    grid.grid = { date: '2026-12-21', columns: [] }
    const teamBefore = team.members.map((member) => member.name)
    user.homeUnitId = BRANCH.id
    calls.length = 0

    // Act
    await fetchCurrentTenant()
    await vi.waitFor(() => expect(store.activeUnitId).toBe(BRANCH.id))
    await vi.waitFor(() => expect(team.members).toHaveLength(1))

    // Assert
    expect(teamBefore).toEqual(['Equipe Matriz'])
    expect(team.members[0]?.name).toBe('Equipe Centro')
    expect(tenant.tenant?.id).toBe(BRANCH.id)
    expect(grid.grid).toBeNull()
    expect(calls.filter((call) => call.path === '/settings')).toHaveLength(1)
  })

  it('does not reload in a loop when the API keeps refusing the unit it lists', async () => {
    // Arrange
    const { calls } = installFakeApi({
      'GET /organization': () => ({ status: 200, body: { id: 9, type: 'multi_unit', name: 'Marca', slug: 'marca', units: [MAIN] } }),
      'GET /tenant': (call) =>
        call.headers['X-Unit'] ? envelope('UNIT_FORBIDDEN', 403) : { status: 200, body: { ...MAIN, onboarded: true } },
      'GET /settings': (call) => envelope(call.headers['X-Unit'] ? 'UNIT_FORBIDDEN' : 'NOT_FOUND', 403),
      'GET /team/staff': (call) => (call.headers['X-Unit'] ? envelope('UNIT_FORBIDDEN', 403) : { status: 200, body: [] }),
    })
    const store = openPanel()
    await store.ensureLoaded()

    // Act
    await fetchCurrentTenant()
    await new Promise((resolve) => setTimeout(resolve, 50))

    // Assert
    expect(calls.filter((call) => call.path === '/organization')).toHaveLength(2)
    expect(calls.filter((call) => call.path === '/settings')).toHaveLength(1)
  })

  it('an invite accepted in a browser with another session\'s unit opens the panel on the barber\'s unit', async () => {
    // Arrange
    localStorage.setItem(UNIT_KEY, '99')
    const { calls } = installBrandApi({ role: 'barber', homeUnitId: BRANCH.id })
    const { router } = renderWithPlugins({ template: '<RouterView />' }, {}, () => {
      useAuthStore()
      useOrganizationStore()
    })
    installAuthGuard(router)
    await router.push('/convite/token-1')
    await fireEvent.update(await screen.findByLabelText(/Senha/), 'new-password')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Criar acesso' }))
    await vi.waitFor(() => expect(router.currentRoute.value.path).toBe('/painel'))
    await useOrganizationStore().ensureLoaded()

    // Assert
    expect(useTenantStore().tenant?.id).toBe(BRANCH.id)
    expect(useOrganizationStore().activeUnitId).toBe(BRANCH.id)
    expect(unitsSent(calls.filter((call) => call.path === '/organization'))).toEqual([undefined])
  })

  it('the owner with an invalid stored unit goes back to the main unit', async () => {
    // Arrange
    localStorage.setItem(UNIT_KEY, '99')
    const { calls } = installBrandApi({ role: 'owner', homeUnitId: MAIN.id })
    const store = openPanel()

    // Act
    await store.ensureLoaded()

    // Assert
    expect(store.activeUnitId).toBe(MAIN.id)
    expect(store.units.map((unit) => unit.id)).toEqual([MAIN.id, BRANCH.id])
    expect(localStorage.getItem(UNIT_KEY)).toBe(String(MAIN.id))
    expect(unitsSent(calls)).toEqual(['99', undefined])
  })

  it('the owner starts on the main unit and keeps the chosen branch between page loads', async () => {
    // Arrange
    const { calls } = installBrandApi({ role: 'owner', homeUnitId: MAIN.id })
    const firstLoad = openPanel()
    await firstLoad.ensureLoaded()
    const initialUnitId = firstLoad.activeUnitId
    // The other reloads of the switch have no fake route here; only the unit matters.
    await firstLoad.selectUnit(BRANCH.id).catch(() => undefined)
    calls.length = 0

    // Act
    const secondLoad = openPanel()
    await secondLoad.ensureLoaded()

    // Assert
    expect(initialUnitId).toBe(MAIN.id)
    expect(secondLoad.activeUnitId).toBe(BRANCH.id)
    expect(secondLoad.units.map((unit) => unit.id)).toEqual([MAIN.id, BRANCH.id])
    expect(unitsSent(calls)).toEqual([String(BRANCH.id)])
  })
})
