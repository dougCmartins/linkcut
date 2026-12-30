import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { defineComponent, h } from 'vue'
import { usePanelAccess, usePanelMoreItems } from '../usePanelAccess'
import { routes } from '@/router'
import { renderWithPlugins } from '@/utils/testRender'
import { useTeamStore } from '@/Domain/Team/team.store'
import { installPanelTeam, signInAs, type Keys } from './panelFixtures'

async function accessOf(role: 'owner' | 'barber', keys: Keys = {}) {
  installPanelTeam(keys)
  signInAs(role)
  await useTeamStore().ensureLoaded()
  const access = usePanelAccess()
  return {
    isOwner: access.isOwner.value,
    prices: access.canSeePrices.value,
    commission: access.canSeeCommission.value,
    blocks: access.canManageOwnBlocks.value,
  }
}

describe('usePanelAccess', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('gives the owner prices and commission, but not the barber-only blocks', async () => {
    // Arrange / Act
    const access = await accessOf('owner')

    // Assert
    expect(access).toEqual({ isOwner: true, prices: true, commission: true, blocks: false })
  })

  it('shows the cashier entry only to the owner', () => {
    // Arrange
    installPanelTeam({ seePrices: true, seeOwnCommission: true, manageOwnBlocks: true })
    const namesFor = (role: 'owner' | 'barber') => {
      let names: string[] = []
      const Probe = defineComponent(() => {
        const items = usePanelMoreItems()
        return () => {
          names = items.value.map((item) => item.name)
          return h('div')
        }
      })
      renderWithPlugins(Probe, {}, () => signInAs(role))
      return names
    }

    // Act
    const owner = namesFor('owner')
    const barber = namesFor('barber')
    const cashierRoutes = routes.filter((route) => route.path.startsWith('/painel/caixa'))

    // Assert
    expect(owner).toContain('cashier')
    expect(barber).not.toContain('cashier')
    expect(cashierRoutes.length).toBeGreaterThan(0)
    expect(cashierRoutes.every((route) => route.meta?.requiresOwner)).toBe(true)
  })

  it('shows the tabs entry only to the owner', () => {
    // Arrange
    installPanelTeam({ seePrices: true, seeOwnCommission: true, manageOwnBlocks: true })
    const namesFor = (role: 'owner' | 'barber') => {
      let names: string[] = []
      const Probe = defineComponent(() => {
        const items = usePanelMoreItems()
        return () => {
          names = items.value.map((item) => item.name)
          return h('div')
        }
      })
      renderWithPlugins(Probe, {}, () => signInAs(role))
      return names
    }

    // Act
    const owner = namesFor('owner')
    const barber = namesFor('barber')
    const route = (name: string) => routes.find((item) => item.name === name)

    // Assert
    expect(owner).toContain('tabs')
    expect(barber).not.toContain('tabs')
    expect(route('tabs')?.meta?.requiresOwner).toBe(true)
    expect(route('tab')?.meta).toEqual({ requiresAuth: true })
  })

  it('gives a barber without keys nothing', async () => {
    // Arrange / Act
    const access = await accessOf('barber')

    // Assert
    expect(access).toEqual({ isOwner: false, prices: false, commission: false, blocks: false })
  })

  it.each([
    [{ seePrices: true }, { prices: true, commission: false, blocks: false }],
    [{ seeOwnCommission: true }, { prices: false, commission: true, blocks: false }],
    [{ manageOwnBlocks: true }, { prices: false, commission: false, blocks: true }],
  ])('gives a barber only what the key %o allows', async (keys, expected) => {
    // Arrange / Act
    const access = await accessOf('barber', keys)

    // Assert
    expect(access).toEqual({ isOwner: false, ...expected })
  })
})
