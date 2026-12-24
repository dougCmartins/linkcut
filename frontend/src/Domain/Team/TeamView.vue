<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseSheet from '@/components/ui/BaseSheet.vue'
import BaseTabs from '@/components/ui/BaseTabs.vue'
import ImageUploader from '@/components/ui/ImageUploader.vue'
import SelectField from '@/components/ui/SelectField.vue'
import TextField from '@/components/ui/TextField.vue'
import ToggleSwitch from '@/components/ui/ToggleSwitch.vue'
import { useApiErrors } from '@/composables/useApiErrors'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import { uploadImage } from '@/Domain/Settings/settings.api'
import { useQueryOverlay } from '@/composables/useQueryOverlay'
import { useOrganizationStore } from '@/Domain/Tenant/organization.store'
import { ApiErrorCode } from '@/types/apiErrorCode'
import { formatDayMonth, formatLongDate, fromIsoDate } from '@/utils/date'
import BrandMovesCard from './BrandMovesCard.vue'
import MoveStaffSheet from './MoveStaffSheet.vue'
import RemovedStaffList from './RemovedStaffList.vue'
import StaffProfileForm from './StaffProfileForm.vue'
import { blockingAppointments, type BlockingAppointment } from './staffMove.api'
import { useTeamStore } from './team.store'
import type { CommissionView, StaffMember, StaffPermissions } from './team.model'

const { t } = useI18n()
const { messageKey, hasErrorCode } = useApiErrors()
const auth = useAuthStore()
const team = useTeamStore()

const isOwner = computed(() => auth.user?.role === 'owner')
const organization = useOrganizationStore()
// "?mover=<id>": the move form is its own history entry, so the phone's back button closes it (docs/decisoes/0003).
const moveOverlay = useQueryOverlay('mover')
// "?ficha=<id>": the profile form (phone, birthday) is its own history entry too.
const profileOverlay = useQueryOverlay('ficha')
const editingProfile = computed(() => (isOwner.value ? team.members.find((member) => String(member.id) === profileOverlay.value.value) ?? null : null))
const movesCard = ref<InstanceType<typeof BrandMovesCard> | null>(null)
const otherUnits = computed(() => organization.units.filter((unit) => unit.id !== organization.activeUnit?.id))
const movingMember = computed(() => team.members.find((member) => String(member.id) === moveOverlay.value.value) ?? null)
const notice = ref('')

/** Only a barber with a login, active, in a brand with another unit. */
function canMove(member: StaffMember): boolean {
  return isOwner.value && organization.isMultiUnit && otherUnits.value.length > 0 && member.active && !member.pendingInvite && member.userId !== null
}

async function afterMove(): Promise<void> {
  const name = movingMember.value?.name ?? ''
  moveOverlay.close()
  notice.value = t('staffMove.done', { name })
  team.clear()
  await team.ensureLoaded()
  await movesCard.value?.load()
}

function afterProfileSaved(): void {
  notice.value = t('team.profile.done', { name: editingProfile.value?.name ?? '' })
  profileOverlay.close()
}

async function afterMoveChange(): Promise<void> {
  team.clear()
  await team.ensureLoaded()
}
const error = ref('')
const inviting = ref(false)
const inviteName = ref('')
const inviteEmail = ref('')
const showInviteForm = ref(false)
const photoBusyIds = reactive(new Set<number>())
const photoErrors = reactive<Record<number, string>>({})

const initial = (name: string) => name.trim().charAt(0).toUpperCase()

function photoErrorMessage(caught: unknown): string {
  if (hasErrorCode(caught, ApiErrorCode.ValidationFailed) || hasErrorCode(caught, ApiErrorCode.InvalidImage)) {
    return t('settings.image.refused')
  }
  const key = messageKey(caught)
  return key === 'unexpected' ? t('settings.image.uploadFailed') : t(`errors.api.${key}`)
}

onMounted(() => {
  void organization.ensureLoaded()
  void team.ensureLoaded().catch((caught: unknown) => {
    error.value = t(`errors.api.${messageKey(caught)}`)
  })
})

