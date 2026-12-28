<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { CashMovementKind, type CashMovement } from './cashier.model'
import BaseButton from '@/components/ui/BaseButton.vue'
import { formatBRL } from '@/utils/currency'

const props = defineProps<{ movement: CashMovement; removable?: boolean; busy?: boolean }>()
const emit = defineEmits<{ remove: [] }>()
const { t } = useI18n()

const isInflow = computed(() => props.movement.kind === CashMovementKind.Supply)
const amount = computed(() => `${isInflow.value ? '+' : '−'}${formatBRL(props.movement.amountInCents)}`)
const detail = computed(() => [props.movement.description, props.movement.staffName].filter(Boolean).join(' · '))
const removeLabel = computed(() =>
  t('cashier.movement.removeLabel', {
    kind: t(`cashier.kind.${props.movement.kind}`),
    amount: formatBRL(props.movement.amountInCents),
  }),
)

/** The first tap asks, the second one removes. */
const isConfirming = ref(false)
const askButton = ref<HTMLButtonElement>()

/** The answer buttons go away: the focus returns to the one that asked. */
function leaveQuestion(): void {
  isConfirming.value = false
  askButton.value?.focus()
}

function confirmRemove(): void {
  leaveQuestion()
  emit('remove')
}
</script>

<template>
  <div class="flex flex-wrap items-center gap-3 py-3">
    <span class="size-2 shrink-0 rounded-full" :class="isInflow ? 'bg-success' : 'bg-danger'" aria-hidden="true" />
    <div class="min-w-0 flex-1">
      <p class="text-sm font-semibold break-words text-ink">{{ t(`cashier.kind.${movement.kind}`) }}</p>
      <p v-if="detail" class="text-xs break-words text-muted">{{ detail }}</p>
    </div>
    <p class="shrink-0 text-sm font-bold text-ink tabular-nums">{{ amount }}</p>
    <button
      v-if="removable"
      ref="askButton"
      type="button"
      :aria-label="removeLabel"
      :aria-expanded="isConfirming"
      class="-mr-2 flex size-11 shrink-0 items-center justify-center rounded-full text-muted transition hover:bg-raised hover:text-ink focus-visible:outline-2 focus-visible:outline-accent"
      @click="isConfirming = !isConfirming"
    >
      <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3" />
      </svg>
    </button>
    <div v-if="removable && isConfirming" class="grid w-full grid-cols-2 gap-2" role="group" :aria-label="t('cashier.movement.removeConfirm')">
      <p class="col-span-2 text-sm font-semibold text-ink">{{ t('cashier.movement.removeConfirm') }}</p>
      <BaseButton variant="danger" size="lg" :disabled="busy" @click="confirmRemove">{{ t('cashier.movement.remove') }}</BaseButton>
      <BaseButton variant="secondary" size="lg" @click="leaveQuestion">{{ t('cashier.movement.cancel') }}</BaseButton>
    </div>
  </div>
</template>
