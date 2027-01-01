<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, shallowRef, useTemplateRef, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute, useRouter } from 'vue-router'
import BaseButton from '@/components/ui/BaseButton.vue'
import MetricCard from '@/components/ui/MetricCard.vue'
import CashMovementRow from './CashMovementRow.vue'
import { fetchCashSession } from './cashier.api'
import { CashSessionStatus, type CashSession } from './cashier.model'
import { useCashierStore } from './cashier.store'
import { useOrganizationStore } from '@/Domain/Tenant/organization.store'
import { useApiErrors } from '@/composables/useApiErrors'
import { formatBRL } from '@/utils/currency'
import { formatDayMonth, fromIsoDate } from '@/utils/date'
import { useDifferenceText } from './useDifferenceText'

const { t } = useI18n()
const differenceText = useDifferenceText()
const route = useRoute()
const router = useRouter()
const store = useCashierStore()
const organization = useOrganizationStore()
const { messageKey } = useApiErrors()
const sessionId = Number(route.params.id)

const session = shallowRef<CashSession | null>(null)
const loadError = ref('')
const actionError = ref('')
const isConfirming = ref(false)
const isSending = ref(false)
const question = useTemplateRef<HTMLElement>('question')
const reopenButton = useTemplateRef<InstanceType<typeof BaseButton>>('reopenButton')
/** The id belongs to the unit it was opened in: after a switch, or once it is gone, no answer touches this screen. */
let hasLeft = false

const dayOf = (isoDate: string) => formatDayMonth(fromIsoDate(isoDate))
const timeFormatter = new Intl.DateTimeFormat('pt-BR', { hour: '2-digit', minute: '2-digit' })
const timeOf = (instant: string) => timeFormatter.format(new Date(instant))
const isClosed = computed(() => session.value?.status === CashSessionStatus.Closed)

const rows = computed(() => {
  const shown = session.value
  if (!shown) return []
  const amounts = [
    ['cashier.summary.opening', shown.openingInCents],
    ['cashier.summary.cashSales', shown.cashSalesInCents],
    ['cashier.kind.supply', shown.suppliesInCents],
    ['cashier.kind.withdrawal', shown.withdrawalsInCents],
    ['cashier.kind.expense', shown.expensesInCents],
    ['cashier.kind.advance', shown.advancesInCents],
  ] as const
  const list = amounts.map(([key, cents]) => ({ label: t(key), value: formatBRL(cents) }))
  if (!isClosed.value) return list
  return [
    ...list,
    { label: t('cashier.history.counted'), value: formatBRL(shown.countedInCents ?? 0) },
    { label: t('cashier.history.difference'), value: differenceText(shown.differenceInCents ?? 0) },
    { label: t('cashier.close.carryOver'), value: formatBRL(shown.carryOverInCents ?? 0) },
  ]
})

const notes = computed(() =>
  [
    { key: 'opening', text: session.value?.note },
    { key: 'closing', text: session.value?.closingNote },
  ].filter((note) => note.text),
)

async function load(): Promise<void> {
  loadError.value = ''
  try {
    const found = await fetchCashSession(sessionId)
    if (!hasLeft) session.value = found
  } catch (caught) {
    if (!hasLeft) loadError.value = t(`errors.api.${messageKey(caught)}`)
  }
}

async function ask(): Promise<void> {
  actionError.value = ''
  isConfirming.value = true
  await nextTick()
  question.value?.focus()
}

async function cancel(): Promise<void> {
  isConfirming.value = false
  await nextTick()
  reopenButton.value?.$el.focus()
}

async function reopen(): Promise<void> {
  if (isSending.value) return
  isSending.value = true
  try {
    await store.reopen(sessionId)
    if (!hasLeft) await router.push({ name: 'cashier' })
  } catch (caught) {
    if (hasLeft) return
    actionError.value = t(`errors.api.${messageKey(caught)}`)
    isSending.value = false
    await cancel()
  }
}

/** The unit the detail belongs to. A refused unit passes through null before the main one takes its place. */
let openedUnitId = organization.activeUnitId

watch(
  () => organization.activeUnitId,
  (unitId) => {
    // The first unit of the visit is the one the address was opened in.
    openedUnitId ??= unitId
    if (unitId === null || unitId === openedUnitId) return
    hasLeft = true
    void router.replace({ name: 'cashier' })
  },
)
onMounted(() => void load())
onUnmounted(() => {
  hasLeft = true
})
</script>

