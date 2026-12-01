<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, useId, watch } from 'vue'

/**
 * A labelled select: a button plus its own list, styled like TextField and following the button shape.
 * Focus stays on the button (aria-activedescendant); the list opens up or down depending on the room left.
 */
const props = withDefaults(
  defineProps<{ label: string; options: { value: string; label: string }[]; placeholder?: string; error?: string }>(),
  { placeholder: undefined, error: undefined },
)

const MAX_LIST_HEIGHT_PX = 256
const OPTION_HEIGHT_PX = 44
const LIST_PADDING_PX = 8
const VIEWPORT_MARGIN_PX = 8
const SEARCH_RESET_MS = 500

const model = defineModel<string>({ required: true })
const id = useId()
const listId = `${id}-list`
const messageId = computed(() => (props.error ? `${id}-message` : undefined))

const root = ref<HTMLElement | null>(null)
const button = ref<HTMLButtonElement | null>(null)
const isOpen = ref(false)
const activeIndex = ref(-1)
const opensUp = ref(false)
const maxHeight = ref(MAX_LIST_HEIGHT_PX)

let searchBuffer = ''
let searchTimer: ReturnType<typeof setTimeout> | undefined

const selectedIndex = computed(() => props.options.findIndex((option) => option.value === model.value))
const selectedLabel = computed(() => props.options[selectedIndex.value]?.label ?? '')
const activeId = computed(() => (isOpen.value && activeIndex.value >= 0 ? optionId(activeIndex.value) : undefined))

function optionId(index: number): string {
  return `${id}-option-${index}`
}

function normalize(text: string): string {
  return text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase()
}

/** Measures the room around the button: below by default, above when it does not fit and there is more room. */
function place(): void {
  const rect = button.value?.getBoundingClientRect()
  if (!rect) return
  const spaceBelow = window.innerHeight - rect.bottom - VIEWPORT_MARGIN_PX
  const spaceAbove = rect.top - VIEWPORT_MARGIN_PX
  const wanted = Math.min(MAX_LIST_HEIGHT_PX, props.options.length * OPTION_HEIGHT_PX + LIST_PADDING_PX)
  opensUp.value = spaceBelow < wanted && spaceAbove > spaceBelow
  maxHeight.value = Math.max(0, Math.min(MAX_LIST_HEIGHT_PX, opensUp.value ? spaceAbove : spaceBelow))
}

function open(): void {
  if (isOpen.value) return
  // Safari does not focus a button on click.
  button.value?.focus()
  place()
  activeIndex.value = selectedIndex.value >= 0 ? selectedIndex.value : props.options.length > 0 ? 0 : -1
  isOpen.value = true
}

function close(): void {
  isOpen.value = false
  resetSearch()
}

function select(index: number): void {
  const option = props.options[index]
  if (option && option.value !== model.value) model.value = option.value
  close()
}

function move(index: number): void {
  if (props.options.length === 0) return
  activeIndex.value = Math.min(Math.max(index, 0), props.options.length - 1)
}

function resetSearch(): void {
  clearTimeout(searchTimer)
  searchBuffer = ''
}

function search(character: string): void {
  clearTimeout(searchTimer)
  searchBuffer += normalize(character)
  searchTimer = setTimeout(resetSearch, SEARCH_RESET_MS)
  const found = props.options.findIndex((option) => normalize(option.label).startsWith(searchBuffer))
  open()
  if (found >= 0) move(found)
}

