import { createRouter, createWebHistory, type RouteRecordRaw, type RouterScrollBehavior } from 'vue-router'
import {
  BARBERSHOP_CLIENT_LOGIN_ROUTE,
  CLIENT_APPOINTMENTS_ROUTE,
  CLIENT_BARBERSHOPS_ROUTE,
  CLIENT_BOOK_ROUTE,
  CLIENT_PROFILE_ROUTE,
  CLIENT_PRODUCTS_ROUTE,
  CLIENT_REVIEW_ROUTE,
  clientAccountLocation,
} from '@/Domain/Client/client.guard'
import { lastVisitedSlug } from '@/Domain/Settings/publicPage.store'

declare module 'vue-router' {
  interface RouteMeta {
    /** Client-facing page: shows the visitor light/dark toggle. */
    isPublic?: boolean
    openBooking?: boolean
    /** Client page outside a barbershop: theme and light/dark choice of the last barbershop visited. */
    usesVisitedTheme?: boolean
    /** Barber-only page: needs a session (see Domain/Identity/auth.guard.ts). */
    requiresAuth?: boolean
    /** Owner-only page: a barber is sent back to the panel (see Domain/Identity/auth.guard.ts). */
    requiresOwner?: boolean
    /** Report screen: the brand owner can pick "Todas as unidades" in the unit selector here. */
    reportScreen?: boolean
    /** Client-area page: needs the client's session (see Domain/Client/client.guard.ts). */
    requiresClient?: boolean
    /** Client area inside a barbershop (/<slug>/account…): its own header and menu, no light/dark toggle. */
    clientArea?: boolean
    /** linkcut's entrance (/, /cadastrar, /entrar): one page, the mode picks the form and the photo. */
    authMode?: 'sign-up' | 'login'
    /** The client's entrance (/<slug>/login, /conta/entrar, /conta/finalizar): same idea. */
    clientAuthMode?: 'login' | 'register'
  }
}

const BarberAuthView = () => import('@/Home/BarberAuthView.vue')
const ClientAuthView = () => import('@/Domain/Client/ClientAuthView.vue')

