<script setup lang="ts">
import { computed, ref } from 'vue'
import AgendaEvent from './AgendaEvent.vue'
import { fromMinutes } from '@/utils/time'

/**
 * Day grid: one time axis and one column per person or resource. It is the only scroller, in both axes,
 * so the axis and the headers stay in place. Times are minutes since midnight; events arrive already
 * positioned, and their content comes from the `event` slot. Texts arrive as props.
 *
 * Keyboard: a single tab stop (roving tabindex). Up/Down walk the column, Left/Right change column at the
 * same time, Home/End go to the first and last time. A time taken by an event focuses the event.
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
  /** A block always has the `line` border. */
  variant: 'appointment' | 'block'
  /** Status text: color is never the only clue. */
  label: string
  /** A second mark besides the status ("Encaixe", for example). */
  tag?: string
  /** Token classes of its colors. */
  tone: string
  /** The whole description read by screen readers. */
  ariaLabel: string
  /** Whether it emits `event-select`. */
  interactive: boolean
}

/** What screen readers say about a slot, after the column and the time. */
export interface AgendaGridCellLabels {
  free: string
  /** A free slot of a column that does not emit `slot-select`. */
  freeLocked: string
  taken: string
  outOfHours: string
}

const props = withDefaults(
  defineProps<{
    columns: AgendaGridColumn[]
    /** Events by column id. */
    events: Record<number, AgendaGridEvent[]>
    startMinute: number
    endMinute: number
    cellLabels: AgendaGridCellLabels
    slotMinutes?: number
  }>(),
  { slotMinutes: 30 },
)

const emit = defineEmits<{
  'slot-select': [{ columnId: number; time: string }]
  'event-select': [{ eventId: number; kind: string }]
}>()

defineSlots<{ event(props: { event: AgendaGridEvent; column: AgendaGridColumn }): unknown }>()

/** Height of one slot; the same as the `h-11` of the cells (44 px, the smallest touch target). */
const SLOT_REM = 2.75
/** The same as the `w-14` of the axis and the `min-w-[140px]` of the columns. */
const AXIS_WIDTH = '3.5rem'
const COLUMN_MIN_PX = 140
/** Room the arrows leave under the focused item for the floating panel menu. */
const STOP_SCROLL_MARGIN = 'scroll-mb-[calc(var(--bottom-nav-offset,0px)+max(1rem,env(safe-area-inset-bottom)))]'

const slots = computed(() => {
  const count = Math.ceil((props.endMinute - props.startMinute) / props.slotMinutes)
  return Array.from({ length: count }, (_, index) => props.startMinute + index * props.slotMinutes)
})

const contentMinWidth = computed(() => `calc(${AXIS_WIDTH} + ${props.columns.length * COLUMN_MIN_PX}px)`)

const heightOf = (minutes: number) => `${(minutes / props.slotMinutes) * SLOT_REM}rem`

const crossesSlot = (from: number, start: number, end: number) => from < end && from + props.slotMinutes > start

const eventsOf = (columnId: number) => props.events[columnId] ?? []

/** The first event (in start order) that takes the time of the slot. */
const takenBy = (columnId: number, from: number) =>
  eventsOf(columnId)
    .filter((event) => event.occupies && crossesSlot(from, event.startMinute, event.endMinute))
    .sort((a, b) => a.startMinute - b.startMinute || a.lane - b.lane)[0]

/** Grey cells: closed column, out of the working hours or inside a disabled range. */
function isOff(column: AgendaGridColumn, from: number): boolean {
  const to = from + props.slotMinutes
  if (column.closed || column.openFrom === null || column.openTo === null) return true
  if (from < column.openFrom || to > column.openTo) return true
  return column.disabledRanges.some((range) => crossesSlot(from, range.from, range.to))
}

const isFree = (column: AgendaGridColumn, from: number) => !isOff(column, from) && !takenBy(column.id, from)

function cellLabel(column: AgendaGridColumn, from: number): string {
  const range = column.disabledRanges.find((item) => crossesSlot(from, item.from, item.to))
  const reason = column.closed
    ? column.closedLabel
    : takenBy(column.id, from)
      ? props.cellLabels.taken
      : isFree(column, from)
        ? column.selectable
          ? props.cellLabels.free
          : props.cellLabels.freeLocked
        : (range?.label ?? props.cellLabels.outOfHours)
  return `${column.title}, ${fromMinutes(from)}, ${reason.toLocaleLowerCase()}`
}

const canSelect = (column: AgendaGridColumn, from: number) => column.selectable && isFree(column, from)

function selectSlot(column: AgendaGridColumn, from: number): void {
  if (canSelect(column, from)) emit('slot-select', { columnId: column.id, time: fromMinutes(from) })
}

/** A place the focus can be: a slot, or the event that covers it. */
interface Stop {
  key: string
  columnId: number
  /** The slot kept when moving to another column. */
  time: number
  eventKey?: string
}

const eventKeyOf = (event: AgendaGridEvent) => `${event.kind}-${event.id}`
const cellKeyOf = (columnId: number, from: number) => `${columnId}-${from}`

const slotOf = (minute: number) =>
  props.startMinute + Math.floor((minute - props.startMinute) / props.slotMinutes) * props.slotMinutes

