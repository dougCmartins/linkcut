import { installFakeApi } from '@/utils/testFetch'
import { useAuthStore } from '@/Domain/Identity/auth.store'

export interface Keys {
  seePrices?: boolean
  seeOwnCommission?: boolean
  manageOwnBlocks?: boolean
}

/** Team API with the owner (user 7) and one barber (user 8) holding the given permissions, or the owner alone. */
export function installPanelTeam(keys: Keys = {}, isOwnerAlone = false) {
  const member = (id: number, userId: number, permissions: Keys) => ({
    id,
    tenant_id: 3,
    user_id: userId,
    name: `Staff ${id}`,
    avatar: null,
    active: true,
    pending_invite: false,
    permissions: {
      see_prices: Boolean(permissions.seePrices),
      see_own_commission: Boolean(permissions.seeOwnCommission),
      see_unit_agenda: false,
      manage_own_blocks: Boolean(permissions.manageOwnBlocks),
    },
  })
  return installFakeApi({ 'GET /team/staff': () => ({ status: 200, body: isOwnerAlone ? [member(1, 7, {})] : [member(1, 7, {}), member(2, 8, keys)] }) })
}

export function signInAs(role: 'owner' | 'barber'): void {
  const now = Date.now()
  useAuthStore().session = {
    accessToken: 'access',
    refreshToken: 'refresh',
    accessExpiresAt: now + 60_000,
    refreshExpiresAt: now + 120_000,
    user: { id: role === 'owner' ? 7 : 8, tenantId: 3, name: role, email: `${role}@linkcut.app`, phoneMasked: null, role, twoFactorChannel: null },
  }
}
