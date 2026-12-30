<script setup lang="ts">
import { computed, defineAsyncComponent, watch, watchEffect } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import PaletteToggle from '@/components/ui/PaletteToggle.vue'
import UndoToast from '@/components/ui/UndoToast.vue'
import { useI18n } from 'vue-i18n'
import { useConsentStore } from '@/Legal/consent.store'
import { useAgendaGridStore } from '@/Domain/Schedule/agendaGrid.store'
import { useBookingStore } from '@/Domain/Schedule/booking.store'
import { useCashierStore } from '@/Domain/Cashier/cashier.store'
import { useTabStore } from '@/Domain/Sales/tab.store'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import { lastVisitedSlug, usePublicPageStore } from '@/Domain/Settings/publicPage.store'
import { useSettingsStore } from '@/Domain/Settings/settings.store'
import { useTenantStore } from '@/Domain/Tenant/tenant.store'
import { useOrganizationStore } from '@/Domain/Tenant/organization.store'
import { useTeamStore } from '@/Domain/Team/team.store'
import UnitSelector from '@/Domain/Tenant/UnitSelector.vue'
import NewUnitNotice from '@/Domain/Tenant/NewUnitNotice.vue'
import { provideButtonStyle } from '@/composables/useButtonStyle'
import { applyThemeToDocument, useVisitorMode } from '@/composables/useTheme'
import { leaveTo } from '@/composables/useQueryOverlay'
import { LoadStatus } from '@/types/loadStatus'

// Loaded only when "Agendar" opens: the rest of the public page does not wait for the booking code.
const BookingModal = defineAsyncComponent(() => import('@/Domain/Schedule/BookingModal.vue'))

// The privacy notice downloads only when it has to show (first visit, or "Preferências de cookies").
const CookieBanner = defineAsyncComponent(() => import('@/Legal/CookieBanner.vue'))

// The panel menu (never on public pages, so it stays out of their download).
const PanelNav = defineAsyncComponent(() => import('@/Dashboard/PanelNav.vue'))
const consent = useConsentStore()

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const bookingStore = useBookingStore()
const authStore = useAuthStore()
const settingsStore = useSettingsStore()
const publicPageStore = usePublicPageStore()
const tenantStore = useTenantStore()
const organizationStore = useOrganizationStore()
const teamStore = useTeamStore()
const agendaGridStore = useAgendaGridStore()
const cashierStore = useCashierStore()
const tabStore = useTabStore()
const { visitorMode } = useVisitorMode(() => publicPageStore.slug)

// Before the first navigation ends, the address already says which page is opening (no flash of the default theme).
const openingRoute = computed(() => (route.matched.length ? route : router.resolve(router.options.history.location)))

// Public pages use the theme of the barbershop being visited (visitors may switch light/dark), and the client pages
// outside it keep the one visited last; the dashboard uses the barber's own saved theme.
const usesVisitorTheme = computed(() => Boolean(openingRoute.value.meta.isPublic || openingRoute.value.meta.usesVisitedTheme))
const pageTheme = computed(() => (usesVisitorTheme.value ? publicPageStore.theme : settingsStore.theme))
watchEffect(() => applyThemeToDocument(pageTheme.value, usesVisitorTheme.value ? visitorMode.value : null))
provideButtonStyle(computed(() => pageTheme.value.buttonStyle))

/** The barbershop just opened, even if still loading; a link that does not exist gives way to the last one visited. */
function visitedSlug(): string | null {
  return (publicPageStore.status !== LoadStatus.NotFound && publicPageStore.slug) || lastVisitedSlug()
}

// Which barbershop gives the theme: the one in the address, or (client pages outside it) the one visited.
watch(
  () => (openingRoute.value.meta.usesVisitedTheme ? visitedSlug() : openingRoute.value.params.slug),
  (slug) => {
    if (typeof slug === 'string') void publicPageStore.load(slug)
  },
  { immediate: true },
)

// The dashboard pages need the barber's settings (name, photo, theme, services) and the unit list.
watch(
  () => route.meta.requiresAuth,
  (requiresAuth) => {
    if (requiresAuth) {
      void organizationStore.ensureLoaded()
      void settingsStore.ensureLoaded()
    }
  },
  { immediate: true },
)
watch(
  () => authStore.user,
  (user) => {
    if (!user) {
      settingsStore.clear()
      tenantStore.clear()
      organizationStore.clear()
      teamStore.clear()
      agendaGridStore.clear()
      cashierStore.clear()
      tabStore.clear()
    }
  },
)

// The booking modal follows the address (/:slug/agendar): the phone's back button closes it, not the page.
watch(
  () => route.meta.openBooking,
  (openBooking) => (openBooking ? bookingStore.openModal() : bookingStore.closeModal()),
  { immediate: true },
)

// The booking modal belongs to the public pages: leaving them (e.g. "Finalizar cadastro") closes it.
watch(
  () => route.meta.isPublic,
  (isPublic) => {
    if (!isPublic) bookingStore.closeModal()
  },
)

// A booking that finished after the modal closed: its answer stays a few seconds at the bottom of the page.
const NOTICE_MS = 8000
let noticeTimer: ReturnType<typeof setTimeout> | undefined
watch(
  () => bookingStore.notice,
  (notice) => {
    clearTimeout(noticeTimer)
    if (notice) noticeTimer = setTimeout(() => bookingStore.showNotice(null), NOTICE_MS)
  },
)

function closeBooking(): void {
  bookingStore.closeModal()
  // Back to the page it was opened from, or (a shared /agendar link) to the page under it, without leaving the app.
  // From the client area (/<slug>/account/book), back to /<slug>/account.
  if (route.meta.openBooking) leaveTo(router, route.path.replace(/\/(agendar|book)\/?$/, ''))
}
</script>

<template>
  <PaletteToggle v-if="route.meta.isPublic && !route.meta.clientArea" class="fixed top-4 right-4 z-40" />
  <UnitSelector v-if="route.meta.requiresAuth" />
  <NewUnitNotice v-if="route.meta.requiresAuth" />
  <RouterView />
  <PanelNav v-if="route.meta.requiresAuth && route.name !== 'onboarding'" />
  <BookingModal v-if="bookingStore.isModalOpen && publicPageStore.bookingOptions" @close="closeBooking" />
  <UndoToast
    v-if="bookingStore.notice && !bookingStore.isModalOpen"
    :message="bookingStore.notice.message"
    :action-label="t('booking.notice.ok')"
    @action="bookingStore.showNotice(null)"
  />
  <CookieBanner v-if="!consent.hasDecided || consent.isPanelOpen" />
</template>
