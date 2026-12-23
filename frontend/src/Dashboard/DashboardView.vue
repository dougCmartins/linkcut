<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { capitalize, formatLongDate, formatMonthName, toIsoDate } from '@/utils/date'
import { useI18n } from 'vue-i18n'
import AvatarImage from '@/components/ui/AvatarImage.vue'
import MetricCard from '@/components/ui/MetricCard.vue'
import PendingRequestCard from './PendingRequestCard.vue'
import TodayAgendaCard from './TodayAgendaCard.vue'
import UpcomingAppointmentCard from './UpcomingAppointmentCard.vue'
import AppointmentStaffLine from './AppointmentStaffLine.vue'
import SelectField from '@/components/ui/SelectField.vue'
import ReassignSheet from '@/Domain/Schedule/ReassignSheet.vue'
import { useAgendaTeam } from '@/Domain/Schedule/useAgendaTeam'
import { useQueryOverlay } from '@/composables/useQueryOverlay'
import MarginExplanation from './MarginExplanation.vue'
import InfoTooltip from '@/components/ui/InfoTooltip.vue'
import UndoToast from '@/components/ui/UndoToast.vue'
import { useUndoWindow } from '@/composables/useUndoWindow'
import { useApiErrors } from '@/composables/useApiErrors'
import { AppointmentStatus } from '@/types/appointmentStatus'
import { useMonthToDateStore } from '@/Domain/Finance/monthToDate.store'
import { HEALTHY_MARGIN_PERCENT, formatMarginPercent } from '@/Domain/Finance/financialSummary'
import { useAgendaStore } from '@/Domain/Schedule/agenda.store'
import { useLiveRefresh } from '@/composables/useLiveRefresh'
import type { BookingRequest } from '@/Domain/Schedule/booking.model'
import { useSettingsStore } from '@/Domain/Settings/settings.store'
import { hasAddress, imageUrl } from '@/Domain/Settings/settings.model'
import { lastBarberSlug, useTenantStore } from '@/Domain/Tenant/tenant.store'
import PushPrompt from '@/Domain/Notification/PushPrompt.vue'
import { usePushStore } from '@/Domain/Notification/push.store'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import { loginLocation } from '@/Domain/Identity/auth.guard'
import { useTeamStore } from '@/Domain/Team/team.store'
import { useRouter } from 'vue-router'
import { formatBRL } from '@/utils/currency'
import { formatAddress } from '@/utils/address'

const { t } = useI18n()
const { messageKey } = useApiErrors()
const dashboardStore = useMonthToDateStore()
const agendaStore = useAgendaStore()
const settingsStore = useSettingsStore()
const teamStore = useTeamStore()

const authStore = useAuthStore()
const router = useRouter()
const isOwner = computed(() => authStore.user?.role === 'owner')
const myStaff = computed(() => teamStore.members.find((m) => m.userId === authStore.user?.id) ?? null)
const canSeeCommission = computed(() => isOwner.value || Boolean(myStaff.value?.permissions.seeOwnCommission))
const canSeePrices = computed(() => isOwner.value || Boolean(myStaff.value?.permissions.seePrices))

/** The barber with the key "manage own blocks" gets the "Minha agenda" link (the owner uses the team screen). */
const canManageOwnBlocks = computed(() => !isOwner.value && Boolean(myStaff.value?.permissions.manageOwnBlocks))

const pushStore = usePushStore()

async function logout(): Promise<void> {
  // This browser stops receiving this barbershop's notices before the session ends.
  await pushStore.disable().catch(() => undefined)
  // Back to the barbershop's own sign-in page (read before the logout clears the barbershop).
  const slug = tenantStore.tenant?.slug ?? lastBarberSlug()
  await authStore.logout()
  await router.replace(loginLocation(undefined, slug))
}

const profile = computed(() => settingsStore.profile)
/** Without an address the public agenda refuses bookings, so the barber is told right away. */
const isMissingAddress = computed(() => settingsStore.isLoaded && !hasAddress(profile.value.address))
/** Goes in the "Lembrar no WhatsApp" message. */
const shopAddress = computed(() => (hasAddress(profile.value.address) ? formatAddress(profile.value.address) : ''))
const avatarUrl = computed(() => imageUrl(profile.value.avatar))
const firstName = computed(() => profile.value.name.trim().split(' ')[0] ?? profile.value.name)
const PLACEHOLDER = '—'
const today = new Date()
const todayLabel = capitalize(formatLongDate(today))
const periodTitle = t('dashboard.periodOf', { month: formatMonthName(today) })

