<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import { capitalize, formatLongDate, fromIsoDate } from '@/utils/date'

/** The day on screen and the way to the others. While a day loads, nothing else can be asked. */
const props = defineProps<{
  /** "YYYY-MM-DD" as answered by the API; null until the first answer. */
  date: string | null
  loading: boolean
}>()

const emit = defineEmits<{ previous: []; today: []; next: [] }>()

const { t } = useI18n()

const dayLabel = computed(() => (props.date ? capitalize(formatLongDate(fromIsoDate(props.date))) : ''))
</script>

<template>
  <nav :aria-label="t('agendaGrid.dayNav')">
    <p class="min-h-6 text-center font-display font-bold text-ink" aria-live="polite">{{ dayLabel }}</p>
    <div class="mt-2 grid grid-cols-3 justify-items-center gap-2">
      <BaseButton variant="text" size="lg" :aria-label="t('agendaGrid.previousDay')" :disabled="loading || !date" @click="emit('previous')">
        <span aria-hidden="true">←</span>{{ t('agendaGrid.previous') }}
      </BaseButton>
      <BaseButton variant="text" size="lg" :aria-label="t('agendaGrid.today')" :disabled="loading" @click="emit('today')">
        {{ t('agendaGrid.today') }}
      </BaseButton>
      <BaseButton variant="text" size="lg" :aria-label="t('agendaGrid.nextDay')" :disabled="loading || !date" @click="emit('next')">
        {{ t('agendaGrid.next') }}<span aria-hidden="true">→</span>
      </BaseButton>
    </div>
  </nav>
</template>
