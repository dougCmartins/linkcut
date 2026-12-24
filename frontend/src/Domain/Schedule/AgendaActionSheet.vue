<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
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
import { AppointmentStatus } from '@/types/appointmentStatus'
import AgendaSeriesCancel from './AgendaSeriesCancel.vue'
import { isAlreadyAnswered, useAgendaGridStore } from './agendaGrid.store'
import type { AgendaSheet } from './agendaSheetTarget'
import type { SeriesRange } from './appointmentNew.api'
import { agendaStatusStyle } from './agendaStatusStyle'
import { buildCancellationMessage, buildSeriesCancellationMessage } from './appointmentMessage'

/** Actions on the grid: book or block a free time, unblock a block, or see, answer and cancel an appointment or its series. */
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

/** '' on a past day of the unit: nothing can be booked there. */
const bookHere = computed(() => {
  if (props.sheet.mode !== 'block' || (store.today && props.date < store.today)) return ''
  return `/painel/agenda/novo?staff=${props.sheet.column.staffId}&date=${props.date}&time=${props.sheet.time}`
})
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
const acceptedHere = computed(() => Boolean(appointment.value) && store.isAccepted(appointment.value!.id))
const rejectedHere = computed(() => Boolean(appointment.value) && store.isRejected(appointment.value!.id))
const status = computed(() => {
  if (cancelledStatus.value) return cancelledStatus.value
  const shown = appointment.value?.status
  return shown === AppointmentStatus.Pending && acceptedHere.value ? AppointmentStatus.Confirmed : shown
})
const canAnswer = computed(
  () => Boolean(appointment.value?.canAnswer) && status.value === AppointmentStatus.Pending && !rejectedHere.value,
)
/** A request just confirmed here is cancellable by whoever confirmed it. */
const canCancel = computed(
  () => !canAnswer.value && !rejectedHere.value && !cancelledStatus.value && (Boolean(appointment.value?.canCancel) || acceptedHere.value),
)
const isBusy = computed(() => Boolean(appointment.value) && store.isSending(appointment.value!.id))
const failure = computed(() => (appointment.value ? store.failures.get(appointment.value.id) : undefined))
const isConfirmingCancel = ref(false)
const isConfirmingReject = ref(false)
/** What the series cancel waiting for its second tap will cancel; '' when none waits. */
const seriesWarning = ref('')
const seriesResult = computed(() => (appointment.value ? store.seriesResultOf(appointment.value.id) : undefined))

// One cancellation waits for its second tap at a time.
watch(seriesWarning, (warning) => {
  if (warning) isConfirmingCancel.value = false
})

/** Outside the buttons: some screen readers do not read a live region inside one. */
const confirmPrompt = computed(() => {
  // Different texts: a live region only speaks when its text changes.
  if (seriesWarning.value) return `${t('agendaGrid.sheet.confirmCancel')}. ${seriesWarning.value}`
  if (isConfirmingCancel.value) return t(appointment.value?.seriesId ? 'agendaGrid.sheet.confirmCancelThis' : 'agendaGrid.sheet.confirmCancel')
  return isConfirmingReject.value ? t('agendaGrid.sheet.confirmReject') : ''
})

const content = ref<HTMLElement>()

// A button that is disabled while sending, or gone with the answer, drops the focus: keep it in the sheet.
watch(
  () => isBusy.value || isSending.value,
  (busy) => {
    if (busy || !content.value || (document.activeElement && document.activeElement !== document.body)) return
    // Only the WhatsApp link: "Agendar aqui" would leave the screen on Enter.
    const next = content.value.querySelector<HTMLElement>('[data-notify]') ?? content.value.closest<HTMLElement>('[role="dialog"]')
    next?.focus()
  },
  { flush: 'post' },
)

/** Only after cancelling here: an appointment the client cancelled gets no "we cancelled" message. */
const notifyUrl = computed(() => {
  const booked = appointment.value
  const series = seriesResult.value
  if (!booked?.clientWhatsapp || (!cancelledStatus.value && !series?.cancelled)) return ''
  const translate = (key: string, params: Record<string, string>) => t(key, params)
  const who = { clientName: booked.clientName, time: booked.startsAt, barbershopName: settings.profile.name }
  const message = cancelledStatus.value
    ? buildCancellationMessage(translate, { ...who, date: props.date })
    : buildSeriesCancellationMessage(translate, { ...who, ...series!.range, cancelled: series!.cancelled, kept: series!.kept })
  return buildWhatsappUrl(booked.clientWhatsapp, message)
})

