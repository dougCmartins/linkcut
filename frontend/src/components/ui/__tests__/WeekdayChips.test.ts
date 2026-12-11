import { describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen } from '@testing-library/vue'
import WeekdayChips from '../WeekdayChips.vue'

function renderChips(modelValue: number[] = []) {
  const onUpdate = vi.fn()
  render(WeekdayChips, { props: { label: 'Dias da semana', modelValue, 'onUpdate:modelValue': onUpdate } })
  return { onUpdate, chips: screen.getAllByRole('checkbox') }
}

describe('WeekdayChips', () => {
  it('renders seven checkbox chips, Monday first and Sunday last, with aria-checked', () => {
    // Arrange
    const { chips } = renderChips([1, 0])

    // Assert
    expect(chips).toHaveLength(7)
    expect(chips[0]?.textContent?.trim()).toBe('segunda-feira')
    expect(chips[6]?.textContent?.trim()).toBe('domingo')
    expect(chips.map((chip) => chip.getAttribute('aria-checked'))).toEqual(['true', 'false', 'false', 'false', 'false', 'false', 'true'])
    expect(screen.getByRole('group', { name: 'Dias da semana' })).toBeTruthy()
  })

  it('has a 44px touch height and a keyboard focus ring on every chip', () => {
    // Arrange
    const { chips } = renderChips()

    // Assert
    for (const chip of chips) {
      expect(chip.className).toContain('min-h-11')
      expect(chip.className).toContain('focus-visible:outline-2')
    }
  })

  it('emits the marked days sorted from 0 to 6, regardless of click order', async () => {
    // Arrange
    const { chips, onUpdate } = renderChips([3])

    // Act
    await fireEvent.click(chips[6]!) // Sunday = 0

    // Assert
    expect(onUpdate).toHaveBeenLastCalledWith([0, 3])
  })

  it('emits without the day when a marked chip is clicked again', async () => {
    // Arrange
    const { chips, onUpdate } = renderChips([1, 3])

    // Act
    await fireEvent.click(chips[0]!) // Monday = 1

    // Assert
    expect(onUpdate).toHaveBeenLastCalledWith([3])
  })
})
