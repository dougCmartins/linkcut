import { defineStore } from 'pinia'
import { ref, shallowRef } from 'vue'
import { fetchTabs, openWalkInTab } from './tab.api'
import { TabStatus, type Tab } from './tab.model'
import { LoadStatus } from '@/types/loadStatus'

/** Tabs of the active unit. Every load starts empty, so nothing of another unit or session stays on screen. */
export const useTabStore = defineStore('tab', () => {
  const openTabs = shallowRef<Tab[]>([])
  const closedTodayTabs = shallowRef<Tab[]>([])
  const status = ref<LoadStatus>(LoadStatus.Idle)
  /** The answer of an older load is dropped (e.g. the unit changed meanwhile). */
  let loads = 0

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
    openTabs.value = []
    closedTodayTabs.value = []
    status.value = LoadStatus.Idle
  }

  /** Throws the ApiError when the API refuses or cannot be reached. */
  function createWalkIn(): Promise<Tab> {
    return openWalkInTab()
  }

  return { openTabs, closedTodayTabs, status, load, createWalkIn, clear }
})
