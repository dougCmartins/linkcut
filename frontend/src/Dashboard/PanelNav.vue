<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute } from 'vue-router'
import { isBottomBarTaken } from '@/composables/useBottomBar'
import { useQueryOverlay } from '@/composables/useQueryOverlay'
import { useTeamStore } from '@/Domain/Team/team.store'
import PanelMoreSheet from './PanelMoreSheet.vue'
import { usePanelMoreItems } from './usePanelAccess'

/** Floating bottom menu of the panel. The active item opens into a pill with its label. */
const { t } = useI18n()
const route = useRoute()
const teamStore = useTeamStore()
const moreItems = usePanelMoreItems()
const moreSheet = useQueryOverlay('menu')

/** Height of the bar plus a small gap: notices such as the UndoToast sit above it (they add the safe area). */
const NAV_OFFSET = '4rem'
const NAV_OFFSET_PROPERTY = '--bottom-nav-offset'

const ICONS = {
  home: 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z',
  agenda: 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z',
  new: 'M12 5v14M5 12h14',
  settings:
    'M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z',
  more: 'M5 12h.01M12 12h.01M19 12h.01',
}

const MORE_ROUTES = ['team', 'staff-agenda', 'commission', 'history', 'brand-report', 'expenses', 'my-agenda']

const items = computed(() => {
  const links = [
    { key: 'home', to: 'dashboard', label: t('panelNav.home'), routes: ['dashboard'] },
    { key: 'agenda', to: 'agenda-grid', label: t('agendaGrid.title'), routes: ['agenda-grid'] },
    { key: 'new', to: 'appointment-new', label: t('panelNav.new'), routes: ['appointment-new'] },
    { key: 'settings', to: 'settings', label: t('panelNav.settings'), routes: ['settings', 'unit-new'] },
  ] as const
  const more = { key: 'more', to: null, label: t('panelNav.more'), routes: MORE_ROUTES } as const
  const all = moreItems.value.length ? [...links, more] : links
  return all.map((item) => ({ ...item, isActive: (item.routes as readonly string[]).includes(String(route.name)) }))
})

function itemClass(key: keyof typeof ICONS, isActive: boolean): string {
  if (isActive) return 'bg-accent text-on-accent'
  return key === 'new' ? 'bg-raised text-ink' : 'text-muted hover:text-ink'
}

watch(
  isBottomBarTaken,
  (isTaken) => {
    if (isTaken) document.documentElement.style.removeProperty(NAV_OFFSET_PROPERTY)
    else document.documentElement.style.setProperty(NAV_OFFSET_PROPERTY, NAV_OFFSET)
  },
  { immediate: true },
)
onBeforeUnmount(() => document.documentElement.style.removeProperty(NAV_OFFSET_PROPERTY))
onMounted(() => void teamStore.ensureLoaded())
</script>

<template>
  <!-- Keeps the end of every screen clear of the floating bar. -->
  <div class="h-[calc(3.5rem+max(1rem,env(safe-area-inset-bottom)))]" aria-hidden="true" />
  <div
    v-if="!isBottomBarTaken"
    class="pointer-events-none fixed inset-x-0 bottom-0 z-30 px-4 pb-[max(1rem,env(safe-area-inset-bottom))]"
  >
    <nav
      :aria-label="t('panelNav.label')"
      class="pointer-events-auto mx-auto max-w-md rounded-full bg-surface/95 p-1 ring-1 ring-line shadow-float backdrop-blur-md"
    >
      <ul class="flex items-center justify-between">
        <li v-for="item in items" :key="item.key">
          <component
            :is="item.to ? 'RouterLink' : 'button'"
            v-bind="
              item.to
                ? { to: { name: item.to } }
                : { type: 'button', 'aria-haspopup': 'dialog', 'aria-expanded': moreSheet.isOpen.value }
            "
            :aria-current="item.isActive ? 'page' : undefined"
            class="flex h-12 min-w-11 items-center justify-center rounded-full px-3 font-display text-xs font-extrabold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent active:scale-95 motion-reduce:transition-none motion-reduce:active:scale-100"
            :class="itemClass(item.key, item.isActive)"
            @click="item.to ? undefined : moreSheet.open()"
          >
            <svg
              class="size-5 shrink-0"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              :stroke-width="item.key === 'more' ? 3.5 : 2"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <path :d="ICONS[item.key]" />
            </svg>
            <!-- Inactive labels stay in the page (accessible name), with no width. -->
            <span
              class="grid transition-[grid-template-columns,opacity] duration-250 motion-reduce:transition-none"
              :class="item.isActive ? 'grid-cols-[1fr] opacity-100' : 'grid-cols-[0fr] opacity-0'"
            >
              <span class="min-w-0 overflow-hidden whitespace-nowrap">
                <span class="pl-1.5">{{ item.label }}</span>
              </span>
            </span>
          </component>
        </li>
      </ul>
    </nav>
  </div>
  <PanelMoreSheet v-if="moreSheet.isOpen.value && moreItems.length" @close="moreSheet.close()" />
</template>
