import { defineStore } from 'pinia'
import { ref } from 'vue'
import { fetchGrid } from './agendaGrid.api'
import type { AgendaGrid } from './agendaGrid.model'
import { addDays } from '@/utils/date'

/**
 * The agenda grid on screen. The day shown is always `grid.date`, as answered by the API.
 * On an API error the store keeps `error` and the last loaded grid.
 */
export const useAgendaGridStore = defineStore('agendaGrid', () => {
  const grid = ref<AgendaGrid | null>(null)
  const error = ref<unknown>(null)
  const isLoading = ref(false)
  /** What `retry` asks again: the last day asked, or the day of its answer (null = today). */
  let requestedDate: string | null = null
  /** Only the answer of the latest load counts. */
  let latestLoad = 0

  async function load(date: string | null): Promise<void> {
    const current = ++latestLoad
    requestedDate = date
    isLoading.value = true
    error.value = null
    try {
      const loaded = await fetchGrid(date)
      if (current !== latestLoad) return
      grid.value = loaded
      requestedDate = loaded.date
    } catch (caught) {
      if (current === latestLoad) error.value = caught
    } finally {
      if (current === latestLoad) isLoading.value = false
    }
  }

  async function loadFromShownDay(days: number): Promise<void> {
    if (grid.value) await load(addDays(grid.value.date, days))
  }

  /** Forgets everything (logout, unit switch). A load still in flight is discarded. */
  function clear(): void {
    latestLoad++
    requestedDate = null
    grid.value = null
    error.value = null
    isLoading.value = false
  }

  return {
    grid,
    error,
    isLoading,
    load,
    showToday: () => load(null),
    showPrevious: () => loadFromShownDay(-1),
    showNext: () => loadFromShownDay(1),
    /** Loads the day on screen again; with no grid yet, the day asked. */
    reload: () => load(grid.value?.date ?? requestedDate),
    /** After an error: asks the day that failed, which may not be the one on screen. */
    retry: () => load(requestedDate),
    clear,
  }
})
