<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useRoute } from 'vue-router'
import BaseSheet from '@/components/ui/BaseSheet.vue'
import { usePanelMoreItems } from './usePanelAccess'

/**
 * The panel screens that do not fit in the menu. A destination replaces the sheet's history entry, so "back"
 * returns to the screen it was opened from.
 */
const emit = defineEmits<{ close: [] }>()
const { t } = useI18n()
const route = useRoute()
const items = usePanelMoreItems()

/** Choosing the current screen only closes the sheet (replacing would leave a duplicate history entry). */
function choose(event: MouseEvent, name: string, navigate: (event: MouseEvent) => unknown): void {
  if (route.name !== name) {
    void navigate(event)
    return
  }
  event.preventDefault()
  emit('close')
}
</script>

<template>
  <BaseSheet :title="t('panelNav.more')" @close="emit('close')">
    <ul class="grid gap-2">
      <li v-for="item in items" :key="item.name">
        <RouterLink v-slot="{ href, navigate }" :to="{ name: item.name }" replace custom>
          <a
            :href="href"
            :aria-current="route.name === item.name ? 'page' : undefined"
            class="flex min-h-12 items-center justify-between rounded-card bg-surface px-4 text-sm font-semibold ring-1 ring-line shadow-soft transition hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent active:scale-95 motion-reduce:transition-none motion-reduce:active:scale-100"
            @click="choose($event, item.name, navigate)"
          >
            {{ item.label }}
            <span aria-hidden="true">→</span>
          </a>
        </RouterLink>
      </li>
    </ul>
  </BaseSheet>
</template>
