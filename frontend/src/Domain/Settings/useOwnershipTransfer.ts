import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useApiErrors } from '@/composables/useApiErrors'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import {
  acceptOwnershipTransfer,
  cancelOwnershipTransfer,
  declineOwnershipTransfer,
  fetchOwnershipState,
  requestOwnershipTransfer,
  type OwnershipState,
} from './ownership.api'

export type OwnershipFeedback = { kind: 'success' | 'error'; message: string }

/** State and actions of the "Dono da conta" card. One request at a time; errors become translated feedback. */
export function useOwnershipTransfer() {
  const { t } = useI18n()
  const auth = useAuthStore()
  const apiErrors = useApiErrors()

  const state = ref<OwnershipState | null>(null)
  const isLoading = ref(true)
  const loadFailed = ref(false)
  const isBusy = ref(false)
  const feedback = ref<OwnershipFeedback | null>(null)
  /** A wrong password comes as a 422 on the `password` field; it shows under the field, not as feedback. */
  const passwordError = ref<string | null>(null)

  const isOwner = computed(() => auth.user?.role === 'owner')

  async function load(): Promise<void> {
    isLoading.value = true
    loadFailed.value = false
    try {
      state.value = await fetchOwnershipState()
    } catch {
      loadFailed.value = true
    } finally {
      isLoading.value = false
    }
  }

  /** Runs one action, then reloads the state. A failure keeps the form and shows the translated error. */
  async function run(action: () => Promise<void>, successMessage: () => string, refreshProfile = false): Promise<boolean> {
    if (isBusy.value) return false
    isBusy.value = true
    feedback.value = null
    passwordError.value = null
    try {
      await action()
      if (refreshProfile) await auth.refreshProfile()
      await load()
      // A failed reload shows the load error alone: success next to it would contradict the screen.
      if (!loadFailed.value) feedback.value = { kind: 'success', message: successMessage() }
      return true
    } catch (caught) {
      if (apiErrors.hasFieldError(caught, 'password')) {
        passwordError.value = t('account.ownership.wrongPassword')
        return false
      }
      feedback.value = { kind: 'error', message: t(`errors.api.${apiErrors.messageKey(caught)}`) }
      return false
    } finally {
      isBusy.value = false
    }
  }

  const request = (toUserId: number, password: string) =>
    run(
      () => requestOwnershipTransfer({ toUserId, password }),
      () => t('account.ownership.requested', { name: state.value?.pending?.to.name ?? '' }),
    )
  const cancel = () => run(cancelOwnershipTransfer, () => t('account.ownership.canceled'))
  const accept = (password: string) => run(() => acceptOwnershipTransfer(password), () => t('account.ownership.accepted'), true)
  const decline = () => run(declineOwnershipTransfer, () => t('account.ownership.declined'))

  return { state, isLoading, loadFailed, isBusy, feedback, passwordError, isOwner, load, request, cancel, accept, decline }
}
