<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import TabItemEditor from './TabItemEditor.vue'
import type { TabItemChange } from './tab.api'
import type { TabItem } from './tab.model'
import { formatBRL } from '@/utils/currency'

defineProps<{ item: TabItem; removable: boolean; editable: boolean; disabled: boolean }>()
defineEmits<{ remove: []; change: [change: TabItemChange] }>()
const { t } = useI18n()
const isEditing = ref(false)
</script>

<template>
  <li class="flex flex-wrap items-center gap-x-3 py-2">
    <span class="min-w-32 flex-1 break-words text-sm text-ink">
      <span v-if="item.quantity > 1" class="font-bold">{{ t('sales.tab.quantity', { count: item.quantity }) }}</span>
      {{ item.name }}
      <span v-if="item.isCourtesy" class="block text-xs text-muted">{{ t('sales.tab.courtesy') }}</span>
      <span v-else-if="item.discountInCents" class="block text-xs text-muted">
        {{ t('sales.tab.discounted', { value: formatBRL(item.discountInCents) }) }}
      </span>
    </span>
    <span class="shrink-0 text-sm font-bold text-ink tabular-nums">
      {{ item.chargedInCents === null ? t('sales.hiddenValue') : formatBRL(item.chargedInCents) }}
    </span>
    <div v-if="editable || removable" class="ml-auto flex shrink-0">
      <BaseButton
        v-if="editable"
        variant="text"
        size="lg"
        :aria-expanded="isEditing"
        :aria-label="t('sales.tab.editItem', { name: item.name })"
        @click="isEditing = !isEditing"
      >
        {{ t('sales.tab.edit') }}
      </BaseButton>
      <BaseButton
        v-if="removable"
        variant="text"
        size="lg"
        :disabled="disabled"
        :aria-label="t('sales.tab.removeItem', { name: item.name })"
        @click="$emit('remove')"
      >
        {{ t('sales.tab.remove') }}
      </BaseButton>
    </div>
    <TabItemEditor
      v-if="editable && isEditing"
      class="w-full pt-2"
      :item="item"
      :disabled="disabled"
      @change="(change) => $emit('change', change)"
    />
  </li>
</template>
