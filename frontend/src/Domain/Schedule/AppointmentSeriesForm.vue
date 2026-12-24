<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import ChoiceChips from '@/components/ui/ChoiceChips.vue'
import TextField from '@/components/ui/TextField.vue'
import ToggleSwitch from '@/components/ui/ToggleSwitch.vue'
import { useApiErrors } from '@/composables/useApiErrors'
import { formatLongDate, fromIsoDate } from '@/utils/date'
import { MAX_OCCURRENCES, MIN_OCCURRENCES, type SeriesPeriodicity, type SeriesResult } from './appointmentNew.model'

/**
 * "Repetir" of the new appointment screen: switch, periodicity and quantity (2 to 12). With a `result` it shows the
 * dates booked and the ones skipped, each with its reason. `blocked` (fit-in on) disables the whole group.
 */
const props = defineProps<{ blocked: boolean; result?: SeriesResult | null }>()
const repeat = defineModel<boolean>('repeat', { required: true })
const periodicity = defineModel<SeriesPeriodicity>('periodicity', { required: true })
const occurrences = defineModel<number>('occurrences', { required: true })

const { t } = useI18n()
const { codeMessageKey } = useApiErrors()

const options = computed(() => [
  { value: 'weekly' as const, label: t('appointmentSeries.weekly') },
  { value: 'biweekly' as const, label: t('appointmentSeries.biweekly') },
])
const quantity = computed<string>({
  get: () => String(occurrences.value),
  set: (value) => (occurrences.value = Number(value)),
})
const quantityIsValid = computed(
  () => Number.isInteger(occurrences.value) && occurrences.value >= MIN_OCCURRENCES && occurrences.value <= MAX_OCCURRENCES,
)
const day = (date: string) => formatLongDate(fromIsoDate(date))
const reason = (code: string) => t(`errors.api.${codeMessageKey(code)}`)
const hint = computed(() => (props.blocked ? t('appointmentSeries.repeatBlockedByFitIn') : t('appointmentSeries.repeatHint')))
</script>

<template>
  <section v-if="result" class="grid gap-3" aria-live="polite">
    <div>
      <h3 class="text-base">{{ t('appointmentSeries.createdDates') }}</h3>
      <ul class="mt-1 grid gap-1 text-sm">
        <li v-for="booking in result.created" :key="booking.id">{{ day(booking.date) }}, {{ booking.time }}</li>
      </ul>
    </div>
    <div v-if="result.skipped.length > 0">
      <h3 class="text-base">{{ t('appointmentSeries.skippedDates') }}</h3>
      <ul class="mt-1 grid gap-1 text-sm text-muted">
        <li v-for="item in result.skipped" :key="item.date">
          {{ t('appointmentSeries.skippedItem', { day: day(item.date), reason: reason(item.code) }) }}
        </li>
      </ul>
    </div>
  </section>

  <fieldset v-else :disabled="blocked" class="grid min-w-0 gap-3 border-0 p-0">
    <!-- Only the disabled control fades: the hint says why and stays readable. -->
    <ToggleSwitch v-model="repeat" :class="{ 'opacity-60': blocked }" :label="t('appointmentSeries.repeat')" />
    <p class="text-xs text-muted">{{ hint }}</p>
    <template v-if="repeat && !blocked">
      <ChoiceChips v-model="periodicity" :options="options" :label="t('appointmentSeries.periodicity')" />
      <TextField
        v-model="quantity"
        type="number"
        inputmode="numeric"
        :label="t('appointmentSeries.occurrences')"
        :hint="t('appointmentSeries.occurrencesHint')"
        :min="MIN_OCCURRENCES"
        :max="MAX_OCCURRENCES"
        step="1"
        :error="quantityIsValid ? undefined : t('appointmentSeries.occurrencesHint')"
      />
      <!-- The field draws the error; this announces it. -->
      <p v-if="!quantityIsValid" class="sr-only" role="alert">{{ t('appointmentSeries.occurrencesHint') }}</p>
    </template>
  </fieldset>
</template>
