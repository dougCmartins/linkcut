import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useSettingsStore } from '../settings.store'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import { useOrganizationStore } from '@/Domain/Tenant/organization.store'
import { SaveResult, SettingsSection } from '../settings.model'
import { createTestSettings, installFakeSettingsApi, settingsBody, testImage } from './fakeSettingsApi'
import { PANEL_THEME_KEY, readTheme } from '../themeCache'
import { setHttpUnitIdProvider } from '@/http/client'
import { LoadStatus } from '@/types/loadStatus'
import { ThemePalette } from '@/types/theme'
import { envelope, installFakeApi } from '@/utils/testFetch'

describe('settings store', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })

  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  async function loadedStore() {
    const api = installFakeSettingsApi()
    const store = useSettingsStore()
    await store.ensureLoaded()
    return { store, api }
  }

  it('loads the settings from the API once, including the private service cost', async () => {
    // Arrange
    const api = installFakeSettingsApi()
    const store = useSettingsStore()

    // Act
    await Promise.all([store.ensureLoaded(), store.ensureLoaded()])
    await store.ensureLoaded()

    // Assert
    expect(store.status).toBe(LoadStatus.Ready)
    expect(store.profile.avatar).toEqual(testImage(1))
    expect(store.schedule.services[0]).toEqual({ id: '1', name: 'Corte', durationMinutes: 45, priceInCents: 5000, costInCents: 600 })
    expect(store.drafts).toEqual(store.saved)
    expect(api.calls.filter((call) => call.path === '/settings')).toHaveLength(1)
  })

  it('reports a failed load so the screen can offer a retry', async () => {
    // Arrange
    installFakeApi({ 'GET /settings': () => envelope('SERVER_ERROR', 500) })
    const store = useSettingsStore()

    // Act
    await store.ensureLoaded()

    // Assert
    expect(store.status).toBe(LoadStatus.Failed)
    expect(store.isLoaded).toBe(false)
  })

  it('marks a section as dirty while its draft differs from the saved value', async () => {
    // Arrange
    const { store } = await loadedStore()

    // Act
    store.drafts.profile.name = 'Diego Souza'

    // Assert
    expect(store.isDirty(SettingsSection.Profile)).toBe(true)
    expect(store.isDirty(SettingsSection.Portfolio)).toBe(false)
    expect(store.profile.name).toBe('Rafael Costa')
  })

  it('sends the section in the API format and publishes what the API stored', async () => {
    // Arrange
    const { store, api } = await loadedStore()
    store.drafts.profile.name = 'Diego Souza'
    store.drafts.profile.background = null

    // Act
    const result = await store.save(SettingsSection.Profile)

    // Assert
    expect(result).toBe(SaveResult.Saved)
    expect(api.calls.at(-1)).toMatchObject({
      method: 'PUT',
      path: '/settings/profile',
      body: expect.objectContaining({
        name: 'Diego Souza',
        avatar_image_id: 1,
        background_image_id: null,
        socials: [
          { network: 'instagram', url: 'https://instagram.com/rafa' },
          { network: 'tiktok', url: null },
          { network: 'youtube', url: null },
        ],
      }),
    })
    expect(store.profile.name).toBe('Diego Souza')
    expect(store.hasUnsavedChanges).toBe(false)
  })

  it('gets the real id of a new service back from the API', async () => {
    // Arrange
    const { store, api } = await loadedStore()
    store.drafts.schedule.services.push({ id: 'new-1', name: 'Sobrancelha', durationMinutes: 15, priceInCents: 2000 })

    // Act
    await store.save(SettingsSection.Schedule)

    // Assert
    const sent = api.calls.at(-1)?.body?.services as { id: number | null }[]
    expect(sent.map((service) => service.id)).toEqual([1, 2, null])
    expect(store.schedule.services.map((service) => service.id)).toEqual(['1', '2', '100'])
    expect(store.isDirty(SettingsSection.Schedule)).toBe(false)
  })

  it('refuses to save a section with errors without calling the API', async () => {
    // Arrange
    const { store, api } = await loadedStore()
    const callsBefore = api.calls.length
    store.drafts.profile.whatsappNumber = '123'

    // Act
    const result = await store.save(SettingsSection.Profile)

    // Assert
    expect(result).toBe(SaveResult.Invalid)
    expect(api.calls).toHaveLength(callsBefore)
  })

  it('keeps the draft when the API refuses the save', async () => {
    // Arrange
    const { store } = await loadedStore()
    installFakeApi({ 'PUT /settings/theme': () => envelope('IMAGE_NOT_FOUND', 422) })
    store.drafts.theme.palette = ThemePalette.Ocean

    // Act
    const saving = store.save(SettingsSection.Theme)

    // Assert
    await expect(saving).rejects.toMatchObject({ code: 'IMAGE_NOT_FOUND' })
    expect(store.theme.palette).toBe(ThemePalette.Default)
    expect(store.drafts.theme.palette).toBe(ThemePalette.Ocean)
  })

  it('restores the saved value on discard', async () => {
    // Arrange
    const { store } = await loadedStore()
    store.drafts.theme.palette = ThemePalette.Ocean

    // Act
    store.discard(SettingsSection.Theme)

    // Assert
    expect(store.drafts.theme.palette).toBe(createTestSettings().theme.palette)
    expect(store.isDirty(SettingsSection.Theme)).toBe(false)
  })

  it('uploads an image as multipart and returns its id and url', async () => {
    // Arrange
    const { store, api } = await loadedStore()
    const file = new File(['png'], 'foto.png', { type: 'image/png' })

    // Act
    const image = await store.uploadImage(file)

    // Assert
    expect(image).toEqual(testImage(100))
    expect(api.calls.at(-1)?.form?.get('file')).toBeInstanceOf(File)
  })

  it('forgets the settings on logout', async () => {
    // Arrange
    const { store } = await loadedStore()

    // Act
    store.clear()

    // Assert
    expect(store.status).toBe(LoadStatus.Idle)
    expect(store.profile.name).toBe('')
  })

  describe('theme kept on this device', () => {
    beforeEach(() => localStorage.clear())

    /** Signs the barber in on a fresh app (as after a page load), in the given unit. */
    function open(userId = 1, unitId = 10) {
      setActivePinia(createPinia())
      useAuthStore().startSession({
        accessToken: `access-${userId}`,
        refreshToken: `refresh-${userId}`,
        accessExpiresAt: Date.now() + 60_000,
        refreshExpiresAt: Date.now() + 120_000,
        user: { id: userId, tenantId: userId, name: 'Rafael', email: 'r@example.com', phoneMasked: null, role: 'owner', twoFactorChannel: null },
      })
      useOrganizationStore().activeUnitId = unitId
      return useSettingsStore()
    }

    async function loadOceanTheme() {
      const settings = createTestSettings()
      settings.theme.palette = ThemePalette.Ocean
      installFakeSettingsApi(settings)
      const store = open()
      await store.ensureLoaded()
      return store
    }

    it('paints the panel before the settings arrive, and follows a new saved theme', async () => {
      // Arrange
      const store = await loadOceanTheme()

      // Act
      const reloaded = open()

      // Assert
      expect(reloaded.theme.palette).toBe(ThemePalette.Ocean)

      // Act
      await reloaded.ensureLoaded()
      reloaded.drafts.theme.palette = ThemePalette.Wine
      await reloaded.save(SettingsSection.Theme)

      // Assert
      expect(store).not.toBe(reloaded)
      expect(open().theme.palette).toBe(ThemePalette.Wine)
    })

    it('is never applied to another account or another unit', async () => {
      // Arrange
      await loadOceanTheme()

      // Act
      const otherAccount = open(2, 10).theme.palette
      const otherUnit = open(1, 11).theme.palette

      // Assert
      expect(otherAccount).toBe(ThemePalette.Default)
      expect(otherUnit).toBe(ThemePalette.Default)
    })

    it('is removed on logout', async () => {
      // Arrange
      const store = await loadOceanTheme()

      // Act
      store.clear()

      // Assert
      expect(store.theme.palette).toBe(ThemePalette.Default)
      expect(open().theme.palette).toBe(ThemePalette.Default)
    })

    it.each(['{', '"ocean"', '{"owner":"1:1:10","theme":{"palette":"neon"}}'])('ignores invalid data: %s', (stored) => {
      // Arrange
      localStorage.setItem('linkcut.theme', stored)

      // Act
      const store = open()

      // Assert
      expect(store.theme.palette).toBe(ThemePalette.Default)
    })
  })

  describe('an answer that arrives after the unit or the account changed', () => {
    const MAIN = 10
    const BRANCH = 11

    beforeEach(() => localStorage.clear())
    afterEach(() => setHttpUnitIdProvider(null))

    function unitSettings(name: string, palette: ThemePalette) {
      const settings = createTestSettings()
      settings.profile.name = name
      settings.theme.palette = palette
      return settings
    }

    /** The owner of two units, on the main one. Every /settings answer of a held unit waits for its release. */
    function openTwoUnits() {
      const bodies: Record<string, unknown> = {
        [MAIN]: settingsBody(unitSettings('Matriz', ThemePalette.Ocean)),
        [BRANCH]: settingsBody(unitSettings('Centro', ThemePalette.Wine)),
      }
      const { calls } = installFakeSettingsApi(createTestSettings(), {
        'GET /settings': ({ headers }) => ({ status: 200, body: bodies[headers['X-Unit'] ?? ''] }),
      })
      const fake = globalThis.fetch
      const held = new Map<number, Promise<void>>()
      vi.stubGlobal('fetch', async (url: string, init: RequestInit) => {
        const answer = await fake(url, init)
        if (url.includes('/settings')) await held.get(Number((init.headers as Record<string, string>)['X-Unit']))
        return answer
      })
      const hold = (unitId: number) => {
        let release = (): void => {}
        held.set(unitId, new Promise<void>((resolve) => (release = resolve)))
        return () => release()
      }
      useAuthStore().startSession({
        accessToken: 'access',
        refreshToken: 'refresh',
        accessExpiresAt: Date.now() + 60_000,
        refreshExpiresAt: Date.now() + 120_000,
        user: { id: 1, tenantId: 1, name: 'Rafael', email: 'r@example.com', phoneMasked: null, role: 'owner', twoFactorChannel: null },
      })
      const organization = useOrganizationStore()
      organization.organization = {
        id: 9,
        type: 'multi_unit',
        name: 'Marca',
        slug: 'marca',
        units: [
          { id: MAIN, name: 'Matriz', slug: 'marca', isMain: true },
          { id: BRANCH, name: 'Centro', slug: 'marca-centro', isMain: false },
        ],
      }
      organization.activeUnitId = MAIN
      return { calls, hold, organization, store: useSettingsStore() }
    }

    const keptTheme = (unitId: number) => readTheme(PANEL_THEME_KEY, `1:1:${unitId}`)

    it('ignores the settings of the previous unit and loads the current one', async () => {
      // Arrange
      const { hold, organization, store } = openTwoUnits()
      const releaseMain = hold(MAIN)
      const releaseBranch = hold(BRANCH)
      const firstLoad = store.ensureLoaded()

      // Act: the answer of the main unit arrives first, already on the branch.
      const switching = organization.selectUnit(BRANCH)
      releaseMain()
      await new Promise((resolve) => setTimeout(resolve))

      // Assert
      expect(store.profile.name).toBe('')
      expect(store.drafts.profile.name).toBe('')
      expect(store.status).toBe(LoadStatus.Loading)
      expect(localStorage.getItem(PANEL_THEME_KEY)).toBeNull()

      // Act
      releaseBranch()
      await Promise.all([switching, firstLoad])

      // Assert
      expect(store.profile.name).toBe('Centro')
      expect(store.drafts).toEqual(store.saved)
      expect(keptTheme(BRANCH)?.palette).toBe(ThemePalette.Wine)
    })

    it('keeps the current unit when the previous one answers last', async () => {
      // Arrange
      const { calls, hold, organization, store } = openTwoUnits()
      const releaseMain = hold(MAIN)
      const firstLoad = store.ensureLoaded()
      await organization.selectUnit(BRANCH)

      // Act
      releaseMain()
      await firstLoad

      // Assert
      expect(store.profile.name).toBe('Centro')
      expect(store.drafts.profile.name).toBe('Centro')
      expect(keptTheme(BRANCH)?.palette).toBe(ThemePalette.Wine)
      expect(calls.filter((call) => call.path === '/settings').map((call) => call.headers['X-Unit'])).toEqual(['10', '11'])
    })

    it('stays empty when the settings arrive after the sign-out', async () => {
      // Arrange
      const { hold, store } = openTwoUnits()
      const release = hold(MAIN)
      const loading = store.ensureLoaded()

      // Act
      store.clear()
      release()
      await loading

      // Assert
      expect(store.status).toBe(LoadStatus.Idle)
      expect(store.profile.name).toBe('')
      expect(localStorage.getItem(PANEL_THEME_KEY)).toBeNull()
    })

    it('a save of the previous unit does not change the current one', async () => {
      // Arrange
      const { hold, organization, store } = openTwoUnits()
      await store.ensureLoaded()
      store.drafts.profile.name = 'Matriz nova'
      const release = hold(MAIN)
      const saving = store.save(SettingsSection.Profile)
      await organization.selectUnit(BRANCH)

      // Act
      release()
      const result = await saving

      // Assert
      expect(result).toBe(SaveResult.Saved)
      expect(store.profile.name).toBe('Centro')
      expect(store.drafts.profile.name).toBe('Centro')
    })

    it('does not send to the current unit an image picked in the previous one', async () => {
      // Arrange
      const { calls, organization, store } = openTwoUnits()
      await store.ensureLoaded()

      // Act: the unit changes while the browser still shrinks the image.
      const uploading = store.uploadImage(new File(['png'], 'foto.png', { type: 'image/png' }))
      const refused = expect(uploading).rejects.toThrow()
      await organization.selectUnit(BRANCH)

      // Assert
      await refused
      expect(calls.filter((call) => call.path === '/settings/images')).toEqual([])
    })
  })
})
