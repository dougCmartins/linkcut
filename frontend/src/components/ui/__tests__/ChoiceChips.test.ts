import { describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen } from '@testing-library/vue'
import ChoiceChips from '../ChoiceChips.vue'

function renderChips() {
  const onUpdate = vi.fn()
  const options = [
    { value: 'weekly', label: 'Toda semana' },
    { value: 'biweekly', label: 'A cada 2 semanas' },
  ]
  render(ChoiceChips, { props: { label: 'Frequência', options, modelValue: 'weekly', 'onUpdate:modelValue': onUpdate } })
  return { onUpdate, chips: screen.getAllByRole('radio') }
}

describe('ChoiceChips', () => {
  it('marks only the chosen chip, inside a labelled radio group', () => {
    // Arrange
    const { chips } = renderChips()

    // Assert
    expect(screen.getByRole('radiogroup', { name: 'Frequência' })).toBeTruthy()
    expect(chips.map((chip) => chip.getAttribute('aria-checked'))).toEqual(['true', 'false'])
  })

  it('has a 44px touch height on every chip', () => {
    // Arrange
    const { chips } = renderChips()

    // Assert
    for (const chip of chips) expect(chip.className.split(' ')).toContain('h-11')
  })

  it('emits the value of the clicked chip', async () => {
    // Arrange
    const { chips, onUpdate } = renderChips()

    // Act
    await fireEvent.click(chips[1]!)

    // Assert
    expect(onUpdate).toHaveBeenCalledWith('biweekly')
  })
})