function onKeydown(event: KeyboardEvent): void {
  const { key } = event
  if (event.ctrlKey || event.metaKey || event.altKey) return

  const isSearching = searchBuffer !== ''
  if (key.length === 1 && (key !== ' ' || isSearching)) {
    event.preventDefault()
    search(key)
    return
  }

  switch (key) {
    case 'ArrowDown':
    case 'ArrowUp':
      event.preventDefault()
      if (!isOpen.value) open()
      else move(activeIndex.value + (key === 'ArrowDown' ? 1 : -1))
      break
    case 'Home':
    case 'End':
      if (!isOpen.value) break
      event.preventDefault()
      move(key === 'Home' ? 0 : props.options.length - 1)
      break
    case 'Enter':
    case ' ':
      // Also keeps Enter from submitting the form.
      event.preventDefault()
      if (!isOpen.value) open()
      else select(activeIndex.value)
      break
    case 'Escape':
      if (!isOpen.value) break
      event.preventDefault()
      event.stopPropagation()
      close()
      break
    case 'Tab':
      close()
      break
  }
}

function onPointerdownOutside(event: Event): void {
  if (!root.value?.contains(event.target as Node)) close()
}

watch(isOpen, (value) => {
  if (value) document.addEventListener('pointerdown', onPointerdownOutside)
  else document.removeEventListener('pointerdown', onPointerdownOutside)
})

watch([activeIndex, isOpen], async () => {
  await nextTick()
  if (activeId.value) document.getElementById(activeId.value)?.scrollIntoView?.({ block: 'nearest' })
})

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', onPointerdownOutside)
  clearTimeout(searchTimer)
})
</script>

<template>
  <div>
    <label :for="id" class="block pl-2 text-xs font-semibold text-muted">{{ label }}</label>
    <div ref="root" class="relative mt-1.5">
      <button
        :id="id"
        ref="button"
        type="button"
        role="combobox"
        aria-haspopup="listbox"
        :aria-expanded="isOpen"
        :aria-controls="listId"
        :aria-activedescendant="activeId"
        :aria-invalid="Boolean(error)"
        :aria-describedby="messageId"
        class="flex h-11 w-full min-w-0 items-center gap-2 rounded-button bg-surface px-5 text-left text-base ring-1 shadow-soft [--control-height:2.75rem] focus:ring-2 focus:ring-accent focus:outline-none"
        :class="[error ? 'ring-danger' : 'ring-line', selectedLabel ? 'text-ink' : 'text-muted']"
        @click="isOpen ? close() : open()"
        @keydown="onKeydown"
        @keyup.space.prevent
        @blur="close"
      >
        <span class="min-w-0 flex-1 truncate">{{ selectedLabel || placeholder }}</span>
        <svg
          class="size-4 shrink-0 text-ink transition-transform motion-reduce:transition-none"
          :class="{ 'rotate-180': isOpen }"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="1.5"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <path d="m6 9 6 6 6-6" />
        </svg>
      </button>
      <ul
        v-show="isOpen"
        :id="listId"
        role="listbox"
        :aria-label="label"
        :style="{ maxHeight: `${maxHeight}px` }"
        @mousedown.prevent
        class="absolute z-[35] w-full overflow-y-auto overscroll-contain rounded-button bg-surface p-1 ring-1 ring-line shadow-float [--control-height:2.75rem]"
        :class="opensUp ? 'bottom-full mb-1.5' : 'top-full mt-1.5'"
      >
        <li
          v-for="(option, index) in options"
          :id="optionId(index)"
          :key="option.value"
          role="option"
          :aria-selected="index === selectedIndex"
          class="flex min-h-11 cursor-pointer items-center gap-2 rounded-button px-4 py-2 text-base text-ink [--control-height:2.25rem]"
          :class="[index === activeIndex ? 'bg-raised' : '', index === selectedIndex ? 'font-semibold' : '']"
          @mousemove="activeIndex = index"
          @click="select(index)"
        >
          <span class="min-w-0 flex-1 break-words">{{ option.label }}</span>
          <svg
            v-if="index === selectedIndex"
            class="size-4 shrink-0 text-accent"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <path d="m5 12 5 5L20 7" />
          </svg>
        </li>
      </ul>
    </div>
    <p v-if="messageId" :id="messageId" class="mt-1.5 pl-2 text-xs text-danger">{{ error }}</p>
  </div>
</template>
