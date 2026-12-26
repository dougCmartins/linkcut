import { describe, expect, it } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import AgendaDayNav from '../AgendaDayNav.vue'
import { renderWithPlugins } from '@/utils/testRender'

const NAMES = ['Dia anterior', 'Hoje', 'Próximo dia']
const button = (name: string) => screen.getByRole('button', { name }) as HTMLButtonElement

describe('AgendaDayNav', () => {
  it('has three 44 px buttons with a name and announces the day in full', () => {
    // Arrange & Act
    renderWithPlugins(AgendaDayNav, { props: { date: '2026-12-23', loading: false } })

    // Assert
    for (const name of NAMES) {
      expect(button(name).getAttribute('aria-label')).toBe(name)
      expect(button(name).className).toContain('h-11')
      expect(button(name).disabled).toBe(false)
    }
    expect(screen.getByText('Quarta-feira, 23 de dezembro').getAttribute('aria-live')).toBe('polite')
  })

  it('shows the buttons as plain text, without outline or shadow', () => {
    // Arrange & Act
    renderWithPlugins(AgendaDayNav, { props: { date: '2026-12-23', loading: false } })

    // Assert
    for (const name of NAMES) {
      expect(button(name).className).toContain('bg-transparent')
      expect(button(name).className).not.toMatch(/ring-1|shadow-soft/)
    }
  })

  it('asks for the previous day, today and the next day', async () => {
    // Arrange
    const { emitted } = renderWithPlugins(AgendaDayNav, { props: { date: '2026-12-23', loading: false } })

    // Act
    for (const name of NAMES) await fireEvent.click(button(name))

    // Assert
    expect(Object.keys(emitted())).toEqual(expect.arrayContaining(['previous', 'today', 'next']))
    expect([emitted('previous'), emitted('today'), emitted('next')].map((calls) => calls?.length)).toEqual([1, 1, 1])
  })

  it('disables the three buttons while a day loads', () => {
    // Arrange & Act
    renderWithPlugins(AgendaDayNav, { props: { date: '2026-12-23', loading: true } })

    // Assert
    for (const name of NAMES) expect(button(name).disabled).toBe(true)
  })

  it('offers only "Hoje" before the first day arrives', () => {
    // Arrange & Act
    renderWithPlugins(AgendaDayNav, { props: { date: null, loading: false } })

    // Assert
    expect(NAMES.map((name) => button(name).disabled)).toEqual([true, false, true])
  })
})
