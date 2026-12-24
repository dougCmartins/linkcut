import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { render, waitFor } from '@testing-library/vue'
import { createPinia, setActivePinia } from 'pinia'
import { createMemoryHistory, createRouter } from 'vue-router'
import App from '@/App.vue'
import { createTestSettings, installFakeSettingsApi, publicPageBody, settingsBody, SLUG } from '@/Domain/Settings/__tests__/fakeSettingsApi'
import { clientRoutes, clientSessionBody } from '@/Domain/Client/__tests__/fakeClientApi'
import { useClientStore } from '@/Domain/Client/client.store'
import { i18n } from '@/i18n'
import { routes } from '@/router'
import { usePublicPageStore } from '@/Domain/Settings/publicPage.store'
import { LoadStatus } from '@/types/loadStatus'
import { ThemeMode, ThemePalette } from '@/types/theme'
import { envelope, type FakeHandler } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'

function themedSettings(palette: ThemePalette, mode: ThemeMode = ThemeMode.Light) {
  const settings = createTestSettings()
  settings.theme = { ...settings.theme, palette, mode }
  return settings
}

/** The API with the barbershops "rafael" (ocean, light) and "navalha" (wine). */
function installApi(extraRoutes: Record<string, FakeHandler> = {}) {
  const navalha = themedSettings(ThemePalette.Wine)
  installFakeSettingsApi(themedSettings(ThemePalette.Ocean), {
    ...clientRoutes(),
    'GET /public/navalha': () => ({ status: 200, body: publicPageBody(navalha) }),
    'GET /public/navalha/booking-options': () => ({ status: 200, body: { services: [], weekly_hours: [], vacation: {} } }),
    ...extraRoutes,
  })
}

const unreachable: Record<string, FakeHandler> = {
  [`GET /public/${SLUG}`]: () => envelope('SERVER_ERROR', 500),
}

/** Opens the app as after a page load: new stores, the same localStorage. */
async function openApp(path: string) {
  const app = renderWithPlugins(App, {}, () => {
    const now = Date.now()
    const body = clientSessionBody()
    useClientStore().session = {
      accessToken: body.access_token,
      refreshToken: body.refresh_token,
      accessExpiresAt: now + 60_000,
      refreshExpiresAt: now + 120_000,
      client: { id: 11, name: 'Ana Souza', email: 'ana@example.com', phone: '11912345678', hasAccount: true, emailsEnabled: true },
    }
  })
  await app.router.push(path)
  return app
}

/** Holds the page of "navalha" until the returned function is called. */
function holdNavalha(): () => void {
  const fake = globalThis.fetch
  let release = (): void => {}
  const held = new Promise<void>((resolve) => (release = resolve))
  vi.stubGlobal('fetch', async (...args: Parameters<typeof fetch>) => {
    if (String(args[0]).includes('/public/navalha')) await held
    return fake(...args)
  })
  return () => release()
}

const root = document.documentElement
const shows = (palette: ThemePalette) => waitFor(() => expect(root.dataset.theme).toBe(palette))

