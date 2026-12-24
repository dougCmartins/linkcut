<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import InfoTooltip from '@/components/ui/InfoTooltip.vue'
import MetricCard from '@/components/ui/MetricCard.vue'
import { useCountUp } from '@/composables/useCountUp'
import { useMonthToDateStore } from '@/Domain/Finance/monthToDate.store'
import { HEALTHY_MARGIN_PERCENT, formatMarginPercent } from '@/Domain/Finance/financialSummary'
import { formatBRL } from '@/utils/currency'
import { formatMonthName } from '@/utils/date'
import MarginExplanation from './MarginExplanation.vue'
import { usePanelAccess } from './usePanelAccess'

/** Month-to-date numbers in one card. The screen decides who may see it and loads the store. */
const { t } = useI18n()
const dashboardStore = useMonthToDateStore()
const { isOwner } = usePanelAccess()

const PLACEHOLDER = '—'
const periodTitle = t('dashboard.periodOf', { month: formatMonthName(new Date()) })

const summary = computed(() => dashboardStore.summary)
const money = (cents: number | undefined) => (cents === undefined ? PLACEHOLDER : formatBRL(cents))
/** A plain space lets a long value break after "R$" in the narrow columns (formatBRL uses a non-breaking one). */
const wrappable = (value: string) => value.replace(/\s/, ' ')

const revenueLabel = computed(() => money(summary.value?.revenueInCents))
/** Counts up on the first load; the link's accessible name always has the real value. */
const revenueCounting = useCountUp(computed(() => summary.value?.revenueInCents))
const expensesLabel = computed(() => money(summary.value?.expensesInCents))
const profitLabel = computed(() => money(summary.value?.profitInCents))
const marginLabel = computed(() => (summary.value ? formatMarginPercent(summary.value.marginPercent) : PLACEHOLDER))
</script>

<template>
  <section aria-labelledby="dashboard-period">
    <div class="flex items-center justify-between gap-3">
      <h2 id="dashboard-period" class="text-xl">{{ periodTitle }}</h2>
      <span
        class="flex shrink-0 items-center gap-1 rounded-full bg-raised px-2.5 py-1 text-xs font-bold text-muted ring-1 ring-line"
        :title="t('dashboard.monthToDateInfo')"
      >
        {{ t('dashboard.monthToDate') }}
        <span class="sr-only">— {{ t('dashboard.monthToDateInfo') }}</span>
      </span>
    </div>

    <!-- No overflow clipping here: the margin tooltip opens outside the card. -->
    <div class="mt-4 rounded-card bg-surface ring-1 ring-line shadow-soft">
      <RouterLink
        to="/painel/historico"
        class="block rounded-card focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
        :aria-label="t('dashboard.revenueLink', { value: revenueLabel })"
      >
        <MetricCard tone="accent" :label="t('dashboard.revenue')" :value="money(revenueCounting)" :hint="t('dashboard.seeHistory')" />
      </RouterLink>

      <div class="grid grid-cols-3 gap-1 px-3 py-2">
        <component
          :is="isOwner ? 'RouterLink' : 'div'"
          v-bind="isOwner ? { to: '/painel/despesas', 'aria-label': t('dashboard.expensesLink', { value: expensesLabel }) } : {}"
          class="min-h-11 min-w-0 rounded-xl py-1"
          :class="{ 'focus-visible:outline-2 focus-visible:outline-accent': isOwner }"
        >
          <p class="flex min-h-7 items-center text-xs font-semibold text-muted uppercase">{{ t('dashboard.expenses') }}</p>
          <p class="font-display text-sm font-extrabold break-words tabular-nums" :class="{ 'text-accent': isOwner }">
            {{ wrappable(expensesLabel) }}
          </p>
        </component>
        <div class="min-w-0 py-1">
          <p class="flex min-h-7 items-center text-xs font-semibold text-muted uppercase">{{ t('dashboard.profit') }}</p>
          <p class="font-display text-sm font-extrabold break-words tabular-nums">{{ wrappable(profitLabel) }}</p>
        </div>
        <div class="min-w-0 py-1">
          <div class="flex min-h-7 items-center">
            <p class="text-xs font-semibold text-muted uppercase">{{ t('dashboard.margin') }}</p>
            <InfoTooltip :label="t('dashboard.marginInfo.label')" align="end">
              <MarginExplanation
                v-if="summary && dashboardStore.finances"
                :revenue-in-cents="summary.revenueInCents"
                :expenses="dashboardStore.finances.expenses"
                :profit-in-cents="summary.profitInCents"
                :margin-percent="summary.marginPercent"
              />
              <p v-else>{{ t('dashboard.marginInfo.formula') }}</p>
            </InfoTooltip>
          </div>
          <p class="font-display text-sm font-extrabold break-words tabular-nums">{{ marginLabel }}</p>
        </div>
      </div>

      <p v-if="summary" class="flex justify-end px-3 pb-3">
        <span
          class="rounded-full px-2.5 py-1 text-xs font-bold"
          :class="summary.isBelowHealthyMargin ? 'bg-danger/15 text-danger' : 'bg-success/15 text-success'"
        >
          {{
            summary.isBelowHealthyMargin
              ? t('dashboard.marginAlert', { threshold: HEALTHY_MARGIN_PERCENT })
              : t('dashboard.marginHealthy')
          }}
        </span>
      </p>
    </div>
  </section>
</template>
