<script setup lang="ts">
import { computed, onMounted, reactive, ref, shallowRef, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseTabs from '@/components/ui/BaseTabs.vue'
import ChoiceChips from '@/components/ui/ChoiceChips.vue'
import CashMovementRow from './CashMovementRow.vue'
import { fetchCashMovements, type CashKindTotal } from './cashier.api'
import { CashMovementKind, CashSessionStatus, type CashMovement, type CashSession } from './cashier.model'
import { useCashierStore } from './cashier.store'
import HistoryPeriodFilter from '@/Domain/Finance/History/HistoryPeriodFilter.vue'
import { HistoryPeriod, type DateRange } from '@/Domain/Finance/History/history.model'
import { customRangeError, monthToDate, periodRange } from '@/Domain/Finance/History/historyPeriod'
import { useOrganizationStore } from '@/Domain/Tenant/organization.store'
import { LoadStatus } from '@/types/loadStatus'
import { formatBRL } from '@/utils/currency'
import { formatDayMonth, fromIsoDate } from '@/utils/date'

const Tab = { Sessions: 'sessions', Movements: 'movements' } as const
const ALL_KINDS = 'all'

const { t } = useI18n()
const store = useCashierStore()
const organization = useOrganizationStore()

const tab = ref<string>(Tab.Sessions)
const kind = ref<CashMovementKind | typeof ALL_KINDS>(ALL_KINDS)
const period = ref<HistoryPeriod>(HistoryPeriod.Month)
const customRange = ref<DateRange>({ from: '', to: '' })

const tabs = computed(() => Object.values(Tab).map((id) => ({ id, label: t(`cashier.history.${id}`) })))
const kindOptions = computed(() =>
  [ALL_KINDS, ...Object.values(CashMovementKind)].map((value) => ({ value, label: t(`cashier.kind.${value}`) })),
)

/** "Today" is the API's: there is no period before it is known. */
const range = computed(() => (store.today ? periodRange(period.value, fromIsoDate(store.today), customRange.value) : null))
const rangeErrorKey = computed(() =>
  store.today && period.value === HistoryPeriod.Custom ? customRangeError(customRange.value) : null,
)
const rangeError = computed(() => (rangeErrorKey.value ? t(`history.errors.${rangeErrorKey.value}`) : undefined))
const hasNoToday = computed(() => !store.today && store.status === LoadStatus.Failed)

/** Slices loaded so far of the active tab (newest first); only that tab's list is filled. */
const sessions = shallowRef<CashSession[]>([])
const movements = shallowRef<CashMovement[]>([])
const totals = shallowRef<CashKindTotal[]>([])
const nextCursor = ref<string | null>(null)
const state = reactive({ isLoading: true, hasFailed: false, isLoadingMore: false, loadMoreFailed: false })

const isEmpty = computed(() => !(tab.value === Tab.Sessions ? sessions.value : movements.value).length)

/** Each new filter (or unit) starts again; an answer to an older one is dropped. */
let generation = 0

/** Reads one slice and answers how to add it to the screen. */
async function fetchSlice(asked: DateRange, cursor: string | null): Promise<() => void> {
  if (tab.value === Tab.Sessions) {
    const page = await store.listSessions(asked, cursor)
    return () => {
      sessions.value = [...sessions.value, ...page.items]
      nextCursor.value = page.nextCursor
    }
  }
  const page = await fetchCashMovements(asked, kind.value === ALL_KINDS ? null : kind.value, cursor)
  return () => {
    movements.value = [...movements.value, ...page.items]
    if (page.totals) totals.value = page.totals
    nextCursor.value = page.nextCursor
  }
}

async function loadFirst(): Promise<void> {
  const current = ++generation
  sessions.value = []
  movements.value = []
  totals.value = []
  nextCursor.value = null
  state.hasFailed = false
  state.isLoadingMore = false
  state.loadMoreFailed = false
  state.isLoading = !rangeErrorKey.value
  if (!range.value || rangeErrorKey.value) return
  try {
    const add = await fetchSlice(range.value, null)
    if (current === generation) add()
  } catch {
    if (current === generation) state.hasFailed = true
  } finally {
    if (current === generation) state.isLoading = false
  }
}

async function loadMore(): Promise<void> {
  if (!range.value || !nextCursor.value || state.isLoadingMore || state.isLoading) return
  const current = generation
  state.isLoadingMore = true
  state.loadMoreFailed = false
  try {
    const add = await fetchSlice(range.value, nextCursor.value)
    if (current === generation) add()
  } catch {
    if (current === generation) state.loadMoreFailed = true
  } finally {
    if (current === generation) state.isLoadingMore = false
  }
}

/** The store may already have today (coming from the register); otherwise it is read first. */
function ensureToday(): void {
  if (!store.today) void store.load()
}

function retry(): void {
  if (store.today) void loadFirst()
  else void store.load()
}

function differenceText(inCents: number): string {
  if (inCents === 0) return t('cashier.close.matches')
  return t(inCents > 0 ? 'cashier.close.over' : 'cashier.close.short', { amount: formatBRL(Math.abs(inCents)) })
}

const dayOf = (isoDate: string) => formatDayMonth(fromIsoDate(isoDate))

watch(
  () => store.today,
  (today) => {
    if (today && !customRange.value.from) customRange.value = monthToDate(fromIsoDate(today))
  },
  { immediate: true },
)
watch([() => range.value?.from, () => range.value?.to, rangeErrorKey, tab, kind], () => void loadFirst(), {
  immediate: true,
})
watch(
  () => organization.activeUnitId,
  () => {
    void loadFirst()
    ensureToday()
  },
)
onMounted(ensureToday)
</script>

<template>
  <main class="mx-auto w-full max-w-2xl px-4 pt-6 pb-28">
    <header class="flex items-center gap-3">
      <RouterLink
        to="/painel/caixa"
        :aria-label="t('cashier.back')"
        class="flex size-11 shrink-0 items-center justify-center rounded-full bg-surface ring-1 ring-line shadow-soft transition hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
      >
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
          <path d="m15 18-6-6 6-6" />
        </svg>
      </RouterLink>
      <h1 class="min-w-0 flex-1 text-2xl leading-tight">{{ t('cashier.history.title') }}</h1>
    </header>

    <div v-if="hasNoToday" class="mt-6 grid justify-items-start gap-3 rounded-card bg-danger/10 px-4 py-3 ring-1 ring-danger/40">
      <p class="text-sm text-danger" role="alert">{{ t('cashier.history.loadFailed') }}</p>
      <BaseButton variant="secondary" size="lg" @click="retry">{{ t('cashier.retry') }}</BaseButton>
    </div>

    <template v-else>
      <BaseTabs v-model="tab" class="mt-6" :tabs="tabs" id-prefix="cashier-history" :label="t('cashier.history.title')" />

      <section v-if="store.today" class="mt-4 rounded-card bg-surface p-4 ring-1 ring-line shadow-soft">
        <HistoryPeriodFilter
          v-model:period="period"
          v-model:custom-range="customRange"
          :max-date="store.today"
          :error="rangeError"
        />
      </section>

      <div
        v-for="item in tabs"
        v-show="item.id === tab"
        :id="`cashier-history-panel-${item.id}`"
        :key="item.id"
        class="mt-4"
        role="tabpanel"
        :aria-labelledby="`cashier-history-tab-${item.id}`"
      >
        <template v-if="item.id === tab">
          <ChoiceChips v-if="tab === Tab.Movements" v-model="kind" class="mb-4" :options="kindOptions" :label="t('cashier.movement.kind')" />

          <div v-if="state.isLoading" role="status" aria-busy="true">
            <span class="sr-only">{{ t('cashier.loading') }}</span>
            <div class="h-44 animate-pulse rounded-card bg-surface ring-1 ring-line" aria-hidden="true" />
          </div>

          <div v-else-if="state.hasFailed" class="grid justify-items-start gap-3 rounded-card bg-danger/10 px-4 py-3 ring-1 ring-danger/40">
            <p class="text-sm text-danger" role="alert">{{ t('cashier.history.loadFailed') }}</p>
            <BaseButton variant="secondary" size="lg" @click="retry">{{ t('cashier.retry') }}</BaseButton>
          </div>

          <p v-else-if="rangeError" class="rounded-card bg-surface px-4 py-8 text-center text-sm text-muted ring-1 ring-line">
            {{ t('history.fixRange') }}
          </p>

          <template v-else>
            <section v-if="tab === Tab.Movements && totals.length" class="mb-4" aria-labelledby="cashier-history-totals">
              <h2 id="cashier-history-totals" class="text-lg">{{ t('cashier.history.totals') }}</h2>
              <dl class="mt-2 grid gap-2 rounded-card bg-surface p-4 text-sm ring-1 ring-line shadow-soft">
                <div v-for="total in totals" :key="total.kind" class="flex items-center justify-between gap-3">
                  <dt class="text-muted">{{ t(`cashier.kind.${total.kind}`) }}</dt>
                  <dd class="font-bold text-ink tabular-nums">{{ formatBRL(total.totalInCents) }}</dd>
                </div>
              </dl>
            </section>

            <p v-if="isEmpty" class="rounded-card bg-surface px-4 py-8 text-center text-sm text-muted ring-1 ring-line">
              {{ t(tab === Tab.Sessions ? 'cashier.history.empty' : 'cashier.history.movementsEmpty') }}
            </p>

            <ul v-else-if="tab === Tab.Sessions" class="grid gap-3">
              <li v-for="session in sessions" :key="session.id">
                <RouterLink
                  :to="{ name: 'cashier-session', params: { id: session.id } }"
                  class="grid gap-2 rounded-card bg-surface p-4 text-sm ring-1 ring-line shadow-soft transition hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                >
                  <span class="flex items-center justify-between gap-3">
                    <span class="font-display text-base font-extrabold text-ink">{{ dayOf(session.businessDate) }}</span>
                    <span class="rounded-full bg-raised px-3 py-1 text-xs font-bold text-ink ring-1 ring-line">
                      {{ t(session.status === CashSessionStatus.Open ? 'cashier.history.statusOpen' : 'cashier.history.statusClosed') }}
                    </span>
                  </span>
                  <span class="flex items-center justify-between gap-3">
                    <span class="text-muted">{{ t('cashier.summary.expected') }}</span>
                    <span class="font-bold text-ink tabular-nums">{{ formatBRL(session.expectedInCents) }}</span>
                  </span>
                  <template v-if="session.status === CashSessionStatus.Closed">
                    <span class="flex items-center justify-between gap-3">
                      <span class="text-muted">{{ t('cashier.history.counted') }}</span>
                      <span class="font-bold text-ink tabular-nums">{{ formatBRL(session.countedInCents ?? 0) }}</span>
                    </span>
                    <span class="flex items-center justify-between gap-3">
                      <span class="text-muted">{{ t('cashier.history.difference') }}</span>
                      <span class="font-bold text-ink tabular-nums">{{ differenceText(session.differenceInCents ?? 0) }}</span>
                    </span>
                  </template>
                </RouterLink>
              </li>
            </ul>

            <ul v-else class="divide-y divide-line rounded-card bg-surface px-4 ring-1 ring-line shadow-soft">
              <li v-for="movement in movements" :key="movement.id">
                <p class="pt-3 text-xs font-semibold text-muted">{{ dayOf(movement.occurredOn) }}</p>
                <CashMovementRow :movement="movement" />
              </li>
            </ul>

            <div v-if="nextCursor" class="mt-4 grid justify-items-center gap-2 text-center">
              <p v-if="state.loadMoreFailed" class="text-xs text-danger" role="alert">{{ t('cashier.history.loadMoreFailed') }}</p>
              <BaseButton variant="secondary" size="lg" :disabled="state.isLoadingMore" @click="loadMore">
                {{ t(state.isLoadingMore ? 'cashier.history.loadingMore' : 'cashier.history.loadMore') }}
              </BaseButton>
            </div>
          </template>
        </template>
      </div>
    </template>
  </main>
</template>
