import { describe, expect, it } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import StaffBlocksSection from '../StaffBlocksSection.vue'
import { renderWithPlugins } from '@/utils/testRender'

async function openWeeklyForm() {
  const rendered = renderWithPlugins(StaffBlocksSection, { props: { blocks: [] } })
  await fireEvent.click(screen.getByRole('button', { name: 'Bloquear horário' }))
  await fireEvent.click(screen.getByRole('switch', { name: 'Repetir toda semana' }))
  return rendered
}

describe('StaffBlocksSection weekly form', () => {
  it('renders the weekday chips as a checkbox group only for a weekly block', async () => {
    // Arrange
    renderWithPlugins(StaffBlocksSection, { props: { blocks: [] } })
    await fireEvent.click(screen.getByRole('button', { name: 'Bloquear horário' }))
    expect(screen.queryAllByRole('checkbox')).toHaveLength(0)

    // Act
    await fireEvent.click(screen.getByRole('switch', { name: 'Repetir toda semana' }))

    // Assert
    expect(screen.getByRole('group', { name: 'Dias da semana' })).toBeTruthy()
    expect(screen.getAllByRole('checkbox')).toHaveLength(7)
  })

  it('requires at least one day before saving', async () => {
    // Arrange
    const { emitted } = await openWeeklyForm()

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Bloquear' }))

    // Assert
    expect(screen.getByRole('alert').textContent).toContain('dia')
    expect(emitted().add).toBeUndefined()
  })

  it('marks and unmarks days and emits them sorted', async () => {
    // Arrange
    const { emitted } = await openWeeklyForm()
    const wednesday = screen.getByRole('checkbox', { name: 'quarta-feira' })

    // Act
    await fireEvent.click(wednesday)
    expect(wednesday.getAttribute('aria-checked')).toBe('true')
    await fireEvent.click(wednesday)
    expect(wednesday.getAttribute('aria-checked')).toBe('false')
    await fireEvent.click(screen.getByRole('checkbox', { name: 'domingo' }))
    await fireEvent.click(screen.getByRole('checkbox', { name: 'segunda-feira' }))
    await fireEvent.click(screen.getByRole('button', { name: 'Bloquear' }))

    // Assert
    const [block] = emitted().add?.[0] as [{ recurrence: string; weekdays: number[] }]
    expect(block.recurrence).toBe('weekly')
    expect(block.weekdays).toEqual([0, 1])
  })
})
