import { afterEach, describe, expect, it, vi } from 'vitest'
import { waitFor } from '@testing-library/vue'
import App from '@/App.vue'
import { useAgendaGridStore } from '../agendaGrid.store'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import { useOrganizationStore } from '@/Domain/Tenant/organization.store'
import { renderWithPlugins } from '@/utils/testRender'
import { installFakeApi } from '@/utils/testFetch'

const grid = { date: '2026-12-21', columns: [] }

describe('agendaGrid store across sessions and units', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
    localStorage.clear()
  })

  it('is cleared when the user leaves', async () => {
    // Arrange
    installFakeApi({})
    renderWithPlugins(App, {}, () => {
      useAuthStore().startSession({
        accessToken: 'a',
        refreshToken: 'r',
        accessExpiresAt: Date.now() + 60_000,
        refreshExpiresAt: Date.now() + 120_000,
        user: {
          id: 7,
          tenantId: 10,
          name: 'Rafa',
          email: 'rafa@example.com',
          phoneMasked: null,
          role: 'owner',
          twoFactorChannel: null,
          availableChannels: [],
        },
      })
    })
    const store = useAgendaGridStore()
    store.grid = grid

    // Act
    useAuthStore().forget()

    // Assert
    await waitFor(() => expect(store.grid).toBeNull())
  })

  it('is cleared when the unit changes', async () => {
    // Arrange
    installFakeApi({ 'GET /schedule/grid': () => ({ status: 200, body: grid }) })
    renderWithPlugins({ template: '<div />' })
    const organization = useOrganizationStore()
    organization.organization = {
      id: 1,
      type: 'multi_unit',
      name: 'Marca',
      slug: 'marca',
      units: [
        { id: 10, name: 'Matriz', slug: 'marca', isMain: true },
        { id: 11, name: 'Centro', slug: 'marca-centro', isMain: false },
      ],
    }
    organization.activeUnitId = 10
    const store = useAgendaGridStore()
    await store.showToday()

    // Act
    const switching = organization.selectUnit(11)
    const gridRightAfterSwitch = store.grid
    // The other reloads of the switch have no fake route here; only the grid matters.
    await switching.catch(() => undefined)

    // Assert
    expect(gridRightAfterSwitch).toBeNull()
    expect(store.grid).toBeNull()
  })
})
