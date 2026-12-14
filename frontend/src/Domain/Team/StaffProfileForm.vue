<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseSheet from '@/components/ui/BaseSheet.vue'
import TextField from '@/components/ui/TextField.vue'
import { useApiErrors } from '@/composables/useApiErrors'
import { ApiError } from '@/http/apiError'
import { ApiErrorCode } from '@/types/apiErrorCode'
import { useTeamStore } from './team.store'
import type { StaffMember } from './team.model'

/** "Editar ficha" (owner only): phone and birthday of a barber. Empty clears the field; a 422 shows under its field. */
const props = defineProps<{ member: StaffMember }>()
const emit = defineEmits<{ close: []; saved: [] }>()
const { t } = useI18n()
const { messageKey, hasFieldError } = useApiErrors()
const team = useTeamStore()

const phone = ref(props.member.phone ?? '')
const birthday = ref(props.member.birthday ?? '')
const isBusy = ref(false)
const error = ref('')
const fieldErrors = ref<{ phone?: string; birthday?: string }>({})

async function submit(): Promise<void> {
  if (isBusy.value) return
  isBusy.value = true
  error.value = ''
  fieldErrors.value = {}
  try {
    await team.updateStaffProfile(props.member.id, {
      phone: phone.value.trim() === '' ? null : phone.value.trim(),
      birthday: birthday.value === '' ? null : birthday.value,
    })
    emit('saved')
  } catch (caught) {
    if (caught instanceof ApiError && caught.code === ApiErrorCode.ValidationFailed) {
      if (hasFieldError(caught, 'phone')) fieldErrors.value.phone = t('team.profile.errors.phone')
      if (hasFieldError(caught, 'birthday')) fieldErrors.value.birthday = t('team.profile.errors.birthday')
    }
    if (!fieldErrors.value.phone && !fieldErrors.value.birthday) error.value = t(`errors.api.${messageKey(caught)}`)
  } finally {
    isBusy.value = false
  }
}
</script>

<template>
  <BaseSheet :title="t('team.profile.title', { name: member.name })" @close="emit('close')">
    <form class="grid gap-3" @submit.prevent="submit">
      <TextField
        v-model="phone"
        :label="t('team.profile.phone')"
        :hint="t('team.profile.phoneHint')"
        :error="fieldErrors.phone"
        type="tel"
        inputmode="tel"
        autocomplete="tel"
      />
      <TextField v-model="birthday" :label="t('team.profile.birthday')" :error="fieldErrors.birthday" type="date" />
      <p v-if="error" class="rounded-card bg-danger/10 px-3 py-2 text-sm font-semibold text-danger" role="alert">{{ error }}</p>
      <div class="flex gap-2">
        <BaseButton type="submit" :disabled="isBusy">{{ isBusy ? t('team.profile.saving') : t('team.profile.save') }}</BaseButton>
        <BaseButton type="button" variant="ghost" @click="emit('close')">{{ t('team.profile.cancel') }}</BaseButton>
      </div>
    </form>
  </BaseSheet>
</template>
