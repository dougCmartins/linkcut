import { defineStore } from 'pinia'
import { ref, shallowRef } from 'vue'
import {
  addProductItem,
  addTabPayment,
  addTipItem,
  applyTabDiscount,
  changeTabItem,
  closeTab,
  discardTab,
  fetchTab,
  fetchTabs,
  openWalkInTab,
  removeTabItem,
  reopenTab,
  type NewTabPayment,
  type TabDiscount,
  type TabItemChange,
} from './tab.api'
import { TabStatus, type Tab } from './tab.model'
import { LoadStatus } from '@/types/loadStatus'

/** Tabs of the active unit. Every load starts empty, so nothing of another unit or session stays on screen. */
export const useTabStore = defineStore('tab', () => {
  const openTabs = shallowRef<Tab[]>([])
  const closedTodayTabs = shallowRef<Tab[]>([])
  const status = ref<LoadStatus>(LoadStatus.Idle)
  /** The answer of an older load is dropped (e.g. the unit changed meanwhile). */
  let loads = 0
  /** The tab on screen. */
  const current = shallowRef<Tab | null>(null)
  /** An answer asked before the screen changed tab (or the store was cleared) is dropped. */
  let views = 0

  async function keep(request: Promise<Tab>, asked: number): Promise<void> {
    const tab = await request
    if (asked === views) current.value = tab
  }

  /** Every action throws the ApiError when the API refuses or cannot be reached. */
  function loadTab(tabId: number): Promise<void> {
    current.value = null
    return keep(fetchTab(tabId), ++views)
  }

  const addProduct = (tabId: number, productId: number) => keep(addProductItem(tabId, productId), views)
  const addTip = (tabId: number, amountInCents: number) => keep(addTipItem(tabId, amountInCents), views)
  const changeItem = (tabId: number, itemId: number, change: TabItemChange) => keep(changeTabItem(tabId, itemId, change), views)
  const applyDiscount = (tabId: number, discount: TabDiscount) => keep(applyTabDiscount(tabId, discount), views)
  const removeItem = (tabId: number, itemId: number) => keep(removeTabItem(tabId, itemId), views)
  const addPayment = (tabId: number, payment: NewTabPayment) => keep(addTabPayment(tabId, payment), views)
  const close = (tabId: number) => keep(closeTab(tabId), views)
  const reopen = (tabId: number) => keep(reopenTab(tabId), views)
  async function discard(tabId: number): Promise<void> {
    await discardTab(tabId)
    if (current.value?.id === tabId) current.value = null
  }

  async function load(): Promise<void> {
    const asked = ++loads
    openTabs.value = []
    closedTodayTabs.value = []
    status.value = LoadStatus.Loading
    try {
      const [open, closed] = await Promise.all([fetchTabs(TabStatus.Open), fetchTabs(TabStatus.Closed)])
      if (asked !== loads) return
      openTabs.value = open
      closedTodayTabs.value = closed
      status.value = LoadStatus.Ready
    } catch {
      if (asked === loads) status.value = LoadStatus.Failed
    }
  }

  /** Forgets everything (unit switch, logout), requests in flight too. */
  function clear(): void {
    loads++
    views++
    current.value = null
    openTabs.value = []
    closedTodayTabs.value = []
    status.value = LoadStatus.Idle
  }

  /** Throws the ApiError when the API refuses or cannot be reached. */
  function createWalkIn(): Promise<Tab> {
    return openWalkInTab()
  }

  return {
    openTabs,
    closedTodayTabs,
    status,
    load,
    createWalkIn,
    current,
    loadTab,
    addProduct,
    addTip,
    changeItem,
    applyDiscount,
    removeItem,
    addPayment,
    close,
    reopen,
    discard,
    clear,
  }
})
