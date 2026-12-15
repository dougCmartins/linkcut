<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import SelectField from '@/components/ui/SelectField.vue'
import TextField from '@/components/ui/TextField.vue'
import { formatDayMonth } from '@/utils/date'
import SettingsCard from './SettingsCard.vue'
import { useOwnershipTransfer } from './useOwnershipTransfer'

/**
 * "Dono da conta". The owner picks a barber of the team and confirms with their password; the target barber sees the
 * pending invite and answers it (accept needs the target's password). A barber with no invite does not see the card.
 */
const PASSWORD_MAX_LENGTH = 72

const { t } = useI18n()
const { state, isLoading, loadFailed, isBusy, feedback, passwordError, isOwner, load, request, cancel, accept, decline } = useOwnershipTransfer()

const targetId = ref('')
const ownerPassword = ref('')
const acceptPassword = ref('')

const pending = computed(() => state.value?.pending ?? null)
const incoming = computed(() => state.value?.incoming ?? null)
const candidates = computed(() => state.value?.candidates ?? [])
const options = computed(() =>
  candidates.value.map((row) => ({ value: String(row.userId), label: `${row.name} (${row.unitName})` })),
)
const canRequest = computed(() => targetId.value !== '' && ownerPassword.value.length > 0 && !isBusy.value)
const canAccept = computed(() => acceptPassword.value.length > 0 && !isBusy.value)
const visible = computed(() => isOwner.value || incoming.value !== null || loadFailed.value || feedback.value !== null)

const formatExpiry = (iso: string) => formatDayMonth(new Date(iso))

async function submitRequest(): Promise<void> {
  if (!canRequest.value) return
  const done = await request(Number(targetId.value), ownerPassword.value)
  // The password never stays in the field, even after an error; the chosen barber stays so it can be retried.
  ownerPassword.value = ''
  if (done) targetId.value = ''
}

async function submitAccept(): Promise<void> {
  if (!canAccept.value) return
  await accept(acceptPassword.value)
  acceptPassword.value = ''
}

async function submitDecline(): Promise<void> {
  await decline()
  acceptPassword.value = ''
}

onMounted(load)
</script>

<template>
  <SettingsCard v-if="visible" :title="t('account.ownership.title')" :description="t('account.ownership.description')">
    <p v-if="isLoading && !state" class="text-sm text-muted" role="status">{{ t('account.ownership.loading') }}</p>

    <template v-else-if="loadFailed">
      <p class="text-sm font-semibold text-danger" role="alert">{{ t('account.ownership.loadFailed') }}</p>
      <BaseButton variant="secondary" block @click="load">{{ t('account.ownership.retry') }}</BaseButton>
    </template>

    <!-- Target barber: the invite. -->
    <form v-else-if="incoming" class="grid grid-cols-1 gap-4" novalidate @submit.prevent="submitAccept">
      <p class="text-sm">
        {{ t('account.ownership.incoming', { name: incoming.from.name, date: formatExpiry(incoming.expiresAt) }) }}
      </p>
      <TextField
        v-model="acceptPassword"
        :label="t('account.ownership.acceptPassword')"
        :error="passwordError ?? undefined"
        type="password"
        autocomplete="current-password"
        :maxlength="PASSWORD_MAX_LENGTH"
      />
      <BaseButton type="submit" block :disabled="!canAccept">{{ t('account.ownership.accept') }}</BaseButton>
      <BaseButton variant="ghost" block :disabled="isBusy" @click="submitDecline">{{ t('account.ownership.decline') }}</BaseButton>
    </form>

    <!-- Owner with a request waiting. -->
    <template v-else-if="isOwner && pending">
      <p class="text-sm">{{ t('account.ownership.pending', { name: pending.to.name, date: formatExpiry(pending.expiresAt) }) }}</p>
      <BaseButton variant="secondary" block :disabled="isBusy" @click="cancel">{{ t('account.ownership.cancel') }}</BaseButton>
    </template>

    <!-- Owner alone in the barbershop. -->
    <p v-else-if="isOwner && candidates.length === 0" class="text-sm text-muted">{{ t('account.ownership.noCandidates') }}</p>

    <form v-else-if="isOwner" class="grid grid-cols-1 gap-4" novalidate @submit.prevent="submitRequest">
      <SelectField
        v-model="targetId"
        :label="t('account.ownership.target')"
        :placeholder="t('account.ownership.targetPlaceholder')"
        :options="options"
      />
      <TextField
        v-model="ownerPassword"
        :label="t('account.ownership.password')"
        :error="passwordError ?? undefined"
        type="password"
        autocomplete="current-password"
        :maxlength="PASSWORD_MAX_LENGTH"
      />
      <BaseButton type="submit" variant="secondary" block :disabled="!canRequest">{{ t('account.ownership.submit') }}</BaseButton>
    </form>

    <p
      v-if="feedback"
      class="text-sm font-semibold"
      :class="feedback.kind === 'success' ? 'text-success' : 'text-danger'"
      :role="feedback.kind === 'error' ? 'alert' : 'status'"
    >
      {{ feedback.message }}
    </p>
  </SettingsCard>
</template>
