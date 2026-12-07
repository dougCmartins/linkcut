<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { http } from '@/http/client'
import { formatBRL } from '@/utils/currency'

/**
 * "Filial anterior" (docs/decisoes/0003 P4): what the barber earned at a unit they left, until that unit closes the
 * period. Read only. Shows nothing when there is none (or the barber may not see their commission).
 */
interface PreviousUnit {
  unit_id: number
  unit_name: string
  total_amount_in_cents: number | null
  entries: { date: string; amount_in_cents: number | null }[]
}

const { t } = useI18n()
const units = ref<PreviousUnit[]>([])

onMounted(async () => {
  try {
    units.value = (await http<PreviousUnit[]>('/finance/commission/previous-units')).data
  } catch {
    units.value = []
  }
})
</script>

<template>
  <section v-if="units.length" class="rounded-card bg-surface p-4 ring-1 ring-line" :aria-label="t('commission.previousUnits.title')">
    <h2 class="text-lg">{{ t('commission.previousUnits.title') }}</h2>
    <p class="mt-1 text-xs text-muted">{{ t('commission.previousUnits.hint') }}</p>
    <div v-for="unit in units" :key="unit.unit_id" class="mt-3">
      <p class="text-sm font-semibold">
        {{ t('commission.previousUnits.total', { unit: unit.unit_name, value: formatBRL(unit.total_amount_in_cents ?? 0) }) }}
      </p>
      <ul class="mt-1 space-y-1 text-xs text-muted">
        <li v-for="(entry, index) in unit.entries" :key="index">{{ entry.date }} · {{ formatBRL(entry.amount_in_cents ?? 0) }}</li>
      </ul>
    </div>
  </section>
</template>
