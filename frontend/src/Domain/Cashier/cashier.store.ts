import { defineStore } from 'pinia'
import { ref } from 'vue'
import {
  addCashMovement,
  closeCashier,
  fetchCurrentCashier,
  openCashier,
  removeCashMovement,
  type AddCashMovementInput,
  type CloseCashierInput,
} from './cashier.api'
import type { Cashier, CashSession, OpenCashierInput } from './cashier.model'
import { LoadStatus } from '@/types/loadStatus'

/** The cash register of the active unit. Read only by its screen, never on unit switch. */
export const useCashierStore = defineStore('cashier', () => {
  const today = ref<string | null>(null)
  const session = ref<CashSession | null>(null)
  /** The session just closed here, shown until the next load. */
  const closedSession = ref<CashSession | null>(null)
  const suggestedOpeningInCents = ref(0)
  const status = ref<LoadStatus>(LoadStatus.Idle)
  /** An answer asked before the latest `clear` belongs to another unit: it never changes this one. */
  let clears = 0
  let loads = 0

  function apply(cashier: Cashier): void {
    today.value = cashier.today
    session.value = cashier.session
    closedSession.value = null
    suggestedOpeningInCents.value = cashier.suggestedOpeningInCents
    status.value = LoadStatus.Ready
  }

  async function load(): Promise<void> {
    const askedClears = clears
    const askedLoad = ++loads
    status.value = LoadStatus.Loading
    const cashier = await fetchCurrentCashier().catch(() => null)
    if (askedClears !== clears || askedLoad !== loads) return
    if (cashier) apply(cashier)
    else status.value = LoadStatus.Failed
  }

  // The changes below throw the ApiError when the API refuses or cannot be reached.

  async function applyAnswer(request: Promise<Cashier>): Promise<void> {
    const asked = clears
    const cashier = await request
    if (asked === clears) apply(cashier)
  }

  const open = (input: OpenCashierInput) => applyAnswer(openCashier(input))
  const addMovement = (input: AddCashMovementInput) => applyAnswer(addCashMovement(input))
  const removeMovement = (id: number) => applyAnswer(removeCashMovement(id))

  async function close(input: CloseCashierInput): Promise<void> {
    const asked = clears
    const closed = await closeCashier(input)
    if (asked !== clears) return
    session.value = null
    closedSession.value = closed
  }

  /** Forgets everything (unit switch), requests in flight too. */
  function clear(): void {
    clears++
    today.value = null
    session.value = null
    closedSession.value = null
    suggestedOpeningInCents.value = 0
    status.value = LoadStatus.Idle
  }

  return {
    today,
    session,
    closedSession,
    suggestedOpeningInCents,
    status,
    load,
    open,
    addMovement,
    removeMovement,
    close,
    clear,
  }
})
