<script setup lang="ts">
import { computed, nextTick, onMounted, reactive, ref, useTemplateRef, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import TextField from '@/components/ui/TextField.vue'
import { CLOSING_LIMITS, type CloseCashierInput } from './cashier.api'
import { CashSessionStatus, type CashSession } from './cashier.model'
import { useCashierStore } from './cashier.store'
import { useApiErrors } from '@/composables/useApiErrors'
import { ApiErrorCode } from '@/types/apiErrorCode'
import { formatBRL, parseMoneyInput } from '@/utils/currency'

/** Closes an open session with the counted money; given the closed one, shows how it ended. */
const props = defineProps<{ session: CashSession }>()
/** `refused`: the register is no longer open, so the page has to be loaded again. */
const emit = defineEmits<{ cancel: []; refused: [caught: unknown]; openNext: [] }>()
const { t } = useI18n()
const store = useCashierStore()
const { messageKey, hasErrorCode } = useApiErrors()

const fields = reactive({ counted: '', carryOver: '', note: '' })
const errors = reactive<{ counted?: string; carryOver?: string }>({})
const apiError = ref('')
const isConfirming = ref(false)
const isSending = ref(false)
const title = useTemplateRef<HTMLElement>('title')
const form = useTemplateRef<HTMLFormElement>('form')

const isClosed = computed(() => props.session.status === CashSessionStatus.Closed)

function differenceText(inCents: number): string {
  if (inCents === 0) return t('cashier.close.matches')
  return t(inCents > 0 ? 'cashier.close.over' : 'cashier.close.short', { amount: formatBRL(Math.abs(inCents)) })
}

const typedDifference = computed(() => {
  const counted = parseMoneyInput(fields.counted)
  return counted === null || counted < 0 ? '' : differenceText(counted - props.session.expectedInCents)
})

const results = computed(() => [
  { label: t('cashier.summary.expected'), inCents: props.session.expectedInCents },
  { label: t('cashier.close.counted'), inCents: props.session.countedInCents ?? 0 },
  { label: t('cashier.close.carryOver'), inCents: props.session.carryOverInCents ?? 0 },
])

const isInRange = (amount: number) => amount >= 0 && amount <= CLOSING_LIMITS.maxInCents

/** An empty count is an error, not zero. */
function countedErrorOf(counted: number | null): string | undefined {
  if (counted === null) return t('cashier.validation.countedRequired')
  return isInRange(counted) ? undefined : t('cashier.validation.countedRange')
}

function carryOverErrorOf(carryOver: number | null, counted: number | null): string | undefined {
  if (carryOver === null) return t('cashier.validation.amountRequired')
  if (counted !== null && carryOver > counted) return t('cashier.validation.carryOverAboveCount')
  return isInRange(carryOver) ? undefined : t('cashier.validation.countedRange')
}

/** What will be sent, or null with the errors shown. */
function readInput(): CloseCashierInput | null {
  const counted = parseMoneyInput(fields.counted)
  const carryOver = fields.carryOver.trim() ? parseMoneyInput(fields.carryOver) : 0
  errors.counted = countedErrorOf(counted)
  errors.carryOver = carryOverErrorOf(carryOver, counted)
  if (counted === null || carryOver === null || errors.counted || errors.carryOver) return null
  return { countedInCents: counted, carryOverInCents: carryOver, note: fields.note.trim() || null }
}

async function focusOn(selector: string): Promise<void> {
  await nextTick()
  form.value?.querySelector<HTMLElement>(selector)?.focus()
}

function ask(): Promise<void> {
  apiError.value = ''
  isConfirming.value = readInput() !== null
  return focusOn(isConfirming.value ? '[role="group"]' : '[aria-invalid="true"]')
}

function cancelConfirmation(): Promise<void> {
  isConfirming.value = false
  return focusOn('[type="submit"]')
}

async function close(): Promise<void> {
  const input = readInput()
  if (!input || isSending.value) return
  isSending.value = true
  try {
    await store.close(input)
  } catch (caught) {
    if (hasErrorCode(caught, ApiErrorCode.CashSessionNotOpen)) {
      emit('refused', caught)
      return
    }
    apiError.value = t(`errors.api.${messageKey(caught)}`)
    isSending.value = false
    await cancelConfirmation()
  }
}

watch(fields, () => (isConfirming.value = false))
// The button that brought here is gone: the focus follows to the new content.
onMounted(() => title.value?.focus())
</script>

<template>
  <section aria-labelledby="cashier-close">
    <h2 id="cashier-close" ref="title" tabindex="-1" class="text-xl outline-none">
      {{ t(isClosed ? 'cashier.close.done' : 'cashier.close.title') }}
    </h2>

    <template v-if="isClosed">
      <p class="mt-4 text-sm font-semibold text-ink" role="status">{{ differenceText(session.differenceInCents ?? 0) }}</p>
      <dl class="mt-4 grid gap-2 rounded-card bg-surface p-4 text-sm ring-1 ring-line shadow-soft">
        <div v-for="result in results" :key="result.label" class="flex items-center justify-between gap-3">
          <dt class="text-muted">{{ result.label }}</dt>
          <dd class="font-bold text-ink tabular-nums">{{ formatBRL(result.inCents) }}</dd>
        </div>
      </dl>
      <BaseButton class="mt-4" size="lg" block elevated @click="emit('openNext')">{{ t('cashier.close.openNext') }}</BaseButton>
    </template>

    <form v-else ref="form" class="mt-4 grid gap-3 rounded-card bg-raised p-4 ring-1 ring-line" novalidate @submit.prevent="ask">
      <p v-if="session.cashSalesInCents === 0" class="text-sm text-ink" role="status">{{ t('cashier.noCashSalesHint') }}</p>
      <div>
        <TextField
          v-model="fields.counted"
          inputmode="decimal"
          placeholder="0,00"
          :label="t('cashier.close.counted')"
          :error="errors.counted"
        />
        <p class="pl-2 text-sm font-semibold text-ink" :class="{ 'mt-1.5': typedDifference }" aria-live="polite">{{ typedDifference }}</p>
      </div>
      <TextField
        v-model="fields.carryOver"
        inputmode="decimal"
        placeholder="0,00"
        :label="t('cashier.close.carryOver')"
        :error="errors.carryOver"
      />
      <TextField v-model="fields.note" :label="t('cashier.close.note')" :maxlength="CLOSING_LIMITS.noteMax" />
      <p v-if="apiError" class="text-sm font-semibold text-danger" role="alert">{{ apiError }}</p>

      <div v-if="isConfirming" key="confirm" class="grid gap-2 outline-none" role="group" tabindex="-1" :aria-label="t('cashier.close.confirm')">
        <p class="text-sm font-semibold text-ink">{{ t('cashier.close.confirm') }}</p>
        <BaseButton size="lg" block :disabled="isSending" @click="close">{{ t('cashier.close.submit') }}</BaseButton>
        <BaseButton variant="secondary" size="lg" block :disabled="isSending" @click="cancelConfirmation">
          {{ t('cashier.close.cancel') }}
        </BaseButton>
      </div>
      <div v-else key="ask" class="grid gap-2">
        <BaseButton type="submit" size="lg" block>{{ t('cashier.close.title') }}</BaseButton>
        <BaseButton variant="secondary" size="lg" block @click="emit('cancel')">{{ t('cashier.close.cancel') }}</BaseButton>
      </div>
    </form>
  </section>
</template>
