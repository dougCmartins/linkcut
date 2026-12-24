import { describe, expect, it } from 'vitest'
import { fireEvent, screen } from '@testing-library/vue'
import StaffHourOverridesSection from '../StaffHourOverridesSection.vue'
import { useStaffScheduleStore } from '../staffSchedule.store'
import type { StaffHourOverride } from '../staffSchedule.model'
import { renderWithPlugins } from '@/utils/testRender'

const CLOSED: StaffHourOverride = {
  id: 3,
  startsOn: '2026-12-24',
  endsOn: '2026-12-26',
  isOpen: false,
  opensAt: null,
  closesAt: null,
  breakStartsAt: null,
  breakEndsAt: null,
  note: null,
}

async function openForm(overrides: StaffHourOverride[] = []) {
  const rendered = renderWithPlugins(StaffHourOverridesSection, { props: { overrides } })
  await fireEvent.click(screen.getByRole('button', { name: 'Adicionar período' }))
  return rendered
}

describe('StaffHourOverridesSection', () => {
  it('lists the periods and emits remove with the id', async () => {
    // Arrange
    const { emitted } = renderWithPlugins(StaffHourOverridesSection, { props: { overrides: [CLOSED] } })

    // Act
    await fireEvent.click(screen.getByRole('button', { name: /Remover o período/ }))

    // Assert
    expect(screen.getByText(/fechado/)).toBeTruthy()
    expect(emitted().remove).toEqual([[3]])
  })

  it('shows the empty state', () => {
    // Arrange & Act
    renderWithPlugins(StaffHourOverridesSection, { props: { overrides: [] } })

    // Assert
    expect(screen.getByText('Nenhum horário por período.')).toBeTruthy()
  })

  it('emits an open period with the hours, a one-day end defaulting to the start', async () => {
    // Arrange
    const { emitted } = await openForm()
    await fireEvent.update(screen.getByLabelText('De'), '2026-12-20')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Salvar período' }))

    // Assert
    expect(emitted().add?.[0]).toEqual([
      { startsOn: '2026-12-20', endsOn: '2026-12-20', isOpen: true, opensAt: '09:00', closesAt: '18:00', breakStartsAt: null, breakEndsAt: null, note: null },
    ])
  })

  it('emits a closed period without hours', async () => {
    // Arrange
    const { emitted } = await openForm()
    await fireEvent.update(screen.getByLabelText('De'), '2026-12-24')
    await fireEvent.click(screen.getByRole('switch', { name: 'Aberto neste período' }))

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Salvar período' }))

    // Assert
    expect(emitted().add?.[0]).toMatchObject([{ isOpen: false, opensAt: null, closesAt: null }])
  })

  it('refuses an end before the start and hours out of order', async () => {
    // Arrange
    const { emitted } = await openForm()
    await fireEvent.update(screen.getByLabelText('De'), '2026-12-20')
    await fireEvent.update(screen.getByLabelText('Até'), '2026-12-19')

    // Act
    await fireEvent.click(screen.getByRole('button', { name: 'Salvar período' }))

    // Assert
    expect(screen.getByRole('alert').textContent).toContain('último dia')
    expect(emitted().add).toBeUndefined()
  })

  it('AC87: every field is found by its label and the error by role="alert"', async () => {
    // Arrange
    await openForm()
    await fireEvent.click(screen.getByRole('switch', { name: 'Intervalo' }))
    const labels = ['De', 'Até', 'Aberto neste período', 'Abre às', 'Fecha às', 'Intervalo', 'Início do intervalo', 'Fim do intervalo', 'Observação (opcional)']
    for (const label of labels) expect(screen.getByLabelText(label)).toBeTruthy()

    // Act
    await fireEvent.update(screen.getByLabelText('De'), '')
    await fireEvent.click(screen.getByRole('button', { name: 'Salvar período' }))

    // Assert
    expect(screen.getByRole('alert').textContent?.trim()).toBeTruthy()
  })

  it('shows the warning kept in the store', () => {
    // Arrange
    renderWithPlugins(StaffHourOverridesSection, { props: { overrides: [] } }, () => {
      useStaffScheduleStore().overrideConflicts = 1
    })

    // Act & Assert
    expect(screen.getByRole('status').textContent).toContain('1 agendamento fora desse horário')
  })
})
