<script setup lang="ts">
import { computed } from 'vue'

/**
 * INTERNAL to AgendaGrid: not a public design system component, do not use it elsewhere.
 * One block of the grid. It is generic: the colors (`tone`, token classes) and the texts arrive ready.
 * A short block shows an abbreviation and keeps the whole label for screen readers.
 */
const props = defineProps<{
  variant: 'appointment' | 'block'
  label: string
  /** Second mark, on its own line so a narrow event still shows it. */
  tag?: string
  tone: string
  description: string
  interactive: boolean
  short: boolean
}>()

const emit = defineEmits<{ select: [] }>()

const SHORT_LENGTH = 4

const shortLabel = computed(() =>
  props.label.length > SHORT_LENGTH ? `${props.label.slice(0, SHORT_LENGTH)}.` : props.label,
)

function select(): void {
  if (props.interactive) emit('select')
}
</script>

<template>
  <button
    type="button"
    class="size-full overflow-hidden rounded-lg px-1 text-left text-xs focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-accent"
    :class="[
      tone,
      variant === 'block' ? 'border border-line' : '',
      short && !tag ? 'flex items-center gap-1 whitespace-nowrap' : 'flex flex-col',
      short && tag ? 'justify-center whitespace-nowrap' : '',
      interactive ? 'cursor-pointer hover:brightness-110' : 'cursor-default',
    ]"
    :aria-label="description"
    :aria-disabled="!interactive"
    @click="select"
  >
    <!-- A short event with a tag has two lines: the tag, then the status and the content. -->
    <template v-if="short">
      <span v-if="tag" class="max-w-full truncate font-bold">{{ tag }}</span>
      <span :class="tag ? 'flex max-w-full gap-1' : 'contents'">
        <span class="sr-only">{{ label }}</span>
        <span class="shrink-0 font-bold" aria-hidden="true">{{ shortLabel }}</span>
        <span class="min-w-0 max-w-full truncate"><slot /></span>
      </span>
    </template>
    <template v-else>
      <span class="max-w-full truncate font-bold">{{ label }}</span>
      <span v-if="tag" class="max-w-full truncate font-bold">{{ tag }}</span>
      <span class="min-w-0 max-w-full truncate"><slot /></span>
    </template>
  </button>
</template>
