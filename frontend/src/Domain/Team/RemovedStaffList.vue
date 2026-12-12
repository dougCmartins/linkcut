<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import { useApiErrors } from '@/composables/useApiErrors'
import { formatDayMonth, fromIsoDate } from '@/utils/date'
import { useTeamStore } from './team.store'
import type { StaffMember } from './team.model'

/** The "Removidos" tab: barbers the owner removed, each with "Restaurar" (D12). */
defineProps<{ members: StaffMember[] }>()

const { t } = useI18n()
const { messageKey } = useApiErrors()
const team = useTeamStore()

const busyIds = reactive(new Set<number>())
const error = ref('')
const notice = ref('')

const removedOn = (iso: string | null) => (iso ? formatDayMonth(fromIsoDate(iso.slice(0, 10))) : '')

async function restore(member: StaffMember): Promise<void> {
  busyIds.add(member.id)
  error.value = ''
  notice.value = ''
  try {
    await team.setActive(member.id, true)
    notice.value = t('team.removed.done', { name: member.name })
  } catch (caught) {
    error.value = t(`errors.api.${messageKey(caught)}`)
  } finally {
    busyIds.delete(member.id)
  }
}
</script>

<template>
  <div>
    <p v-if="error" class="mb-4 rounded-card bg-danger/10 px-3 py-2 text-sm font-semibold text-danger" role="alert">{{ error }}</p>
    <p v-if="notice" class="mb-4 rounded-card bg-success/10 px-3 py-2 text-sm font-semibold text-success" role="status">{{ notice }}</p>

    <ul v-if="members.length" class="space-y-4" :aria-label="t('team.removed.listLabel')">
      <li v-for="member in members" :key="member.id" class="flex items-center justify-between gap-3 rounded-card bg-surface p-4 ring-1 ring-line">
        <div class="min-w-0">
          <p class="truncate font-semibold">{{ member.name }}</p>
          <p v-if="member.removedAt" class="text-xs text-muted">{{ t('team.removed.removedOn', { date: removedOn(member.removedAt) }) }}</p>
        </div>
        <BaseButton
          type="button"
          variant="secondary"
          :disabled="busyIds.has(member.id)"
          :aria-label="t('team.removed.restoreFor', { name: member.name })"
          @click="restore(member)"
        >
          {{ busyIds.has(member.id) ? t('team.removed.restoring') : t('team.removed.restore') }}
        </BaseButton>
      </li>
    </ul>
    <p v-else class="text-sm text-muted">{{ t('team.removed.empty') }}</p>
  </div>
</template>
