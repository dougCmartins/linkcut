<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import ChoiceChips from '@/components/ui/ChoiceChips.vue'
import TextField from '@/components/ui/TextField.vue'
import { DiscountMode, type TabDiscount } from './tab.api'
import { formatMoneyInput, parseMoneyInput } from '@/utils/currency'

/** Discount of the whole tab, in money or percent (owner only). */
const props = defineProps<{ discountInCents: number; disabled: boolean }>()
const emit = defineEmits<{ submit: [discount: TabDiscount] }>()
const { t } = useI18n()

const mode = ref<DiscountMode>(DiscountMode.Amount)
const text = ref(formatMoneyInput(props.discountInCents))
const wasSubmitted = ref(false)
const isPercent = computed(() => mode.value === DiscountMode.Percent)
const modes = computed(() => Object.values(DiscountMode).map((value) => ({ value, label: t(`sales.tab.discountModes.${value}`) })))

/** The percent range is the API's; how big a money discount may be is left to it. */
const discount = computed<TabDiscount | null>(() => {
  if (isPercent.value) {
    const percent = Number(text.value.trim())
    return Number.isInteger(percent) && percent >= 1 && percent <= 100 ? { percent } : null
  }
  const cents = parseMoneyInput(text.value)
  return cents !== null && cents >= 0 ? { discountInCents: cents } : null
})
const errorText = computed(() => {
  if (!wasSubmitted.value || discount.value) return undefined
  return t(isPercent.value ? 'sales.tab.percentInvalid' : 'sales.tab.valueInvalid')
})

/** Money typed for one mode means something else in the other. */
watch(mode, () => {
  text.value = ''
  wasSubmitted.value = false
})

/** The tab may change by another path (e.g. a removed item shrinks the discount): the money field follows it. */
watch(
  () => props.discountInCents,
  (cents) => {
    if (!isPercent.value) text.value = formatMoneyInput(cents)
  },
)

function submit(): void {
  wasSubmitted.value = true
  if (discount.value && !props.disabled) emit('submit', discount.value)
}
</script>

<template>
  <form class="grid grid-cols-1 gap-3" novalidate @submit.prevent="submit">
    <ChoiceChips v-model="mode" :label="t('sales.tab.discountMode')" :options="modes" />
    <TextField
      v-model="text"
      :label="t(isPercent ? 'sales.tab.discountPercent' : 'sales.tab.discountAmount')"
      :inputmode="isPercent ? 'numeric' : 'decimal'"
      :error="errorText"
    />
    <BaseButton type="submit" variant="secondary" size="lg" block :disabled="disabled">{{ t('sales.tab.applyDiscount') }}</BaseButton>
  </form>
</template>
