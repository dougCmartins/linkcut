<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseSheet from '@/components/ui/BaseSheet.vue'
import TextField from '@/components/ui/TextField.vue'
import { useApiErrors } from '@/composables/useApiErrors'
import { createStaffBlock, deleteStaffBlock } from '@/Domain/Team/staffSchedule.api'
import { capitalize, formatLongDate, fromIsoDate } from '@/utils/date'
import { fromMinutes, toMinutes } from '@/utils/time'
import type { AgendaSheet } from './agendaSheetTarget'

/** Actions on a time of the grid: block a free one, or unblock a block. */
const props = defineProps<{
  sheet: AgendaSheet
  /** "YYYY-MM-DD": the day of the loaded grid. */
  date: string
  /** A callback, not an event: it must run even if the sheet was closed while sending. */
  done: (conflictingBookings: number | null) => void
}>()
const emit = defineEmits<{ close: [] }>()

const { t } = useI18n()
const { messageKey } = useApiErrors()

const DEFAULT_MINUTES = 30
const LAST_MINUTE = 24 * 60 - 1

const initialStart = props.sheet.mode === 'block' ? props.sheet.time : ''
const startTime = ref(initialStart)
const endTime = ref(initialStart && fromMinutes(Math.min(toMinutes(initialStart) + DEFAULT_MINUTES, LAST_MINUTE)))
const note = ref('')

const showErrors = ref(false)
const isSending = ref(false)
const apiError = ref<unknown>(null)

const day = computed(() => capitalize(formatLongDate(fromIsoDate(props.date))))
const formError = computed(() => {
  if (!startTime.value || !endTime.value) return t('agendaGrid.sheet.timesRequired')
  return endTime.value <= startTime.value ? t('team.agenda.errors.blockOrder') : ''
})

/** One request at a time; on failure the sheet stays open with the message. */
async function send(request: () => Promise<number | null>): Promise<void> {
  if (isSending.value) return
  const { done } = props
  isSending.value = true
  apiError.value = null
  try {
    done(await request())
  } catch (caught) {
    apiError.value = caught
  } finally {
    isSending.value = false
  }
}

function save(): void {
  showErrors.value = true
  if (formError.value) return
  const { date, sheet } = props
  void send(async () => {
    const created = await createStaffBlock(sheet.column.staffId, {
      startsAt: `${date} ${startTime.value}`,
      endsAt: `${date} ${endTime.value}`,
      recurrence: null,
      weekdays: null,
      note: note.value,
    })
    return created.conflictingBookings
  })
}

function unblock(): void {
  const { sheet } = props
  if (sheet.mode !== 'unblock') return
  void send(async () => {
    await deleteStaffBlock(sheet.column.staffId, sheet.block.id)
    return null
  })
}
</script>

<template>
  <BaseSheet :title="t(sheet.mode === 'block' ? 'agendaGrid.sheet.blockTitle' : 'agendaGrid.sheet.unblockTitle')" @close="emit('close')">
    <div class="-mx-1 grid max-h-[70dvh] gap-3 overflow-y-auto overscroll-contain px-1 pb-1" data-testid="agenda-sheet-content">
      <p class="text-sm text-muted">{{ t('agendaGrid.sheet.when', { staff: sheet.column.staffName, day }) }}</p>

      <form v-if="sheet.mode === 'block'" class="grid gap-3" novalidate @submit.prevent="save">
        <div class="grid grid-cols-2 gap-3">
          <TextField v-model="startTime" type="time" step="900" :label="t('team.agenda.blocks.startTime')" />
          <TextField v-model="endTime" type="time" step="900" :label="t('team.agenda.blocks.endTime')" />
        </div>
        <TextField v-model="note" :label="t('team.agenda.blocks.note')" :maxlength="200" />
        <p v-if="showErrors && formError" class="text-sm font-semibold text-danger" role="alert">{{ formError }}</p>
        <p v-if="apiError" class="text-sm font-semibold text-danger" role="alert">{{ t(`errors.api.${messageKey(apiError)}`) }}</p>
        <!-- The actions of a free time: more can be stacked here. -->
        <div class="grid gap-2">
          <BaseButton type="submit" size="lg" block :disabled="isSending">{{ t('agendaGrid.sheet.save') }}</BaseButton>
        </div>
      </form>

      <template v-else>
        <p class="font-display text-lg font-bold">
          {{ t('agendaGrid.sheet.interval', { start: sheet.block.startsAt, end: sheet.block.endsAt }) }}
        </p>
        <p v-if="sheet.block.note" class="text-sm text-muted">{{ sheet.block.note }}</p>
        <p v-if="sheet.block.recurring" class="text-sm font-semibold text-danger">{{ t('agendaGrid.sheet.weekly') }}</p>
        <p v-if="sheet.block.multiDay" class="text-sm font-semibold text-danger">{{ t('agendaGrid.sheet.multiDay') }}</p>
        <p v-if="apiError" class="text-sm font-semibold text-danger" role="alert">{{ t(`errors.api.${messageKey(apiError)}`) }}</p>
        <BaseButton variant="danger" size="lg" block :disabled="isSending" @click="unblock">
          {{ t('team.agenda.blocks.unblock') }}
        </BaseButton>
      </template>
    </div>
  </BaseSheet>
</template>
