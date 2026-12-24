<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import ChoiceChips from '@/components/ui/ChoiceChips.vue'
import ServiceRow from './ServiceRow.vue'
import ServiceStaffPicker from './ServiceStaffPicker.vue'
import SettingsCard from './SettingsCard.vue'
import VacationLockCard from './VacationLockCard.vue'
import WorkingHoursEditor from './WorkingHoursEditor.vue'
import { useSettingsStore } from './settings.store'
import { BOOKING_WINDOW_OPTIONS, NEW_SERVICE_ID_PREFIX, SLOT_INTERVAL_OPTIONS, SettingsSection } from './settings.model'
import { useSectionErrors } from './useSectionErrors'
import { fetchServiceStaff } from './serviceStaff.api'
import type { ServiceStaffMember } from './serviceStaff.api'
import type { Service } from './settings.model'

const DEFAULT_NEW_SERVICE_DURATION = 30

const { t } = useI18n()
const store = useSettingsStore()
const { errorFor } = useSectionErrors(SettingsSection.Schedule)

const schedule = computed(() => store.drafts.schedule)

// One call for every service: the active barbers and what each one does.
const staff = ref<ServiceStaffMember[]>([])
const isLoadingStaff = ref(true)
const staffLoadFailed = ref(false)

onMounted(async () => {
  try {
    staff.value = await fetchServiceStaff()
  } catch {
    staffLoadFailed.value = true
  } finally {
    isLoadingStaff.value = false
  }
})

function applyServiceStaff(serviceId: number, staffIds: number[]): void {
  staff.value = staff.value.map((member) => {
    const others = member.serviceIds.filter((id) => id !== serviceId)
    return { ...member, serviceIds: staffIds.includes(member.staffId) ? [...others, serviceId] : others }
  })
}

const offGridNames = computed(() =>
  schedule.value.services
    .filter((service) => schedule.value.servicesOffGrid.includes(Number(service.id)))
    .map((service) => service.name)
    .join(', '),
)

// servicesOffGrid is computed by the server for the saved interval, so the warning only applies while the draft still matches it.
const savedInterval = computed(() => store.schedule.slotIntervalMinutes)
const showOffGridWarning = computed(
  () => offGridNames.value !== '' && schedule.value.slotIntervalMinutes === savedInterval.value,
)

const intervalOptions = SLOT_INTERVAL_OPTIONS.map((minutes) => ({
  value: minutes as number,
  label: t('settings.schedule.minutes', { count: minutes }),
}))
const windowOptions = BOOKING_WINDOW_OPTIONS.map((days) => ({
  value: days as number,
  label: t('settings.schedule.days', { count: days }),
}))

function serviceErrors(index: number) {
  return {
    name: errorFor(`services.${index}.name`),
    durationMinutes: errorFor(`services.${index}.durationMinutes`),
    priceInCents: errorFor(`services.${index}.priceInCents`),
    costInCents: errorFor(`services.${index}.costInCents`),
  }
}

function updateService(index: number, patch: Partial<Service>): void {
  schedule.value.services = schedule.value.services.map((service, position) =>
    position === index ? { ...service, ...patch } : service,
  )
}

function addService(): void {
  schedule.value.services = [
    ...schedule.value.services,
    { id: `${NEW_SERVICE_ID_PREFIX}${Date.now()}`, name: '', durationMinutes: DEFAULT_NEW_SERVICE_DURATION, priceInCents: 0 },
  ]
}

function removeService(index: number): void {
  schedule.value.services = schedule.value.services.filter((_, position) => position !== index)
}
</script>

<template>
  <div class="grid gap-5 lg:max-w-2xl">
    <SettingsCard :title="t('settings.schedule.servicesTitle')" :description="t('settings.schedule.servicesDescription')">
      <ServiceRow
        v-for="(service, index) in schedule.services"
        :key="service.id"
        :service="service"
        :can-remove="schedule.services.length > 1"
        :errors="serviceErrors(index)"
        @update="updateService(index, $event)"
        @remove="removeService(index)"
      >
        <ServiceStaffPicker
          :service-id="service.id"
          :staff="staff"
          :loading="isLoadingStaff"
          :load-failed="staffLoadFailed"
          @saved="applyServiceStaff"
        />
      </ServiceRow>
      <p v-if="errorFor('services')" class="text-sm text-danger" role="alert">{{ errorFor('services') }}</p>
      <BaseButton variant="secondary" block @click="addService">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
          <path d="M12 5v14M5 12h14" />
        </svg>
        {{ t('settings.schedule.addService') }}
      </BaseButton>
    </SettingsCard>

    <SettingsCard :title="t('settings.schedule.hoursTitle')" :description="t('settings.schedule.hoursDescription')">
      <WorkingHoursEditor v-model="schedule.weeklyHours" :error-for="errorFor" />
    </SettingsCard>

    <SettingsCard :title="t('settings.schedule.bookingTitle')">
      <ChoiceChips v-model="schedule.slotIntervalMinutes" :options="intervalOptions" :label="t('settings.schedule.slotInterval')" />
      <p v-if="showOffGridWarning" class="text-sm text-muted" role="status">
        {{ t('settings.schedule.servicesOffGridWarning', { interval: savedInterval, names: offGridNames }) }}
      </p>
      <ChoiceChips v-model="schedule.bookingWindowDays" :options="windowOptions" :label="t('settings.schedule.bookingWindow')" />
    </SettingsCard>

    <SettingsCard :title="t('settings.schedule.vacationTitle')">
      <VacationLockCard v-model="schedule.vacation" :error-for="errorFor" />
    </SettingsCard>
  </div>
</template>
