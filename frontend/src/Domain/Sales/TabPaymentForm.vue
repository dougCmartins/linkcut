<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import ChoiceChips from '@/components/ui/ChoiceChips.vue'
import SelectField from '@/components/ui/SelectField.vue'
import TextField from '@/components/ui/TextField.vue'
import type { NewTabPayment } from './tab.api'
import { CardBrand, CardKind, PaymentMethod } from './tab.model'
import { parseMoneyInput } from '@/utils/currency'

/** One payment received. The screen remounts the form after it is recorded, which empties it. */
defineProps<{ disabled: boolean }>()
const emit = defineEmits<{ submit: [payment: NewTabPayment] }>()
const { t } = useI18n()

/** Same limit as the API: R$ 100.000,00. */
const MAX_AMOUNT_IN_CENTS = 10_000_000

const method = ref<PaymentMethod>(PaymentMethod.Cash)
const cardKind = ref<CardKind | ''>('')
const cardBrand = ref('')
const amount = ref('')
const wasSubmitted = ref(false)

const isCard = computed(() => method.value === PaymentMethod.Card)
const amountInCents = computed(() => {
  const cents = parseMoneyInput(amount.value)
  return cents !== null && cents > 0 && cents <= MAX_AMOUNT_IN_CENTS ? cents : null
})

const methods = computed(() => Object.values(PaymentMethod).map((value) => ({ value, label: t(`sales.tab.methods.${value}`) })))
const kinds = computed(() =>
  Object.values(CardKind).map((value) => ({ value: value as CardKind | '', label: t(`sales.tab.cardKinds.${value}`) })),
)
const brands = computed(() => Object.values(CardBrand).map((value) => ({ value, label: t(`sales.tab.cardBrands.${value}`) })))

function submit(): void {
  wasSubmitted.value = true
  if (amountInCents.value === null) return
  if (!isCard.value) {
    emit('submit', { method: method.value, amountInCents: amountInCents.value })
    return
  }
  if (!cardKind.value || !cardBrand.value) return
  emit('submit', {
    method: method.value,
    amountInCents: amountInCents.value,
    cardKind: cardKind.value,
    cardBrand: cardBrand.value as CardBrand,
  })
}
</script>

<template>
  <form class="grid grid-cols-1 gap-3" novalidate @submit.prevent="submit">
    <ChoiceChips v-model="method" :label="t('sales.tab.method')" :options="methods" />
    <template v-if="isCard">
      <div>
        <ChoiceChips v-model="cardKind" :label="t('sales.tab.cardKind')" :options="kinds" />
        <p v-if="wasSubmitted && !cardKind" class="mt-1.5 pl-2 text-xs text-danger" role="alert">
          {{ t('sales.tab.cardKindRequired') }}
        </p>
      </div>
      <SelectField
        v-model="cardBrand"
        :label="t('sales.tab.cardBrand')"
        :placeholder="t('sales.tab.cardBrandPlaceholder')"
        :options="brands"
        :error="wasSubmitted && !cardBrand ? t('sales.tab.cardBrandRequired') : undefined"
      />
    </template>
    <TextField
      v-model="amount"
      :label="t('sales.tab.amount')"
      :placeholder="t('sales.tab.amountPlaceholder')"
      inputmode="decimal"
      :error="wasSubmitted && amountInCents === null ? t('sales.tab.amountInvalid') : undefined"
    />
    <BaseButton type="submit" variant="secondary" size="lg" block :disabled="disabled">{{ t('sales.tab.addPayment') }}</BaseButton>
  </form>
</template>
