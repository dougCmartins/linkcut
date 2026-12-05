<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute, useRouter } from 'vue-router'
import AuthHeading from '@/components/ui/AuthHeading.vue'
import ChannelPicker from './ChannelPicker.vue'
import CodeForm from './CodeForm.vue'
import CredentialsForm from './CredentialsForm.vue'
import { safeRedirect } from './auth.guard'
import { fetchDemoAccounts } from './auth.api'
import { LoginStep, type Credentials, type DemoAccount, type TwoFactorChannel } from './auth.model'
import { useAuthStore } from './auth.store'
import { useSettingsStore } from '@/Domain/Settings/settings.store'

/**
 * Barber sign-in: e-mail and password, then the code. On the barbershop's own page (/<slug>/panel/login) only its
 * barbers get in; on linkcut's /entrar (no slug) the e-mail alone finds the barbershop.
 */
const props = withDefaults(defineProps<{ slug?: string | null }>(), { slug: null })
const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

/**
 * Development only: the seed's test accounts (individual barber, brand owner, branch barber), read from the API so
 * they always match the database. A test account signs in from any barbershop's page, like on /entrar.
 */
const demoAccounts = ref<DemoAccount[]>([])
const isDemo = (credentials: Credentials) =>
  demoAccounts.value.some((account) => account.email === credentials.email && account.password === credentials.password)
/** Mailpit, where the code of the test accounts arrives (same host as the app, port 8025). */
const mailboxUrl = `${window.location.protocol}//${window.location.hostname}:8025`

onMounted(() => {
  if (import.meta.env.DEV) void fetchDemoAccounts().then((accounts) => (demoAccounts.value = accounts), () => undefined)
})

const errorMessage = computed(() => {
  if (!auth.error) return ''
  const { code, attemptsLeft } = auth.error
  return t(`errors.api.${code}`, { attempts: attemptsLeft ?? 0 })
})

const stepTitle = computed(() => t(`auth.steps.${auth.step}.title`))
const stepSubtitle = computed(() => t(`auth.steps.${auth.step}.subtitle`))

function submitCredentials(credentials: Credentials): void {
  void auth.submitCredentials(credentials, isDemo(credentials) ? null : props.slug)
}

function chooseChannel(channel: TwoFactorChannel): void {
  void auth.requestCode(channel)
}

/** Signed in and on the way to the dashboard: the code step stays on screen ("Verificando…") until it opens. */
const isEntering = ref(false)

async function submitCode(code: string): Promise<void> {
  if (!(await auth.submitCode(code))) return
  isEntering.value = true
  // Starts the dashboard's settings (name, theme) and its code while the guard checks the barbershop.
  void useSettingsStore().ensureLoaded()
  void import('@/Dashboard/DashboardView.vue')
  try {
    await router.replace(safeRedirect(route.query.redirect))
  } finally {
    isEntering.value = false
  }
}

// The next visit to the login starts from the first step again.
onBeforeUnmount(() => {
  if (auth.session) auth.restart()
})
</script>

<template>
  <section>
    <p
      v-if="route.query.conta === 'excluida'"
      class="mb-6 rounded-card bg-raised px-4 py-3 text-sm font-semibold ring-1 ring-line"
      role="status"
    >
      {{ t('settings.account.deleted') }}
    </p>

    <ol class="mb-6 flex max-w-40 gap-1.5" :aria-label="t('auth.progress')">
      <li
        v-for="(item, index) in Object.values(LoginStep)"
        :key="item"
        class="h-1.5 flex-1 rounded-full transition"
        :class="Object.values(LoginStep).indexOf(auth.step) >= index ? 'bg-accent' : 'bg-raised'"
        :aria-current="item === auth.step ? 'step' : undefined"
      />
    </ol>

    <AuthHeading :title="stepTitle" :subtitle="stepSubtitle" />

    <p
      v-if="errorMessage"
      class="mb-5 rounded-card bg-danger/10 px-4 py-3 text-sm font-semibold text-danger ring-1 ring-danger/40"
      role="alert"
    >
      {{ errorMessage }}
    </p>

    <CredentialsForm
      v-if="auth.step === LoginStep.Credentials"
      :is-busy="auth.isBusy"
      :demo-accounts="demoAccounts"
      @submit="submitCredentials"
    />
    <ChannelPicker
      v-else-if="auth.step === LoginStep.Channel && auth.challenge"
      :destinations="auth.challenge.destinations"
      :is-busy="auth.isBusy"
      @choose="chooseChannel"
      @back="auth.restart()"
    />
    <CodeForm
      v-else-if="auth.step === LoginStep.Code && auth.delivery"
      :delivery="auth.delivery"
      :error="auth.error"
      :is-busy="auth.isBusy || isEntering"
      @submit="submitCode"
      @resend="auth.resendCode()"
      @change-channel="auth.changeChannel()"
    />
    <a
      v-if="demoAccounts.length && auth.step === LoginStep.Code"
      :href="mailboxUrl"
      target="_blank"
      rel="noopener noreferrer"
      class="mt-4 inline-flex text-sm font-bold text-accent underline"
    >
      {{ t('auth.demo.openMailbox') }}
    </a>

    <!-- "Ainda não tem conta? Criar", only on the first step. -->
    <slot v-if="auth.step === LoginStep.Credentials" name="switch" />
  </section>
</template>
