<script setup lang="ts">
import { computed, nextTick, onMounted, reactive, ref, useTemplateRef, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import MetricCard from '@/components/ui/MetricCard.vue'
import TextField from '@/components/ui/TextField.vue'
import CashierCloseForm from './CashierCloseForm.vue'
import CashMovementRow from './CashMovementRow.vue'
import CashMovementSheet from './CashMovementSheet.vue'
import type { AddCashMovementInput } from './cashier.api'
import { OPENING_LIMITS } from './cashier.model'
import { useCashierStore } from './cashier.store'
import { useOrganizationStore } from '@/Domain/Tenant/organization.store'
import { useApiErrors } from '@/composables/useApiErrors'
import { useQueryOverlay } from '@/composables/useQueryOverlay'
import { ApiErrorCode } from '@/types/apiErrorCode'
import { LoadStatus } from '@/types/loadStatus'
import { formatBRL, formatMoneyInput, parseMoneyInput } from '@/utils/currency'
import { formatDayMonth, fromIsoDate } from '@/utils/date'

const { t } = useI18n()
const store = useCashierStore()
const organization = useOrganizationStore()
const { errorCode, messageKey, businessDate } = useApiErrors()
const movementSheet = useQueryOverlay('movimento')

/** The register changed elsewhere (another tab): what is on the screen is no longer true. */
const OUTDATED_CODES: string[] = [
  ApiErrorCode.CashSessionAlreadyOpen,
  ApiErrorCode.CashSessionNotOpen,
  ApiErrorCode.CashSessionClosed,
  ApiErrorCode.CashMovementNotFound,
]

const fields = reactive({ amount: '', note: '' })
const amountError = ref<string>()
/** Message of the last change the API refused. */
const actionError = ref('')
const isSending = ref(false)
/** A send of an older attempt (or of the previous unit) no longer owns the screen. */
let sends = 0
const isClosing = ref(false)
const form = useTemplateRef<HTMLFormElement>('form')
const movementsTitle = useTemplateRef<HTMLElement>('movementsTitle')
const openingTitle = useTemplateRef<HTMLElement>('openingTitle')
const closeButton = useTemplateRef<InstanceType<typeof BaseButton>>('closeButton')
const retryButton = useTemplateRef<InstanceType<typeof BaseButton>>('retryButton')

const dayOf = (isoDate: string) => formatDayMonth(fromIsoDate(isoDate))

const suggestionHint = computed(() =>
  store.suggestedOpeningInCents > 0
    ? t('cashier.open.suggestionHint', { amount: formatBRL(store.suggestedOpeningInCents) })
    : undefined,
)

const outflowsInCents = computed(() => {
  const session = store.session
  return session ? session.withdrawalsInCents + session.expensesInCents + session.advancesInCents : 0
})

/** One at a time: a reopened session of another day does not take today's sales, so it has its own text. */
const dayWarning = computed(() => {
  const session = store.session
  if (!session?.isFromPreviousDay) return ''
  const key = session.reopenedAt ? 'cashier.reopenedWarning' : 'cashier.overnightWarning'
  return t(key, { date: dayOf(session.businessDate) })
})

function apiMessage(caught: unknown): string {
  const date = businessDate(caught)
  return t(`errors.api.${messageKey(caught)}`, date ? { date: dayOf(date) } : {})
}

/** An empty amount opens with zero. */
function readAmount(): number | null {
  const amount = fields.amount.trim() ? parseMoneyInput(fields.amount) : 0
  if (amount === null) amountError.value = t('cashier.validation.amountRequired')
  else if (amount < 0 || amount > OPENING_LIMITS.maxInCents) amountError.value = t('cashier.validation.amountRange')
  else {
    amountError.value = undefined
    return amount
  }
  return null
}

/** Sends one change at a time. */
async function send(change: () => Promise<void>, takeRefusal: (caught: unknown) => boolean = () => false): Promise<void> {
  const current = ++sends
  isSending.value = true
  try {
    await change()
  } catch (caught) {
    // No await when the refusal is taken: what it shows and the unlocked buttons reach the screen together.
    if (current === sends && !takeRefusal(caught)) await showRefusal(caught)
  } finally {
    if (current === sends) isSending.value = false
  }
}

async function open(): Promise<void> {
  if (isSending.value) return
  actionError.value = ''
  const openingInCents = readAmount()
  if (openingInCents === null) {
    await nextTick()
    form.value?.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus()
    return
  }
  await send(() => store.open({ openingInCents, note: fields.note.trim() || null }))
}

function startMovement(): void {
  actionError.value = ''
  movementSheet.open()
}

/**
 * The sheet's send goes through the screen: the phone's back button can remove the sheet before the answer, and then
 * the screen is the one that stays locked and shows the refusal. `takeRefusal` answers false when the sheet is gone.
 */
async function addMovement(input: AddCashMovementInput, takeRefusal: (caught: unknown) => boolean): Promise<void> {
  actionError.value = ''
  await send(() => store.addMovement(input), takeRefusal)
}

async function removeMovement(id: number): Promise<void> {
  if (isSending.value) return
  actionError.value = ''
  await send(() => store.removeMovement(id))
  await nextTick()
  // The row left with its button: keep the focus in the list.
  if (document.activeElement === document.body) movementsTitle.value?.focus()
}

async function includeUnassigned(): Promise<void> {
  if (isSending.value) return
  actionError.value = ''
  await send(() => store.includeUnassigned())
  await nextTick()
  // The warning left with its button: keep the focus on the screen.
  if (document.activeElement === document.body) movementsTitle.value?.focus()
}

function startClosing(): void {
  actionError.value = ''
  isClosing.value = true
}

async function cancelClosing(): Promise<void> {
  isClosing.value = false
  await nextTick()
  closeButton.value?.$el.focus()
}

/** The button that asked is gone after the load: the focus follows to the opening form, or to "Tentar de novo". */
async function openNext(): Promise<void> {
  await store.load()
  await nextTick()
  if (store.status === LoadStatus.Failed) retryButton.value?.$el.focus()
  else openingTitle.value?.focus()
}

/** An outdated screen is loaded first: loading resets the message. */
async function showRefusal(caught: unknown): Promise<void> {
  const current = sends
  if (OUTDATED_CODES.includes(errorCode(caught))) {
    await store.load()
    await nextTick()
  }
  if (current === sends) actionError.value = apiMessage(caught)
}

watch(
  () => store.status,
  (status) => {
    if (status !== LoadStatus.Ready) return
    fields.amount = formatMoneyInput(store.suggestedOpeningInCents) || '0,00'
    fields.note = ''
    amountError.value = undefined
    actionError.value = ''
    isClosing.value = false
  },
)
watch(
  () => organization.activeUnitId,
  () => {
    sends++
    isSending.value = false
    actionError.value = ''
    if (movementSheet.isOpen.value) movementSheet.close()
    void store.load()
  },
)
onMounted(() => void store.load())
</script>

<template>
  <main class="mx-auto w-full max-w-2xl px-4 pt-6 pb-28">
    <header class="flex items-center gap-3">
      <RouterLink
        to="/painel"
        :aria-label="t('cashier.back')"
        class="flex size-11 shrink-0 items-center justify-center rounded-full bg-surface ring-1 ring-line shadow-soft transition hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
      >
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
          <path d="m15 18-6-6 6-6" />
        </svg>
      </RouterLink>
      <h1 class="min-w-0 flex-1 text-2xl leading-tight">{{ t('cashier.title') }}</h1>
      <BaseButton to="/painel/caixa/historico" variant="secondary" size="lg">{{ t('cashier.history.open') }}</BaseButton>
    </header>

    <p v-if="actionError && store.status === LoadStatus.Ready" class="mt-6 rounded-card bg-danger/10 px-4 py-3 text-sm text-danger ring-1 ring-danger/40" role="alert">
      {{ actionError }}
    </p>

    <div v-if="store.status === LoadStatus.Failed" class="mt-6 grid justify-items-start gap-3 rounded-card bg-danger/10 px-4 py-3 ring-1 ring-danger/40">
      <p class="text-sm text-danger" role="alert">{{ t('cashier.loadFailed') }}</p>
      <BaseButton ref="retryButton" variant="secondary" size="lg" @click="store.load()">{{ t('cashier.retry') }}</BaseButton>
    </div>

    <div v-else-if="store.status !== LoadStatus.Ready" class="mt-6" role="status" aria-busy="true">
      <span class="sr-only">{{ t('cashier.loading') }}</span>
      <div class="h-44 animate-pulse rounded-card bg-surface ring-1 ring-line" aria-hidden="true" />
    </div>

    <template v-else-if="store.session">
      <p v-if="dayWarning" class="mt-6 rounded-card bg-raised px-4 py-3 text-sm text-ink ring-1 ring-line" role="status">
        {{ dayWarning }}
      </p>

      <section class="mt-6 grid grid-cols-2 gap-3">
        <MetricCard class="col-span-2" tone="accent" :label="t('cashier.summary.expected')" :value="formatBRL(store.session.expectedInCents)" />
        <MetricCard :label="t('cashier.summary.inflows')" :value="formatBRL(store.session.suppliesInCents)" />
        <MetricCard :label="t('cashier.summary.outflows')" :value="formatBRL(outflowsInCents)" />
      </section>

      <dl class="mt-4 grid gap-2 rounded-card bg-surface p-4 text-sm ring-1 ring-line shadow-soft">
        <div class="flex items-center justify-between gap-3">
          <dt class="flex items-center gap-2 text-muted">
            <span class="size-2 shrink-0 rounded-full bg-accent" aria-hidden="true" />
            {{ t('cashier.summary.opening') }}
          </dt>
          <dd class="font-bold text-ink tabular-nums">{{ formatBRL(store.session.openingInCents) }}</dd>
        </div>
        <div class="flex items-center justify-between gap-3">
          <dt class="text-muted">{{ t('cashier.summary.cashSales') }}</dt>
          <dd class="font-bold text-ink tabular-nums">{{ formatBRL(store.session.cashSalesInCents) }}</dd>
        </div>
      </dl>

      <!-- While closing, the form shows it. -->
      <p v-if="store.session.cashSalesInCents === 0 && store.unassigned.count === 0 && !isClosing" class="mt-4 rounded-card bg-raised px-4 py-3 text-sm text-ink ring-1 ring-line" role="status">
        {{ t('cashier.noCashSalesHint') }}
      </p>

      <div v-if="store.unassigned.count > 0" class="mt-4 grid gap-3 rounded-card bg-raised px-4 py-3 ring-1 ring-line">
        <p class="text-sm text-ink" role="status">
          {{ t(isClosing ? 'cashier.unassigned.closingWarning' : 'cashier.unassigned.warning', { amount: formatBRL(store.unassigned.totalInCents) }) }}
        </p>
        <BaseButton v-if="!isClosing" variant="secondary" size="lg" block :disabled="isSending" @click="includeUnassigned">
          {{ t('cashier.unassigned.include') }}
        </BaseButton>
      </div>

      <CashierCloseForm v-if="isClosing" class="mt-6" :session="store.session" @cancel="cancelClosing" @refused="showRefusal" />
      <div v-else class="mt-4 grid gap-2">
        <BaseButton size="lg" block elevated :disabled="isSending" @click="startMovement">{{ t('cashier.movement.new') }}</BaseButton>
        <BaseButton ref="closeButton" variant="secondary" size="lg" block :disabled="isSending" @click="startClosing">
          {{ t('cashier.close.title') }}
        </BaseButton>
      </div>

      <section class="mt-8" aria-labelledby="cashier-movements">
        <h2 id="cashier-movements" ref="movementsTitle" tabindex="-1" class="text-xl outline-none">{{ t('cashier.movements.title') }}</h2>
        <ul v-if="store.session.movements?.length" class="mt-4 divide-y divide-line rounded-card bg-surface px-4 ring-1 ring-line shadow-soft">
          <li v-for="movement in store.session.movements" :key="movement.id">
            <CashMovementRow :movement="movement" :removable="!isClosing" :busy="isSending" @remove="removeMovement(movement.id)" />
          </li>
        </ul>
        <p v-else class="mt-4 rounded-card bg-surface px-4 py-8 text-center text-sm text-muted ring-1 ring-line">
          {{ t('cashier.movements.empty') }}
        </p>
      </section>

      <CashMovementSheet
        v-if="movementSheet.isOpen.value"
        :expected-in-cents="store.session.expectedInCents"
        :busy="isSending"
        :send="addMovement"
        @close="movementSheet.close"
      />
    </template>

    <CashierCloseForm v-else-if="store.closedSession" class="mt-6" :session="store.closedSession" @open-next="openNext" />

    <section v-else class="mt-6" aria-labelledby="cashier-open">
      <h2 id="cashier-open" ref="openingTitle" tabindex="-1" class="text-xl outline-none">{{ t('cashier.open.title') }}</h2>
      <form ref="form" class="mt-4 grid gap-3 rounded-card bg-raised p-4 ring-1 ring-line" novalidate @submit.prevent="open">
        <TextField
          v-model="fields.amount"
          inputmode="decimal"
          :placeholder="t('cashier.amountPlaceholder')"
          :label="t('cashier.open.amount')"
          :hint="suggestionHint"
          :error="amountError"
        />
        <TextField v-model="fields.note" :label="t('cashier.open.note')" :maxlength="OPENING_LIMITS.noteMax" />
        <BaseButton class="mt-1" type="submit" size="lg" block elevated :disabled="isSending">
          {{ t('cashier.open.submit') }}
        </BaseButton>
      </form>
    </section>
  </main>
</template>
