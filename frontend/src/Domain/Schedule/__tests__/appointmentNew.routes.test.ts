import { beforeEach, describe, expect, it } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { createMemoryHistory, createRouter } from 'vue-router'
import { installAuthGuard } from '@/Domain/Identity/auth.guard'
import { useAuthStore } from '@/Domain/Identity/auth.store'
import { routes } from '@/router'
import { installFakeApi } from '@/utils/testFetch'

function createTestRouter() {
  const router = createRouter({ history: createMemoryHistory(), routes })
  installAuthGuard(router)
  return router
}

function signIn(role: 'owner' | 'barber'): void {
  const now = Date.now()
  useAuthStore().session = {
    accessToken: 'access',
    refreshToken: 'refresh',
    accessExpiresAt: now + 60_000,
    refreshExpiresAt: now + 120_000,
    user: { id: 7, tenantId: 3, name: 'Rafael Costa', email: 'rafael@linkcut.app', phoneMasked: null, role, twoFactorChannel: null },
  }
}

describe('appointment-new route', () => {
  beforeEach(() => {
    sessionStorage.clear()
    localStorage.clear()
    setActivePinia(createPinia())
    installFakeApi({ 'GET /tenant': () => ({ status: 200, body: { id: 3, name: 'Rafael', slug: 'rafael', onboarded: true } }) })
  })

  it.each(['owner', 'barber'] as const)('lets the %s in', async (role) => {
    // Arrange
    const router = createTestRouter()
    signIn(role)

    // Act
    await router.push('/painel/agenda/novo')

    // Assert
    expect(router.currentRoute.value.name).toBe('appointment-new')
  })

  it('sends a visitor without session to the login', async () => {
    // Arrange
    const router = createTestRouter()

    // Act
    await router.push('/painel/agenda/novo')

    // Assert
    expect(router.currentRoute.value.name).toBe('login')
  })

  it('is not owner-only', () => {
    // Arrange / Act
    const route = routes.find((item) => item.name === 'appointment-new')

    // Assert
    expect(route?.meta).toEqual({ requiresAuth: true })
  })
})
