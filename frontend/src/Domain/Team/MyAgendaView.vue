<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import { useApiErrors } from '@/composables/useApiErrors'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import StaffBlocksSection from './StaffBlocksSection.vue'
import { useStaffScheduleStore } from './staffSchedule.store'
import type { NewStaffTimeBlock } from './staffSchedule.model'
import { useTeamStore } from './team.store'

/**
 * The barber's own blocks (only with the "manage own blocks" key). The route has no `requiresOwner`, so this view
 * sends the owner and a barber without the key back to the panel. It loads only the blocks: hours and services are
 * the owner's.
 */
const { t } = useI18n()
const router = useRouter()
const { messageKey } = useApiErrors()
const auth = useAuthStore()
const team = useTeamStore()
const schedule = useStaffScheduleStore()

const isLoaded = ref(false)
const error = ref('')

const myStaff = computed(() => team.members.find((staff) => staff.userId === auth.user?.id) ?? null)
const isBarber = computed(() => auth.user?.role === 'barber')
const canManage = computed(() => isBarber.value && Boolean(myStaff.value?.permissions.manageOwnBlocks))

async function run(action: () => Promise<void>): Promise<void> {
  error.value = ''
  try {
    await action()
  } catch (caught) {
    error.value = t(`errors.api.${messageKey(caught)}`)
  }
}

const addBlock = (block: NewStaffTimeBlock) => run(() => schedule.addBlock(block))
const removeBlock = (blockId: number) => run(() => schedule.removeBlock(blockId))

onMounted(async () => {
  if (!isBarber.value) {
    await router.replace({ name: 'dashboard' })
    return
  }
  await team.ensureLoaded()
})

// Decides once the team is known: without the key, back to the panel; with it, loads the blocks.
watch(
  [() => team.loaded, myStaff],
  async () => {
    if (!isBarber.value || !team.loaded || isLoaded.value) return
    if (!canManage.value || !myStaff.value) {
      await router.replace({ name: 'dashboard' })
      return
    }
    const id = myStaff.value.id
    await run(async () => {
      await schedule.loadBlocks(id)
      isLoaded.value = true
    })
  },
  { immediate: true },
)
</script>

<template>
  <main class="mx-auto w-full max-w-lg px-4 pt-6 pb-32">
    <RouterLink :to="{ name: 'dashboard' }" class="inline-flex min-h-11 items-center text-sm font-semibold text-accent">
      ← {{ t('team.myAgenda.back') }}
    </RouterLink>
    <h1 class="mt-2 text-2xl leading-tight">{{ t('team.myAgenda.title') }}</h1>
    <p class="mt-1 text-sm text-muted">{{ t('team.myAgenda.subtitle') }}</p>

    <p v-if="error" class="mt-4 rounded-card bg-danger/10 px-3 py-2 text-sm font-semibold text-danger" role="alert">{{ error }}</p>
    <p v-if="!isLoaded && !error" class="mt-10 text-center text-sm text-muted" role="status">{{ t('team.loading') }}</p>

    <div v-if="isLoaded" class="mt-6 grid gap-5">
      <StaffBlocksSection :blocks="schedule.blocks" @add="addBlock" @remove="removeBlock" />
    </div>
  </main>
</template>
