import { describe, expect, it } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import ServiceRow from '../ServiceRow.vue'
import type { Service } from '../settings.model'
import { renderWithPlugins } from '@/utils/testRender'

const BASE: Service = { id: '1', name: 'Corte', durationMinutes: 45, priceInCents: 5000, costInCents: 600 }

function renderRow(service: Service = BASE) {
  const rendered = renderWithPlugins(ServiceRow, { props: { service, canRemove: true, errors: {} } })
  return rendered
}

describe('ServiceRow weekdays', () => {
  it('shows "todos os dias" and no chip marked when the service has no weekdays', () => {
    // Arrange
    renderRow()

    // Assert
    expect(screen.getByText('Todos os dias')).toBeTruthy()
    expect(screen.getAllByRole('checkbox').every((chip) => chip.getAttribute('aria-checked') === 'false')).toBe(true)
  })

  it('emits availableWeekdays sorted when the owner marks days', async () => {
    // Arrange
    const { emitted } = renderRow({ ...BASE, availableWeekdays: [3] })

    // Act
    await fireEvent.click(screen.getByRole('checkbox', { name: 'segunda-feira' }))

    // Assert
    expect(emitted().update?.[0]).toEqual([{ availableWeekdays: [1, 3] }])
  })

  it('emits null when the last marked day is cleared', async () => {
    // Arrange
    const { emitted } = renderRow({ ...BASE, availableWeekdays: [3] })

    // Act
    await fireEvent.click(screen.getByRole('checkbox', { name: 'quarta-feira' }))

    // Assert
    expect(emitted().update?.[0]).toEqual([{ availableWeekdays: null }])
  })
})
