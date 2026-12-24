<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import TextField from '@/components/ui/TextField.vue'
import ToggleSwitch from '@/components/ui/ToggleSwitch.vue'
import SettingsCard from '@/Domain/Settings/SettingsCard.vue'
import { formatDayMonth, fromIsoDate, toIsoDate } from '@/utils/date'
import { useStaffScheduleStore } from './staffSchedule.store'
import type { NewStaffHourOverride, StaffHourOverride } from './staffSchedule.model'

/** 2. Horário por período: other hours (or closed) for a range of dates; "Remover" brings the weekly hours back. */
defineProps<{ overrides: StaffHourOverride[] }>()
const emit = defineEmits<{ add: [override: NewStaffHourOverride]; remove: [overrideId: number] }>()
const { t } = useI18n()
/** The warning of the period just created lives in the store, next to the list. */
const schedule = useStaffScheduleStore()

const isFormOpen = ref(false)
const showErrors = ref(false)
const form = reactive({
  startsOn: toIsoDate(new Date()),
  endsOn: '',
  isOpen: true,
  opensAt: '09:00',
  closesAt: '18:00',
  hasBreak: false,
  breakStartsAt: '12:00',
  breakEndsAt: '13:00',
  note: '',
})

const endsOn = computed(() => form.endsOn || form.startsOn)
const error = computed(() => {
  if (!form.startsOn) return t('staffHours.overrides.errors.required')
  if (endsOn.value < form.startsOn) return t('staffHours.overrides.errors.order')
  if (!form.isOpen) return ''
  if (!form.opensAt || !form.closesAt || form.closesAt <= form.opensAt) return t('staffHours.overrides.errors.hours')
  if (form.hasBreak && (form.breakEndsAt <= form.breakStartsAt || form.breakStartsAt < form.opensAt || form.breakEndsAt > form.closesAt)) {
    return t('staffHours.overrides.errors.break')
  }
  return ''
})

function period(override: StaffHourOverride): string {
  const start = formatDayMonth(fromIsoDate(override.startsOn))
  return override.startsOn === override.endsOn ? start : `${start} → ${formatDayMonth(fromIsoDate(override.endsOn))}`
}

function summary(override: StaffHourOverride): string {
  if (!override.isOpen) return t('staffHours.overrides.closed')
  const hours = t('staffHours.overrides.openHours', { opensAt: override.opensAt ?? '', closesAt: override.closesAt ?? '' })
  if (!override.breakStartsAt || !override.breakEndsAt) return hours
  return `${hours}, ${t('staffHours.overrides.breakRange', { start: override.breakStartsAt, end: override.breakEndsAt })}`
}

function submit(): void {
  showErrors.value = true
  if (error.value) return
  const withBreak = form.isOpen && form.hasBreak
  emit('add', {
    startsOn: form.startsOn,
    endsOn: endsOn.value,
    isOpen: form.isOpen,
    opensAt: form.isOpen ? form.opensAt : null,
    closesAt: form.isOpen ? form.closesAt : null,
    breakStartsAt: withBreak ? form.breakStartsAt : null,
    breakEndsAt: withBreak ? form.breakEndsAt : null,
    note: form.note.trim() || null,
  })
  isFormOpen.value = false
  showErrors.value = false
  form.note = ''
  form.endsOn = ''
}
</script>

<template>
  <SettingsCard :title="t('staffHours.overrides.title')" :description="t('staffHours.overrides.description')">
    <p
      v-if="schedule.overrideConflicts"
      class="rounded-card bg-danger/10 px-3 py-2 text-sm font-semibold text-danger"
      role="status"
    >
      {{ t('staffHours.overrides.conflict', { count: schedule.overrideConflicts }, schedule.overrideConflicts) }}
    </p>
    <p v-if="overrides.length === 0" class="text-sm text-muted">{{ t('staffHours.overrides.empty') }}</p>
    <ul v-else class="grid gap-2">
      <li v-for="override in overrides" :key="override.id" class="flex items-center gap-3 rounded-card bg-raised px-4 py-3 ring-1 ring-line">
        <div class="min-w-0 flex-1">
          <p class="text-sm font-semibold">{{ period(override) }}: {{ summary(override) }}</p>
          <p v-if="override.note" class="truncate text-xs text-muted">{{ override.note }}</p>
        </div>
        <BaseButton
          variant="ghost"
          size="lg"
          :aria-label="t('staffHours.overrides.removeFor', { period: period(override) })"
          @click="emit('remove', override.id)"
        >
          {{ t('staffHours.overrides.remove') }}
        </BaseButton>
      </li>
    </ul>

    <BaseButton v-if="!isFormOpen" variant="secondary" size="lg" @click="isFormOpen = true">{{ t('staffHours.overrides.add') }}</BaseButton>
    <form v-else class="grid gap-3 rounded-card bg-raised p-4 ring-1 ring-line" novalidate @submit.prevent="submit">
      <div class="grid grid-cols-2 gap-3">
        <TextField v-model="form.startsOn" type="date" :label="t('staffHours.overrides.from')" />
        <TextField v-model="form.endsOn" type="date" :label="t('staffHours.overrides.to')" />
      </div>
      <ToggleSwitch v-model="form.isOpen" :label="t('staffHours.overrides.open')" />
      <template v-if="form.isOpen">
        <div class="grid grid-cols-2 gap-3">
          <TextField v-model="form.opensAt" type="time" step="900" :label="t('staffHours.overrides.opensAt')" />
          <TextField v-model="form.closesAt" type="time" step="900" :label="t('staffHours.overrides.closesAt')" />
        </div>
        <ToggleSwitch v-model="form.hasBreak" :label="t('staffHours.overrides.break')" />
        <div v-if="form.hasBreak" class="grid grid-cols-2 gap-3">
          <TextField v-model="form.breakStartsAt" type="time" step="900" :label="t('staffHours.overrides.breakStartsAt')" />
          <TextField v-model="form.breakEndsAt" type="time" step="900" :label="t('staffHours.overrides.breakEndsAt')" />
        </div>
      </template>
      <TextField v-model="form.note" :label="t('staffHours.overrides.note')" :maxlength="200" />
      <p v-if="showErrors && error" class="text-sm font-semibold text-danger" role="alert">{{ error }}</p>
      <div class="flex gap-2">
        <BaseButton type="submit" size="lg">{{ t('staffHours.overrides.save') }}</BaseButton>
        <BaseButton variant="ghost" size="lg" @click="isFormOpen = false">{{ t('team.cancel') }}</BaseButton>
      </div>
    </form>
  </SettingsCard>
</template>
