import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import { useTeamStore } from '@/Domain/Team/team.store'

/** What the signed-in person may see in the panel. Single source for the screens and the menu. */
export function usePanelAccess() {
  const authStore = useAuthStore()
  const teamStore = useTeamStore()

  const isOwner = computed(() => authStore.user?.role === 'owner')
  const myStaff = computed(() => teamStore.members.find((m) => m.userId === authStore.user?.id) ?? null)
  const canSeeCommission = computed(() => isOwner.value || Boolean(myStaff.value?.permissions.seeOwnCommission))
  const canSeePrices = computed(() => isOwner.value || Boolean(myStaff.value?.permissions.seePrices))
  /** The barber with the key "manage own blocks" gets "Minha agenda" (the owner uses the team screen). */
  const canManageOwnBlocks = computed(() => !isOwner.value && Boolean(myStaff.value?.permissions.manageOwnBlocks))

  return { isOwner, myStaff, canSeeCommission, canSeePrices, canManageOwnBlocks }
}

export type PanelMoreItemName = 'team' | 'commission' | 'history' | 'expenses' | 'cashier' | 'tabs' | 'my-agenda'

/** Entries of the "Mais" sheet this person may open. The menu hides "Mais" when the list is empty. */
export function usePanelMoreItems() {
  const { t } = useI18n()
  const teamStore = useTeamStore()
  const { isOwner, canSeeCommission, canSeePrices, canManageOwnBlocks } = usePanelAccess()

  return computed(() => {
    const all: { name: PanelMoreItemName; label: string; isVisible: boolean }[] = [
      { name: 'team', label: teamStore.showTeamNav ? t('team.openTeam') : t('team.addFromDashboard'), isVisible: isOwner.value },
      { name: 'commission', label: t('commission.title'), isVisible: canSeeCommission.value },
      { name: 'history', label: t('history.title'), isVisible: canSeePrices.value },
      { name: 'expenses', label: t('expenses.title'), isVisible: isOwner.value },
      { name: 'cashier', label: t('cashier.title'), isVisible: isOwner.value },
      { name: 'tabs', label: t('sales.title'), isVisible: isOwner.value },
      { name: 'my-agenda', label: t('team.myAgenda.open'), isVisible: canManageOwnBlocks.value },
    ]
    return all.filter((item) => item.isVisible)
  })
}