const cellStop = (columnId: number, time: number): Stop => ({ key: cellKeyOf(columnId, time), columnId, time })

function eventStop(columnId: number, event: AgendaGridEvent, time = slotOf(event.startMinute)): Stop {
  const eventKey = eventKeyOf(event)
  return { key: `${columnId}-${eventKey}`, columnId, time, eventKey }
}

function stopAt(columnId: number, time: number): Stop {
  const event = takenBy(columnId, time)
  return event ? eventStop(columnId, event, time) : cellStop(columnId, time)
}

/** Top to bottom: the slots not taken and the events; one that does not take its time comes after its slot. */
function stopsOf(columnId: number): Stop[] {
  const cells = slots.value
    .filter((from) => !takenBy(columnId, from))
    .map((from) => ({ order: [from, 0, 0, 0], stop: cellStop(columnId, from) }))
  const events = eventsOf(columnId).map((event) => ({
    order: [slotOf(event.startMinute), 1, event.startMinute, event.lane],
    stop: eventStop(columnId, event),
  }))
  return [...cells, ...events]
    .sort((a, b) => a.order.reduce((result, value, index) => result || value - b.order[index]!, 0))
    .map((item) => item.stop)
}

const root = ref<HTMLElement>()
const active = ref<Partial<Stop>>({})

/** The only tab stop. It falls back to the first column and time when a reload removes the active one. */
const current = computed<Stop | undefined>(() => {
  const column = props.columns.find((item) => item.id === active.value.columnId) ?? props.columns[0]
  const time = slots.value.find((from) => from === active.value.time) ?? slots.value[0]
  if (!column || time === undefined) return undefined
  const event = eventsOf(column.id).find((item) => eventKeyOf(item) === active.value.eventKey)
  return event ? eventStop(column.id, event, time) : stopAt(column.id, time)
})

const tabIndexOf = (key: string) => (current.value?.key === key ? 0 : -1)

/** Focus that did not come from the arrows (click, screen reader) moves the tab stop with it. */
function onFocus(stop: Stop): void {
  if (current.value?.key !== stop.key) active.value = stop
}

function targetOf(key: string, from: Stop): Stop | undefined {
  if (key === 'ArrowUp' || key === 'ArrowDown') {
    const stops = stopsOf(from.columnId)
    return stops[stops.findIndex((stop) => stop.key === from.key) + (key === 'ArrowUp' ? -1 : 1)]
  }
  if (key === 'ArrowLeft' || key === 'ArrowRight') {
    const index = props.columns.findIndex((column) => column.id === from.columnId)
    const column = props.columns[index + (key === 'ArrowLeft' ? -1 : 1)]
    return column && stopAt(column.id, from.time)
  }
  const time = key === 'Home' ? slots.value[0] : slots.value.at(-1)
  return time === undefined ? undefined : stopAt(from.columnId, time)
}

const MOVE_KEYS = ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'Home', 'End']

function onKeydown(event: KeyboardEvent): void {
  if (!MOVE_KEYS.includes(event.key) || event.altKey || event.ctrlKey || event.metaKey || !current.value) return
  event.preventDefault()
  const target = targetOf(event.key, current.value)
  if (!target) return
  active.value = target
  const element = root.value?.querySelector<HTMLElement>(`[data-stop="${target.key}"]`)
  element?.focus()
  // focus() leaves a partly visible item where it is, even mostly off the grid or under the panel menu.
  element?.scrollIntoView?.({ block: 'nearest', inline: 'nearest' })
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
  <!-- The scroll padding keeps the focused item out from under the sticky header and axis. -->
  <div
    ref="root"
    class="max-h-[70dvh] w-full min-w-0 scroll-pt-20 scroll-pl-14 overflow-auto overscroll-x-contain rounded-card bg-surface ring-1 ring-line"
  >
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
          <p v-if="column.closed" class="text-xs text-ink">{{ column.closedLabel }}</p>
        </div>
      </div>

      <div class="flex" @keydown="onKeydown">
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
            :class="[STOP_SCROLL_MARGIN, { 'bg-raised': isOff(column, slot) }]"
            :aria-label="cellLabel(column, slot)"
            :aria-disabled="!canSelect(column, slot)"
            :tabindex="tabIndexOf(cellKeyOf(column.id, slot))"
            :data-stop="cellKeyOf(column.id, slot)"
            @focus="onFocus(cellStop(column.id, slot))"
            @click="selectSlot(column, slot)"
          />

          <div
            v-for="range in column.disabledRanges"
            :key="range.from"
            class="pointer-events-none absolute inset-x-0 overflow-hidden px-2 py-1 text-xs text-ink"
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
            <AgendaEvent
              :variant="event.variant"
              :label="event.label"
              :tag="event.tag"
              :tone="event.tone"
              :description="event.ariaLabel"
              :interactive="event.interactive"
              :short="event.heightMinutes <= slotMinutes"
              :class="STOP_SCROLL_MARGIN"
              :tabindex="tabIndexOf(eventStop(column.id, event).key)"
              :data-stop="eventStop(column.id, event).key"
              @focus="onFocus(eventStop(column.id, event))"
              @select="emit('event-select', { eventId: event.id, kind: event.kind })"
            >
              <slot name="event" :event="event" :column="column" />
            </AgendaEvent>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
