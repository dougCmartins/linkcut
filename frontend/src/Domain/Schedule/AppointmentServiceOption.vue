<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import type { Service } from './booking.model'

/** A service to pick on the panel booking, without the price (for the barber who cannot see prices). */
defineProps<{ service: Service; selected: boolean }>()
const emit = defineEmits<{ toggle: [serviceId: string] }>()
const { t } = useI18n()
</script>

<template>
  <button
    type="button"
    role="checkbox"
    :aria-checked="selected"
    class="flex min-h-11 w-full items-center gap-4 rounded-card bg-surface p-4 text-left ring-1 transition duration-150 hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
    :class="selected ? 'shadow-float ring-2 ring-accent' : 'shadow-soft ring-line'"
    @click="emit('toggle', service.id)"
  >
    <span class="min-w-0 flex-1">
      <span class="block font-display text-lg font-extrabold tracking-tight">{{ service.name }}</span>
      <span class="block text-sm text-muted">{{ t('booking.duration', { minutes: service.durationMinutes }) }}</span>
    </span>
    <svg v-if="selected" class="size-6 shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
      <path d="m5 12.5 4.5 4.5L19 7.5" />
    </svg>
  </button>
</template>
