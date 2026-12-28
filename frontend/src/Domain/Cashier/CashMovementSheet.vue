<script setup lang="ts">
import { computed, nextTick, onUnmounted, reactive, ref, useTemplateRef, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseSheet from '@/components/ui/BaseSheet.vue'
import ChoiceChips from '@/components/ui/ChoiceChips.vue'
import SelectField from '@/components/ui/SelectField.vue'
import TextField from '@/components/ui/TextField.vue'
import { MOVEMENT_LIMITS, type AddCashMovementInput } from './cashier.api'
import { CashMovementKind } from './cashier.model'
import { useCashierStore } from './cashier.store'
import { useTeamStore } from '@/Domain/Team/team.store'
import { useApiErrors } from '@/composables/useApiErrors'
import { ApiErrorCode } from '@/types/apiErrorCode'
import { parseMoneyInput } from '@/utils/currency'

/** "Novo movimento": money that enters or leaves the open register, besides the sales. */
const props = defineProps<{
  expectedInCents: number
  /** The screen under the sheet is sending a change. */
  busy: boolean
  /** Sends through the screen; `takeRefusal` answers whether the sheet is still here to show it. */
  send: (input: AddCashMovementInput, takeRefusal: (caught: unknown) => boolean) => Promise<void>
}>()
const emit = defineEmits<{ close: [] }>()
const { t } = useI18n()
const store = useCashierStore()
const team = useTeamStore()
const { messageKey, hasErrorCode } = useApiErrors()

const fields = reactive({ kind: CashMovementKind.Supply as CashMovementKind, amount: '', staffId: '', description: '' })
const errors = reactive<{ amount?: string; staffId?: string; description?: string }>({})
const apiError = ref('')
/** The balance would go negative: "Lançar" waits for its second tap. */
const isConfirming = ref(false)
const isSending = ref(false)
/** The register was closed elsewhere: the page under the sheet is no longer true. */
let isOutdated = false
let isGone = false
const form = useTemplateRef<HTMLFormElement>('form')

const kindOptions = computed(() => Object.values(CashMovementKind).map((value) => ({ value, label: t(`cashier.kind.${value}`) })))
const kindHint = computed(() => (fields.kind === CashMovementKind.Supply ? '' : t(`cashier.movement.${fields.kind}Hint`)))
const isAdvance = computed(() => fields.kind === CashMovementKind.Advance)

/** The API refuses an advance to who was removed or is not active in this unit. */
const staffOptions = computed(() =>
  team.members
    .filter((member) => member.active && member.removedAt === null)
    .map((member) => ({ value: String(member.id), label: member.name })),
)
const hasTeamFailed = computed(() => !team.loaded && !team.loading)

function amountErrorOf(amount: number | null): string | undefined {
  if (amount === null) return t('cashier.validation.amountRequired')
  const isInRange = amount >= MOVEMENT_LIMITS.minInCents && amount <= MOVEMENT_LIMITS.maxInCents
  return isInRange ? undefined : t('cashier.validation.movementAmountRange')
}

/** What will be sent, or null with the errors shown. */
function readInput(): AddCashMovementInput | null {
  const amount = parseMoneyInput(fields.amount)
  const description = fields.description.trim()
  errors.amount = amountErrorOf(amount)
  errors.staffId = isAdvance.value && !fields.staffId ? t('cashier.validation.staffRequired') : undefined
  errors.description =
    fields.kind === CashMovementKind.Expense && !description ? t('cashier.validation.descriptionRequired') : undefined
  if (amount === null || errors.amount || errors.staffId || errors.description) return null
  return {
    kind: fields.kind,
    amountInCents: amount,
    description: description || null,
    staffId: isAdvance.value ? Number(fields.staffId) : null,
  }
}

async function focusOn(selector: string): Promise<void> {
  await nextTick()
  form.value?.querySelector<HTMLElement>(selector)?.focus()
}

async function submit(): Promise<void> {
  if (isSending.value) return
  apiError.value = ''
  const input = readInput()
  if (!input) return focusOn('[aria-invalid="true"]')

  const isAboveBalance = input.kind !== CashMovementKind.Supply && input.amountInCents > props.expectedInCents
  if (isAboveBalance && !isConfirming.value) {
    isConfirming.value = true
    return
  }

  isSending.value = true
  let isRefused = false
  await props.send(input, (caught) => {
    if (isGone) return false
    isRefused = true
    apiError.value = t(`errors.api.${messageKey(caught)}`)
    isOutdated = hasErrorCode(caught, ApiErrorCode.CashSessionNotOpen)
    isConfirming.value = false
    isSending.value = false
    return true
  })
  if (!isRefused) {
    emit('close')
    return
  }
  // A disabled button drops the focus: keep it in the sheet.
  await focusOn('[type="submit"]')
}

function cancelConfirmation(): Promise<void> {
  isConfirming.value = false
  return focusOn('[type="submit"]')
}

/** Esc, the X and the overlay wait for the answer: closing now would hide a refusal and invite a second send. */
function dismiss(): void {
  if (!isSending.value) emit('close')
}

watch(fields, () => (isConfirming.value = false))
watch(
  () => fields.kind,
  () => {
    errors.staffId = undefined
    errors.description = undefined
  },
)
onUnmounted(() => {
  isGone = true
  if (isOutdated) void store.load()
})
void team.ensureLoaded()
</script>

<template>
  <BaseSheet :title="t('cashier.movement.new')" @close="dismiss">
    <form
      ref="form"
      class="-mx-1 grid max-h-[70dvh] gap-3 overflow-y-auto overscroll-contain px-1 pb-1"
      novalidate
      @submit.prevent="submit"
    >
      <div>
        <ChoiceChips v-model="fields.kind" :options="kindOptions" :label="t('cashier.movement.kind')" />
        <p v-if="kindHint" class="mt-1.5 pl-2 text-xs text-muted">{{ kindHint }}</p>
      </div>
      <TextField
        v-model="fields.amount"
        inputmode="decimal"
        :placeholder="t('cashier.amountPlaceholder')"
        :label="t('cashier.movement.amount')"
        :error="errors.amount"
      />
      <template v-if="isAdvance">
        <div v-if="hasTeamFailed" class="grid justify-items-start gap-2">
          <p class="text-sm font-semibold text-danger" role="alert">{{ t('cashier.movement.teamFailed') }}</p>
          <BaseButton variant="secondary" size="lg" @click="team.ensureLoaded()">{{ t('cashier.retry') }}</BaseButton>
        </div>
        <SelectField
          v-else
          v-model="fields.staffId"
          :label="t('cashier.movement.staff')"
          :options="staffOptions"
          :placeholder="t('cashier.movement.staffPlaceholder')"
          :error="errors.staffId"
        />
      </template>
      <TextField
        v-model="fields.description"
        :label="t('cashier.movement.description')"
        :maxlength="MOVEMENT_LIMITS.descriptionMax"
        :error="errors.description"
      />
      <p v-if="apiError" class="text-sm font-semibold text-danger" role="alert">{{ apiError }}</p>
      <!-- Always there: a live region only speaks when its text changes. -->
      <p class="text-sm font-semibold text-ink" :class="{ 'sr-only': !isConfirming }" aria-live="polite">
        {{ isConfirming ? t('cashier.movement.negativeConfirm') : '' }}
      </p>
      <div class="grid gap-2">
        <BaseButton type="submit" size="lg" block :disabled="isSending || busy">{{ t('cashier.movement.submit') }}</BaseButton>
        <BaseButton v-if="isConfirming" variant="secondary" size="lg" block :disabled="isSending" @click="cancelConfirmation">
          {{ t('cashier.movement.cancel') }}
        </BaseButton>
      </div>
    </form>
  </BaseSheet>
</template>