describe('theme of the client area', () => {
  beforeEach(() => {
    localStorage.clear()
    delete root.dataset.theme
    delete root.dataset.mode
  })

  afterEach(() => {
    vi.restoreAllMocks()
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('keeps the theme of the barbershop from /<slug>/account to /account, also after a reload', async () => {
    // Arrange
    installApi()
    const app = await openApp(`/${SLUG}/account`)
    await shows(ThemePalette.Ocean)

    // Act
    await app.router.push('/account')

    // Assert
    await shows(ThemePalette.Ocean)

    // Act: reload with the API failing, the kept theme is used.
    app.unmount()
    delete root.dataset.theme
    installApi(unreachable)
    await openApp('/account')

    // Assert
    await shows(ThemePalette.Ocean)
  })

  it('on a reload of /account, loads the theme of the last barbershop opened here', async () => {
    // Arrange
    installApi()
    localStorage.setItem('linkcut.visited-slug', SLUG)

    // Act
    await openApp('/account')

    // Assert
    await shows(ThemePalette.Ocean)
  })

  it('paints /<slug> with the kept theme before the API answers', async () => {
    // Arrange
    installApi()
    const first = await openApp(`/${SLUG}`)
    await shows(ThemePalette.Ocean)
    first.unmount()
    delete root.dataset.theme
    vi.stubGlobal('fetch', vi.fn(() => new Promise<Response>(() => {})))

    // Act
    await openApp(`/${SLUG}`)

    // Assert
    await shows(ThemePalette.Ocean)
  })

  it('follows the barbershop visited last', async () => {
    // Arrange
    installApi()
    const app = await openApp(`/${SLUG}`)
    await shows(ThemePalette.Ocean)
    await app.router.push('/navalha')
    await shows(ThemePalette.Wine)

    // Act
    await app.router.push('/account')

    // Assert
    await shows(ThemePalette.Wine)
  })

  it('uses the barbershop still opening, not the one before it', async () => {
    // Arrange
    installApi()
    localStorage.setItem('linkcut.visited-slug', SLUG)
    const release = holdNavalha()
    const app = await openApp('/navalha/account/profile')

    // Act
    await app.router.push('/account')
    release()

    // Assert
    await shows(ThemePalette.Wine)
    expect(localStorage.getItem('linkcut.visited-slug')).toBe('navalha')
  })

  it.each(['before', 'after'])('a link that does not exist is never the last visited (404 %s leaving it)', async (moment) => {
    // Arrange
    installApi({ 'GET /public/navalha': () => envelope('TENANT_NOT_FOUND', 404) })
    localStorage.setItem('linkcut.visited-slug', SLUG)
    const release = holdNavalha()
    const app = await openApp('/navalha/account/profile')
    if (moment === 'before') {
      release()
      await waitFor(() => expect(usePublicPageStore().status).toBe(LoadStatus.NotFound))
    }

    // Act
    await app.router.push('/account')
    release()

    // Assert
    await shows(ThemePalette.Ocean)
    expect(localStorage.getItem('linkcut.visited-slug')).toBe(SLUG)
  })

  it.each(['/conta', '/conta/perfil', '/conta/barbearias', '/conta/review/7'])(
    'paints the old address %s with the visited theme from the first moment',
    (path) => {
      // Arrange
      installApi()
      localStorage.setItem('linkcut.visited-slug', SLUG)
      localStorage.setItem(
        `linkcut.visitor-theme.${SLUG}`,
        JSON.stringify({ owner: SLUG, theme: themedSettings(ThemePalette.Ocean).theme }),
      )
      const history = createMemoryHistory()
      history.replace(path)
      const pinia = createPinia()
      setActivePinia(pinia)

      // Act: nothing is awaited, so the redirect has not happened yet.
      render(App, { global: { plugins: [pinia, createRouter({ history, routes }), i18n] } })

      // Assert
      expect(root.dataset.theme).toBe(ThemePalette.Ocean)
    },
  )

  it("uses the visitor's light/dark choice on the client pages outside a barbershop", async () => {
    // Arrange
    installApi()
    localStorage.setItem('linkcut.visited-slug', SLUG)
    localStorage.setItem(`linkcut.visitorMode.${SLUG}`, ThemeMode.Dark)

    // Act
    await openApp('/conta/lembretes-desativados')

    // Assert
    await shows(ThemePalette.Ocean)
    expect(root.dataset.mode).toBe(ThemeMode.Dark)
  })

  it('keeps the linkcut theme on its own pages and without a visited barbershop', async () => {
    // Arrange
    installApi()
    const app = await openApp('/account')

    // Assert
    await shows(ThemePalette.Default)

    // Act
    await app.router.push(`/${SLUG}`)
    await shows(ThemePalette.Ocean)
    await app.router.push('/entrar')

    // Assert
    await shows(ThemePalette.Default)
  })

  it.each([
    ['broken JSON', '{'],
    ['another shape', '"ocean"'],
    ['unknown palette', JSON.stringify({ owner: SLUG, theme: { ...createTestSettings().theme, palette: 'neon' } })],
  ])('falls back to the default theme when the kept one is %s', async (_, stored) => {
    // Arrange
    installApi(unreachable)
    localStorage.setItem('linkcut.visited-slug', SLUG)
    localStorage.setItem(`linkcut.visitor-theme.${SLUG}`, stored)

    // Act
    await openApp('/account')

    // Assert
    await shows(ThemePalette.Default)
  })

  it('still opens with storage blocked', async () => {
    // Arrange
    installApi()
    const blocked = () => {
      throw new Error('blocked')
    }
    vi.spyOn(Storage.prototype, 'getItem').mockImplementation(blocked)
    vi.spyOn(Storage.prototype, 'setItem').mockImplementation(blocked)

    // Act
    const app = await openApp(`/${SLUG}`)

    // Assert
    await shows(ThemePalette.Ocean)
    app.unmount()
  })

  it('keeps the panel with the theme of the account, not of the visited barbershop', async () => {
    // Arrange
    installApi({ 'GET /settings': () => ({ status: 200, body: { ...settingsBody(themedSettings(ThemePalette.Forest)) } }) })
    localStorage.setItem('linkcut.visited-slug', SLUG)
    const app = await openApp('/account')
    await shows(ThemePalette.Ocean)

    // Act
    await app.router.push('/painel/unidades/nova')

    // Assert
    await shows(ThemePalette.Forest)
  })
})
