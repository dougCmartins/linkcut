import { afterEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, ref } from 'vue'
import { fireEvent, screen, within } from '@testing-library/vue'
import App from '@/App.vue'
import PanelNav from '../PanelNav.vue'
import SaveBar from '@/Domain/Settings/SaveBar.vue'
import UndoToast from '@/components/ui/UndoToast.vue'
import { renderWithPlugins } from '@/utils/testRender'
import { installPanelTeam, signInAs } from './panelFixtures'

const NAMES = ['Início', 'Agenda', 'Novo', 'Ajustes', 'Mais']
const offset = () => document.documentElement.style.getPropertyValue('--bottom-nav-offset')
const menu = () => screen.getByRole('navigation', { name: 'Menu do painel' })
const namesOf = () =>
  Array.from(menu().querySelectorAll('a, button'), (item) => item.textContent?.trim())

async function openAt(path: string, role: 'owner' | 'barber' = 'owner') {
  const view = renderWithPlugins(PanelNav, {}, () => signInAs(role))
  await view.router.push(path)
  return view
}

describe('PanelNav', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('shows the owner the five items, each with an accessible name, and loads the team', async () => {
    // Arrange
    const { calls } = installPanelTeam()

    // Act
    await openAt('/painel')

    // Assert
    expect(namesOf()).toEqual(NAMES)
    expect(within(menu()).getByRole('button', { name: 'Mais' }).getAttribute('aria-haspopup')).toBe('dialog')
    expect(calls.filter((call) => call.path === '/team/staff')).toHaveLength(1)
  })

  it.each(['owner', 'barber'] as const)('links the %s to the home, agenda grid, new appointment and settings', async (role) => {
    // Arrange
    installPanelTeam()

    // Act
    await openAt('/painel', role)

    // Assert
    const hrefs = Array.from(menu().querySelectorAll('a'), (link) => link.getAttribute('href'))
    expect(hrefs).toEqual(['/painel', '/painel/agenda', '/painel/agenda/novo', '/painel/configuracoes'])
  })

  it.each([
    ['/painel', 'Início'],
    ['/painel/agenda', 'Agenda'],
    ['/painel/agenda/novo', 'Novo'],
    ['/painel/configuracoes', 'Ajustes'],
    ['/painel/unidades/nova', 'Ajustes'],
    ['/painel/equipe', 'Mais'],
    ['/painel/equipe/2/agenda', 'Mais'],
    ['/painel/comissao', 'Mais'],
    ['/painel/historico', 'Mais'],
    ['/painel/marca', 'Mais'],
    ['/painel/despesas', 'Mais'],
    ['/painel/minha-agenda', 'Mais'],
  ])('marks exactly one item as current on %s', async (path, expected) => {
    // Arrange
    installPanelTeam()

    // Act
    await openAt(path)

    // Assert
    const current = menu().querySelectorAll('[aria-current="page"]')
    expect(current).toHaveLength(1)
    expect(current[0]!.textContent?.trim()).toBe(expected)
    expect(current[0]!.className).toContain('bg-accent')
    expect(menu().querySelectorAll('.bg-accent')).toHaveLength(1)
    // Icons only: every name is there just for screen readers.
    expect(menu().querySelectorAll('li .sr-only')).toHaveLength(menu().querySelectorAll('li').length)
  })

  it('marks more as active on the cashier routes', async () => {
    // Arrange
    installPanelTeam()
    const { router } = await openAt('/painel')
    const names: unknown[] = []

    for (const path of ['/painel/caixa', '/painel/caixa/historico', '/painel/caixa/historico/1']) {
      // Act
      await router.push(path)
      names.push(router.currentRoute.value.name)

      // Assert
      const current = menu().querySelectorAll('[aria-current="page"]')
      expect(current).toHaveLength(1)
      expect(current[0]!.textContent?.trim()).toBe('Mais')
    }
    expect(names).toEqual(['cashier', 'cashier-history', 'cashier-session'])
  })

  it('marks more as active on the tab routes', async () => {
    // Arrange
    installPanelTeam()
    const { router } = await openAt('/painel')
    const names: unknown[] = []

    for (const path of ['/painel/comandas', '/painel/comandas/1']) {
      // Act
      await router.push(path)
      names.push(router.currentRoute.value.name)

      // Assert
      const current = menu().querySelectorAll('[aria-current="page"]')
      expect(current).toHaveLength(1)
      expect(current[0]!.textContent?.trim()).toBe('Mais')
    }
    expect(names).toEqual(['tabs', 'tab'])
  })

  it('hides "Mais" from a barber without any key', async () => {
    // Arrange
    const { calls } = installPanelTeam()

    // Act
    await openAt('/painel?menu=1', 'barber')
    await vi.waitFor(() => expect(calls).toHaveLength(1))

    // Assert
    expect(namesOf()).toEqual(NAMES.slice(0, 4))
    expect(screen.queryByRole('dialog')).toBeNull()
  })

  it.each([{ seePrices: true }, { seeOwnCommission: true }, { manageOwnBlocks: true }])(
    'shows "Mais" to a barber with the key %o',
    async (keys) => {
      // Arrange
      installPanelTeam(keys)

      // Act
      await openAt('/painel', 'barber')

      // Assert
      expect(await screen.findByRole('button', { name: 'Mais' })).toBeTruthy()
    },
  )

  it('gives way to the save bar and lets notices sit above itself', async () => {
    // Arrange
    installPanelTeam()
    const isDirty = ref(false)
    const Screen = defineComponent(() => () => [
      isDirty.value ? h(SaveBar, { canSave: true }) : null,
      h(UndoToast, { message: 'Done', actionLabel: 'Undo' }),
      h(PanelNav),
    ])
    const { router, unmount } = renderWithPlugins(Screen, {}, () => signInAs('owner'))
    await router.push('/painel/configuracoes')
    expect(offset()).toBe('4rem')
    expect(screen.getByRole('status').className).toContain('bottom-[var(--bottom-nav-offset,0px)]')
    expect(screen.getByRole('status').className).toContain('pointer-events-none')

    // Act
    isDirty.value = true

    // Assert
    await vi.waitFor(() => expect(screen.queryByRole('navigation', { name: 'Menu do painel' })).toBeNull())
    expect(offset()).toBe('')

    // Act
    isDirty.value = false

    // Assert
    await vi.waitFor(() => expect(menu()).toBeTruthy())
    expect(offset()).toBe('4rem')
    unmount()
    expect(offset()).toBe('')
  })

  it('appears on the panel only: not on public pages, login, client area or onboarding', async () => {
    // Arrange
    installPanelTeam()
    const stubs = { RouterView: true, UnitSelector: true, NewUnitNotice: true, CookieBanner: true, PaletteToggle: true }
    const { router } = renderWithPlugins(App, { global: { stubs } }, () => signInAs('owner'))
    await router.push('/painel')
    expect(await screen.findByRole('navigation', { name: 'Menu do painel' })).toBeTruthy()

    for (const path of ['/painel/boas-vindas', '/entrar', '/privacidade', '/navalha', '/navalha/account']) {
      // Act
      await router.push(path)

      // Assert
      expect(screen.queryByRole('navigation', { name: 'Menu do painel' })).toBeNull()
    }
  })

  it('opens the "Mais" sheet from the button', async () => {
    // Arrange
    installPanelTeam()
    const { router } = await openAt('/painel')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Mais' }))

    // Assert
    expect(await screen.findByRole('dialog', { name: 'Mais' })).toBeTruthy()
    expect(router.currentRoute.value.query.menu).toBe('1')
  })
})
