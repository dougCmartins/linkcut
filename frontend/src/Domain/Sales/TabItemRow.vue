<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import type { TabItem } from './tab.model'
import { formatBRL } from '@/utils/currency'

defineProps<{ item: TabItem; removable: boolean; disabled: boolean }>()
defineEmits<{ remove: [] }>()
const { t } = useI18n()
</script>

<template>
  <li class="flex items-center gap-3 py-2">
    <span class="min-w-0 flex-1 break-words text-sm text-ink">
      <span v-if="item.quantity > 1" class="font-bold">{{ t('sales.tab.quantity', { count: item.quantity }) }}</span>
      {{ item.name }}
    </span>
    <span class="shrink-0 text-sm font-bold text-ink tabular-nums">
      {{ item.chargedInCents === null ? t('sales.hiddenValue') : formatBRL(item.chargedInCents) }}
    </span>
    <BaseButton
      v-if="removable"
      class="shrink-0"
      variant="text"
      size="lg"
      :disabled="disabled"
      :aria-label="t('sales.tab.removeItem', { name: item.name })"
      @click="$emit('remove')"
    >
      {{ t('sales.tab.remove') }}
    </BaseButton>
  </li>
</template>
