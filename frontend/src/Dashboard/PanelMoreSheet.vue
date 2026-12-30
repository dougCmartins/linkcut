<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useRoute } from 'vue-router'
import BaseSheet from '@/components/ui/BaseSheet.vue'
import { usePanelMoreItems, type PanelMoreItemName } from './usePanelAccess'

/**
 * The panel screens that do not fit in the menu. A destination replaces the sheet's history entry, so "back"
 * returns to the screen it was opened from.
 */
const emit = defineEmits<{ close: [] }>()
const { t } = useI18n()
const route = useRoute()
const items = usePanelMoreItems()

const ICONS: Record<PanelMoreItemName, string> = {
  team: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
  commission: 'M19 5 5 19M9 6.5a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0ZM20 17.5a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Z',
  history: 'M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5M12 7v5l3.5 2',
  expenses: 'M5 2v20l2.3-1.5L9.7 22l2.3-1.5 2.3 1.5 2.4-1.5L19 22V2l-2.3 1.5L14.3 2 12 3.5 9.7 2 7.3 3.5ZM9 8h6M9 12h6M9 16h3',
  cashier: 'M4 10h16v10a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1zM7 10V4h10v6M10 7h4M8 14h.01M12 14h.01M16 14h.01M9 17.5h6',
  tabs: 'M6 2h12a1 1 0 0 1 1 1v18l-3-2-4 3-4-3-3 2V3a1 1 0 0 1 1-1zM9 7h6M9 11h6M9 15h3',
  'my-agenda': 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2ZM9 16l2 2 4-4',
}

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
            class="flex min-h-14 items-center gap-3 rounded-card bg-surface px-3 text-sm font-semibold ring-1 ring-line shadow-soft transition hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent active:scale-95 motion-reduce:transition-none motion-reduce:active:scale-100"
            @click="choose($event, item.name, navigate)"
          >
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-raised" aria-hidden="true">
              <svg
                class="size-5"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
              >
                <path :d="ICONS[item.name]" />
              </svg>
            </span>
            <span class="min-w-0 flex-1">{{ item.label }}</span>
            <span aria-hidden="true">→</span>
          </a>
        </RouterLink>
      </li>
    </ul>
  </BaseSheet>
</template>
