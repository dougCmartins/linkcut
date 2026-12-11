<script lang="ts">
/** Monday first, Sunday last (display order); values follow Date#getDay (0 = Sunday … 6 = Saturday). */
export const WEEK_ORDER = [1, 2, 3, 4, 5, 6, 0]
</script>

<script setup lang="ts">
import { formatWeekdayLong } from '@/utils/date'

defineProps<{ label: string }>()
/** Marked weekdays, always emitted sorted ascending (0 to 6). */
const selected = defineModel<number[]>({ required: true })

function toggle(weekday: number): void {
  const next = selected.value.includes(weekday) ? selected.value.filter((day) => day !== weekday) : [...selected.value, weekday]
  selected.value = next.sort((a, b) => a - b)
}
</script>

<template>
  <div class="flex flex-wrap gap-2" role="group" :aria-label="label">
    <button
      v-for="weekday in WEEK_ORDER"
      :key="weekday"
      type="button"
      role="checkbox"
      :aria-checked="selected.includes(weekday)"
      class="min-h-11 rounded-button px-3 text-xs font-bold ring-1 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
      :class="selected.includes(weekday) ? 'bg-accent text-on-accent ring-accent' : 'bg-surface text-ink ring-line'"
      @click="toggle(weekday)"
    >
      {{ formatWeekdayLong(weekday) }}
    </button>
  </div>
</template>
