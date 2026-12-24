<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import ChoiceChips from '@/components/ui/ChoiceChips.vue'
import TextField from '@/components/ui/TextField.vue'
import type { SeriesRange } from './appointmentNew.api'
import { formatLongDate, fromIsoDate } from '@/utils/date'

/**
 * "Cancelar a série…" of the agenda sheet: all of it or a period, confirmed on the second tap.
 * The sheet owns the confirmation, to announce it and keep only one pending.
 */
const props = defineProps<{
  /** "YYYY-MM-DD": the day of the occurrence, where a period starts by default. */
  date: string
  busy: boolean
  /** A new object for each cancellation done: the choice closes. */
  result?: object
}>()
const emit = defineEmits<{ confirm: [range: SeriesRange] }>()
/** What the second tap will cancel; '' while the first one is still due. */
const warning = defineModel<string>('warning', { required: true })

const { t } = useI18n()

const isOpen = ref(false)
const scope = ref<'all' | 'period'>('all')
const from = ref(props.date)
const to = ref('')
const showErrors = ref(false)
const hasHalfDate = ref(false)
const form = ref<HTMLFormElement>()

const options = computed(() => [
  { value: 'all' as const, label: t('agendaGrid.series.all') },
  { value: 'period' as const, label: t('agendaGrid.series.period') },
])

const formError = computed(() => {
  if (scope.value === 'all') return ''
  if (hasHalfDate.value) return t('agendaGrid.series.incomplete')
  if (!from.value) return t('agendaGrid.series.fromRequired')
  return to.value && to.value < from.value ? t('agendaGrid.series.order') : ''
})

function toggle(): void {
  isOpen.value = !isOpen.value
  warning.value = ''
}

function describeScope(): string {
  if (scope.value === 'all') return t('agendaGrid.series.scopeAll')
  const day = (date: string) => formatLongDate(fromIsoDate(date))
  return to.value
    ? t('agendaGrid.series.scopeBetween', { from: day(from.value), to: day(to.value) })
    : t('agendaGrid.series.scopeFrom', { from: day(from.value) })
}

function submit(): void {
  if (props.busy) return
  showErrors.value = true
  // A half-typed date has an empty value, the same as no date: only the field itself knows.
  hasHalfDate.value = [...form.value!.querySelectorAll<HTMLInputElement>('input[type="date"]')].some((input) => input.validity.badInput)
  if (formError.value) {
    warning.value = ''
    return
  }
  if (!warning.value) {
    warning.value = t('agendaGrid.series.warning', { scope: describeScope() })
    return
  }
  warning.value = ''
  emit('confirm', scope.value === 'all' ? {} : { fromDate: from.value, toDate: to.value || undefined })
}

// The second tap confirms what was on screen at the first one.
watch([scope, from, to], () => {
  warning.value = ''
  hasHalfDate.value = false
})
watch(
  () => props.result,
  () => (isOpen.value = false),
)
</script>

<template>
  <div class="grid gap-3">
    <BaseButton variant="ghost" size="lg" block :aria-expanded="isOpen" @click="toggle">{{ t('agendaGrid.series.cancel') }}</BaseButton>
    <form v-if="isOpen" ref="form" class="grid gap-3" novalidate @submit.prevent="submit">
      <ChoiceChips v-model="scope" :options="options" :label="t('agendaGrid.series.which')" />
      <div v-if="scope === 'period'" class="grid grid-cols-2 gap-3">
        <TextField v-model="from" type="date" :label="t('agendaGrid.series.from')" />
        <TextField v-model="to" type="date" :label="t('agendaGrid.series.to')" :min="from" />
      </div>
      <p v-if="showErrors && formError" class="text-sm font-semibold text-danger" role="alert">{{ formError }}</p>
      <!-- The sheet's live region speaks it; here it is for the eyes. -->
      <p v-if="warning" class="text-sm font-semibold text-danger" aria-hidden="true" data-testid="agenda-series-warning">{{ warning }}</p>
      <BaseButton type="submit" variant="danger" size="lg" block :disabled="busy">
        {{ t(warning ? 'agendaGrid.sheet.confirmCancel' : 'agendaGrid.series.confirm') }}
      </BaseButton>
    </form>
  </div>
</template>