const summary = computed(() => dashboardStore.summary)
const revenueLabel = computed(() => (summary.value ? formatBRL(summary.value.revenueInCents) : PLACEHOLDER))
const marginLabel = computed(() => (summary.value ? formatMarginPercent(summary.value.marginPercent) : PLACEHOLDER))
const expensesLabel = computed(() => (summary.value ? formatBRL(summary.value.expensesInCents) : PLACEHOLDER))
const marginBadge = computed(() => {
  if (!summary.value) return undefined
  return summary.value.isBelowHealthyMargin
    ? t('dashboard.marginAlert', { threshold: HEALTHY_MARGIN_PERCENT })
    : t('dashboard.marginHealthy')
})

// Public address of the barbershop, for the "Ver minha página" link (the guard already loaded the barbershop).
const tenantStore = useTenantStore()
const publicPath = computed(() => (tenantStore.tenant ? `/${tenantStore.tenant.slug}` : null))

/** Current price of a service of the barber (for requests not concluded yet). */
/** The total frozen at booking; for older bookings, the services' current prices (undefined if one was removed). */
function priceOf(request: BookingRequest): number | undefined {
  if (request.priceInCents !== null) return request.priceInCents
  const prices = request.serviceIds.map((id) => settingsStore.schedule.services.find((service) => service.id === id)?.priceInCents)
  return prices.some((price) => price === undefined) ? undefined : prices.reduce((sum: number, price) => sum + (price ?? 0), 0)
}

onMounted(() => {
  void dashboardStore.load()
  void agendaStore.load()
  void tenantStore.ensureLoaded()
  if (isOwner.value || authStore.user?.role === 'barber') {
    void teamStore.ensureLoaded()
  }
})

// "Agenda de hoje": conclude in one click, with a few seconds to undo a mistaken tap.
const busyRequestId = ref<number | null>(null)
// New requests and cancellations show up without F5: on a push, when the app comes back to the front, and every
// 30 s while the dashboard is visible. Skipped while the barber is accepting, refusing or concluding.
useLiveRefresh(() => agendaStore.load({ silent: true }), { isBusy: () => busyRequestId.value !== null })
const lastCompleted = useUndoWindow<{ id: number; priceInCents: number }>()
/** Message of the last agenda change the API refused. */
const agendaError = ref('')

// The team on the agenda (owner, 2+ barbers): who attends, the "Barbeiro" filter and "Passar para outro barbeiro".
const agendaTeam = useAgendaTeam()
const ALL_STAFF = 'all'
const staffFilterOptions = computed(() => [
  { value: ALL_STAFF, label: t('dashboard.staffFilter.all') },
  ...agendaTeam.activeStaff.value.map((member) => ({ value: String(member.id), label: member.name })),
])
const staffFilter = computed({
  get: () => (agendaTeam.filterStaffId.value === null ? ALL_STAFF : String(agendaTeam.filterStaffId.value)),
  set: (value: string) => (agendaTeam.filterStaffId.value = value === ALL_STAFF ? null : Number(value)),
})
const reassignOverlay = useQueryOverlay('passar')
const reassigning = computed(() => {
  const id = Number(reassignOverlay.value.value)
  return [...agendaStore.todayAgenda, ...agendaStore.upcoming, ...agendaStore.pendingRequests].find((request) => request.id === id) ?? null
})

const agenda = computed(() => agendaTeam.visible(agendaStore.todayAgenda))
const upcoming = computed(() => agendaTeam.visible(agendaStore.upcoming))
const pending = computed(() => agendaTeam.visible(agendaStore.pendingRequests))
/** Cancelled by the client: shown, but not counted in "x de y concluídos". */
const activeAgendaCount = computed(() => agenda.value.filter((request) => request.status !== AppointmentStatus.Cancelled).length)
const completedCount = computed(() => agenda.value.filter((request) => request.status === AppointmentStatus.Completed).length)

