<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import ToggleSwitch from '@/components/ui/ToggleSwitch.vue'
import { useApiErrors } from '@/composables/useApiErrors'
import { ApiError } from '@/http/apiError'
import { ApiErrorCode } from '@/types/apiErrorCode'
import { NEW_SERVICE_ID_PREFIX } from './settings.model'
import { saveServiceStaff } from './serviceStaff.api'
import type { ServiceStaffMember } from './serviceStaff.api'

/** Block `settings.schedule.serviceStaff.title`: one switch per active barber, saved by its own request (not the Agenda save bar). */
const props = defineProps<{
  serviceId: string
  /** Active barbers of the unit; empty until loaded. */
  staff: ServiceStaffMember[]
  loading: boolean
  loadFailed: boolean
}>()
const emit = defineEmits<{ saved: [serviceId: number, staffIds: number[]] }>()
const { t, locale } = useI18n()
const { hasErrorCode, messageKey } = useApiErrors()

const isNew = computed(() => props.serviceId.startsWith(NEW_SERVICE_ID_PREFIX))
const numericId = computed(() => Number(props.serviceId))
const savedIds = computed(() => props.staff.filter((member) => member.serviceIds.includes(numericId.value)).map((member) => member.staffId))

const selected = ref<number[]>([...savedIds.value])
const isSaving = ref(false)
const error = ref<string | null>(null)
const isSaved = ref(false)

watch(
  () => savedIds.value.join(','),
  () => {
    selected.value = [...savedIds.value]
  },
)

const hasChoices = computed(() => props.staff.length >= 2)
const isDirty = computed(() => [...selected.value].sort().join(',') !== [...savedIds.value].sort().join(','))
const hasNone = computed(() => selected.value.length === 0)

/** Summary: `everyone`, `only` (one barber) or the names joined in the current locale. */
const summary = computed(() => {
  const doing = props.staff.filter((member) => savedIds.value.includes(member.staffId)).map((member) => member.name)
  if (doing.length === 0) return null
  if (doing.length === props.staff.length) return t('settings.schedule.serviceStaff.everyone')
  if (doing.length === 1) return t('settings.schedule.serviceStaff.only', { name: doing[0] })
  return new Intl.ListFormat(locale.value, { style: 'long', type: 'conjunction' }).format(doing)
})

function toggle(staffId: number, isOn: boolean): void {
  isSaved.value = false
  error.value = null
  selected.value = isOn ? [...selected.value, staffId] : selected.value.filter((id) => id !== staffId)
}

/** The API refused because an active barber would be left without any service. */
function isLastServiceError(caught: unknown): boolean {
  const errors = caught instanceof ApiError ? caught.envelope?.errors : null
  return Boolean(errors && !Array.isArray(errors) && errors.staff_ids?.includes('last_service'))
}

function errorText(caught: unknown): string {
  if (hasErrorCode(caught, ApiErrorCode.ValidationFailed) && isLastServiceError(caught)) {
    return t('settings.schedule.serviceStaff.errors.lastService')
  }
  return t(`errors.api.${messageKey(caught)}`)
}

async function save(): Promise<void> {
  isSaving.value = true
  error.value = null
  isSaved.value = false
  try {
    const staffIds = await saveServiceStaff(numericId.value, selected.value)
    emit('saved', numericId.value, staffIds)
    isSaved.value = true
  } catch (caught) {
    error.value = errorText(caught)
  } finally {
    isSaving.value = false
  }
}
</script>

<template>
  <div v-if="loading" class="mt-3 border-t border-line pt-3">
    <p class="text-sm text-muted" role="status">{{ t('settings.schedule.serviceStaff.loading') }}</p>
  </div>
  <div v-else-if="loadFailed" class="mt-3 border-t border-line pt-3">
    <p class="text-sm text-danger" role="alert">{{ t('settings.schedule.serviceStaff.loadFailed') }}</p>
  </div>
  <div v-else-if="hasChoices" class="mt-3 border-t border-line pt-3">
    <p class="text-sm font-semibold">{{ t('settings.schedule.serviceStaff.title') }}</p>
    <p v-if="isNew" class="mt-1 text-xs text-muted">{{ t('settings.schedule.serviceStaff.saveFirst') }}</p>
    <template v-else>
      <p v-if="summary" class="mt-0.5 text-xs text-muted">{{ summary }}</p>
      <div class="mt-3 grid gap-4">
        <ToggleSwitch
          v-for="member in staff"
          :key="member.staffId"
          :model-value="selected.includes(member.staffId)"
          :label="member.name"
          @update:model-value="toggle(member.staffId, $event)"
        />
      </div>
      <p v-if="hasNone" class="mt-3 text-xs text-muted">{{ t('settings.schedule.serviceStaff.atLeastOne') }}</p>
      <p v-if="error" class="mt-3 text-sm text-danger" role="alert">{{ error }}</p>
      <p v-if="isSaved" class="mt-3 text-sm font-semibold text-success" role="status">{{ t('settings.schedule.serviceStaff.saved') }}</p>
      <BaseButton class="mt-3" variant="secondary" block :disabled="!isDirty || hasNone || isSaving" @click="save">
        {{ t('settings.schedule.serviceStaff.save') }}
      </BaseButton>
    </template>
  </div>
</template>