export const routes: RouteRecordRaw[] = [
  // One component for the three: switching keeps the page and only swaps the form and the photo.
  { path: '/', name: 'home', component: BarberAuthView, meta: { authMode: 'sign-up' } },
  { path: '/cadastrar', name: 'sign-up', component: BarberAuthView, meta: { authMode: 'sign-up' } },
  { path: '/entrar', name: 'login', component: BarberAuthView, meta: { authMode: 'login' } },
  {
    path: '/painel/boas-vindas',
    name: 'onboarding',
    component: () => import('@/Domain/Onboarding/OnboardingView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/painel',
    name: 'dashboard',
    component: () => import('@/Dashboard/DashboardView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/painel/historico',
    name: 'history',
    component: () => import('@/Domain/Finance/History/HistoryView.vue'),
    meta: { requiresAuth: true, reportScreen: true },
  },
  {
    path: '/painel/marca',
    name: 'brand-report',
    component: () => import('@/Domain/Finance/BrandReport/BrandReportView.vue'),
    meta: { requiresAuth: true, reportScreen: true },
  },
  {
    path: '/painel/despesas',
    name: 'expenses',
    component: () => import('@/Domain/Finance/Expenses/ExpensesView.vue'),
    meta: { requiresAuth: true, requiresOwner: true },
  },
  {
    path: '/painel/caixa',
    name: 'cashier',
    component: () => import('@/Domain/Cashier/CashierView.vue'),
    meta: { requiresAuth: true, requiresOwner: true },
  },
  {
    path: '/painel/caixa/historico',
    name: 'cashier-history',
    component: () => import('@/Domain/Cashier/CashierHistoryView.vue'),
    meta: { requiresAuth: true, requiresOwner: true },
  },
  {
    path: '/painel/caixa/historico/:id(\\d+)',
    name: 'cashier-session',
    component: () => import('@/Domain/Cashier/CashSessionView.vue'),
    meta: { requiresAuth: true, requiresOwner: true },
  },
  {
    path: '/painel/comandas',
    name: 'tabs',
    component: () => import('@/Domain/Sales/TabListView.vue'),
    meta: { requiresAuth: true, requiresOwner: true },
  },
  // Open to the team too: the barber reaches the tab of their own appointment (the API checks who may see it).
  {
    path: '/painel/comandas/:id(\\d+)',
    name: 'tab',
    component: () => import('@/Domain/Sales/TabPlaceholderView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/painel/configuracoes',
    name: 'settings',
    component: () => import('@/Domain/Settings/SettingsView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/painel/unidades/nova',
    name: 'unit-new',
    component: () => import('@/Domain/Tenant/NewUnitView.vue'),
    meta: { requiresAuth: true, requiresOwner: true },
  },
  {
    path: '/painel/agenda',
    name: 'agenda-grid',
    component: () => import('@/Domain/Schedule/AgendaGridView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/painel/agenda/novo',
    name: 'appointment-new',
    component: () => import('@/Domain/Schedule/AppointmentNewView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/painel/equipe',
    name: 'team',
    component: () => import('@/Domain/Team/TeamView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/painel/equipe/:id(\\d+)/agenda',
    name: 'staff-agenda',
    component: () => import('@/Domain/Team/StaffAgendaView.vue'),
    meta: { requiresAuth: true, requiresOwner: true },
  },
  {
    path: '/painel/minha-agenda',
    name: 'my-agenda',
    component: () => import('@/Domain/Team/MyAgendaView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/painel/comissao',
    name: 'commission',
    component: () => import('@/Domain/Finance/Commission/CommissionView.vue'),
    meta: { requiresAuth: true, reportScreen: true },
  },
  {
    path: '/convite/:token',
    name: 'staff-invite',
    component: () => import('@/Domain/Team/AcceptInviteView.vue'),
    meta: { isPublic: true },
  },
  {
    path: '/painel/reviews',
    redirect: { name: 'settings', query: { aba: 'avaliacoes' } },
  },
  // Client area without a barbershop: the barbershops where the client booked, each opening /<slug>/account.
  {
    path: '/account',
    name: CLIENT_BARBERSHOPS_ROUTE,
    component: () => import('@/Domain/Client/ClientBarbershopsView.vue'),
    meta: { requiresClient: true, usesVisitedTheme: true },
  },
  // Old addresses of the client area (e-mails, pushes and bookmarks already out there).
  // Their meta counts only until the redirect ends: the first paint already has the visited theme.
  { path: '/conta', redirect: () => clientAccountLocation(lastVisitedSlug()), meta: { usesVisitedTheme: true } },
  { path: '/conta/barbearias', redirect: { name: CLIENT_BARBERSHOPS_ROUTE }, meta: { usesVisitedTheme: true } },
  { path: '/conta/perfil', redirect: () => clientAccountLocation(lastVisitedSlug(), CLIENT_PROFILE_ROUTE), meta: { usesVisitedTheme: true } },
  {
    path: '/conta/review/:appointment',
    redirect: (to) => clientAccountLocation(lastVisitedSlug(), CLIENT_REVIEW_ROUTE, { appointment: String(to.params.appointment) }),
    meta: { usesVisitedTheme: true },
  },
  // Kept for links that have no barbershop (e-mails, Google's return): sends on to the last /<slug>/login.
  {
    path: '/conta/entrar',
    name: 'client-login',
    component: ClientAuthView,
    meta: { clientAuthMode: 'login', usesVisitedTheme: true },
    beforeEnter: (to) => {
      const slug = lastVisitedSlug()
      return slug ? { name: BARBERSHOP_CLIENT_LOGIN_ROUTE, params: { slug }, query: to.query, replace: true } : true
    },
  },
  {
    path: '/conta/finalizar',
    name: 'client-register',
    component: ClientAuthView,
    meta: { clientAuthMode: 'register', usesVisitedTheme: true },
  },
  {
    path: '/conta/entrar/google',
    name: 'client-google',
    component: () => import('@/Domain/Client/ClientGoogleCallbackView.vue'),
    meta: { usesVisitedTheme: true },
  },
  {
    path: '/conta/lembretes-desativados',
    name: 'client-opt-out',
    component: () => import('@/Domain/Client/ClientOptOutView.vue'),
    meta: { usesVisitedTheme: true },
  },
  { path: '/privacidade', name: 'privacy', component: () => import('@/Legal/LegalDocumentView.vue'), props: { document: 'privacy' } },
  { path: '/termos', name: 'terms', component: () => import('@/Legal/LegalDocumentView.vue'), props: { document: 'terms' } },
  // Public pages of each barbershop, by slug. Kept after the fixed paths above.
  { path: '/:slug', name: 'bio-link', component: () => import('@/BioLink/BioLinkView.vue'), meta: { isPublic: true } },
  {
    path: '/:slug/portfolio',
    name: 'portfolio',
    component: () => import('@/Portfolio/PortfolioView.vue'),
    meta: { isPublic: true },
  },
  // The client's sign-in, with the barbershop's theme; it opens /<slug>/account.
  {
    path: '/:slug/login',
    name: BARBERSHOP_CLIENT_LOGIN_ROUTE,
    component: ClientAuthView,
    meta: { isPublic: true, clientAuthMode: 'login' },
  },
  // The barber's sign-in on the barbershop's own page, with its theme (only its barbers get in).
  {
    path: '/:slug/panel/login',
    name: 'barber-login',
    component: () => import('@/Home/BarberPageLoginView.vue'),
    meta: { isPublic: true, authMode: 'login' },
  },
  // The client area inside the barbershop: its theme, its name and only its appointments.
  {
    path: '/:slug/account',
    name: CLIENT_APPOINTMENTS_ROUTE,
    component: () => import('@/Domain/Client/ClientAppointmentsView.vue'),
    meta: { isPublic: true, requiresClient: true, clientArea: true },
  },
  // "Agendar" from the client area: the booking opens on top of it, and closing goes back to it.
  {
    path: '/:slug/account/book',
    name: CLIENT_BOOK_ROUTE,
    component: () => import('@/Domain/Client/ClientAppointmentsView.vue'),
    meta: { isPublic: true, requiresClient: true, clientArea: true, openBooking: true },
  },
  {
    path: '/:slug/account/profile',
    name: CLIENT_PROFILE_ROUTE,
    component: () => import('@/Domain/Client/ClientProfileView.vue'),
    meta: { isPublic: true, requiresClient: true, clientArea: true },
  },
  // Only when the barbershop has an active product (the menu hides the tab otherwise).
  {
    path: '/:slug/account/products',
    name: CLIENT_PRODUCTS_ROUTE,
    component: () => import('@/Domain/Catalog/ClientProductsView.vue'),
    meta: { isPublic: true, requiresClient: true, clientArea: true },
  },
  {
    path: '/:slug/account/review/:appointment',
    name: CLIENT_REVIEW_ROUTE,
    component: () => import('@/Domain/Review/ClientReviewView.vue'),
    meta: { isPublic: true, requiresClient: true, clientArea: true },
  },
  // Old address of the barber's sign-in, still in e-mails already sent.
  { path: '/:slug/entrar', redirect: (to) => ({ name: 'barber-login', params: to.params, query: to.query }) },
  // Opens the booking modal on top of the portfolio, as its own history entry.
  {
    path: '/:slug/portfolio/agendar',
    name: 'portfolio-booking',
    component: () => import('@/Portfolio/PortfolioView.vue'),
    meta: { isPublic: true, openBooking: true },
  },
  // Opens the booking modal on top of the bio link page.
  {
    path: '/:slug/agendar',
    name: 'booking',
    component: () => import('@/BioLink/BioLinkView.vue'),
    meta: { isPublic: true, openBooking: true },
  },
  { path: '/:pathMatch(.*)*', redirect: '/' },
]

/** A new page starts at the top; a sheet or a tab of the same page (only the query changes) keeps the place. */
export const scrollBehavior: RouterScrollBehavior = (to, from) => (to.path === from.path ? false : { top: 0 })

export const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior,
})
