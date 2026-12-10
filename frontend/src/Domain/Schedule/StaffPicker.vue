<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import HorizontalScroller from '@/components/ui/HorizontalScroller.vue'
import StaffCard from './StaffCard.vue'
import type { PublicStaff } from './booking.model'

/**
 * "Escolha o barbeiro": portrait cards — "Qualquer um disponível" (default, null) then one per barber.
 * While the list for the chosen services loads, placeholders keep the row's height (no layout shift).
 */
defineProps<{ staff: PublicStaff[]; isLoading: boolean; label: string }>()
const selected = defineModel<number | null>({ required: true })
const { t } = useI18n()

const ANY_KEY = 'any'
</script>

<template>
  <div v-if="isLoading" class="flex gap-3 pt-2 pb-2" aria-hidden="true">
    <span
      v-for="index in Math.max(2, staff.length + 1)"
      :key="index"
      class="aspect-[3/4] w-[min(9.5rem,calc(50%-0.375rem))] shrink-0 animate-pulse rounded-card bg-raised"
    />
  </div>
  <HorizontalScroller
    v-else
    :label="label"
    :selected-key="selected === null ? ANY_KEY : String(selected)"
    class="-mx-2 -mb-6 gap-3 px-2.5 pt-2 pb-8"
  >
    <StaffCard
      :key="ANY_KEY"
      variant="any"
      :name="t('booking.staff.any')"
      :caption="t('booking.staff.anyCaption')"
      :selected="selected === null"
      @select="selected = null"
    />
    <StaffCard
      v-for="member in staff"
      :key="String(member.id)"
      :name="member.name"
      :avatar="member.avatar"
      :selected="selected === member.id"
      @select="selected = member.id"
    />
  </HorizontalScroller>
</template>
