<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute } from 'vue-router'
import BaseButton from '@/components/ui/BaseButton.vue'
import TextField from '@/components/ui/TextField.vue'
import ToggleSwitch from '@/components/ui/ToggleSwitch.vue'
import { useApiErrors } from '@/composables/useApiErrors'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import { useSettingsStore } from '@/Domain/Settings/settings.store'
import { useTeamStore } from '@/Domain/Team/team.store'
import { formatBRL } from '@/utils/currency'
import { capitalize, formatLongDate, fromIsoDate, nextDays, toIsoDate } from '@/utils/date'
import { isValidWhatsappNumber, buildWhatsappUrl } from '@/utils/phone'
import { formatDuration } from '@/utils/time'
import AppointmentServiceOption from './AppointmentServiceOption.vue'
import ClientFields from './ClientFields.vue'
import DayPicker from './DayPicker.vue'
import ServiceCard from './ServiceCard.vue'
import StaffPicker from './StaffPicker.vue'
import TimeSlotPicker from './TimeSlotPicker.vue'
import AppointmentSeriesForm from './AppointmentSeriesForm.vue'
import { buildAppointmentMessage } from './appointmentMessage'
import { useAgendaGridStore } from './agendaGrid.store'
import { useAppointmentNewStore } from './appointmentNew.store'
import { MAX_OCCURRENCES, MIN_OCCURRENCES, type ClientSuggestion } from './appointmentNew.model'
import type { PublicStaff } from './booking.model'

/**
 * Panel screen to book a client: one-off appointment (free times of the barber) or fit-in (owner only: free hour,
 * ignores clashes and working hours). The barber books only for themself; prices show only to who may see them.
 * The query (`staff`, `date`, `time`, sent by the agenda grid) pre-fills the form.
 */
const { t } = useI18n()
const { messageKey } = useApiErrors()
const auth = useAuthStore()
const team = useTeamStore()
const settings = useSettingsStore()
const store = useAppointmentNewStore()
const agenda = useAgendaGridStore()
const route = useRoute()

const isOwner = computed(() => auth.user?.role === 'owner')
const myStaff = computed(() => team.members.find((staff) => staff.userId === auth.user?.id) ?? null)
// Same rule as the dashboard; a barber with no team record counts as without the key.
const canSeePrices = computed(() => isOwner.value || Boolean(myStaff.value?.permissions.seePrices))

const services = computed(() => settings.schedule.services)
/** The day asked by the query; the panel books past the public booking window, so it may not be in `windowDays`. */
const askedDate = ref('')
/** The time asked by the query, chosen once it is known to be free, until the user picks a day or a time. */
const askedTime = ref('')

const windowDays = computed(() => nextDays(Math.max(1, settings.schedule.bookingWindowDays)))
const outsideWindow = computed(() => askedDate.value !== '' && !windowDays.value.some((day) => toIsoDate(day) === askedDate.value))
const days = computed(() => (outsideWindow.value ? [...windowDays.value, fromIsoDate(askedDate.value)] : windowDays.value))
const staffOptions = computed<PublicStaff[]>(() =>
  team.members
    .filter((member) => member.active && !member.pendingInvite && member.removedAt === null)
    .map((member) => ({ id: member.id, name: member.name, avatar: member.avatar })),
)
const fixedStaffName = computed(() => myStaff.value?.name ?? '')

