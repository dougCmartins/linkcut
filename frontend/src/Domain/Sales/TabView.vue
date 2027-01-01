<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute, useRouter } from 'vue-router'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseCard from '@/components/ui/BaseCard.vue'
import MetricCard from '@/components/ui/MetricCard.vue'
import ProductPicker from './ProductPicker.vue'
import TabItemRow from './TabItemRow.vue'
import TabPaymentForm from './TabPaymentForm.vue'
import { TabItemKind, TabStatus, type TabItem, type TabPayment } from './tab.model'
import { useTabStore } from './tab.store'
import { useApiErrors } from '@/composables/useApiErrors'
import { usePanelAccess } from '@/Dashboard/usePanelAccess'
import { useOrganizationStore } from '@/Domain/Tenant/organization.store'
import { formatBRL } from '@/utils/currency'
import { formatDayMonth, fromIsoDate } from '@/utils/date'

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const store = useTabStore()
const organization = useOrganizationStore()
const { isOwner } = usePanelAccess()
const { messageKey, businessDate } = useApiErrors()

const tabId = computed(() => Number(route.params.id))
const tab = computed(() => (store.current?.id === tabId.value ? store.current : null))
const isOpen = computed(() => tab.value?.status === TabStatus.Open)
const isBusy = ref(false)
const loadError = ref('')
const actionError = ref('')
/** An answer asked before the tab or the unit changed (or the screen was left) no longer owns the screen. */
let sends = 0

const money = (amountInCents: number | null) => (amountInCents === null ? t('sales.hiddenValue') : formatBRL(amountInCents))
/** Negative when more than the total was received: it does not block anything (D11). */
const remaining = computed(() => {
  const { totalInCents = null, paidInCents = null } = tab.value ?? {}
  return totalInCents === null || paidInCents === null ? null : totalInCents - paidInCents
})
const kind = computed(() => t(tab.value?.bookingRequestId === null ? 'sales.list.walkIn' : 'sales.list.appointment'))

/** The service of an appointment stays on its tab. */
const isRemovable = (item: TabItem) => isOpen.value && (item.kind !== TabItemKind.Service || tab.value?.bookingRequestId === null)
const paymentLabel = (payment: TabPayment) =>
  [
    t(`sales.tab.methods.${payment.method}`),
    payment.cardKind && t(`sales.tab.cardKinds.${payment.cardKind}`),
    payment.cardBrand && t(`sales.tab.cardBrands.${payment.cardBrand}`),
  ]
    .filter(Boolean)
    .join(' · ')

/** A refusal of a closed cash session tells the day of that session. */
function errorText(caught: unknown): string {
  const date = businessDate(caught)
  return t(`errors.api.${messageKey(caught)}`, date ? { date: formatDayMonth(fromIsoDate(date)) } : {})
}

function forget(): void {
  sends++
  isBusy.value = false
  loadError.value = ''
  actionError.value = ''
}

async function load(): Promise<void> {
  forget()
  const current = sends
  try {
    await store.loadTab(tabId.value)
  } catch (caught) {
    if (current === sends) loadError.value = errorText(caught)
  }
}

/** One action at a time; `then` only runs when the screen is still the one that asked. */
async function act(action: () => Promise<void>, then?: () => unknown): Promise<void> {
  if (isBusy.value) return
  const current = ++sends
  isBusy.value = true
  actionError.value = ''
  try {
    await action()
    if (current === sends) await then?.()
  } catch (caught) {
    if (current === sends) actionError.value = errorText(caught)
  } finally {
    if (current === sends) isBusy.value = false
  }
}

function discard(): void {
  if (isBusy.value || !window.confirm(t('sales.tab.confirmDiscard'))) return
  void act(
    () => store.discard(tabId.value),
    () => router.push({ name: 'tabs' }),
  )
}

watch(tabId, () => {
  if (route.name === 'tab') void load()
})
watch(
  () => organization.activeUnitId,
  (unit, previous) => {
    forget()
    if (unit === null) return
    // A tab belongs to one unit: after a switch there is nothing of it to show.
    if (previous !== null) void router.replace(isOwner.value ? { name: 'tabs' } : '/painel')
    else void load()
  },
)
onBeforeUnmount(() => sends++)
onMounted(() => void load())
</script>

