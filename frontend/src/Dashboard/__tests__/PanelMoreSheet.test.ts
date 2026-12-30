import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen, within } from '@testing-library/vue'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createWebHistory } from 'vue-router'
import PanelNav from '../PanelNav.vue'
import { routes } from '@/router'
import { i18n } from '@/i18n'
import { installPanelTeam, signInAs, type Keys } from './panelFixtures'

/** Real browser history: closing and "back" depend on history.state. */
async function openMenu(path: string, role: 'owner' | 'barber' = 'owner') {
  const pinia = createPinia()
  setActivePinia(pinia)
  signInAs(role)
  const router = createRouter({ history: createWebHistory(), routes })
  await router.push('/painel')
  if (path !== '/painel') await router.push(path)
  render(PanelNav, { global: { plugins: [pinia, router, i18n] } })
  await fireEvent.click(await screen.findByRole('button', { name: 'Mais' }))
  const sheet = await screen.findByRole('dialog', { name: 'Mais' })
  return { router, sheet }
}

const linksOf = (sheet: HTMLElement) =>
  within(sheet)
    .getAllByRole('link')
    .map((link) => link.textContent?.replace('→', '').trim())

describe('PanelMoreSheet', () => {
  beforeEach(() => window.history.replaceState(null, '', '/'))

  afterEach(() => {
    vi.unstubAllGlobals()
    vi.unstubAllEnvs()
  })

  it('lists for the owner the team, commission, history, expenses and cashier', async () => {
    // Arrange
    installPanelTeam()

    // Act
    const { sheet } = await openMenu('/painel')

    // Assert
    await vi.waitFor(() => expect(linksOf(sheet)).toEqual(['Minha equipe', 'Comissão', 'Histórico', 'Despesas', 'Caixa', 'Comandas']))
    const icons = within(sheet).getAllByRole('link').map((link) => link.querySelector('svg path')?.getAttribute('d'))
    expect(new Set(icons.filter(Boolean)).size).toBe(6)
  })

  it('invites the owner without a team to add the first barber', async () => {
    // Arrange
    installPanelTeam({}, true)

    // Act
    const { sheet } = await openMenu('/painel')

    // Assert
    expect(linksOf(sheet)[0]).toBe('Adicionar barbeiro')
    expect(within(sheet).getByRole('link', { name: 'Adicionar barbeiro' }).getAttribute('href')).toBe('/painel/equipe')
  })

  it.each<[Keys, string[]]>([
    [{ seeOwnCommission: true }, ['Comissão']],
    [{ seePrices: true }, ['Histórico']],
    [{ manageOwnBlocks: true }, ['Minha agenda']],
  ])('lists for a barber with %o only that screen', async (keys, expected) => {
    // Arrange
    installPanelTeam(keys)

    // Act
    const { sheet } = await openMenu('/painel', 'barber')

    // Assert
    expect(linksOf(sheet)).toEqual(expected)
  })

  it.each<['owner' | 'barber', Keys, string[]]>([
    ['owner', {}, ['/painel/equipe', '/painel/comissao', '/painel/historico', '/painel/despesas', '/painel/caixa', '/painel/comandas']],
    [
      'barber',
      { seeOwnCommission: true, seePrices: true, manageOwnBlocks: true },
      ['/painel/comissao', '/painel/historico', '/painel/minha-agenda'],
    ],
  ])('sends the %s to each listed screen', async (role, keys, expected) => {
    // Arrange
    installPanelTeam(keys)

    // Act
    const { sheet } = await openMenu('/painel', role)

    // Assert
    const hrefs = () => within(sheet).getAllByRole('link').map((link) => link.getAttribute('href'))
    await vi.waitFor(() => expect(hrefs()).toEqual(expected))
  })

  it.each([
    ['the Esc key', () => fireEvent.keyDown(window, { key: 'Escape' })],
    ['a tap outside', (sheet: HTMLElement) => fireEvent.click(sheet.previousElementSibling!)],
    ['the back button', async () => window.history.back()],
  ])('closes on the same screen with %s', async (_label, close) => {
    // Arrange
    installPanelTeam()
    const { router, sheet } = await openMenu('/painel/agenda')

    // Act
    await close(sheet)

    // Assert
    await vi.waitFor(() => expect(screen.queryByRole('dialog')).toBeNull())
    expect(router.currentRoute.value.fullPath).toBe('/painel/agenda')
  })

  it('goes back to the origin screen after a destination, without reopening', async () => {
    // Arrange
    installPanelTeam()
    const { router, sheet } = await openMenu('/painel/agenda')
    await fireEvent.click(within(sheet).getByRole('link', { name: /Comissão/ }))
    await vi.waitFor(() => expect(router.currentRoute.value.fullPath).toBe('/painel/comissao'))

    // Act
    router.back()

    // Assert
    await vi.waitFor(() => expect(router.currentRoute.value.fullPath).toBe('/painel/agenda'))
    expect(screen.queryByRole('dialog')).toBeNull()
  })

  it('only closes when the chosen screen is the current one, leaving no duplicate entry', async () => {
    // Arrange
    installPanelTeam()
    const { router, sheet } = await openMenu('/painel/comissao')

    // Act
    await fireEvent.click(within(sheet).getByRole('link', { name: /Comissão/ }))

    // Assert
    await vi.waitFor(() => expect(screen.queryByRole('dialog')).toBeNull())
    expect(router.currentRoute.value.fullPath).toBe('/painel/comissao')
    router.back()
    await vi.waitFor(() => expect(router.currentRoute.value.fullPath).toBe('/painel'))
  })
})
