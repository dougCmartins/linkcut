<script setup lang="ts">
import { computed } from 'vue'
import { fromMinutes } from '@/utils/time'

/**
 * Day grid: one time axis and one column per person or resource. It is the only scroller, in both axes,
 * so the axis and the headers stay in place. Times are minutes since midnight; events arrive already
 * positioned, and their content comes from the `event` slot. Texts arrive as props.
 */
export interface AgendaGridColumn {
  id: number
  title: string
  closed: boolean
  /** Shown under the title of a closed column. */
  closedLabel: string
  /** Working hours; outside of them the column is grey and takes no touch. */
  openFrom: number | null
  openTo: number | null
  /** Grey labelled ranges inside the working hours (a break, for example). */
  disabledRanges: { from: number; to: number; label: string }[]
  /** Whether free slots of this column emit `slot-select`. */
  selectable: boolean
}

export interface AgendaGridEvent {
  id: number
  /** Events of different kinds may share an id. */
  kind: string
  startMinute: number
  endMinute: number
  /** Drawn position: minutes from the top of the grid and height. */
  offsetMinutes: number
  heightMinutes: number
  /** Starts at `lane` of `lanes` equal parts and is `span` parts wide. */
  lane: number
  lanes: number
  span: number
  /** Whether its time is taken: a slot crossed by an occupying event is not free. */
  occupies: boolean
}

const props = withDefaults(
  defineProps<{
    columns: AgendaGridColumn[]
    /** Events by column id. */
    events: Record<number, AgendaGridEvent[]>
    startMinute: number
    endMinute: number
    slotMinutes?: number
  }>(),
  { slotMinutes: 30 },
)

const emit = defineEmits<{ 'slot-select': [{ columnId: number; time: string }] }>()

defineSlots<{ event(props: { event: AgendaGridEvent; column: AgendaGridColumn }): unknown }>()

/** Height of one slot; the same as the `h-11` of the cells (44 px, the smallest touch target). */
const SLOT_REM = 2.75
/** The same as the `w-14` of the axis and the `min-w-[140px]` of the columns. */
const AXIS_WIDTH = '3.5rem'
const COLUMN_MIN_PX = 140

const slots = computed(() => {
  const count = Math.ceil((props.endMinute - props.startMinute) / props.slotMinutes)
  return Array.from({ length: count }, (_, index) => props.startMinute + index * props.slotMinutes)
})

const contentMinWidth = computed(() => `calc(${AXIS_WIDTH} + ${props.columns.length * COLUMN_MIN_PX}px)`)

const heightOf = (minutes: number) => `${(minutes / props.slotMinutes) * SLOT_REM}rem`

function isFree(column: AgendaGridColumn, from: number): boolean {
  const to = from + props.slotMinutes
  const crosses = (start: number, end: number) => from < end && to > start
  if (column.closed || column.openFrom === null || column.openTo === null) return false
  if (from < column.openFrom || to > column.openTo) return false
  if (column.disabledRanges.some((range) => crosses(range.from, range.to))) return false
  return !(props.events[column.id] ?? []).some((event) => event.occupies && crosses(event.startMinute, event.endMinute))
}

/** Grey cells: closed column, out of the working hours or inside a disabled range. */
function isOff(column: AgendaGridColumn, from: number): boolean {
  const to = from + props.slotMinutes
  if (column.closed || column.openFrom === null || column.openTo === null) return true
  if (from < column.openFrom || to > column.openTo) return true
  return column.disabledRanges.some((range) => from < range.to && to > range.from)
}

const canSelect = (column: AgendaGridColumn, from: number) => column.selectable && isFree(column, from)

function selectSlot(column: AgendaGridColumn, from: number): void {
  if (canSelect(column, from)) emit('slot-select', { columnId: column.id, time: fromMinutes(from) })
}

function placeOf(event: AgendaGridEvent) {
  return {
    top: heightOf(event.offsetMinutes),
    height: heightOf(event.heightMinutes),
    left: `${(event.lane / event.lanes) * 100}%`,
    width: `${(event.span / event.lanes) * 100}%`,
  }
}
</script>

<template>
  <div class="max-h-[70dvh] w-full min-w-0 overflow-auto overscroll-x-contain rounded-card bg-surface ring-1 ring-line">
    <div class="min-w-full" :style="{ minWidth: contentMinWidth }">
      <div class="sticky top-0 z-20 flex border-b border-line bg-surface" data-testid="agenda-header">
        <div class="sticky left-0 z-10 w-14 shrink-0 bg-surface" aria-hidden="true" />
        <div
          v-for="column in columns"
          :key="column.id"
          class="min-w-[140px] flex-1 basis-0 border-l border-line px-2 py-2 text-center"
          :class="{ 'bg-raised': column.closed }"
          data-testid="agenda-column-header"
        >
          <p class="truncate font-display text-sm font-extrabold text-ink">{{ column.title }}</p>
          <p v-if="column.closed" class="text-xs text-muted">{{ column.closedLabel }}</p>
        </div>
      </div>

      <div class="flex">
        <div class="sticky left-0 z-10 w-14 shrink-0 bg-surface" data-testid="agenda-axis">
          <div v-for="slot in slots" :key="slot" class="h-11 px-1 text-right text-xs text-muted">
            {{ fromMinutes(slot) }}
          </div>
        </div>

        <div
          v-for="column in columns"
          :key="column.id"
          class="relative isolate min-w-[140px] flex-1 basis-0 border-l border-line"
          :class="{ 'bg-raised': column.closed }"
          data-testid="agenda-column"
        >
          <button
            v-for="slot in slots"
            :key="slot"
            type="button"
            class="block h-11 w-full border-b border-line focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-accent"
            :class="{ 'bg-raised': isOff(column, slot) }"
            :aria-label="`${column.title}, ${fromMinutes(slot)}`"
            :aria-disabled="!canSelect(column, slot)"
            @click="selectSlot(column, slot)"
          />

          <div
            v-for="range in column.disabledRanges"
            :key="range.from"
            class="pointer-events-none absolute inset-x-0 overflow-hidden px-2 py-1 text-xs text-muted"
            :style="{ top: heightOf(range.from - startMinute), height: heightOf(range.to - range.from) }"
          >
            {{ range.label }}
          </div>

          <div
            v-for="event in events[column.id] ?? []"
            :key="`${event.kind}-${event.id}`"
            class="absolute overflow-hidden"
            :style="placeOf(event)"
            data-testid="agenda-event"
          >
            <slot name="event" :event="event" :column="column" />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