/** Runs an agenda change on the API; a refusal (e.g. already answered elsewhere) is shown and the lists reload. */
async function attempt(change: () => Promise<void>): Promise<void> {
  agendaError.value = ''
  try {
    await change()
  } catch (caught) {
    agendaError.value = t(`errors.api.${messageKey(caught)}`)
    await agendaStore.load()
  }
}

async function complete(requestId: number): Promise<void> {
  busyRequestId.value = requestId
  await attempt(async () => {
    const request = await agendaStore.complete(requestId)
    lastCompleted.offer({ id: request.id, priceInCents: request.completedPriceInCents ?? 0 })
    await dashboardStore.load()
  })
  busyRequestId.value = null
}

async function undo(): Promise<void> {
  const completed = lastCompleted.take()
  if (!completed) return
  await attempt(async () => {
    await agendaStore.undoCompletion(completed.id)
    await dashboardStore.load()
  })
}
</script>

<template>
  <main class="mx-auto w-full max-w-md px-4 pt-6 pb-12">
    <header class="flex items-center gap-3">
      <AvatarImage :src="avatarUrl" :alt="t('bioLink.avatarAlt', { name: profile.name })" size="md" />
      <div class="min-w-0 flex-1">
        <p class="text-xs font-semibold text-muted">
          <time :datetime="toIsoDate(today)">{{ todayLabel }}</time>
        </p>
        <h1 class="text-xl leading-tight break-words">
          <template v-if="settingsStore.isLoaded">{{ t('dashboard.greeting', { name: firstName }) }}</template>
          <span
            v-else
            class="inline-block h-6 w-36 animate-pulse rounded-full bg-raised align-middle"
            :aria-label="t('dashboard.loading')"
          />
        </h1>
        <!-- Same tab: a new window in Instagram/WhatsApp browsers closes everything when it is closed. -->
        <p>
          <RouterLink
            :to="publicPath ?? '/painel'"
            class="inline-block min-h-4 text-xs font-semibold text-accent"
            :class="{ invisible: !publicPath }"
          >
            {{ t('dashboard.openPublicPage') }} →
          </RouterLink>
        </p>
      </div>
      <RouterLink
        to="/painel/configuracoes"
        :aria-label="t('dashboard.settings')"
        :title="t('dashboard.settings')"
        class="flex size-11 shrink-0 items-center justify-center rounded-full bg-surface ring-1 ring-line shadow-soft transition hover:-translate-y-0.5 hover:text-accent"
      >
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <circle cx="12" cy="12" r="3" />
          <path
            d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"
          />
        </svg>
      </RouterLink>
      <button
        type="button"
        :aria-label="t('auth.logout')"
        :title="t('auth.logout')"
        class="flex size-11 shrink-0 items-center justify-center rounded-full bg-surface ring-1 ring-line shadow-soft transition hover:-translate-y-0.5 hover:text-danger"
        @click="logout"
      >
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" />
        </svg>
      </button>
    </header>

    <p
      v-if="isMissingAddress && isOwner"
      class="mt-6 flex flex-wrap items-center justify-between gap-2 rounded-card bg-danger/10 px-4 py-3 text-sm font-semibold text-danger ring-1 ring-danger/40"
      role="alert"
    >
      {{ t('dashboard.addressMissing') }}
      <RouterLink to="/painel/configuracoes?aba=link" class="underline">{{ t('dashboard.addressMissingLink') }}</RouterLink>
    </p>

    <section class="mt-8" :aria-labelledby="'dashboard-period'">
      <div class="flex items-center justify-between gap-3">
        <h2 id="dashboard-period" class="text-sm font-bold text-muted">{{ periodTitle }}</h2>
        <span
          class="flex items-center gap-1 rounded-full bg-raised px-2.5 py-1 text-[11px] font-bold text-muted ring-1 ring-line"
          :title="t('dashboard.monthToDateInfo')"
        >
          <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5M12 8h.01" />
          </svg>
          {{ t('dashboard.monthToDate') }}
          <span class="sr-only">— {{ t('dashboard.monthToDateInfo') }}</span>
        </span>
      </div>
      <div v-if="canSeePrices" class="mt-3 grid grid-cols-2 gap-3">
        <RouterLink
          to="/painel/historico"
          class="col-span-2 rounded-card transition hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
          :aria-label="t('dashboard.revenueLink', { value: revenueLabel })"
        >
          <MetricCard tone="accent" :label="t('dashboard.revenue')" :value="revenueLabel" :hint="t('dashboard.seeHistory')" />
        </RouterLink>
        <RouterLink
          v-if="isOwner"
          to="/painel/despesas"
          class="rounded-card transition hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
          :aria-label="t('dashboard.expensesLink', { value: expensesLabel })"
        >
          <MetricCard class="h-full" :label="t('dashboard.expenses')" :value="expensesLabel" />
        </RouterLink>
        <MetricCard v-else :label="t('dashboard.expenses')" :value="expensesLabel" />
        <MetricCard :label="t('dashboard.profit')" :value="summary ? formatBRL(summary.profitInCents) : PLACEHOLDER" />
        <MetricCard
          class="col-span-2"
          :label="t('dashboard.margin')"
          :value="marginLabel"
          :badge="marginBadge"
          :tone="summary?.isBelowHealthyMargin ? 'danger' : 'success'"
        >
          <template #info>
            <InfoTooltip :label="t('dashboard.marginInfo.label')">
              <MarginExplanation
                v-if="summary && dashboardStore.finances"
                :revenue-in-cents="summary.revenueInCents"
                :expenses="dashboardStore.finances.expenses"
                :profit-in-cents="summary.profitInCents"
                :margin-percent="summary.marginPercent"
              />
              <p v-else>{{ t('dashboard.marginInfo.formula') }}</p>
            </InfoTooltip>
          </template>
        </MetricCard>
      </div>
    </section>

    <section class="mt-2" :aria-label="t('dashboard.newAppointment')">
      <RouterLink :to="{ name: 'appointment-new' }" class="inline-flex min-h-11 items-center text-sm font-semibold text-accent">
        {{ t('dashboard.newAppointment') }} →
      </RouterLink>
    </section>

    <section class="mt-2" :aria-label="t('agendaGrid.title')">
      <RouterLink :to="{ name: 'agenda-grid' }" class="inline-flex min-h-11 items-center text-sm font-semibold text-accent">
        {{ t('agendaGrid.openFromDashboard') }} →
      </RouterLink>
    </section>

    <section v-if="canSeeCommission" class="mt-2" :aria-label="t('commission.title')">
      <RouterLink to="/painel/comissao" class="inline-flex min-h-11 items-center text-sm font-semibold text-accent">
        {{ t('commission.openFromDashboard') }} →
      </RouterLink>
    </section>

    <section v-if="canManageOwnBlocks" class="mt-2" :aria-label="t('team.myAgenda.title')">
      <RouterLink :to="{ name: 'my-agenda' }" class="inline-flex min-h-11 items-center text-sm font-semibold text-accent">
        {{ t('team.myAgenda.open') }} →
      </RouterLink>
    </section>

    <section v-if="isOwner" class="mt-6" :aria-label="t('team.title')">
      <RouterLink to="/painel/equipe" class="inline-flex min-h-11 items-center text-sm font-semibold text-accent">
        {{ teamStore.showTeamNav ? t('team.openTeam') : t('team.addFromDashboard') }} →
      </RouterLink>
    </section>

    <p
      v-if="agendaError || agendaStore.hasFailed"
      class="mt-8 rounded-card bg-danger/10 px-4 py-3 text-sm text-danger ring-1 ring-danger/40"
      role="alert"
    >
      {{ agendaError || t('dashboard.agendaFailed') }}
    </p>

    <div v-if="agendaTeam.showsTeam.value" class="mt-8">
      <SelectField v-model="staffFilter" :label="t('dashboard.staffFilter.label')" :options="staffFilterOptions" />
    </div>

    <section class="mt-10" aria-labelledby="today-agenda-title">
      <div class="flex items-center justify-between gap-3">
        <h2 id="today-agenda-title" class="text-xl">{{ t('dashboard.agenda.title') }}</h2>
        <span v-if="agenda.length" class="text-xs font-bold text-muted">
          {{ t('dashboard.agenda.progress', { done: completedCount, total: activeAgendaCount }) }}
        </span>
      </div>
      <ul v-if="!agendaStore.isLoaded" class="mt-4 grid gap-3" aria-hidden="true">
        <li v-for="index in 2" :key="index" class="h-36 animate-pulse rounded-card bg-surface ring-1 ring-line" />
      </ul>
      <ul v-else-if="agenda.length" class="mt-4 grid gap-3">
        <li v-for="request in agenda" :key="request.id">
          <TodayAgendaCard
            :request="request"
            :price-in-cents="priceOf(request)"
            :is-busy="busyRequestId === request.id"
            :barbershop-name="profile.name"
            :barbershop-address="shopAddress"
            @complete="complete"
          >
            <template v-if="agendaTeam.showsTeam.value" #staff>
              <AppointmentStaffLine
                :name="agendaTeam.staffNameOf(request)"
                :client="request.clientName"
                :can-reassign="agendaTeam.canReassign(request)"
                @reassign="reassignOverlay.open(String(request.id))"
              />
            </template>
          </TodayAgendaCard>
        </li>
      </ul>
      <p v-else class="mt-4 rounded-card bg-surface px-4 py-6 text-center text-sm text-muted ring-1 ring-line shadow-soft">
        {{ t('dashboard.agenda.empty') }}
      </p>
    </section>

    <section v-if="upcoming.length" class="mt-10" aria-labelledby="upcoming-title">
      <h2 id="upcoming-title" class="text-xl">{{ t('dashboard.upcoming.title') }}</h2>
      <ul class="mt-4 grid gap-3">
        <li v-for="request in upcoming" :key="request.id">
          <UpcomingAppointmentCard :request="request" :price-in-cents="priceOf(request)" :barbershop-name="profile.name">
            <template v-if="agendaTeam.showsTeam.value" #staff>
              <AppointmentStaffLine
                :name="agendaTeam.staffNameOf(request)"
                :client="request.clientName"
                :can-reassign="agendaTeam.canReassign(request)"
                @reassign="reassignOverlay.open(String(request.id))"
              />
            </template>
          </UpcomingAppointmentCard>
        </li>
      </ul>
    </section>

    <section class="mt-10">
      <div class="flex items-center justify-between">
        <h2 class="text-xl">{{ t('dashboard.pendingTitle') }}</h2>
        <span class="flex h-7 min-w-7 items-center justify-center rounded-full bg-accent px-2 text-xs font-extrabold text-on-accent">
          {{ agendaStore.isLoaded ? pending.length : '·' }}
        </span>
      </div>

      <TransitionGroup tag="ul" name="request" class="relative mt-4 grid gap-3">
        <li v-for="request in pending" :key="request.id">
          <PendingRequestCard
            :request="request"
            :price-in-cents="priceOf(request)"
            @accept="attempt(() => agendaStore.accept($event))"
            @reject="attempt(() => agendaStore.reject($event))"
          >
            <template v-if="agendaTeam.showsTeam.value" #staff>
              <AppointmentStaffLine
                :name="agendaTeam.staffNameOf(request)"
                :client="request.clientName"
                :can-reassign="agendaTeam.canReassign(request)"
                @reassign="reassignOverlay.open(String(request.id))"
              />
            </template>
          </PendingRequestCard>
        </li>
      </TransitionGroup>
      <ul v-if="!agendaStore.isLoaded" class="mt-4 grid gap-3" aria-hidden="true">
        <li class="h-40 animate-pulse rounded-card bg-surface ring-1 ring-line" />
      </ul>
      <p
        v-else-if="pending.length === 0"
        class="mt-4 rounded-card bg-surface px-4 py-6 text-center text-sm text-muted ring-1 ring-line shadow-soft"
      >
        {{ t('dashboard.pendingEmpty') }}
      </p>
    </section>
    <!-- Last: it shows up only after asking the browser, so it never pushes the agenda down. -->
    <PushPrompt class="mt-10" />

    <UndoToast
      v-if="lastCompleted.pending.value"
      :message="t('dashboard.agenda.completedToast', { value: formatBRL(lastCompleted.pending.value.priceInCents) })"
      :action-label="t('dashboard.agenda.undo')"
      @action="undo"
    />
    <ReassignSheet
      v-if="reassigning && agendaTeam.canReassign(reassigning)"
      :request="reassigning"
      :staff="agendaTeam.reassignTargets(reassigning)"
      @close="reassignOverlay.close()"
    />
  </main>
</template>

<style scoped>
.request-leave-active {
  transition: all 0.25s ease;
  position: absolute;
  width: 100%;
}
.request-leave-to {
  opacity: 0;
  transform: translateX(24px);
}
.request-move {
  transition: transform 0.25s ease;
}
</style>
