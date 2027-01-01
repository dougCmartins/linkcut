<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import TextField from '@/components/ui/TextField.vue'
import ToggleSwitch from '@/components/ui/ToggleSwitch.vue'
import type { TabItemChange } from './tab.api'
import type { TabItem } from './tab.model'
import { formatMoneyInput, parseMoneyInput } from '@/utils/currency'

/** Courtesy, discount and value of one item (owner only). One change per action, as the API takes them. */
const props = defineProps<{ item: TabItem; disabled: boolean }>()
const emit = defineEmits<{ change: [change: TabItemChange] }>()
const { t } = useI18n()

/** The discount of a courtesy is not typed by anyone: offering it would turn the courtesy into a plain discount. */
const discountText = () => (props.item.isCourtesy ? '' : formatMoneyInput(props.item.discountInCents ?? 0))
/** The value of the line is what is charged plus what was taken off. */
const valueText = () => formatMoneyInput((props.item.chargedInCents ?? 0) + (props.item.discountInCents ?? 0))

const discount = ref(discountText())
const value = ref(valueText())
const wasDiscountSubmitted = ref(false)
const wasValueSubmitted = ref(false)

/** A saved change refills the fields in place, without remounting them (the focus stays). */
watch([() => props.item.isCourtesy, () => props.item.discountInCents, () => props.item.chargedInCents], () => {
  discount.value = discountText()
  value.value = valueText()
  wasDiscountSubmitted.value = false
  wasValueSubmitted.value = false
})

/** Only the shape is checked here: the API decides how big a discount may be. */
function cents(text: string): number | null {
  const parsed = parseMoneyInput(text)
  return parsed !== null && parsed >= 0 ? parsed : null
}
const discountInCents = computed(() => cents(discount.value))
const chargedInCents = computed(() => cents(value.value))

/**
 * A field left as it was filled asks for nothing: sending it would still undo a courtesy or a discount, and with it the
 * commission of the line. "30" over a filled "30,00" is the same amount, so it is left alone too.
 */
const isUntouched = (text: string, filled: string) => text === filled || (cents(text) !== null && cents(text) === cents(filled))

function submitDiscount(): void {
  if (isUntouched(discount.value, discountText())) return
  wasDiscountSubmitted.value = true
  if (discountInCents.value !== null && !props.disabled) emit('change', { discountInCents: discountInCents.value })
}

function submitValue(): void {
  if (isUntouched(value.value, valueText())) return
  wasValueSubmitted.value = true
  if (chargedInCents.value !== null && !props.disabled) emit('change', { chargedInCents: chargedInCents.value })
}
</script>

<template>
  <div class="grid grid-cols-1 gap-3">
    <ToggleSwitch
      :label="t('sales.tab.courtesy')"
      :model-value="item.isCourtesy"
      @update:model-value="(isCourtesy: boolean) => emit('change', { isCourtesy })"
    />
    <form class="grid grid-cols-1 gap-2" novalidate @submit.prevent="submitDiscount">
      <TextField
        v-model="discount"
        :label="t('sales.tab.itemDiscount')"
        :placeholder="t('sales.tab.amountPlaceholder')"
        inputmode="decimal"
        :error="wasDiscountSubmitted && discountInCents === null ? t('sales.tab.valueInvalid') : undefined"
      />
      <BaseButton type="submit" variant="secondary" size="lg" block :disabled="disabled">
        {{ t('sales.tab.saveItemDiscount') }}
      </BaseButton>
    </form>
    <form class="grid grid-cols-1 gap-2" novalidate @submit.prevent="submitValue">
      <TextField
        v-model="value"
        :label="t('sales.tab.itemValue')"
        :placeholder="t('sales.tab.amountPlaceholder')"
        inputmode="decimal"
        :error="wasValueSubmitted && chargedInCents === null ? t('sales.tab.valueInvalid') : undefined"
      />
      <BaseButton type="submit" variant="secondary" size="lg" block :disabled="disabled">
        {{ t('sales.tab.saveItemValue') }}
      </BaseButton>
    </form>
  </div>
</template>