const form = computed(() => store.form)
const staffModel = computed<number | null>({
  get: () => form.value.staffId || null,
  set: (value) => (store.form.staffId = value ?? 0),
})
const isLoadingBase = computed(() => !settings.isLoaded || !team.loaded)
const chosenServices = computed(() => services.value.filter((service) => form.value.serviceIds.includes(service.id)))
const totalMinutes = computed(() => chosenServices.value.reduce((sum, service) => sum + service.durationMinutes, 0))
const totalCents = computed(() => chosenServices.value.reduce((sum, service) => sum + (service.priceInCents ?? 0), 0))
const summary = computed(() =>
  canSeePrices.value
    ? t('booking.total', { duration: formatDuration(totalMinutes.value), price: formatBRL(totalCents.value) })
    : t('appointmentNew.totalDuration', { duration: formatDuration(totalMinutes.value) }),
)
const errorMessage = computed(() => (store.error ? t(`errors.api.${messageKey(store.error)}`) : ''))
const canPickTime = computed(() => form.value.staffId > 0 && form.value.serviceIds.length > 0 && form.value.date !== '')
const seriesIsValid = computed(
  () => !store.repeat || (Number.isInteger(store.occurrences) && store.occurrences >= MIN_OCCURRENCES && store.occurrences <= MAX_OCCURRENCES),
)
const canSubmit = computed(
  () =>
    canPickTime.value &&
    form.value.time !== '' &&
    form.value.clientName.trim() !== '' &&
    isValidWhatsappNumber(form.value.clientWhatsapp) &&
    seriesIsValid.value &&
    !store.isSubmitting,
)

function toggleService(serviceId: string): void {
  const ids = store.form.serviceIds
  store.form.serviceIds = ids.includes(serviceId) ? ids.filter((id) => id !== serviceId) : [...ids, serviceId]
}

function pickDay(date: string): void {
  askedTime.value = ''
  store.form.date = date
}

function pickTime(time: string): void {
  askedTime.value = ''
  store.form.time = time
}

/** What the screen says about the asked time while it is not the chosen one. */
const askedTimeHint = computed(() => {
  if (!askedTime.value || form.value.fitIn || form.value.time === askedTime.value || store.isLoadingTimes) return ''
  if (!canPickTime.value) return t('appointmentNew.askedTime', { time: askedTime.value })
  const times = store.freeTimes
  return times?.isOpen && !times.times.includes(askedTime.value) ? t('appointmentNew.askedTimeTaken', { time: askedTime.value }) : ''
})

/** A value of the query, or '' when it is missing or repeated. */
const queryText = (key: string) => (typeof route.query[key] === 'string' ? (route.query[key] as string) : '')

/** Invalid values are ignored (a refused day drops its time too); only the owner takes the professional of the query. */
function fillFromQuery(): void {
  const staffId = Number(queryText('staff'))
  if (isOwner.value && staffOptions.value.some((staff) => staff.id === staffId)) store.form.staffId = staffId

  const date = queryText('date')
  const isRealDay = /^\d{4}-\d{2}-\d{2}$/.test(date) && toIsoDate(fromIsoDate(date)) === date
  // The unit's today, when the grid told it: the device clock may be in another zone.
  const isAccepted = isRealDay && date >= (agenda.today ?? toIsoDate(new Date()))
  if (isAccepted) {
    askedDate.value = date
    store.form.date = date
  }

  const time = date && !isAccepted ? '' : queryText('time')
  if (/^([01]\d|2[0-3]):[0-5]\d$/.test(time)) askedTime.value = time
}

function pickClient(_client: ClientSuggestion): void {
  store.suggestions = []
}

async function submit(): Promise<void> {
  if (!canSubmit.value) return
  await store.submit()
}

const whatsappUrl = computed(() => {
  const created = store.seriesResult?.created[0] ?? store.created
  if (!created || !created.clientWhatsapp) return ''
  const message = buildAppointmentMessage((key, params) => t(key, params), {
    clientName: created.clientName,
    date: created.date,
    time: created.time,
    barbershopName: settings.profile.name,
    seriesDates: store.seriesResult?.created.map((booking) => booking.date),
  })
  return buildWhatsappUrl(created.clientWhatsapp, message)
})

// A fit-in cannot repeat (the API refuses it): turning it on turns "Repetir" off.
watch(
  () => form.value.fitIn,
  (isFitIn) => {
    if (isFitIn) store.repeat = false
  },
)

// Any change in who, what or when drops the chosen time; the free times are looked up again (not in fit-in).
// The lookups run one after the other and a stale one is dropped, so an old answer never replaces the current list.
const lookupKey = () => [form.value.staffId, form.value.date, form.value.serviceIds.join(','), form.value.fitIn].join('|')
let lookups: Promise<void> = Promise.resolve()
watch(lookupKey, (key) => {
  store.form.time = ''
  store.freeTimes = null
  // A fit-in takes any hour.
  if (form.value.fitIn) store.form.time = askedTime.value
  if (store.created || store.seriesResult || form.value.fitIn || !canPickTime.value) return
  lookups = lookups.then(async () => {
    if (key !== lookupKey()) return
    await store.loadFreeTimes(() => key !== lookupKey())
    if (key !== lookupKey()) store.freeTimes = null
    else if (store.freeTimes?.times.includes(askedTime.value)) store.form.time = askedTime.value
  })
})

