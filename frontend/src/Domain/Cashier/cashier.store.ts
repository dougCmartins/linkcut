import { defineStore } from 'pinia'
import { ref } from 'vue'
import { fetchCurrentCashier, openCashier } from './cashier.api'
import type { Cashier, CashSession, OpenCashierInput } from './cashier.model'
import { LoadStatus } from '@/types/loadStatus'

/** The cash register of the active unit. Read only by its screen, never on unit switch. */
export const useCashierStore = defineStore('cashier', () => {
  const today = ref<string | null>(null)
  const session = ref<CashSession | null>(null)
  const suggestedOpeningInCents = ref(0)
  const status = ref<LoadStatus>(LoadStatus.Idle)
  /** An answer asked before the latest `clear` belongs to another unit: it never changes this one. */
  let clears = 0
  let loads = 0

  function apply(cashier: Cashier): void {
    today.value = cashier.today
    session.value = cashier.session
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

  /** Throws the ApiError when the API refuses or cannot be reached. */
  async function open(input: OpenCashierInput): Promise<void> {
    const asked = clears
    const cashier = await openCashier(input)
    if (asked === clears) apply(cashier)
  }

  /** Forgets everything (unit switch), requests in flight too. */
  function clear(): void {
    clears++
    today.value = null
    session.value = null
    suggestedOpeningInCents.value = 0
    status.value = LoadStatus.Idle
  }

  return { today, session, suggestedOpeningInCents, status, load, open, clear }
})
