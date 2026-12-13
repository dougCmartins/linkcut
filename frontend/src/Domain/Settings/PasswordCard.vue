<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import TextField from '@/components/ui/TextField.vue'
import { useApiErrors } from '@/composables/useApiErrors'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import SettingsCard from './SettingsCard.vue'

/**
 * Own password of the owner and of the barber (POST /me/password). Other devices are signed out; this one keeps
 * going with the new session the server answers with. Length limits match the backend (8 to 72).
 */
const PASSWORD_MIN_LENGTH = 8
const PASSWORD_MAX_LENGTH = 72

const { t } = useI18n()
const auth = useAuthStore()
const apiErrors = useApiErrors()

const form = reactive({ current: '', next: '' })
const isBusy = ref(false)
const feedback = ref<{ kind: 'success' | 'error'; message: string } | null>(null)

const canSubmit = computed(() => form.current.length > 0 && form.next.length >= PASSWORD_MIN_LENGTH && !isBusy.value)

async function submit(): Promise<void> {
  if (!canSubmit.value) return
  isBusy.value = true
  feedback.value = null
  try {
    await auth.changePassword({ currentPassword: form.current, password: form.next })
    form.current = ''
    form.next = ''
    feedback.value = { kind: 'success', message: t('settings.security.password.changed') }
  } catch (caught) {
    const wrong = apiErrors.hasFieldError(caught, 'current_password')
    feedback.value = {
      kind: 'error',
      message: wrong ? t('settings.security.password.wrongCurrent') : t(`errors.api.${apiErrors.messageKey(caught)}`),
    }
  } finally {
    isBusy.value = false
  }
}
</script>

<template>
  <SettingsCard :title="t('settings.security.password.title')" :description="t('settings.security.password.description')">
    <form class="grid grid-cols-1 gap-4" novalidate @submit.prevent="submit">
      <TextField
        v-model="form.current"
        :label="t('settings.security.password.current')"
        type="password"
        autocomplete="current-password"
        :maxlength="PASSWORD_MAX_LENGTH"
      />
      <TextField
        v-model="form.next"
        :label="t('settings.security.password.next')"
        type="password"
        autocomplete="new-password"
        :maxlength="PASSWORD_MAX_LENGTH"
        :hint="t('settings.security.password.hint', { min: PASSWORD_MIN_LENGTH, max: PASSWORD_MAX_LENGTH })"
      />
      <BaseButton type="submit" variant="secondary" block :disabled="!canSubmit">
        {{ t('settings.security.password.submit') }}
      </BaseButton>
      <p
        v-if="feedback"
        class="text-sm font-semibold"
        :class="feedback.kind === 'success' ? 'text-success' : 'text-danger'"
        :role="feedback.kind === 'error' ? 'alert' : 'status'"
      >
        {{ feedback.message }}
      </p>
    </form>
  </SettingsCard>
</template>
