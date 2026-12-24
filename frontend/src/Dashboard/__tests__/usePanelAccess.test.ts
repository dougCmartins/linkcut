import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { usePanelAccess } from '../usePanelAccess'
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
