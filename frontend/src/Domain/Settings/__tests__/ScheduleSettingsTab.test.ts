import { describe, expect, it } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import ScheduleSettingsTab from '../ScheduleSettingsTab.vue'
import { useSettingsStore } from '../settings.store'
import { createTestSettings } from './fakeSettingsApi'
import { installFakeApi } from '@/utils/testFetch'
import { renderWithPlugins } from '@/utils/testRender'

function renderTab(servicesOffGrid: number[]) {
  installFakeApi({ 'GET /team/service-staff': () => ({ status: 200, body: [] }) })
  renderWithPlugins(ScheduleSettingsTab, {}, () => {
    const settings = createTestSettings()
    settings.schedule.servicesOffGrid = servicesOffGrid
    const store = useSettingsStore()
    store.saved = settings
    store.drafts = JSON.parse(JSON.stringify(settings))
  })
}

describe('ScheduleSettingsTab off grid warning', () => {
  it('names the services and the interval when some are off the grid', () => {
    // Arrange
    renderTab([1])

    // Act
    const warning = screen.getByText(/não encaixam direito na grade/)

    // Assert
    expect(warning.textContent).toContain('Corte')
    expect(warning.textContent).not.toContain('Barba')
    expect(warning.textContent).toContain('30 min')
  })

  it('shows no warning when every service fits the grid', () => {
    // Arrange
    renderTab([])

    // Act
    const warning = screen.queryByText(/não encaixam direito na grade/)

    // Assert
    expect(warning).toBeNull()
  })

  it('hides the warning while the draft interval differs from the saved one', async () => {
    // Arrange
    renderTab([1])

    // Act
    await fireEvent.click(screen.getByRole('radio', { name: '60 min' }))

    // Assert
    expect(screen.queryByText(/não encaixam direito na grade/)).toBeNull()
  })
})
