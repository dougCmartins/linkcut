<script setup lang="ts">
/**
 * Portrait card for one barber (photo or initial) or the "any available" choice.
 * Selected state uses a ring plus a check icon so it does not rely on colour alone.
 */
const props = withDefaults(
  defineProps<{
    name: string
    /** Optional short line under the group icon (any card only). */
    caption?: string | null
    avatar?: string | null
    selected: boolean
    variant?: 'staff' | 'any'
  }>(),
  { avatar: null, caption: null, variant: 'staff' },
)

const emit = defineEmits<{ select: [] }>()

const initial = (value: string) => value.trim().charAt(0).toUpperCase() || '?'
</script>

<template>
  <button
    type="button"
    role="radio"
    :aria-checked="selected"
    class="relative aspect-[3/4] w-[min(9.5rem,calc(50%-0.375rem))] shrink-0 snap-start overflow-hidden rounded-card text-left shadow-soft ring-1 transition duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-surface"
    :class="selected ? 'ring-2 ring-accent' : 'ring-line hover:-translate-y-0.5'"
    @click="emit('select')"
  >
    <template v-if="variant === 'any'">
      <span class="flex h-full w-full flex-col items-center justify-center gap-2 bg-raised px-3 text-ink" aria-hidden="true">
        <svg class="size-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
          <circle cx="9" cy="8" r="3.25" />
          <circle cx="16.5" cy="9.5" r="2.5" />
          <path d="M3.5 19c.6-3.2 2.8-5 5.5-5s4.9 1.8 5.5 5" />
          <path d="M13.2 14.2c1.7-.6 3.5-.3 4.8 1.1.8.8 1.3 1.9 1.5 3.2" />
        </svg>
        <span v-if="caption" class="text-center text-xs font-semibold text-muted">{{ caption }}</span>
      </span>
      <span
        class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-ink/80 via-ink/35 to-transparent px-2.5 pt-10 pb-2.5"
      >
        <span class="block text-sm font-bold leading-snug text-on-accent">{{ name }}</span>
      </span>
    </template>
    <template v-else>
      <img
        v-if="avatar"
        :src="avatar"
        alt=""
        class="absolute inset-0 size-full object-cover"
      />
      <span
        v-else
        class="flex size-full items-center justify-center bg-raised font-display text-4xl font-extrabold tracking-tight text-ink"
        aria-hidden="true"
      >
        {{ initial(props.name) }}
      </span>
      <span
        class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-ink/80 via-ink/35 to-transparent px-2.5 pt-10 pb-2.5"
      >
        <span class="block truncate text-sm font-bold leading-snug text-on-accent">{{ name }}</span>
      </span>
    </template>
    <span
      v-if="selected"
      class="absolute top-2 right-2 flex size-7 items-center justify-center rounded-full bg-accent text-on-accent shadow-soft"
      aria-hidden="true"
    >
      <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8">
        <path d="m5 12.5 4.5 4.5L19 7.5" />
      </svg>
    </span>
  </button>
</template>
