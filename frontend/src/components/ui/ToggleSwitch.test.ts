import { describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen } from '@testing-library/vue'
import ToggleSwitch from './ToggleSwitch.vue'

function renderToggle(props: Record<string, unknown> = {}) {
  const onUpdate = vi.fn()
  render(ToggleSwitch, { props: { label: 'Ligar ou desligar Taxa', modelValue: false, 'onUpdate:modelValue': onUpdate, ...props } })
  return { onUpdate, toggle: screen.getByRole('switch', { name: 'Ligar ou desligar Taxa' }) }
}

describe('ToggleSwitch', () => {
  it('draws the label by default', () => {
    // Arrange
    renderToggle()

    // Assert
    expect(screen.getByText('Ligar ou desligar Taxa').parentElement?.className).not.toContain('sr-only')
  })

  it('keeps the same accessible name when the label is hidden, and hides it only visually', () => {
    // Arrange
    const { toggle } = renderToggle({ hideLabel: true })

    // Assert
    expect(toggle).toBeTruthy()
    expect(screen.getByText('Ligar ou desligar Taxa').parentElement?.className).toContain('sr-only')
  })

  it('emits the new value on click', async () => {
    // Arrange
    const { toggle, onUpdate } = renderToggle({ hideLabel: true })

    // Act
    await fireEvent.click(toggle)

    // Assert
    expect(onUpdate).toHaveBeenCalledWith(true)
  })
})