async function submitInvite(): Promise<void> {
  if (!inviteName.value.trim() || !inviteEmail.value.trim()) return
  inviting.value = true
  error.value = ''
  try {
    await team.invite(inviteName.value.trim(), inviteEmail.value.trim())
    inviteName.value = ''
    inviteEmail.value = ''
    showInviteForm.value = false
  } catch (caught) {
    error.value = t(`errors.api.${messageKey(caught)}`)
  } finally {
    inviting.value = false
  }
}

const tab = ref('active')
const tabs = computed(() => [
  { id: 'active', label: t('team.tabs.active') },
  { id: 'removed', label: t('team.tabs.removed') },
])
const activeMembers = computed(() => team.members.filter((member) => member.removedAt === null))
const removedMembers = computed(() => team.members.filter((member) => member.removedAt !== null))
const visibleMembers = computed(() => (isOwner.value ? activeMembers.value : team.members))

const removing = ref<StaffMember | null>(null)
const removeBusy = ref(false)
const removeError = ref('')
const blocking = ref<BlockingAppointment[]>([])
const day = (isoDate: string) => (isoDate ? formatDayMonth(fromIsoDate(isoDate)) : '')

function askRemove(member: StaffMember): void {
  removing.value = member
  removeError.value = ''
  blocking.value = []
}

function cancelRemove(): void {
  removing.value = null
}

async function confirmRemove(): Promise<void> {
  const member = removing.value
  if (!member) return
  removeBusy.value = true
  removeError.value = ''
  blocking.value = []
  try {
    await team.setActive(member.id, false)
    removing.value = null
    notice.value = t('team.remove.done', { name: member.name })
  } catch (caught) {
    blocking.value = blockingAppointments(caught)
    removeError.value = t(`errors.api.${messageKey(caught)}`)
  } finally {
    removeBusy.value = false
  }
}

const commissionViewOptions = computed(() =>
  (['none', 'final', 'full'] as const).map((value) => ({ value, label: t(`team.perm.commissionView.${value}`) })),
)

async function togglePermission<K extends keyof StaffPermissions>(member: StaffMember, key: K, value: StaffPermissions[K]): Promise<void> {
  error.value = ''
  try {
    await team.setPermissions(member.id, { ...member.permissions, [key]: value })
  } catch (caught) {
    error.value = t(`errors.api.${messageKey(caught)}`)
  }
}

async function onPhotoSelect(member: StaffMember, file: File): Promise<void> {
  photoBusyIds.add(member.id)
  delete photoErrors[member.id]
  try {
    const image = await uploadImage(file)
    await team.setPhoto(member.id, image.id)
  } catch (caught) {
    photoErrors[member.id] = photoErrorMessage(caught)
  } finally {
    photoBusyIds.delete(member.id)
  }
}

async function onPhotoRemove(member: StaffMember): Promise<void> {
  photoBusyIds.add(member.id)
  delete photoErrors[member.id]
  try {
    await team.setPhoto(member.id, null)
  } catch (caught) {
    photoErrors[member.id] = photoErrorMessage(caught)
  } finally {
    photoBusyIds.delete(member.id)
  }
}
</script>