const createdDay = computed(() => (store.created ? formatLongDate(fromIsoDate(store.created.date)) : ''))

/** Clears the screen for the next client; the barber keeps being the professional. */
function startOver(): void {
  store.reset()
  askedDate.value = ''
  askedTime.value = ''
  if (!isOwner.value && myStaff.value) store.form.staffId = myStaff.value.id
}

watch(myStaff, (staff) => {
  if (!isOwner.value && staff) store.form.staffId = staff.id
}, { immediate: true })

onMounted(async () => {
  startOver()
  await Promise.all([settings.ensureLoaded(), team.ensureLoaded()])
  if (!isOwner.value && myStaff.value) store.form.staffId = myStaff.value.id
  fillFromQuery()
})
</script>

<template>
  <main class="mx-auto w-full max-w-lg px-4 pt-6 pb-32">
    <RouterLink :to="{ name: 'dashboard' }" class="inline-flex min-h-11 items-center text-sm font-semibold text-accent">
      ← {{ t('appointmentNew.back') }}
    </RouterLink>
    <h1 class="mt-2 text-2xl leading-tight">{{ t('appointmentNew.title') }}</h1>

    <p v-if="errorMessage" class="mt-4 rounded-card bg-danger/10 px-3 py-2 text-sm font-semibold text-danger" role="alert">{{ errorMessage }}</p>
    <p v-if="isLoadingBase" class="mt-10 text-center text-sm text-muted" role="status">{{ t('team.loading') }}</p>

    <section v-else-if="store.seriesResult" class="mt-6 grid gap-4 rounded-card bg-surface p-5 ring-1 ring-line shadow-soft" aria-live="polite">
      <h2 class="text-lg">{{ t('appointmentSeries.created') }}</h2>
      <p class="text-sm break-words">
        {{
          t('appointmentSeries.createdCount', {
            count: store.seriesResult.created.length,
            client: store.seriesResult.created[0]?.clientName ?? '',
            time: store.seriesResult.created[0]?.time ?? '',
          })
        }}
      </p>
      <AppointmentSeriesForm v-model:repeat="store.repeat" v-model:periodicity="store.periodicity" v-model:occurrences="store.occurrences" :blocked="false" :result="store.seriesResult" />
      <BaseButton v-if="whatsappUrl" :href="whatsappUrl" size="lg" block>{{ t('appointmentNew.notifyWhatsapp') }}</BaseButton>
      <BaseButton variant="secondary" size="lg" block @click="startOver">{{ t('appointmentNew.another') }}</BaseButton>
    </section>

    <section v-else-if="store.created" class="mt-6 grid gap-4 rounded-card bg-surface p-5 ring-1 ring-line shadow-soft" aria-live="polite">
      <h2 class="text-lg">{{ t('appointmentNew.created') }}</h2>
      <p class="text-sm break-words">
        {{ t('appointmentNew.createdSummary', { client: store.created.clientName, day: createdDay, time: store.created.time }) }}
      </p>
      <p v-if="canSeePrices && store.created.priceInCents !== null" class="text-sm font-bold">{{ formatBRL(store.created.priceInCents) }}</p>
      <BaseButton v-if="whatsappUrl" :href="whatsappUrl" size="lg" block>{{ t('appointmentNew.notifyWhatsapp') }}</BaseButton>
      <BaseButton variant="secondary" size="lg" block @click="startOver">{{ t('appointmentNew.another') }}</BaseButton>
    </section>

    <p v-else-if="!isOwner && !myStaff" class="mt-6 rounded-card bg-raised px-4 py-3 text-sm text-muted" role="alert">{{ t('appointmentNew.noStaffRecord') }}</p>

    <p v-else-if="services.length === 0" class="mt-6 rounded-card bg-raised px-4 py-3 text-sm text-muted">{{ t('appointmentNew.noServices') }}</p>

    <form v-else class="mt-6 grid gap-6" @submit.prevent="submit">
      <div v-if="isOwner">
        <h2 class="text-base">{{ t('appointmentNew.staff') }}</h2>
        <StaffPicker v-model="staffModel" :staff="staffOptions" :is-loading="false" :label="t('appointmentNew.staff')" :show-any="false" />
      </div>
      <div v-else>
        <h2 class="text-base">{{ t('appointmentNew.staff') }}</h2>
        <p class="mt-1 text-sm font-semibold">{{ fixedStaffName }}</p>
      </div>

      <div>
        <h2 class="text-base">{{ t('appointmentNew.services') }}</h2>
        <div class="mt-2 grid gap-2" role="group" :aria-label="t('appointmentNew.services')">
          <template v-for="service in services" :key="service.id">
            <ServiceCard v-if="canSeePrices" :service="service" :selected="form.serviceIds.includes(service.id)" @toggle="toggleService" />
            <AppointmentServiceOption v-else :service="service" :selected="form.serviceIds.includes(service.id)" @toggle="toggleService" />
          </template>
        </div>
        <p v-if="chosenServices.length > 0" class="mt-2 text-sm text-muted">{{ summary }}</p>
      </div>

      <div v-if="isOwner" class="grid gap-2">
        <ToggleSwitch v-model="store.form.fitIn" :label="t('appointmentNew.fitIn')" />
        <p v-if="form.fitIn" class="text-xs text-muted">{{ t('appointmentNew.fitInHint') }}</p>
      </div>

      <AppointmentSeriesForm v-model:repeat="store.repeat" v-model:periodicity="store.periodicity" v-model:occurrences="store.occurrences" :blocked="form.fitIn" />

      <div>
        <h2 class="text-base">{{ t('appointmentNew.date') }}</h2>
        <DayPicker :days="days" :selected-date="form.date || null" :label="t('appointmentNew.date')" @select="pickDay" />
        <!-- A day past the window: the number alone does not tell the month. -->
        <p v-if="outsideWindow && form.date === askedDate" class="mt-2 text-sm text-muted">{{ capitalize(formatLongDate(fromIsoDate(askedDate))) }}</p>
      </div>

      <div>
        <TextField v-if="form.fitIn" :model-value="store.form.time" :label="t('appointmentNew.fitInTime')" type="time" @update:model-value="(time) => pickTime(time ?? '')" />
        <template v-else>
          <h2 class="text-base">{{ t('appointmentNew.time') }}</h2>
          <p v-if="store.isLoadingTimes" class="mt-2 text-sm text-muted" role="status">{{ t('appointmentNew.loadingTimes') }}</p>
          <p v-else-if="!canPickTime" class="mt-2 text-sm text-muted">{{ t('appointmentNew.pickFirst') }}</p>
          <template v-else-if="store.freeTimes">
            <p v-if="!store.freeTimes.isOpen" class="mt-2 rounded-card bg-raised px-4 py-3 text-sm text-muted">{{ t('appointmentNew.closed') }}</p>
            <TimeSlotPicker
              v-else
              :times="store.freeTimes.times"
              :selected-time="form.time || null"
              :label="t('appointmentNew.time')"
              :empty-text="t('appointmentNew.full')"
              @select="pickTime"
            />
          </template>
          <p class="text-sm text-muted" :class="askedTimeHint ? 'mt-2' : 'sr-only'" aria-live="polite">{{ askedTimeHint }}</p>
        </template>
      </div>

      <ClientFields
        v-model:name="store.form.clientName"
        v-model:whatsapp="store.form.clientWhatsapp"
        v-model:email="store.form.clientEmail"
        :suggestions="store.suggestions"
        :is-searching="store.isSearching"
        @search="store.search"
        @pick="pickClient"
      />

      <BaseButton type="submit" size="lg" block elevated :disabled="!canSubmit">
        {{ store.isSubmitting ? t('appointmentNew.submitting') : t('appointmentNew.submit') }}
      </BaseButton>
    </form>
  </main>
</template>
