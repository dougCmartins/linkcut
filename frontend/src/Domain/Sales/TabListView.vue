<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseTabs from '@/components/ui/BaseTabs.vue'
import MetricCard from '@/components/ui/MetricCard.vue'
import { TabStatus, type Tab } from './tab.model'
import { useTabStore } from './tab.store'
import { useApiErrors } from '@/composables/useApiErrors'
import { useOrganizationStore } from '@/Domain/Tenant/organization.store'
import { LoadStatus } from '@/types/loadStatus'
import { formatBRL } from '@/utils/currency'
import { formatDayMonth, fromIsoDate } from '@/utils/date'

const { t } = useI18n()
const router = useRouter()
const store = useTabStore()
const organization = useOrganizationStore()
const { messageKey } = useApiErrors()

const activeTab = ref<string>(TabStatus.Open)
const isCreating = ref(false)
const createError = ref('')
/** A new sale asked before the unit changed (or the screen was left) no longer owns the screen. */
let sends = 0

const tabs = computed(() => [
  { id: TabStatus.Open, label: t('sales.list.open') },
  { id: TabStatus.Closed, label: t('sales.list.closedToday') },
])
const isOpenTab = computed(() => activeTab.value === TabStatus.Open)
const listed = computed(() => (isOpenTab.value ? store.openTabs : store.closedTodayTabs))
const isLoading = computed(() => store.status === LoadStatus.Idle || store.status === LoadStatus.Loading)

const money = (amountInCents: number | null) => (amountInCents === null ? t('sales.hiddenValue') : formatBRL(amountInCents))
const sum = computed(() =>
  money(listed.value.reduce<number | null>((total, tab) => (total === null || tab.totalInCents === null ? null : total + tab.totalInCents), 0)),
)

const kindOf = (tab: Tab) => t(tab.bookingRequestId === null ? 'sales.list.walkIn' : 'sales.list.appointment')
const titleOf = (tab: Tab) => tab.clientName ?? kindOf(tab)
/** Without a client the title already says the kind. */
const detailOf = (tab: Tab) =>
  [
    tab.clientName === null ? null : kindOf(tab),
    formatDayMonth(fromIsoDate(tab.date)),
    t('sales.list.items', tab.items.length),
  ]
    .filter(Boolean)
    .join(' · ')

async function newSale(): Promise<void> {
  if (isCreating.value) return
  const current = ++sends
  isCreating.value = true
  createError.value = ''
  try {
    const tab = await store.createWalkIn()
    if (current === sends) await router.push({ name: 'tab', params: { id: tab.id } })
  } catch (caught) {
    if (current === sends) createError.value = t(`errors.api.${messageKey(caught)}`)
  } finally {
    if (current === sends) isCreating.value = false
  }
}

watch(
  () => organization.activeUnitId,
  () => {
    sends++
    isCreating.value = false
    createError.value = ''
    void store.load()
  },
)
onBeforeUnmount(() => sends++)
onMounted(() => void store.load())
</script>

<template>
  <main class="mx-auto w-full max-w-2xl px-4 pt-6 pb-28">
    <header class="flex items-center gap-3">
      <RouterLink
        to="/painel"
        :aria-label="t('sales.back')"
        class="flex size-11 shrink-0 items-center justify-center rounded-full bg-surface ring-1 ring-line shadow-soft transition hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
      >
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
          <path d="m15 18-6-6 6-6" />
        </svg>
      </RouterLink>
      <h1 class="min-w-0 flex-1 text-2xl leading-tight">{{ t('sales.title') }}</h1>
    </header>

    <BaseButton class="mt-6" size="lg" block :disabled="isCreating" @click="newSale">{{ t('sales.list.newSale') }}</BaseButton>
    <p v-if="createError" class="mt-3 rounded-card bg-danger/10 px-3 py-2 text-sm font-semibold text-danger" role="alert">
      {{ createError }}
    </p>

    <BaseTabs v-model="activeTab" class="mt-4" :tabs="tabs" id-prefix="tabs" :label="t('sales.title')" />

    <div
      v-for="item in tabs"
      v-show="item.id === activeTab"
      :id="`tabs-panel-${item.id}`"
      :key="item.id"
      class="mt-4"
      role="tabpanel"
      :aria-labelledby="`tabs-tab-${item.id}`"
    >
      <template v-if="item.id === activeTab">
        <div v-if="isLoading" role="status" aria-busy="true">
          <span class="sr-only">{{ t('sales.list.loading') }}</span>
          <div class="h-44 animate-pulse rounded-card bg-surface ring-1 ring-line" aria-hidden="true" />
        </div>

        <div v-else-if="store.status === LoadStatus.Failed" class="grid justify-items-start gap-3 rounded-card bg-danger/10 px-4 py-3 ring-1 ring-danger/40">
          <p class="text-sm text-danger" role="alert">{{ t('sales.list.loadFailed') }}</p>
          <BaseButton variant="secondary" size="lg" @click="store.load()">{{ t('sales.list.retry') }}</BaseButton>
        </div>

        <p v-else-if="!listed.length" class="rounded-card bg-surface px-4 py-8 text-center text-sm text-muted ring-1 ring-line">
          {{ t(isOpenTab ? 'sales.list.emptyOpen' : 'sales.list.emptyClosed') }}
        </p>

        <template v-else>
          <MetricCard :label="t(isOpenTab ? 'sales.list.openTotal' : 'sales.list.closedTotal')" :value="sum" />
          <ul class="mt-3 grid grid-cols-1 gap-3">
            <BaseCard v-for="tab in listed" :key="tab.id" as="li">
              <RouterLink
                :to="{ name: 'tab', params: { id: tab.id } }"
                class="flex items-center justify-between gap-3 rounded-card p-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
              >
                <span class="grid min-w-0 gap-1">
                  <span class="truncate font-display text-base font-extrabold text-ink">{{ titleOf(tab) }}</span>
                  <span class="truncate text-xs text-muted">{{ detailOf(tab) }}</span>
                </span>
                <span class="shrink-0 font-bold text-ink tabular-nums">{{ money(tab.totalInCents) }}</span>
              </RouterLink>
            </BaseCard>
          </ul>
        </template>
      </template>
    </div>
  </main>
</template>