<template>
  <div class="mx-auto max-w-lg px-4 py-6">
    <header class="mb-6 flex items-start justify-between gap-3">
      <div>
        <RouterLink to="/painel" class="text-sm font-semibold text-accent">← {{ t('team.back') }}</RouterLink>
        <h1 class="mt-2 text-2xl leading-tight">{{ t('team.title') }}</h1>
        <p class="mt-1 text-sm text-muted">{{ t('team.subtitle') }}</p>
      </div>
    </header>

    <p v-if="error" class="mb-4 rounded-card bg-danger/10 px-3 py-2 text-sm font-semibold text-danger" role="alert">
      {{ error }}
    </p>

    <p v-if="notice" class="mb-4 rounded-card bg-success/10 px-3 py-2 text-sm font-semibold text-success" role="status">{{ notice }}</p>

    <BrandMovesCard v-if="isOwner && organization.isMultiUnit" ref="movesCard" @changed="afterMoveChange" />

    <div v-if="isOwner" class="mb-6">
      <BaseButton v-if="!showInviteForm" type="button" @click="showInviteForm = true">
        {{ t('team.addBarber') }}
      </BaseButton>
      <form v-else class="space-y-3 rounded-card bg-surface p-4 ring-1 ring-line" @submit.prevent="submitInvite">
        <TextField v-model="inviteName" :label="t('team.inviteName')" autocomplete="name" required />
        <TextField v-model="inviteEmail" :label="t('team.inviteEmail')" type="email" autocomplete="email" required />
        <div class="flex gap-2">
          <BaseButton type="submit" :disabled="inviting">{{ t('team.sendInvite') }}</BaseButton>
          <BaseButton type="button" variant="ghost" @click="showInviteForm = false">{{ t('team.cancel') }}</BaseButton>
        </div>
      </form>
    </div>

    <BaseTabs v-if="isOwner && team.loaded" v-model="tab" class="mb-4" id-prefix="team" :tabs="tabs" :label="t('team.tabs.label')" />

    <div v-if="isOwner && team.loaded && tab === 'removed'" id="team-panel-removed" role="tabpanel" aria-labelledby="team-tab-removed">
      <RemovedStaffList :members="removedMembers" />
    </div>
    <ul v-else-if="team.loaded" id="team-panel-active" class="space-y-4" :aria-label="t('team.listLabel')">
      <li
        v-for="member in visibleMembers"
        :key="member.id"
        class="rounded-card bg-surface p-4 ring-1 ring-line"
      >
        <div class="flex items-center justify-between gap-3">
          <div class="flex min-w-0 items-center gap-3">
            <img
              v-if="member.avatar"
              :src="member.avatar"
              alt=""
              class="size-12 shrink-0 rounded-full object-cover ring-1 ring-line"
            />
            <span
              v-else
              class="flex size-12 shrink-0 items-center justify-center rounded-full bg-raised text-base font-bold text-ink ring-1 ring-line"
              aria-hidden="true"
            >{{ initial(member.name) }}</span>
            <div class="min-w-0">
              <p class="font-semibold truncate">{{ member.name }}</p>
              <p class="text-xs text-muted">
                {{ member.pendingInvite ? t('team.pendingInvite') : member.active ? t('team.active') : t('team.inactive') }}
              </p>
            </div>
          </div>
          <BaseButton
            v-if="isOwner && !member.pendingInvite && member.active && member.userId !== auth.user?.id"
            type="button"
            variant="danger"
            :aria-label="t('team.remove.actionFor', { name: member.name })"
            @click="askRemove(member)"
          >
            {{ t('team.remove.action') }}
          </BaseButton>
        </div>
        <div v-if="member.phone || member.birthday" class="mt-3 space-y-0.5 text-sm text-muted">
          <p v-if="member.phone">{{ t('team.profile.phoneLine', { phone: member.phone }) }}</p>
          <p v-if="member.birthday">{{ t('team.profile.birthdayLine', { date: formatLongDate(fromIsoDate(member.birthday), { withYear: true }) }) }}</p>
        </div>
        <BaseButton
          v-if="isOwner"
          type="button"
          variant="secondary"
          class="mt-3"
          :aria-label="t('team.profile.editFor', { name: member.name })"
          @click="profileOverlay.open(String(member.id))"
        >
          {{ t('team.profile.edit') }}
        </BaseButton>
        <div v-if="isOwner" class="mt-4">
          <ImageUploader
            :label="t('team.photo', { name: member.name })"
            shape="circle"
            :src="member.avatar ?? ''"
            :is-busy="photoBusyIds.has(member.id)"
            :error="photoErrors[member.id]"
            @select="onPhotoSelect(member, $event)"
            @remove="onPhotoRemove(member)"
          />
        </div>
        <RouterLink
          v-if="isOwner"
          :to="{ name: 'staff-agenda', params: { id: member.id } }"
          class="mt-3 inline-flex text-sm font-bold text-accent"
          :aria-label="t('team.agenda.open', { name: member.name })"
        >
          {{ t('team.agenda.openShort') }} →
        </RouterLink>
        <button v-if="canMove(member)" type="button" class="mt-3 ml-4 inline-flex text-sm font-bold text-accent" @click="moveOverlay.open(String(member.id))">
          {{ t('staffMove.open') }} →
        </button>
        <p v-if="isOwner && member.userId === auth.user?.id" class="mt-4 border-t border-line pt-3 text-sm font-semibold text-muted">
          {{ t('team.fullAccess') }}
        </p>
        <div v-else-if="isOwner" class="mt-4 space-y-3 border-t border-line pt-3">
          <p class="text-xs font-bold uppercase tracking-wide text-muted">{{ t('team.permissions') }}</p>
          <ToggleSwitch
            :model-value="member.permissions.seePrices"
            :label="t('team.perm.seePrices')"
            @update:model-value="(v: boolean) => togglePermission(member, 'seePrices', v)"
          />
          <SelectField
            :model-value="member.permissions.commissionView"
            :label="t('team.perm.commissionView.label')"
            :options="commissionViewOptions"
            @update:model-value="(v: string) => togglePermission(member, 'commissionView', v as CommissionView)"
          />
          <ToggleSwitch
            :model-value="member.permissions.seeUnitAgenda"
            :label="t('team.perm.seeUnitAgenda')"
            @update:model-value="(v: boolean) => togglePermission(member, 'seeUnitAgenda', v)"
          />
          <ToggleSwitch
            :model-value="member.permissions.manageOwnBlocks"
            :label="t('team.perm.manageOwnBlocks')"
            @update:model-value="(v: boolean) => togglePermission(member, 'manageOwnBlocks', v)"
          />
        </div>
      </li>
    </ul>
    <p v-else-if="team.loading" class="text-sm text-muted">{{ t('team.loading') }}</p>

    <BaseSheet v-if="removing" :title="t('team.remove.title', { name: removing.name })" @close="cancelRemove">
      <div class="grid gap-3">
        <p class="text-sm text-muted">{{ t('team.remove.body') }}</p>
        <p v-if="removeError" class="rounded-card bg-danger/10 px-3 py-2 text-sm font-semibold text-danger" role="alert">{{ removeError }}</p>
        <div v-if="blocking.length" class="grid gap-2">
          <p class="text-sm font-semibold">{{ t('team.remove.blockingTitle') }}</p>
          <ul class="grid gap-2" :aria-label="t('team.remove.blockingTitle')">
            <li v-for="appointment in blocking" :key="appointment.id" class="rounded-card bg-surface p-3 text-sm font-semibold ring-1 ring-line">
              {{ day(appointment.date) }} · {{ appointment.startsAt }} · {{ appointment.clientName }}
            </li>
          </ul>
        </div>
        <div class="flex gap-2">
          <BaseButton type="button" variant="danger" :disabled="removeBusy" @click="confirmRemove">
            {{ removeBusy ? t('team.remove.confirming') : t('team.remove.confirm') }}
          </BaseButton>
          <BaseButton type="button" variant="ghost" @click="cancelRemove">{{ t('team.remove.cancel') }}</BaseButton>
        </div>
      </div>
    </BaseSheet>

    <StaffProfileForm
      v-if="editingProfile"
      :key="editingProfile.id"
      :member="editingProfile"
      @close="profileOverlay.close()"
      @saved="afterProfileSaved"
    />

    <MoveStaffSheet
      v-if="movingMember && canMove(movingMember)"
      :member="movingMember"
      :units="otherUnits"
      :teammates="team.members"
      :origin-unit-name="organization.activeUnit?.name ?? ''"
      @close="moveOverlay.close()"
      @moved="afterMove"
    />
  </div>
</template>
