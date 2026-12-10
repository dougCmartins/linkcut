<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import BaseButton from '@/components/ui/BaseButton.vue'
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
import BrandMovesCard from './BrandMovesCard.vue'
import MoveStaffSheet from './MoveStaffSheet.vue'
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

async function toggleActive(member: StaffMember, active: boolean): Promise<void> {
  error.value = ''
  try {
    await team.setActive(member.id, active)
  } catch (caught) {
    error.value = t(`errors.api.${messageKey(caught)}`)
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

    <ul v-if="team.loaded" class="space-y-4" :aria-label="t('team.listLabel')">
      <li
        v-for="member in team.members"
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
          <ToggleSwitch
            v-if="isOwner && !member.pendingInvite"
            :model-value="member.active"
            :label="t('team.toggleActive', { name: member.name })"
            @update:model-value="toggleActive(member, $event)"
          />
        </div>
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
        <div v-if="isOwner" class="mt-4 space-y-3 border-t border-line pt-3">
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