/** The first tap asks to confirm, the second one cancels. The store keeps the answer if the sheet is closed. */
function cancel(): void {
  if (!appointment.value) return
  if (!isConfirmingCancel.value) {
    seriesWarning.value = ''
    isConfirmingCancel.value = true
    return
  }
  isConfirmingCancel.value = false
  void store.cancel(appointment.value, props.date)
}

function cancelSeries(range: SeriesRange): void {
  if (appointment.value) void store.cancelSeries(appointment.value, props.date, range)
}

function accept(): void {
  if (!appointment.value) return
  isConfirmingReject.value = false
  void store.accept(appointment.value, props.date)
}

/** Two taps, like the cancellation. */
function reject(): void {
  if (!appointment.value || isBusy.value) return
  if (!isConfirmingReject.value) {
    isConfirmingReject.value = true
    return
  }
  isConfirmingReject.value = false
  void store.reject(appointment.value, props.date)
}

// A refusal shown here has been seen: the grid does not repeat it. If the appointment left the grid, the sheet
// closed by itself and the page still has to tell it.
onBeforeUnmount(() => {
  const id = appointment.value?.id
  if (id === undefined) return
  const hasLeftGrid = store.grid && !store.grid.columns.some((column) => column.appointments.some((item) => item.id === id))
  if (!hasLeftGrid) store.failures.delete(id)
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
    <div ref="content" class="-mx-1 grid max-h-[70dvh] gap-3 overflow-y-auto overscroll-contain px-1 pb-1" data-testid="agenda-sheet-content">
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
          <BaseButton v-if="bookHere" variant="secondary" size="lg" block :to="bookHere">{{ t('agendaGrid.sheet.bookHere') }}</BaseButton>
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
        <p class="text-sm font-semibold text-muted" role="status">{{ t(agendaStatusStyle[status!].labelKey) }}</p>
        <p v-if="failure" class="text-sm font-semibold text-danger" role="alert">
          {{ t(isAlreadyAnswered(failure) ? 'agendaGrid.alreadyAnswered' : `errors.api.${messageKey(failure.error)}`) }}
        </p>
        <p class="sr-only" aria-live="polite" data-testid="agenda-sheet-prompt">{{ confirmPrompt }}</p>
        <!-- Keys: a button that answers is never reused as the one that cancels. -->
        <div v-if="canAnswer" key="answer" class="grid gap-2">
          <BaseButton size="lg" block :disabled="isBusy" @click="accept">{{ t('agendaGrid.sheet.accept') }}</BaseButton>
          <BaseButton variant="danger" size="lg" block :disabled="isBusy" @click="reject">
            {{ t(isConfirmingReject ? 'agendaGrid.sheet.confirmReject' : 'agendaGrid.sheet.reject') }}
          </BaseButton>
        </div>
        <BaseButton v-if="canCancel" key="cancel" variant="danger" size="lg" block :disabled="isBusy" @click="cancel">
          {{
            t(
              isConfirmingCancel
                ? 'agendaGrid.sheet.confirmCancel'
                : sheet.appointment.seriesId
                  ? 'agendaGrid.sheet.cancelThis'
                  : 'agendaGrid.sheet.cancel',
            )
          }}
        </BaseButton>
        <AgendaSeriesCancel
          v-if="canCancel && sheet.appointment.seriesId"
          key="series"
          v-model:warning="seriesWarning"
          :date="date"
          :busy="isBusy"
          :result="seriesResult"
          @confirm="cancelSeries"
        />
        <p class="text-sm font-semibold" :class="{ 'sr-only': !seriesResult }" aria-live="polite" data-testid="agenda-sheet-series-result">
          {{ seriesResult ? t('agendaGrid.series.result', { cancelled: seriesResult.cancelled, kept: seriesResult.kept }) : '' }}
        </p>
        <BaseButton v-if="notifyUrl" variant="secondary" size="lg" block :href="notifyUrl" data-notify>
          {{ t('agendaGrid.sheet.notify') }}
        </BaseButton>
      </template>
    </div>
  </BaseSheet>
</template>
