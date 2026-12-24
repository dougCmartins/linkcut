<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseSheet from '@/components/ui/BaseSheet.vue'
import TextField from '@/components/ui/TextField.vue'
import { useApiErrors } from '@/composables/useApiErrors'
import { useSettingsStore } from '@/Domain/Settings/settings.store'
import { createStaffBlock, deleteStaffBlock } from '@/Domain/Team/staffSchedule.api'
import { capitalize, formatLongDate, fromIsoDate } from '@/utils/date'
import { buildWhatsappUrl } from '@/utils/phone'
import { fromMinutes, toMinutes } from '@/utils/time'
import { useAgendaGridStore } from './agendaGrid.store'
import type { AgendaSheet } from './agendaSheetTarget'
import { agendaStatusStyle } from './agendaStatusStyle'
import { buildCancellationMessage } from './appointmentMessage'

/** Actions on the grid: block a free time, unblock a block, or see and cancel an appointment. */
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
const store = useAgendaGridStore()
const settings = useSettingsStore()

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

const appointment = computed(() => (props.sheet.mode === 'appointment' ? props.sheet.appointment : null))
const cancelledStatus = computed(() => (appointment.value ? store.cancelledStatusOf(appointment.value.id) : undefined))
const status = computed(() => cancelledStatus.value ?? appointment.value?.status)
const canCancel = computed(() => Boolean(appointment.value?.canCancel) && !cancelledStatus.value)
const isCancelling = computed(() => Boolean(appointment.value) && store.isCancelling(appointment.value!.id))
const cancelFailure = computed(() => (appointment.value ? store.cancelFailures.get(appointment.value.id) : undefined))
const isConfirming = ref(false)

/** Only after cancelling here: an appointment the client cancelled gets no "we cancelled" message. */
const notifyUrl = computed(() => {
  const booked = appointment.value
  if (!booked?.clientWhatsapp || !cancelledStatus.value) return ''
  const message = buildCancellationMessage((key, params) => t(key, params), {
    clientName: booked.clientName,
    date: props.date,
    time: booked.startsAt,
    barbershopName: settings.profile.name,
  })
  return buildWhatsappUrl(booked.clientWhatsapp, message)
})

/** The first tap asks to confirm, the second one cancels. The store keeps the answer if the sheet is closed. */
function cancel(): void {
  if (!appointment.value) return
  if (!isConfirming.value) {
    isConfirming.value = true
    return
  }
  isConfirming.value = false
  void store.cancel(appointment.value, props.date)
}

// A refusal shown here has been seen: the grid does not repeat it.
onBeforeUnmount(() => {
  if (appointment.value) store.cancelFailures.delete(appointment.value.id)
})
</script>

<template>
  <BaseSheet
    :title="
      t(
        sheet.mode === 'block'
          ? 'agendaGrid.sheet.blockTitle'
          : sheet.mode === 'unblock'
            ? 'agendaGrid.sheet.unblockTitle'
            : 'agendaGrid.sheet.appointmentTitle',
      )
    "
    @close="emit('close')"
  >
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

      <template v-else-if="sheet.mode === 'unblock'">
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

      <template v-else>
        <p class="font-display text-lg font-bold">{{ sheet.appointment.clientName }}</p>
        <p class="text-sm">{{ sheet.appointment.serviceName }}</p>
        <p class="text-sm">{{ t('agendaGrid.sheet.interval', { start: sheet.appointment.startsAt, end: sheet.appointment.endsAt }) }}</p>
        <p class="text-sm font-semibold text-muted">{{ t(agendaStatusStyle[status!].labelKey) }}</p>
        <p v-if="cancelFailure" class="text-sm font-semibold text-danger" role="alert">
          {{ t(`errors.api.${messageKey(cancelFailure.error)}`) }}
        </p>
        <BaseButton v-if="canCancel" variant="danger" size="lg" block :disabled="isCancelling" @click="cancel">
          <span aria-live="polite">{{ t(isConfirming ? 'agendaGrid.sheet.confirmCancel' : 'agendaGrid.sheet.cancel') }}</span>
        </BaseButton>
        <BaseButton v-if="notifyUrl" variant="secondary" size="lg" block :href="notifyUrl">
          {{ t('agendaGrid.sheet.notify') }}
        </BaseButton>
      </template>
    </div>
  </BaseSheet>
</template>