<template>
  <main class="mx-auto w-full max-w-2xl px-4 pt-6 pb-28">
    <header class="flex items-center gap-3">
      <RouterLink
        to="/painel/caixa/historico"
        :aria-label="t('cashier.back')"
        class="flex size-11 shrink-0 items-center justify-center rounded-full bg-surface ring-1 ring-line shadow-soft transition hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
      >
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
          <path d="m15 18-6-6 6-6" />
        </svg>
      </RouterLink>
      <div class="min-w-0 flex-1">
        <h1 class="text-2xl leading-tight">
          {{ t('cashier.title') }}<template v-if="session"> · {{ dayOf(session.businessDate) }}</template>
        </h1>
        <p v-if="session" class="text-sm text-muted">
          {{ t(isClosed ? 'cashier.history.statusClosed' : 'cashier.history.statusOpen') }}
        </p>
      </div>
    </header>

    <p v-if="actionError" class="mt-6 rounded-card bg-danger/10 px-4 py-3 text-sm text-danger ring-1 ring-danger/40" role="alert">
      {{ actionError }}
    </p>

    <div v-if="loadError" class="mt-6 grid justify-items-start gap-3 rounded-card bg-danger/10 px-4 py-3 ring-1 ring-danger/40">
      <p class="text-sm text-danger" role="alert">{{ loadError }}</p>
      <BaseButton variant="secondary" size="lg" @click="load">{{ t('cashier.retry') }}</BaseButton>
    </div>

    <div v-else-if="!session" class="mt-6" role="status" aria-busy="true">
      <span class="sr-only">{{ t('cashier.loading') }}</span>
      <div class="h-44 animate-pulse rounded-card bg-surface ring-1 ring-line" aria-hidden="true" />
    </div>

    <template v-else>
      <section class="mt-6">
        <MetricCard tone="accent" :label="t('cashier.summary.expected')" :value="formatBRL(session.expectedInCents)" />
      </section>

      <dl class="mt-4 grid gap-2 rounded-card bg-surface p-4 text-sm ring-1 ring-line shadow-soft">
        <div v-for="row in rows" :key="row.label" class="flex items-center justify-between gap-3">
          <dt class="text-muted">{{ row.label }}</dt>
          <dd class="font-bold text-ink tabular-nums">{{ row.value }}</dd>
        </div>
      </dl>
      <p v-for="note in notes" :key="note.key" class="mt-3 text-sm break-words text-muted">{{ note.text }}</p>

      <template v-if="isClosed">
        <div v-if="isConfirming" ref="question" class="mt-4 grid gap-2 outline-none" role="group" tabindex="-1" aria-labelledby="cashier-reopen">
          <p id="cashier-reopen" class="text-sm font-semibold text-ink">
            {{ t('cashier.reopen.confirm', { date: dayOf(session.businessDate) }) }}
          </p>
          <BaseButton size="lg" block :disabled="isSending" @click="reopen">{{ t('cashier.reopen.submit') }}</BaseButton>
          <BaseButton variant="secondary" size="lg" block :disabled="isSending" @click="cancel">
            {{ t('cashier.reopen.cancel') }}
          </BaseButton>
        </div>
        <BaseButton v-else ref="reopenButton" class="mt-4" variant="secondary" size="lg" block @click="ask">
          {{ t('cashier.reopen.action') }}
        </BaseButton>
      </template>

      <section class="mt-8" aria-labelledby="cash-session-movements">
        <h2 id="cash-session-movements" class="text-xl">{{ t('cashier.movements.title') }}</h2>
        <ul v-if="session.movements?.length" class="mt-4 divide-y divide-line rounded-card bg-surface px-4 ring-1 ring-line shadow-soft">
          <li v-for="movement in session.movements" :key="movement.id">
            <CashMovementRow :movement="movement" />
          </li>
        </ul>
        <p v-else class="mt-4 rounded-card bg-surface px-4 py-8 text-center text-sm text-muted ring-1 ring-line">
          {{ t('cashier.movements.empty') }}
        </p>
      </section>

      <section class="mt-8" aria-labelledby="cash-session-sales">
        <h2 id="cash-session-sales" class="text-xl">{{ t('cashier.sales.title') }}</h2>
        <ul v-if="session.cashPayments?.length" class="mt-4 divide-y divide-line rounded-card bg-surface px-4 ring-1 ring-line shadow-soft">
          <li v-for="payment in session.cashPayments" :key="payment.id" class="flex items-center justify-between gap-3 py-3 text-sm">
            <div class="min-w-0">
              <p class="break-words font-semibold text-ink">{{ payment.clientName ?? t('cashier.sales.noClient') }}</p>
              <p class="text-muted">{{ t('cashier.sales.line', { number: payment.tabId, time: timeOf(payment.paidAt) }) }}</p>
            </div>
            <span class="shrink-0 font-bold text-ink tabular-nums">{{ formatBRL(payment.amountInCents) }}</span>
          </li>
        </ul>
        <p v-else class="mt-4 rounded-card bg-surface px-4 py-8 text-center text-sm text-muted ring-1 ring-line">
          {{ t('cashier.sales.empty') }}
        </p>
      </section>
    </template>
  </main>
</template>