<template>
  <main class="mx-auto w-full max-w-2xl px-4 pt-6 pb-28">
    <header class="flex items-center gap-3">
      <RouterLink
        :to="isOwner ? '/painel/comandas' : '/painel'"
        :aria-label="t('sales.tab.back')"
        class="flex size-11 shrink-0 items-center justify-center rounded-full bg-surface ring-1 ring-line shadow-soft transition hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
      >
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
          <path d="m15 18-6-6 6-6" />
        </svg>
      </RouterLink>
      <div class="min-w-0 flex-1">
        <h1 class="truncate text-2xl leading-tight">{{ tab ? (tab.clientName ?? kind) : t('sales.title') }}</h1>
        <p v-if="tab" class="truncate text-xs text-muted">
          {{ [tab.clientName === null ? null : kind, formatDayMonth(fromIsoDate(tab.date))].filter(Boolean).join(' · ') }}
        </p>
      </div>
    </header>

    <div v-if="loadError" class="mt-6 grid justify-items-start gap-3 rounded-card bg-danger/10 px-4 py-3 ring-1 ring-danger/40">
      <p class="text-sm text-danger" role="alert">{{ loadError }}</p>
      <BaseButton variant="secondary" size="lg" @click="load">{{ t('sales.tab.retry') }}</BaseButton>
    </div>

    <div v-else-if="!tab" class="mt-6" role="status" aria-busy="true">
      <span class="sr-only">{{ t('sales.tab.loading') }}</span>
      <div class="h-44 animate-pulse rounded-card bg-surface ring-1 ring-line" aria-hidden="true" />
    </div>

    <div v-else class="mt-6 grid grid-cols-1 gap-4">
      <p v-if="!isOpen" class="rounded-card bg-surface px-4 py-3 text-sm font-semibold text-ink ring-1 ring-line">
        {{ t('sales.tab.closedStatus') }}
      </p>

      <div class="grid grid-cols-2 gap-3">
        <MetricCard :label="t('sales.tab.total')" :value="money(tab.totalInCents)" />
        <MetricCard :label="t('sales.tab.remaining')" :value="money(remaining)" />
      </div>

      <p v-if="actionError" class="rounded-card bg-danger/10 px-3 py-2 text-sm font-semibold text-danger" role="alert">
        {{ actionError }}
      </p>

      <BaseCard class="grid grid-cols-1 gap-3 p-4">
        <h2 class="text-base">{{ t('sales.tab.itemsTitle') }}</h2>
        <p v-if="!tab.items.length" class="text-sm text-muted">{{ t('sales.tab.noItems') }}</p>
        <ul v-else class="divide-y divide-line">
          <TabItemRow
            v-for="item in tab.items"
            :key="item.id"
            :item="item"
            :removable="isRemovable(item)"
            :disabled="isBusy"
            @remove="act(() => store.removeItem(tabId, item.id))"
          />
        </ul>
        <ProductPicker v-if="isOpen" :disabled="isBusy" @add="(productId) => act(() => store.addProduct(tabId, productId))" />
      </BaseCard>

      <BaseCard class="grid grid-cols-1 gap-3 p-4">
        <h2 class="text-base">{{ t('sales.tab.paymentsTitle') }}</h2>
        <p v-if="!tab.payments.length" class="text-sm text-muted">{{ t('sales.tab.noPayments') }}</p>
        <ul v-else class="divide-y divide-line">
          <li v-for="payment in tab.payments" :key="payment.id" class="flex items-center justify-between gap-3 py-2 text-sm text-ink">
            <span class="min-w-0 break-words">{{ paymentLabel(payment) }}</span>
            <span class="shrink-0 font-bold tabular-nums">{{ money(payment.amountInCents) }}</span>
          </li>
        </ul>
        <TabPaymentForm
          v-if="isOpen"
          :key="`${tab.id}-${tab.payments.length}`"
          :disabled="isBusy"
          @submit="(payment) => act(() => store.addPayment(tabId, payment))"
        />
      </BaseCard>

      <template v-if="isOpen">
        <BaseButton size="lg" block :disabled="isBusy" @click="act(() => store.close(tabId))">{{ t('sales.tab.close') }}</BaseButton>
        <BaseButton v-if="isOwner" variant="danger" size="lg" block :disabled="isBusy" @click="discard">
          {{ t('sales.tab.discard') }}
        </BaseButton>
      </template>
      <BaseButton v-else-if="isOwner" variant="secondary" size="lg" block :disabled="isBusy" @click="act(() => store.reopen(tabId))">
        {{ t('sales.tab.reopen') }}
      </BaseButton>
    </div>
  </main>
</template>
