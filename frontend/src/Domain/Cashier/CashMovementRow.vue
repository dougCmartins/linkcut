<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { CashMovementKind, type CashMovement } from './cashier.model'
import { formatBRL } from '@/utils/currency'

const props = defineProps<{ movement: CashMovement }>()
const { t } = useI18n()

const isInflow = computed(() => props.movement.kind === CashMovementKind.Supply)
const amount = computed(() => `${isInflow.value ? '+' : '−'}${formatBRL(props.movement.amountInCents)}`)
const detail = computed(() => [props.movement.description, props.movement.staffName].filter(Boolean).join(' · '))
</script>

<template>
  <div class="flex items-center gap-3 py-3">
    <span class="size-2 shrink-0 rounded-full" :class="isInflow ? 'bg-success' : 'bg-danger'" aria-hidden="true" />
    <div class="min-w-0 flex-1">
      <p class="text-sm font-semibold break-words text-ink">{{ t(`cashier.kind.${movement.kind}`) }}</p>
      <p v-if="detail" class="text-xs break-words text-muted">{{ detail }}</p>
    </div>
    <p class="shrink-0 text-sm font-bold text-ink tabular-nums">{{ amount }}</p>
  </div>
</template>
